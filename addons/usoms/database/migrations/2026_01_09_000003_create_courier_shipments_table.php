<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('usoms_courier_shipments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('consignment_id')->index();
            $table->string('tracking_code')->nullable();
            $table->string('status')->default('pending');
            $table->decimal('cod_amount', 20, 2)->default(0);
            $table->text('api_response')->nullable(); // Store full response for debug
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('usoms_courier_shipments');
    }
};
