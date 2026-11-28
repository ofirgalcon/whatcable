<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class WhatcableDetail extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->string('subtitle')->nullable();
            $table->text('data_detail')->nullable();
            $table->string('charging_summary')->nullable();
            $table->text('charging_detail')->nullable();
            $table->text('bullets')->nullable();
            $table->string('thunderbolt_peer')->nullable();
            $table->text('connected_devices')->nullable();
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->dropColumn(array(
                'subtitle',
                'data_detail',
                'charging_summary',
                'charging_detail',
                'bullets',
                'thunderbolt_peer',
                'connected_devices',
            ));
        });
    }
}
