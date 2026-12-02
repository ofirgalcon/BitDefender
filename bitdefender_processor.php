<?php

use munkireport\processors\Processor;

/**
 * Bitdefender Processor
 *
 * Global Status Calculation Logic (Bitdefender_model::calculate_global_status):
 * - Not installed (empty product_version) → global_status = NULL
 * - If ALL boolean fields are 1 AND error_num is 0 → global_status = 1 (OK)
 * - Otherwise → global_status = 0 (Issues)
 */
class Bitdefender_processor extends Processor
{
    /** @var string[] Integer/boolean columns that must not be saved as '' */
    private $int_fields = [
        'last_update',
        'av_enabled',
        'process_running',
        'launch_daemon_status',
        'network_extension_present',
        'network_extension_activated',
        'error_num',
        'full_disk_access_granted',
        'ssl_certificate_valid',
        'traffic_proxy_configured',
        'installation_paths_valid',
        'macos_version_compatible',
        'system_extension_approved',
        'global_status',
    ];

    public function run($data)
    {
        $modelData = ['serial_number' => $this->serial_number];

        // Parse data
        $sep = ' = ';
        foreach (explode(PHP_EOL, $data) as $line) {
            if ($line) {
                $parts = explode($sep, $line, 2);
                if (count($parts) < 2) {
                    continue;
                }
                list($key, $val) = $parts;
                // Normalize empty strings to null for consistent handling
                $modelData[$key] = ($val === '') ? null : $val;
            }
        }

        // Cast int/bool fields — PDO binds PHP false/'' badly for MariaDB tinyint/int
        foreach ($this->int_fields as $field) {
            if (! array_key_exists($field, $modelData) || $modelData[$field] === null || $modelData[$field] === '') {
                $modelData[$field] = null;
            } elseif (is_bool($modelData[$field])) {
                $modelData[$field] = (int) $modelData[$field];
            } else {
                $modelData[$field] = (int) $modelData[$field];
            }
        }

        // New clients upload ssl_certificates JSON; server applies pattern config
        if (array_key_exists('ssl_certificates', $modelData) && $modelData['ssl_certificates'] !== null) {
            $modelData['ssl_certificate_valid'] = Bitdefender_model::evaluate_ssl_certificates(
                $modelData['ssl_certificates'],
                Bitdefender_model::ssl_cert_patterns()
            );
        }

        // Server-side global status (single write via model)
        $modelData['global_status'] = Bitdefender_model::calculate_global_status($modelData);

        $model = new Bitdefender_model($this->serial_number);
        foreach ($modelData as $key => $value) {
            if (array_key_exists($key, $model->rs)) {
                $model->$key = $value;
            }
        }
        $model->save();

        return $this;
    }
}
