<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class WhatcableChargingFineNone extends Migration
{
    public function up()
    {
        // fine / macLimit are normal charging states (e.g. battery full), not warnings.
        $capsule = new Capsule();
        $connection = $capsule::connection();
        $connection->table('whatcable')
            ->whereIn('charging_bottleneck', array('fine', 'macLimit'))
            ->where('charging_verdict', '!=', 'none')
            ->update(array('charging_verdict' => 'none'));
    }

    public function down()
    {
        // Irreversible data correction.
    }
}
