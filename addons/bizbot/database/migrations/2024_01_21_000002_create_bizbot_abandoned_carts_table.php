<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('bizbot_abandoned_carts')) {
            Schema::create('bizbot_abandoned_carts', function (Blueprint $table) {
                $table->id();
                $table->string('session_id')->nullable()->index(); // New field for Laravel session tracking
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('phone', 20)->nullable()->index();
                $table->string('email', 100)->nullable(); // Changed to nullable based on previous issues
                $table->longText('cart_contents'); // JSON
                $table->longText('customer_details')->nullable(); // JSON
                $table->string('checkout_url')->nullable();
                $table->string('status', 20)->default('pending'); // pending, reminded, converted, expired
                $table->string('sent_status', 20)->default('pending');
                $table->timestamp('last_msg_sent')->nullable();
                $table->integer('attempt_count')->default(0);
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bizbot_abandoned_carts');
    }
};
