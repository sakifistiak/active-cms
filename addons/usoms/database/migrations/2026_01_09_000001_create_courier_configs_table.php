<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('usoms_courier_configs', function (Blueprint $table) {
            $table->id();
            $table->string('courier_code')->unique(); // steadfast, pathao, paperfly
            $table->longText('api_credentials')->nullable(); // JSON
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('usoms_courier_configs');
    }
};
