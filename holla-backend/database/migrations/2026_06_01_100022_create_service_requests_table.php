<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')
                  ->nullable()
                  ->constrained()
                  ->nullOnDelete();
            $table->string('skill_needed');
            $table->text('description');
            $table->enum('status', [
                'pending', 'assigned', 'in_progress', 'completed', 'cancelled'
            ])->default('pending');
            $table->text('address');
            $table->string('landmark')->nullable(); // Repère local camerounais
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};