<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class WhatcableDisplayUnknown extends Migration
{
    public function up()
    {
        // unknownMode is informational (link rate unread), not a warning.
        $capsule = new Capsule();
        $connection = $capsule::connection();
        $connection->table('whatcable')
            ->where('display_bottleneck', 'unknownMode')
            ->where('display_verdict', '!=', 'unknown')
            ->update(array('display_verdict' => 'unknown'));
    }

    public function down()
    {
        // Irreversible data correction.
    }
}
