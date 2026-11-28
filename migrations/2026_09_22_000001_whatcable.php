<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class Whatcable extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->create('whatcable', function (Blueprint $table) {
            $table->increments('id');
            $table->string('serial_number');
            $table->string('tool_status', 32);
            $table->string('tool_version', 32)->nullable();
            $table->boolean('is_desktop')->nullable();
            $table->string('port_name', 64)->nullable();
            $table->boolean('connection_active')->nullable();
            $table->string('status', 64)->nullable();
            $table->string('headline')->nullable();
            $table->string('trust_tier', 16)->nullable();
            $table->boolean('cable_emarker')->nullable();
            $table->string('cable_speed', 128)->nullable();
            $table->integer('cable_watts')->nullable();
            $table->string('cable_current', 32)->nullable();
            $table->string('cable_vendor')->nullable();
            $table->string('cable_type', 32)->nullable();
            $table->boolean('cable_certified')->nullable();
            $table->string('data_bottleneck', 64)->nullable();
            $table->string('data_verdict', 16)->nullable();
            $table->string('data_summary')->nullable();
            $table->string('device_kind', 128)->nullable();
            $table->string('device_vendor')->nullable();
            $table->string('display_name')->nullable();
            $table->string('transports')->nullable();
            $table->string('error_detail')->nullable();

            $table->index('serial_number');
            $table->index('tool_status');
            $table->index('status');
            $table->index('trust_tier');
            $table->index('data_bottleneck');
            $table->index('data_verdict');
            $table->index('cable_watts');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->dropIfExists('whatcable');
    }
}
