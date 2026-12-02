BitDefender Module
===================

Gets comprehensive data about the current BitDefender status, configuration, and macOS compatibility requirements.

## Features

### Core BitDefender Status
- **AV Protection Status**: Real-time protection enabled/disabled
- **Product Information**: Version, signature updates, error codes
- **Process Monitoring**: Daemon status, running processes
- **Network Security**: Network extension status, traffic filtering

### macOS Compatibility & Requirements
- **System Requirements**: macOS version compatibility (10.15+)
- **Permission Status**: Full Disk Access detection
- **System Extensions**: Approval and activation status
- **SSL Certificates**: Certificate validity and expiration
- **Overall Status**: Comprehensive requirements assessment

## Installation

### API Key Configuration

The module supports two methods for API key configuration:

#### Method 1: MunkiReport Centralized Configuration (Recommended)
```bash
defaults write /Library/Preferences/MunkiReport Bitdefender "YOUR_API_KEY_HERE"
```

#### Method 2: Legacy BitDefender Configuration (Backward Compatible)
```bash
defaults write /Library/Preferences/com.github.munkireport.bitdefender.plist APIKey "YOUR_API_KEY_HERE"
```

**Note**: The module automatically tries the MunkiReport plist first, then falls back to the legacy method for backward compatibility.

### SSL certificate patterns (server-side)

The client uploads System keychain cert **subject** / **issuer** plus whether each cert is valid for at least 24 hours (`ssl_certificates` JSON). The server sets `ssl_certificate_valid` when any uploaded cert is valid and subject/issuer contains a configured substring (case-insensitive).

**Defaults** (module `config.php` / `.env`): `bitdefender`, `epsecurity`.

```bash
# Optional .env — comma-separated (replaces the config.php default string)
BITDEFENDER_SSL_CERT_PATTERNS=bitdefender,epsecurity,example-corp
```

**Optional YAML** (merged with the above) at `local/module_configs/bitdefender_ssl_cert_patterns.yml`, or override the path:

```bash
BITDEFENDER_SSL_CERT_PATTERNS_PATH=/path/to/bitdefender_ssl_cert_patterns.yml
```

```yaml
patterns:
  - example-corp
```

Older clients that only send `ssl_certificate_valid` (no `ssl_certificates`) keep the client-computed boolean.

## Table Schema

### Basic Status
* `av_enabled` - BOOLEAN - AV protection enabled/disabled
* `product_version` - VARCHAR(255) - Product version string
* `av_signature_version` - VARCHAR(255) - AV signature version
* `last_update` - INT - Last signature update timestamp
* `error_num` - INT - Error code number
* `installed_version` - VARCHAR(255) - Installed application version

### Process & Service Status
* `launch_daemon_status` - BOOLEAN - Launch daemon loaded and running
* `process_running` - BOOLEAN - BitDefender processes active
* `network_extension_present` - BOOLEAN - Network extension installed
* `network_extension_activated` - BOOLEAN - Network extension active

### macOS Requirements & Compatibility
* `macos_version_compatible` - BOOLEAN - Meets minimum macOS version (10.15+), compared numerically
* `full_disk_access_granted` - BOOLEAN/NULL - TCC `SystemPolicyAllFiles` for Bitdefender clients, else MDM PPPC (`com.apple.TCC.configuration-profile-policy`); NULL if neither is readable
* `last_update` - INT - Unix time from `productConfigurationTool` when >0; otherwise max `Update time GMT` from `signatures/**/update.txt`
* `ssl_certificates` - MEDIUMTEXT - JSON array of `{subject, issuer, valid_24h}` from the client (server matches patterns)
* `ssl_certificate_valid` - BOOLEAN - Server-computed: any uploaded cert valid ≥24h whose subject/issuer matches configured patterns
* `traffic_proxy_configured` - BOOLEAN - Activated+enabled network extension or BD network config files
* `installation_paths_valid` - BOOLEAN - Expected install directories present
* `system_extension_approved` - BOOLEAN - Bitdefender system extension activated and enabled (not merely present)

### Overall Status
* `global_status` - INTEGER - Overall compatibility status (server-calculated):
  - `1` - All boolean compliance fields are 1 **and** `error_num` is 0
  - `0` - Installed but one or more checks failed / unknown
  - `NULL` - Not installed (empty `product_version`)

Boolean fields required for OK: `av_enabled`, `process_running`, `launch_daemon_status`, `network_extension_present`, `network_extension_activated`, `full_disk_access_granted`, `ssl_certificate_valid`, `traffic_proxy_configured`, `installation_paths_valid`, `macos_version_compatible`, `system_extension_approved`.

## Requirements

- **macOS**: 10.9 (Mavericks) or higher
- **BitDefender**: Endpoint Security for Mac installed
- **MunkiReport**: Standard MunkiReport installation

## Troubleshooting

### API Key Issues
- Verify the API key is correctly set in either plist
- Check that the key has proper permissions for BitDefender API access
- Ensure the key is valid and not expired

### Detection Issues
- Full Disk Access is read from TCC only; without TCC readability the field stays Unknown (NULL)
- If `productConfigurationTool` fails (bad/missing API key), local checks still run and `product_version` falls back to the app bundle version
- Check system logs for any BitDefender-related errors

## Migration Notes

### From Previous Versions
- **No Breaking Changes**: All existing functionality preserved
- **Automatic Fallback**: Legacy API key configuration still supported
- **Enhanced Detection**: More reliable status detection

### Recommended Actions
1. **Update API Keys**: Migrate to centralized MunkiReport plist configuration
2. **Test Deployment**: Verify detection works on target systems
3. **Monitor Status**: Check that all status fields are properly populated

## Support

For issues or questions:
- Check MunkiReport logs for error messages
- Verify BitDefender installation and configuration
- Ensure API key has proper permissions
- Review system extension approval status
