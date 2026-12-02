<?php

// Bootstrap MunkiReport
$GLOBALS['MUNKIREPORT_RUNNING_SCRIPT'] = true; 
require_once __DIR__ . '/../../../../bootstrap/app.php';

/**
 * CLI recalculation of Bitdefender global_status using Bitdefender_model::calculate_global_status.
 */

echo "Starting global status update for Bitdefender records...\n";

$queryobj = new Bitdefender_model();
$records = $queryobj->query("SELECT * FROM bitdefender") ?: [];
$total = count($records);
$updated = 0;
$skipped = 0;

echo "Found {$total} records to process\n";

foreach ($records as $record) {
    $new_status = Bitdefender_model::calculate_global_status($record);
    $current = isset($record->global_status) ? $record->global_status : null;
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

echo "Updated {$updated} records, set NULL for {$skipped} (total {$total})\n";
echo "Done!\n";
