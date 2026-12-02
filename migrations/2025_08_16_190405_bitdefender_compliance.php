<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Bitdefender Compliance Migration
 * 
 * This migration adds all necessary columns and indexes for the Bitdefender module
 * compliance and monitoring functionality.
 * 
 * Added columns:
 * - Service status: process_running, launch_daemon_status
 * - Network extension: network_extension_present, network_extension_activated
 * - Compliance: full_disk_access_granted, ssl_certificate_valid, traffic_proxy_configured
 * - System: installation_paths_valid, macos_version_compatible, system_extension_approved
 * - Core: installed_version, global_status
 * 
 * All columns include appropriate indexes for performance.
 */
class BitdefenderCompliance extends Migration
{
    private $tableName = 'bitdefender';

    public function up()
    {
        $capsule = new Capsule();
        $schema = $capsule::schema();
        
        // Add service status fields
        if (! $schema->hasColumn($this->tableName, 'process_running')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('process_running')->nullable();
                $table->index('process_running');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'launch_daemon_status')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('launch_daemon_status')->nullable();
                $table->index('launch_daemon_status');
            });
        }
        
        // Add network extension and compliance fields
        if (! $schema->hasColumn($this->tableName, 'installed_version')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->string('installed_version')->nullable();
                $table->index('installed_version');
            });
        }

        if (! $schema->hasColumn($this->tableName, 'network_extension_present')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->integer('network_extension_present')->nullable();
                $table->index('network_extension_present');
            });
        }

        if (! $schema->hasColumn($this->tableName, 'network_extension_activated')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->integer('network_extension_activated')->nullable();
                $table->index('network_extension_activated');
            });
        }
        
        // Add compliance fields
        if (! $schema->hasColumn($this->tableName, 'full_disk_access_granted')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('full_disk_access_granted')->nullable();
                $table->index('full_disk_access_granted');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'ssl_certificate_valid')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('ssl_certificate_valid')->nullable();
                $table->index('ssl_certificate_valid');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'traffic_proxy_configured')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('traffic_proxy_configured')->nullable();
                $table->index('traffic_proxy_configured');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'installation_paths_valid')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('installation_paths_valid')->nullable();
                $table->index('installation_paths_valid');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'macos_version_compatible')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('macos_version_compatible')->nullable();
                $table->index('macos_version_compatible');
            });
        }
        
        if (! $schema->hasColumn($this->tableName, 'system_extension_approved')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->boolean('system_extension_approved')->nullable();
                $table->index('system_extension_approved');
            });
        }
        
        // Add the global status column
        if (! $schema->hasColumn($this->tableName, 'global_status')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->integer('global_status')->nullable();
                $table->index('global_status');
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        $schema = $capsule::schema();
        
        // Drop columns in reverse order of creation
        
        // Drop global_status column
        if ($schema->hasColumn($this->tableName, 'global_status')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['global_status']);
                $table->dropColumn('global_status');
            });
        }
        
        // Drop compliance fields
        if ($schema->hasColumn($this->tableName, 'system_extension_approved')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['system_extension_approved']);
                $table->dropColumn('system_extension_approved');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'macos_version_compatible')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['macos_version_compatible']);
                $table->dropColumn('macos_version_compatible');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'installation_paths_valid')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['installation_paths_valid']);
                $table->dropColumn('installation_paths_valid');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'traffic_proxy_configured')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['traffic_proxy_configured']);
                $table->dropColumn('traffic_proxy_configured');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'ssl_certificate_valid')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['ssl_certificate_valid']);
                $table->dropColumn('ssl_certificate_valid');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'full_disk_access_granted')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['full_disk_access_granted']);
                $table->dropColumn('full_disk_access_granted');
            });
        }
        
        // Drop network extension columns
        if ($schema->hasColumn($this->tableName, 'network_extension_activated')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['network_extension_activated']);
                $table->dropColumn('network_extension_activated');
            });
        }

        if ($schema->hasColumn($this->tableName, 'network_extension_present')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['network_extension_present']);
                $table->dropColumn('network_extension_present');
            });
        }

        if ($schema->hasColumn($this->tableName, 'installed_version')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['installed_version']);
                $table->dropColumn('installed_version');
            });
        }
        
        // Drop service status fields
        if ($schema->hasColumn($this->tableName, 'launch_daemon_status')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['launch_daemon_status']);
                $table->dropColumn('launch_daemon_status');
            });
        }
        
        if ($schema->hasColumn($this->tableName, 'process_running')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex(['process_running']);
                $table->dropColumn('process_running');
            });
        }
    }
}
