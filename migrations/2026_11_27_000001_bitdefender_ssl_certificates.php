<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class BitdefenderSslCertificates extends Migration
{
    private $tableName = 'bitdefender';

    public function up()
    {
        $capsule = new Capsule();
        $schema = $capsule::schema();

        if (! $schema->hasTable($this->tableName)) {
            return;
        }

        if (! $schema->hasColumn($this->tableName, 'ssl_certificates')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                // JSON array of {subject, issuer, valid_24h} from the client
                $table->mediumText('ssl_certificates')->nullable();
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        $schema = $capsule::schema();

        if (! $schema->hasTable($this->tableName)) {
            return;
        }

        if ($schema->hasColumn($this->tableName, 'ssl_certificates')) {
            $schema->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn('ssl_certificates');
            });
        }
    }
}
