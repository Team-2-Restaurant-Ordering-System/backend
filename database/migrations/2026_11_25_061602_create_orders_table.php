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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('dining_session')->cascadeOnDelete()->nullable();
            $table->foreignId('user_id')->constrained('user')->cascadeOnDelete()->nullable();
            $table->string('order_number',50)->unique();
            $table->string('order_type',20);
            $table->string('status',20);
            $table->string('total_amount',10,2)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
