<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Bitdefender_model::class, function (Faker\Generator $faker) {
    // Real GravityZone Endpoint builds look like 8.26.11.200058
    $versions = [
        '8.26.11.200058',
        '8.25.9.200041',
        '8.24.7.200033',
        '7.9.5.200012',
    ];
    $installed = $faker->boolean(80);

    if (! $installed) {
        return [
            'av_enabled' => null,
            'product_version' => '',
            'av_signature_version' => '',
            'last_update' => null,
            'error_num' => null,
            'process_running' => null,
            'launch_daemon_status' => null,
            'installed_version' => '',
            'network_extension_present' => null,
            'network_extension_activated' => null,
            'full_disk_access_granted' => null,
            'ssl_certificates' => null,
            'ssl_certificate_valid' => null,
            'traffic_proxy_configured' => null,
            'installation_paths_valid' => null,
            'macos_version_compatible' => null,
            'system_extension_approved' => null,
            'global_status' => null,
        ];
    }

    $version = $faker->randomElement($versions);
    $healthy = $faker->boolean(70);

    $row = [
        'av_enabled' => $healthy ? 1 : ($faker->boolean(80) ? 1 : 0),
        'product_version' => $version,
        'av_signature_version' => (string) $faker->numberBetween(75000000, 76000000),
        'last_update' => $faker->dateTimeBetween('-14 days')->format('U'),
        'error_num' => $healthy ? 0 : $faker->randomElement([0, 0, 1, 2]),
        'process_running' => $healthy ? 1 : ($faker->boolean(75) ? 1 : 0),
        'launch_daemon_status' => $healthy ? 1 : ($faker->boolean(75) ? 1 : 0),
        'installed_version' => $version,
        'network_extension_present' => $healthy ? 1 : ($faker->boolean(80) ? 1 : 0),
        'network_extension_activated' => $healthy ? 1 : ($faker->boolean(70) ? 1 : 0),
        'full_disk_access_granted' => $healthy ? 1 : ($faker->boolean(70) ? 1 : 0),
        'ssl_certificates' => json_encode([
            [
                'subject' => 'CN=Bitdefender Endpoint Security',
                'issuer' => 'CN=Bitdefender',
                'valid_24h' => $healthy ? 1 : 0,
            ],
        ]),
        'ssl_certificate_valid' => $healthy ? 1 : ($faker->boolean(85) ? 1 : 0),
        'traffic_proxy_configured' => $healthy ? 1 : ($faker->boolean(60) ? 1 : 0),
        'installation_paths_valid' => $healthy ? 1 : ($faker->boolean(85) ? 1 : 0),
        'macos_version_compatible' => 1,
        'system_extension_approved' => $healthy ? 1 : ($faker->boolean(70) ? 1 : 0),
    ];

    // Mirror Bitdefender_model::calculate_global_status without loading Model during seed.
    $boolFields = [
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
    $ok = true;
    foreach ($boolFields as $field) {
        if (! isset($row[$field]) || (int) $row[$field] !== 1) {
            $ok = false;
            break;
        }
    }
    if ($ok && (int) $row['error_num'] !== 0) {
        $ok = false;
    }
    $row['global_status'] = $ok ? 1 : 0;

    return $row;
});
