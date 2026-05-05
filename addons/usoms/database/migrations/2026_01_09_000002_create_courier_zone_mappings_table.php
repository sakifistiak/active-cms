<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('usoms_courier_zone_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('courier_id');
            $table->unsignedBigInteger('system_city_id');
            $table->string('courier_zone_id'); // Some couriers use string IDs
            $table->boolean('is_auto_mapped')->default(false);
            $table->timestamps();

            // Foreign key to courier_configs is optional depending on implementation, 
            // but good practice. For now keeping it loose to avoid strict constraints if addon is disabled.
        });
    }

    public function down()
    {
        Schema::dropIfExists('usoms_courier_zone_mappings');
    }
};
