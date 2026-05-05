<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('usoms_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->string('variant_info')->nullable();
            $table->integer('previous_qty');
            $table->integer('new_qty');
            $table->integer('adjustment_qty');
            $table->decimal('unit_cost', 20, 2)->nullable();
            $table->string('type'); // purchase_restock, damage_adjustment, manual_correction
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('usoms_stock_logs');
    }
};
