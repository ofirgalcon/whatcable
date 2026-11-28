<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class Whatcable151 extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table('whatcable', function (Blueprint $table) {
            $table->string('display_summary')->nullable();
            $table->text('display_detail')->nullable();
            $table->string('display_bottleneck', 64)->nullable();
            $table->string('display_verdict', 16)->nullable();
            $table->string('display_mode', 64)->nullable();
            $table->string('display_cable_assessment', 64)->nullable();
            $table->string('charging_bottleneck', 64)->nullable();
            $table->string('charging_verdict', 16)->nullable();
            $table->integer('charger_rated_w')->nullable();
            $table->integer('offered_w')->nullable();
            $table->string('adapter_name')->nullable();
            $table->integer('adapter_watts')->nullable();
            $table->string('adapter_source', 32)->nullable();
            $table->string('cable_plug_type', 32)->nullable();
            $table->string('cable_type_source', 32)->nullable();

            $table->index('display_bottleneck');
            $table->index('display_verdict');
            $table->index('charging_bottleneck');
            $table->index('charging_verdict');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $schema = $capsule::schema();
        $schema->table('whatcable', function (Blueprint $table) use ($schema) {
            foreach (array(
                'whatcable_display_bottleneck_index',
                'whatcable_display_verdict_index',
                'whatcable_charging_bottleneck_index',
                'whatcable_charging_verdict_index',
            ) as $index) {
                try {
                    if (method_exists($schema, 'hasIndex') && ! $schema->hasIndex('whatcable', $index)) {
                        continue;
                    }
                    $table->dropIndex($index);
                } catch (\Throwable $e) {
                    // Driver-specific index names; dropColumn removes the rest.
                }
            }
            $table->dropColumn(array(
                'display_summary',
                'display_detail',
                'display_bottleneck',
                'display_verdict',
                'display_mode',
                'display_cable_assessment',
                'charging_bottleneck',
                'charging_verdict',
                'charger_rated_w',
                'offered_w',
                'adapter_name',
                'adapter_watts',
                'adapter_source',
                'cable_plug_type',
                'cable_type_source',
            ));
        });
    }
}
