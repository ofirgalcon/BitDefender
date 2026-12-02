<?php 

/**
 * bitdefender class
 *
 * @package munkireport
 * @author 
 **/
class Bitdefender_controller extends Module_controller
{
    function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }
	
    /**
     * Get bitdefender information for serial_number
     *
     * @param string $serial serial number
     **/
    public function get_data($serial_number = '')
    {
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]+/", '', $serial_number);

        if (! $this->authorized()) {
            jsonView(['error' => 'Not authorized'], 401);
            return;
        }

        if ($serial_number === '') {
            jsonView([]);
            return;
        }

        try {
            $queryobj = new Bitdefender_model();
            $records = $queryobj->query(
                "SELECT * FROM bitdefender WHERE serial_number = ?",
                [$serial_number]
            );
            jsonView($records ?: []);
        } catch (\Exception $e) {
            error_log("Bitdefender error: " . $e->getMessage());
            // Non-200 + error key so the tab .fail() shows ? (do not look like empty/no_data).
            jsonView(['error' => 'Server error'], 500);
        }
    }

    /**
     * Get list data for widgets
     *
     * @param string $column
     * @return void
     **/
    public function get_list($column = '')
    {
        if (! $this->authorized()) {
            jsonView(['error' => 'Not authorized'], 401);
            return;
        }

        $column = preg_replace("/[^A-Za-z0-9_\-]+/", '', $column);

        $allowed_columns = [
            'av_enabled', 'product_version', 'av_signature_version', 'last_update', 'error_num', 'process_running',
            'launch_daemon_status', 'network_extension', 'network_extension_present', 'network_extension_activated',
            'full_disk_access_granted', 'ssl_certificate_valid', 'traffic_proxy_configured', 'installation_paths_valid', 
            'macos_version_compatible', 'system_extension_approved', 'global_status'
        ];

        if (! in_array($column, $allowed_columns, true)) {
            jsonView([]);
            return;
        }

        $queryobj = new Bitdefender_model();
        $installed = Bitdefender_model::installed_sql();

        // Boolean status fields
        if (in_array($column, [
            'av_enabled', 'process_running', 'launch_daemon_status', 'network_extension_present', 'network_extension_activated',
            'full_disk_access_granted', 'ssl_certificate_valid', 'traffic_proxy_configured',
            'installation_paths_valid', 'macos_version_compatible', 'system_extension_approved'
        ], true)) {
            $sql = "SELECT 
                        CASE 
                            WHEN $column = 1 THEN 'Yes'
                            WHEN $column = 0 THEN 'No'
                            WHEN $column = '' OR $column IS NULL THEN 'Unknown'
                            ELSE 'Unknown'
                        END AS label,
                        COUNT(*) AS count 
                    FROM bitdefender 
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    AND $installed
                    GROUP BY $column 
                    ORDER BY count DESC";
        }
        // Network Extension: three mutually exclusive buckets (match listing filters)
        elseif ($column === 'network_extension') {
            $sql = "SELECT label, COUNT(*) AS count FROM (
                        SELECT CASE
                            WHEN network_extension_activated = 1 THEN 'activated'
                            WHEN network_extension_present = 1 AND network_extension_activated = 0 THEN 'present'
                            WHEN network_extension_present = 0 THEN 'absent'
                            ELSE 'unknown'
                        END AS label
                        FROM bitdefender
                        LEFT JOIN reportdata USING (serial_number)
                        ".get_machine_group_filter()."
                        AND $installed
                    ) AS ne
                    GROUP BY label
                    ORDER BY count DESC";
        }
        // Errors
        elseif ($column === 'error_num') {
            $sql = "SELECT 
                        CASE 
                            WHEN error_num > 0 THEN 'Errors'
                            WHEN error_num = 0 THEN 'No Errors'
                            WHEN error_num = '' OR error_num IS NULL THEN 'Unknown'
                            ELSE 'Unknown'
                        END AS label,
                        COUNT(*) AS count 
                    FROM bitdefender 
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    AND $installed
                    GROUP BY 
                        CASE 
                            WHEN error_num > 0 THEN 'Errors'
                            WHEN error_num = 0 THEN 'No Errors'
                            ELSE 'Unknown'
                        END
                    ORDER BY count DESC";
        }
        // Global status
        elseif ($column === 'global_status') {
            $sql = "SELECT 
                        CASE 
                            WHEN global_status = 1 THEN 'OK'
                            WHEN global_status = 0 THEN 'Issue'
                            WHEN global_status = '' OR global_status IS NULL THEN 'Unknown'
                            ELSE 'Unknown'
                        END AS label,
                        COUNT(*) AS count 
                    FROM bitdefender 
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    AND $installed
                    GROUP BY global_status 
                    ORDER BY count DESC";
        } else {
            // product_version, av_signature_version, etc.
            $sql = "SELECT $column AS label, COUNT(*) AS count 
                    FROM bitdefender 
                    LEFT JOIN reportdata USING (serial_number)
                    ".get_machine_group_filter()."
                    AND $column IS NOT NULL 
                    AND $column != ''
                    GROUP BY $column 
                    ORDER BY count DESC";
        }

        jsonView($queryobj->query($sql));
    }

    /**
     * Recalculate global_status for all records (POST, global admin).
     * Access via /module/bitdefender/update_global_status
     */
    public function update_global_status()
    {
        $this->recalculate_all_global_status();
    }

    /**
     * Alias for update_global_status (same logic).
     * Access via /module/bitdefender/populate_global_status
     */
    public function populate_global_status()
    {
        $this->recalculate_all_global_status();
    }

    /**
     * Shared admin recalculation for update/populate endpoints.
     */
    private function recalculate_all_global_status()
    {
        if (! $this->authorized('global')) {
            jsonView(['error' => 'Unauthorized access'], 403);
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            jsonView(['error' => 'POST required'], 405);
            return;
        }

        try {
            $queryobj = new Bitdefender_model();
            $records = $queryobj->query("SELECT * FROM bitdefender") ?: [];
            $total = count($records);
            $updated = 0;
            $skipped = 0;

            foreach ($records as $record) {
                $new_status = Bitdefender_model::calculate_global_status($record);
                $current = isset($record->global_status) ? $record->global_status : null;

                // Normalize for compare (DB may return string)
                $current_norm = is_null($current) || $current === '' ? null : intval($current);
                $new_norm = is_null($new_status) ? null : intval($new_status);

                if ($current_norm === $new_norm) {
                    if (is_null($new_norm)) {
                        $skipped++;
                    }
                    continue;
                }

                $queryobj->query(
                    "UPDATE bitdefender SET global_status = ? WHERE id = ?",
                    [$new_status, $record->id]
                );
                if (is_null($new_norm)) {
                    $skipped++;
                } else {
                    $updated++;
                }
            }

            jsonView([
                'status' => 'success',
                'message' => "Updated global status: set values for $updated records, set NULL for $skipped records (total: $total)",
                'total' => $total,
                'updated' => $updated,
                'skipped' => $skipped,
            ]);
        } catch (\Exception $e) {
            error_log("Error in recalculate_all_global_status: " . $e->getMessage());
            jsonView(['error' => 'Internal server error'], 500);
        }
    }
}
