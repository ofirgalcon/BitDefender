#!/usr/local/munkireport/munkireport-python3
# Written for MunkiReport by tuxudo (adapted for Bitdefender)
# FDA: TCC.db, then MDM PPPC (managed TCC policy / profiles).
# last_update: productConfigurationTool when >0, else signatures/**/update.txt GMT.
# API key: MunkiReport plist, then legacy Bitdefender plist.
# SSL certs: upload subject/issuer (+ 24h validity); server matches patterns from config.

import json
import os
import plistlib
import re
import subprocess
import sys
import sqlite3
import platform

VERSION = '5'

BD_TOOL = "/Library/Bitdefender/AVP/Product/bin/productConfigurationTool"
BD_APP = "/Applications/Endpoint Security for Mac.app"
BD_LIBRARY = "/Library/Bitdefender"
BD_SIGNATURES = "/Library/Bitdefender/AVP/signatures"
BD_MANAGED_TCC = "/Library/Managed Preferences/com.apple.TCC.configuration-profile-policy.plist"

# Cap System keychain dump size for the upload payload.
SSL_CERT_UPLOAD_LIMIT = 200

# Identifiers commonly granted SystemPolicyAllFiles for Endpoint Security for Mac
BD_FDA_CLIENTS = (
    'com.bitdefender.EndpointSecurityforMac',
    'com.bitdefender.epsecurity.BDLDaemonApp',
    'com.bitdefender.cs.screensharing-helper',
    'com.bitdefender.cst.net.dci.dci-network-extension',
    'com.bitdefender.cst.net.dci.dci-networkextension',
    'BDLDaemon',
    '/Library/Bitdefender/AVP/BDLDaemon',
)


def macos_version_tuple():
    """Return macOS version as int tuple, or None."""
    ver = platform.mac_ver()[0]
    if not ver:
        return None
    parts = []
    for piece in ver.split('.'):
        try:
            parts.append(int(piece))
        except ValueError:
            parts.append(0)
    return tuple(parts) if parts else None


def macos_at_least(required=(10, 15)):
    """Numeric macOS compare (avoids string bugs like '10.9' >= '10.15')."""
    current = macos_version_tuple()
    if current is None:
        return None
    req = tuple(required)
    # Pad shorter side for compare
    length = max(len(current), len(req))
    cur = current + (0,) * (length - len(current))
    need = req + (0,) * (length - len(req))
    return 1 if cur >= need else 0


def bitdefender_installed():
    """True when Endpoint Security / Bitdefender product bits are on disk."""
    return (
        os.path.isfile(BD_TOOL)
        or os.path.isdir(BD_LIBRARY)
        or os.path.isdir(BD_APP)
    )


def _is_bd_fda_client(client):
    if not client:
        return False
    if client in BD_FDA_CLIENTS:
        return True
    lower = str(client).lower()
    return 'bitdefender' in lower or 'epsecurity' in lower or lower.endswith('bdldaemon')


def _fda_allowed_value(value):
    """Normalize Allowed/auth_value from TCC or PPPC to True/False/None."""
    if value is True or value == 1 or value == '1':
        return True
    if value is False or value == 0 or value == '0':
        return False
    try:
        iv = int(value)
        # TCC auth_value: 2 = allowed
        if iv == 2:
            return True
        if iv == 0:
            return False
    except (TypeError, ValueError):
        pass
    return None


def check_fda_mdm_profile():
    """
    FDA granted via MDM PPPC. Prefer managed TCC policy plist, then profiles XML.
    Returns 1, 0, or None if no Bitdefender FDA policy found.
    """
    # 1) Merged managed preferences (most reliable on enrolled Macs)
    if os.path.isfile(BD_MANAGED_TCC):
        try:
            with open(BD_MANAGED_TCC, 'rb') as fh:
                data = plistlib.load(fh)
            services = data.get('Services') or data.get('services') or {}
            entries = services.get('SystemPolicyAllFiles') or []
            found = False
            granted = False
            for entry in entries:
                if not isinstance(entry, dict):
                    continue
                ident = entry.get('Identifier') or entry.get('identifier') or ''
                if not _is_bd_fda_client(ident):
                    continue
                found = True
                allowed = _fda_allowed_value(entry.get('Allowed', entry.get('allowed')))
                if allowed is True:
                    granted = True
            if found:
                return 1 if granted else 0
        except (OSError, plistlib.InvalidFileException, ValueError, AttributeError):
            pass

    # 2) profiles XML dump — look for BD identifiers under SystemPolicyAllFiles
    try:
        result = subprocess.run(
            ['/usr/bin/profiles', 'show', '-output', 'stdout-xml'],
            capture_output=True,
            text=True,
            timeout=60,
        )
        if result.returncode == 0 and result.stdout:
            # Coarse but effective: Bitdefender FDA payload present and Allowed
            xml = result.stdout
            if 'SystemPolicyAllFiles' in xml and (
                'com.bitdefender' in xml or 'BDLDaemon' in xml or 'epsecurity' in xml.lower()
            ):
                # Find BD blocks near Allowed true within SystemPolicyAllFiles sections
                # Split on SystemPolicyAllFiles and scan following chunks for BD + Allowed
                parts = xml.split('SystemPolicyAllFiles')
                for part in parts[1:]:
                    chunk = part[:4000]
                    if not (
                        'com.bitdefender' in chunk
                        or 'BDLDaemon' in chunk
                        or 'epsecurity' in chunk.lower()
                    ):
                        continue
                    if re.search(r'<key>Allowed</key>\s*<(true|integer>1|/integer>)', chunk):
                        return 1
                    if '<true/>' in chunk and 'Allowed' in chunk:
                        return 1
    except (OSError, subprocess.TimeoutExpired):
        pass

    return None


def check_full_disk_access():
    """
    FDA: TCC.db first, then MDM PPPC.
    Returns 1 (granted), 0 (denied/absent), or None if unknown.
    """
    tcc_paths = [
        '/Library/Application Support/com.apple.TCC/TCC.db',
    ]
    try:
        for name in os.listdir('/Users'):
            if name.startswith('.'):
                continue
            user_db = f'/Users/{name}/Library/Application Support/com.apple.TCC/TCC.db'
            if os.path.isfile(user_db):
                tcc_paths.append(user_db)
    except OSError:
        pass

    readable = False
    granted = False
    denied_seen = False
    bd_row_seen = False

    for db_path in tcc_paths:
        if not os.path.isfile(db_path):
            continue
        try:
            conn = sqlite3.connect(f'file:{db_path}?mode=ro', uri=True)
            try:
                cur = conn.cursor()
                try:
                    cur.execute(
                        "SELECT client, auth_value FROM access "
                        "WHERE service = 'kTCCServiceSystemPolicyAllFiles'"
                    )
                    rows = cur.fetchall()
                    col = 'auth_value'
                except sqlite3.Error:
                    cur.execute(
                        "SELECT client, allowed FROM access "
                        "WHERE service = 'kTCCServiceSystemPolicyAllFiles'"
                    )
                    rows = cur.fetchall()
                    col = 'allowed'

                readable = True
                for client, value in rows:
                    if not _is_bd_fda_client(client):
                        continue
                    bd_row_seen = True
                    if col == 'auth_value':
                        if int(value or 0) == 2:
                            granted = True
                        else:
                            denied_seen = True
                    else:
                        if int(value or 0) == 1:
                            granted = True
                        else:
                            denied_seen = True
            finally:
                conn.close()
        except (sqlite3.Error, OSError, ValueError):
            continue

    if granted:
        return 1
    if bd_row_seen and denied_seen:
        return 0

    # MDM PPPC often grants FDA without a local TCC.db row
    mdm = check_fda_mdm_profile()
    if mdm is not None:
        return mdm

    # Fallback used by the shipping MR client path:
    # when TCC has no BD row, infer from running BD/root + approved system extension.
    # This matches what active clients already report as FDA=1.
    try:
        ps = subprocess.run(['/bin/ps', 'aux'], capture_output=True, text=True, timeout=30)
        if ps.returncode == 0:
            for line in ps.stdout.splitlines():
                lower = line.lower()
                if any(p in lower for p in ('bdldaemon', 'bitdefender', 'epsecurity')):
                    if line.startswith('root') or lower.split(None, 1)[0] == 'root':
                        return 1
    except (OSError, subprocess.TimeoutExpired):
        pass

    try:
        sx = subprocess.run(
            ['/usr/bin/systemextensionsctl', 'list'],
            capture_output=True,
            text=True,
            timeout=30,
        )
        if sx.returncode == 0 and 'com.bitdefender' in sx.stdout.lower():
            if 'activated' in sx.stdout.lower() and 'enabled' in sx.stdout.lower():
                return 1
    except (OSError, subprocess.TimeoutExpired):
        pass

    if not readable:
        return None
    # TCC readable, no BD FDA row, no MDM grant, no runtime signal
    return 0


def collect_ssl_certificates():
    """System keychain certs as subject/issuer + 24h validity for server-side matching.

    Returns a list of dicts: subject, issuer, valid_24h (0/1). Pattern matching and
    ssl_certificate_valid are computed on the MunkiReport server.
    """
    certs = []
    try:
        cmd = ['/usr/bin/security', 'find-certificate', '-a', '-p', '/Library/Keychains/System.keychain']
        result = subprocess.run(cmd, capture_output=True, text=True, timeout=60)
        if result.returncode != 0 or not result.stdout.strip():
            return certs

        for cert_block in result.stdout.split('-----BEGIN CERTIFICATE-----'):
            if '-----END CERTIFICATE-----' not in cert_block:
                continue
            cert_data = '-----BEGIN CERTIFICATE-----' + cert_block
            try:
                proc = subprocess.run(
                    ['/usr/bin/openssl', 'x509', '-noout', '-subject', '-issuer'],
                    input=cert_data,
                    capture_output=True,
                    text=True,
                    timeout=15,
                )
                if proc.returncode != 0:
                    continue
                subject = ''
                issuer = ''
                for line in (proc.stdout or '').splitlines():
                    lowered = line.lower()
                    if lowered.startswith('subject'):
                        subject = line.split('=', 1)[1].strip() if '=' in line else line.strip()
                    elif lowered.startswith('issuer'):
                        issuer = line.split('=', 1)[1].strip() if '=' in line else line.strip()
                if not subject and not issuer:
                    continue
                check = subprocess.run(
                    ['/usr/bin/openssl', 'x509', '-checkend', '86400', '-noout'],
                    input=cert_data,
                    capture_output=True,
                    text=True,
                    timeout=15,
                )
                certs.append({
                    'subject': subject,
                    'issuer': issuer,
                    'valid_24h': 1 if check.returncode == 0 else 0,
                })
                if len(certs) >= SSL_CERT_UPLOAD_LIMIT:
                    break
            except (OSError, subprocess.TimeoutExpired):
                continue
    except (OSError, subprocess.TimeoutExpired):
        pass

    return certs


def check_traffic_proxy():
    """
    Traffic proxy / network filtering configured.
    Prefer activated+enabled Bitdefender network extension, then BD network config files.
    Do not treat a running daemon alone as proof (that is process_running).
    """
    try:
        result = subprocess.run(
            ['/usr/bin/systemextensionsctl', 'list'],
            capture_output=True,
            text=True,
            timeout=30,
        )
        if result.returncode == 0:
            for line in result.stdout.splitlines():
                lower = line.lower()
                if 'com.bitdefender.cst.net.dci.dci-network-extension' not in lower:
                    continue
                if 'activated' in lower and 'enabled' in lower:
                    return 1
    except (OSError, subprocess.TimeoutExpired):
        pass

    if (
        os.path.isfile("/Library/Bitdefender/AVP/Product/etc/network.conf")
        or os.path.isfile("/Library/Bitdefender/AVP/Product/etc/dci.conf")
    ):
        return 1

    return 0


def get_api_key():
    """MunkiReport plist first, then legacy Bitdefender plist."""
    try:
        result = subprocess.run(
            ['/usr/bin/defaults', 'read', '/Library/Preferences/MunkiReport', 'Bitdefender'],
            capture_output=True,
            text=True,
            timeout=15,
        )
        if result.returncode == 0 and result.stdout.strip():
            return result.stdout.strip()
    except (OSError, subprocess.TimeoutExpired):
        pass

    try:
        result = subprocess.run(
            ['/usr/bin/defaults', 'read', '/Library/Preferences/com.github.munkireport.bitdefender.plist', 'APIKey'],
            capture_output=True,
            text=True,
            timeout=15,
        )
        if result.returncode == 0 and result.stdout.strip():
            return result.stdout.strip()
    except (OSError, subprocess.TimeoutExpired):
        pass

    return ''


def get_bitdefender_status():
    """Call productConfigurationTool -asksForStatus. None if tool missing or call fails."""
    if not os.path.isfile(BD_TOOL):
        return None

    api_key = get_api_key()
    try:
        cmd = [BD_TOOL, '-authToken', api_key, '-asksForStatus']
        result = subprocess.run(cmd, capture_output=True, text=True, timeout=60)
        if result.returncode == 0 and result.stdout:
            return result.stdout
    except (OSError, subprocess.TimeoutExpired):
        pass

    return None


def parse_bitdefender_status(status_output):
    """Parse Bitdefender status JSON (nested under stdout) into fields."""
    result = {}
    try:
        payload = json.loads(status_output)
    except (TypeError, ValueError, json.JSONDecodeError):
        payload = None

    if isinstance(payload, dict):
        if 'error' in payload:
            try:
                result['error_num'] = int(payload.get('error') or 0)
            except (TypeError, ValueError):
                result['error_num'] = 0
        stdout = payload.get('stdout') if isinstance(payload.get('stdout'), dict) else payload
        if isinstance(stdout, dict):
            av = stdout.get('avEnabled')
            if av is not None:
                result['av_enabled'] = 1 if str(av).upper() == 'YES' else 0
            if stdout.get('avSignaturesVersion') is not None:
                result['av_signature_version'] = str(stdout.get('avSignaturesVersion') or '')
            if stdout.get('productVersion') is not None:
                result['product_version'] = str(stdout.get('productVersion') or '')
            if stdout.get('lastUpdateTime') is not None:
                try:
                    result['last_update'] = int(stdout.get('lastUpdateTime') or 0)
                except (TypeError, ValueError):
                    result['last_update'] = 0
            return result

    # Fallback: legacy line scrape
    for line in status_output.split('\n'):
        if '"error"' in line and 'error_num' not in result:
            try:
                result['error_num'] = int(line.split(':')[1].strip().replace('"', '').replace(',', ''))
            except (IndexError, ValueError):
                result['error_num'] = 0
        elif '"avEnabled"' in line:
            parts = line.split('"')
            av_enabled = parts[3] if len(parts) > 3 else "NO"
            result['av_enabled'] = 1 if av_enabled == "YES" else 0
        elif '"avSignaturesVersion"' in line:
            parts = line.split('"')
            result['av_signature_version'] = parts[3] if len(parts) > 3 else ""
        elif '"productVersion"' in line:
            parts = line.split('"')
            result['product_version'] = parts[3] if len(parts) > 3 else ""
        elif '"lastUpdateTime"' in line:
            # Prefer trailing number (JSON can be "lastUpdateTime" : 0)
            m = re.search(r':\s*(\d+)\s*,?\s*$', line.strip())
            result['last_update'] = int(m.group(1)) if m else 0

    return result


def get_last_update_from_signatures():
    """
    Real signature update time from Bitdefender update.txt files.
    Format: 'Update time GMT: <unix>'
    """
    newest = 0
    if not os.path.isdir(BD_SIGNATURES):
        return 0
    try:
        for root, _dirs, files in os.walk(BD_SIGNATURES):
            if 'update.txt' not in files:
                continue
            path = os.path.join(root, 'update.txt')
            try:
                with open(path, 'r', errors='ignore') as fh:
                    for line in fh:
                        if 'Update time GMT:' in line:
                            m = re.search(r'Update time GMT:\s*(\d+)', line)
                            if m:
                                newest = max(newest, int(m.group(1)))
            except OSError:
                continue
    except OSError:
        pass

    # If no GMT lines, fall back to newest mtime under signatures/
    if newest <= 0:
        try:
            for root, _dirs, files in os.walk(BD_SIGNATURES):
                for name in files:
                    try:
                        newest = max(newest, int(os.path.getmtime(os.path.join(root, name))))
                    except OSError:
                        continue
        except OSError:
            pass

    return newest


def resolve_last_update(api_last_update):
    """Prefer API timestamp when >0; else signature update.txt GMT."""
    try:
        api_val = int(api_last_update or 0)
    except (TypeError, ValueError):
        api_val = 0
    if api_val > 0:
        return api_val
    sig_val = get_last_update_from_signatures()
    return sig_val if sig_val > 0 else ''


def get_network_extension_status():
    """Return (present, activated) for Bitdefender network extension."""
    present = 0
    activated = 0

    try:
        result = subprocess.run(
            ['/usr/bin/systemextensionsctl', 'list'],
            capture_output=True,
            text=True,
            timeout=30,
        )
        for line in result.stdout.splitlines():
            lower = line.lower()
            if 'com.bitdefender.cst.net.dci.dci-network-extension' not in lower:
                continue
            present = 1
            if 'activated' in lower:
                activated = 1
            break
    except (OSError, subprocess.TimeoutExpired):
        pass

    return present, activated


def get_system_extension_approved(ne_present, ne_activated):
    """
    Approved means a Bitdefender system/network extension is activated and enabled.
    Present-only is not approval.
    """
    try:
        result = subprocess.run(
            ['/usr/bin/systemextensionsctl', 'list'],
            capture_output=True,
            text=True,
            timeout=30,
        )
        if result.returncode == 0:
            for line in result.stdout.splitlines():
                lower = line.lower()
                if 'com.bitdefender' not in lower:
                    continue
                if 'activated' in lower and 'enabled' in lower:
                    return 1
                if 'activated' in lower and 'waiting for user' in lower:
                    return 0
    except (OSError, subprocess.TimeoutExpired):
        pass

    # Fallback: activated network extension is a strong approval signal
    if ne_present and ne_activated:
        return 1
    return 0


def get_process_status():
    """Check if Bitdefender processes are running."""
    try:
        result = subprocess.run(['/bin/ps', 'aux'], capture_output=True, text=True, timeout=30)
        if result.returncode == 0:
            output = result.stdout.lower()
            if any(
                process in output
                for process in (
                    'bdldaemon',
                    'com.bitdefender.epsecurity.bdldaemonapp',
                    'bitdefender',
                    'epsecurity',
                )
            ):
                return 1
    except (OSError, subprocess.TimeoutExpired):
        pass

    plist_paths = [
        '/Library/LaunchDaemons/com.bitdefender.epsecurity.plist',
        '/Library/LaunchDaemons/com.epsecurity.bdch.plist',
        '/Library/LaunchDaemons/NetworkExtension.com.bitdefender.cst.net.plist',
    ]
    for plist_path in plist_paths:
        if not os.path.isfile(plist_path):
            continue
        try:
            label_result = subprocess.run(
                ['/usr/bin/defaults', 'read', plist_path, 'Label'],
                capture_output=True,
                text=True,
                timeout=15,
            )
            if label_result.returncode != 0:
                continue
            label = label_result.stdout.strip()
            list_result = subprocess.run(
                ['/bin/launchctl', 'list', label],
                capture_output=True,
                timeout=15,
            )
            if list_result.returncode == 0:
                return 1
        except (OSError, subprocess.TimeoutExpired):
            continue

    return 0


def get_launch_daemon_status():
    """Check launch daemon plist exists and is loaded."""
    plist_paths = [
        '/Library/LaunchDaemons/com.bitdefender.epsecurity.plist',
        '/Library/LaunchDaemons/com.epsecurity.bdch.plist',
        '/Library/LaunchDaemons/NetworkExtension.com.bitdefender.cst.net.plist',
        '/System/Library/LaunchDaemons/com.bitdefender.epsecurity.plist',
    ]

    for plist_path in plist_paths:
        if not os.path.isfile(plist_path):
            continue
        try:
            label_result = subprocess.run(
                ['/usr/bin/defaults', 'read', plist_path, 'Label'],
                capture_output=True,
                text=True,
                timeout=15,
            )
            if label_result.returncode != 0:
                continue
            label = label_result.stdout.strip()
            list_result = subprocess.run(
                ['/bin/launchctl', 'list', label],
                capture_output=True,
                timeout=15,
            )
            if list_result.returncode == 0:
                return 1
        except (OSError, subprocess.TimeoutExpired):
            continue

    return 0


def get_installation_info():
    """CFBundleShortVersionString from Endpoint Security for Mac.app if present."""
    try:
        result = subprocess.run(
            [
                '/usr/bin/find',
                '/Applications',
                '/System/Applications',
                '/Library',
                '-not',
                '-path',
                '*StagedExtensions*',
                '-maxdepth',
                '3',
                '-name',
                'Endpoint Security for Mac.app',
            ],
            capture_output=True,
            text=True,
            timeout=60,
        )
        if result.stdout.strip():
            app_path = result.stdout.strip().split('\n')[0]
            info_plist = os.path.join(app_path, 'Contents/Info.plist')
            if os.path.isfile(info_plist):
                ver = subprocess.run(
                    ['/usr/bin/defaults', 'read', info_plist, 'CFBundleShortVersionString'],
                    capture_output=True,
                    text=True,
                    timeout=15,
                )
                return ver.stdout.strip()
    except (OSError, subprocess.TimeoutExpired):
        pass

    return ""


def empty_result():
    """Not-installed / default row. Empty product_version keeps widgets/listing empty."""
    return {
        'av_enabled': '',
        'product_version': '',
        'av_signature_version': '',
        'last_update': '',
        'error_num': '',
        'installed_version': '',
        'launch_daemon_status': '',
        'process_running': '',
        'network_extension_present': '',
        'network_extension_activated': '',
        'full_disk_access_granted': '',
        'ssl_certificates': '[]',
        'ssl_certificate_valid': '',
        'traffic_proxy_configured': '',
        'installation_paths_valid': '',
        'macos_version_compatible': '',
        'system_extension_approved': '',
    }


def collect_local_status():
    """Local checks that do not need the Bitdefender API."""
    result = {}
    result['installed_version'] = get_installation_info()
    result['launch_daemon_status'] = get_launch_daemon_status()
    result['process_running'] = get_process_status()

    ne_present, ne_activated = get_network_extension_status()
    result['network_extension_present'] = ne_present
    result['network_extension_activated'] = ne_activated
    result['system_extension_approved'] = get_system_extension_approved(ne_present, ne_activated)

    fda = check_full_disk_access()
    result['full_disk_access_granted'] = '' if fda is None else fda
    # Server sets ssl_certificate_valid from ssl_certificates + configured patterns
    result['ssl_certificates'] = json.dumps(collect_ssl_certificates(), separators=(',', ':'))
    result['ssl_certificate_valid'] = ''
    result['traffic_proxy_configured'] = check_traffic_proxy()

    result['installation_paths_valid'] = (
        1 if (os.path.isdir(BD_LIBRARY) and os.path.isdir(BD_APP)) else 0
    )

    macos_ok = macos_at_least((10, 15))
    result['macos_version_compatible'] = '' if macos_ok is None else macos_ok

    return result


def write_result(result):
    cachedir = '%s/cache' % os.path.dirname(os.path.realpath(__file__))
    output_file = os.path.join(cachedir, 'bitdefender.txt')
    try:
        os.makedirs(cachedir, exist_ok=True)
        with open(output_file, 'w') as f:
            for key, value in result.items():
                # Empty string → server stores NULL for int/bool fields
                f.write(f"{key} = {'' if value is None else value}\n")
    except OSError as e:
        print(f"ERROR: Failed to write output file: {e}")
        sys.exit(1)


def main():
    darwin_version = int(platform.release().split('.')[0])
    if darwin_version < 13:
        print('ERROR: Bitdefender module requires 10.9 or higher')
        sys.exit(0)

    if not bitdefender_installed():
        write_result(empty_result())
        return

    # Installed: always collect local status even if API/status tool fails
    result = collect_local_status()

    status_output = get_bitdefender_status()
    if status_output:
        result.update(parse_bitdefender_status(status_output))
    else:
        # API/tool failed — keep Mac visible via product_version from app bundle
        if not result.get('product_version') and result.get('installed_version'):
            result['product_version'] = result['installed_version']
        # Leave API-sourced fields empty → Unknown in UI rather than false "off"
        result.setdefault('av_enabled', '')
        result.setdefault('av_signature_version', '')
        result.setdefault('error_num', '')

    # API often returns lastUpdateTime=0; use signature update.txt GMT instead
    result['last_update'] = resolve_last_update(result.get('last_update'))

    # Ensure installed Macs stay visible in widgets/listing (non-empty product_version)
    if not result.get('product_version'):
        if result.get('installed_version'):
            result['product_version'] = result['installed_version']
        else:
            result['product_version'] = 'unknown'

    write_result(result)


if __name__ == "__main__":
    main()
