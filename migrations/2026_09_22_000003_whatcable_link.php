<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class WhatcableLink extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->string('live_link', 128)->nullable();
            $table->string('power_contract')->nullable();
            $table->text('accessory_access')->nullable();
            $table->text('tunnels')->nullable();
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->dropColumn(array(
                'live_link',
                'power_contract',
                'accessory_access',
                'tunnels',
            ));
        });
    }
}
