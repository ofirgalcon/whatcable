<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class WhatcableCioRaw extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->text('cio_raw')->nullable();
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->dropColumn('cio_raw');
        });
    }
}
