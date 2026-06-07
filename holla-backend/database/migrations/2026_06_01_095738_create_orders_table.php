<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_agent_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();
            $table->enum('status', [
                'pending', 'confirmed', 'preparing',
                'in_delivery', 'delivered', 'cancelled'
            ])->default('pending');
            $table->unsignedInteger('total_amount');   // en FCFA
            $table->unsignedInteger('delivery_fee')->default(500);
            $table->text('delivery_address');
            $table->decimal('delivery_lat', 10, 8)->nullable();
            $table->decimal('delivery_lng', 11, 8)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('estimated_delivery_time')->nullable(); // minutes
            $table->string('idempotency_key')->unique()->nullable(); // évite les doublons
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};