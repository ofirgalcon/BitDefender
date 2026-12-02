<?php

use Symfony\Component\Yaml\Yaml;

class Bitdefender_model extends \Model
{
    /** Boolean fields that must all be 1 for global_status OK */
    public static $global_status_bool_fields = [
        'av_enabled',
        'process_running',
        'launch_daemon_status',
        'network_extension_present',
        'network_extension_activated',
        'full_disk_access_granted',
        'ssl_certificate_valid',
        'traffic_proxy_configured',
        'installation_paths_valid',
        'macos_version_compatible',
        'system_extension_approved',
    ];

    function __construct($serial='')
    {
        parent::__construct('id', 'bitdefender'); //primary key, tablename
        $this->rs['id'] = '';
        $this->rs['serial_number'] = $serial;
        $this->rs['product_version'] = null;
        $this->rs['av_signature_version'] = null;
        // Use null for int/bool columns — PDO binds '' as empty string and MariaDB rejects it
        $this->rs['last_update'] = null;
        $this->rs['av_enabled'] = null;
        $this->rs['process_running'] = null;
        $this->rs['launch_daemon_status'] = null;
        $this->rs['network_extension_present'] = null;
        $this->rs['network_extension_activated'] = null;
        $this->rs['error_num'] = null;
        $this->rs['full_disk_access_granted'] = null;
        $this->rs['ssl_certificates'] = null;
        $this->rs['ssl_certificate_valid'] = null;
        $this->rs['traffic_proxy_configured'] = null;
        $this->rs['installation_paths_valid'] = null;
        $this->rs['macos_version_compatible'] = null;
        $this->rs['system_extension_approved'] = null;
        $this->rs['global_status'] = null;
        $this->rs['installed_version'] = null;

        // If serial is provided, try to retrieve existing record
        if ($serial) {
            $this->retrieve_record($serial);
        }

        $this->serial_number = $serial;
    }

    /**
     * SQL fragment: installed means non-empty product_version (matches listing not_blank_column).
     */
    public static function installed_sql()
    {
        return "product_version IS NOT NULL AND product_version != ''";
    }

    /**
     * Whether a row represents an installed Bitdefender product (widget/listing definition).
     *
     * @param object|array $row
     * @return bool
     */
    public static function row_has_bitdefender($row)
    {
        $pv = is_array($row) ? ($row['product_version'] ?? null) : ($row->product_version ?? null);
        return ! (is_null($pv) || $pv === '');
    }

    /**
     * Compute global_status for a row.
     * 1 = all bools OK and error_num == 0; 0 = installed with issues; null = not installed.
     *
     * @param object|array $row
     * @return int|null
     */
    public static function calculate_global_status($row)
    {
        if (! self::row_has_bitdefender($row)) {
            return null;
        }

        $get = function ($key) use ($row) {
            if (is_array($row)) {
                return array_key_exists($key, $row) ? $row[$key] : null;
            }
            return isset($row->$key) ? $row->$key : null;
        };

        foreach (self::$global_status_bool_fields as $field) {
            $val = $get($field);
            if (is_null($val) || $val === '' || intval($val) !== 1) {
                return 0;
            }
        }

        $error_raw = $get('error_num');
        $error_num = ($error_raw === null || $error_raw === '') ? 0 : intval($error_raw);
        if ($error_num !== 0) {
            return 0;
        }

        return 1;
    }

    /**
     * Subject/issuer substrings for ssl_certificate_valid (lowercase, unique).
     * Merges conf('ssl_cert_patterns') with optional YAML at conf('ssl_cert_patterns_path').
     *
     * @return string[]
     */
    public static function ssl_cert_patterns()
    {
        $patterns = array();

        $raw = conf('ssl_cert_patterns', 'bitdefender,epsecurity');
        if (is_array($raw)) {
            foreach ($raw as $item) {
                $patterns[] = $item;
            }
        } elseif (is_string($raw) && $raw !== '') {
            foreach (explode(',', $raw) as $part) {
                $patterns[] = $part;
            }
        }

        $path = conf('ssl_cert_patterns_path');
        if (is_string($path) && $path !== '' && is_readable($path)) {
            try {
                $yaml = Yaml::parseFile($path);
                $list = array();
                if (is_array($yaml) && isset($yaml['patterns']) && is_array($yaml['patterns'])) {
                    $list = $yaml['patterns'];
                } elseif (is_array($yaml)) {
                    $list = $yaml;
                }
                foreach ($list as $item) {
                    if (is_string($item) || is_numeric($item)) {
                        $patterns[] = $item;
                    }
                }
            } catch (\Throwable $e) {
                // Keep env/config defaults if YAML is unreadable
            }
        }

        $out = array();
        foreach ($patterns as $item) {
            $text = strtolower(trim((string) $item));
            if ($text === '' || in_array($text, $out, true)) {
                continue;
            }
            $out[] = $text;
        }

        if (! $out) {
            return array('bitdefender', 'epsecurity');
        }

        return $out;
    }

    /**
     * 1 if any uploaded cert is valid_24h and subject/issuer matches a pattern; else 0.
     *
     * @param string|null $json
     * @param string[] $patterns
     * @return int
     */
    public static function evaluate_ssl_certificates($json, array $patterns)
    {
        if ($json === null || $json === '') {
            return 0;
        }

        $certs = json_decode($json, true);
        if (! is_array($certs)) {
            return 0;
        }

        foreach ($certs as $cert) {
            if (! is_array($cert)) {
                continue;
            }
            $valid = isset($cert['valid_24h']) ? intval($cert['valid_24h']) : 0;
            if ($valid !== 1) {
                continue;
            }
            $subject = isset($cert['subject']) ? (string) $cert['subject'] : '';
            $issuer = isset($cert['issuer']) ? (string) $cert['issuer'] : '';
            $blob = strtolower($subject . ' ' . $issuer);
            foreach ($patterns as $pattern) {
                if ($pattern !== '' && strpos($blob, $pattern) !== false) {
                    return 1;
                }
            }
        }

        return 0;
    }
}
