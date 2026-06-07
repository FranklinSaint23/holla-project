<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();
            $table->foreignId('service_request_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();
            $table->unsignedInteger('amount');
            $table->enum('method', ['mtn_momo', 'orange_money', 'cash']);
            $table->enum('status', ['pending', 'success', 'failed', 'refunded'])
                  ->default('pending');
            $table->string('phone')->nullable();
            $table->string('transaction_ref')->unique()->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};