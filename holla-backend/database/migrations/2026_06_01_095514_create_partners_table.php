<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('business_name');
            $table->enum('business_type', ['restaurant', 'shop', 'pharmacy', 'other'])
                  ->default('restaurant');
            $table->text('address');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->json('opening_hours')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_open')->default(true);
            $table->decimal('rating', 3, 2)->default(0.00);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('delivery_time')->nullable(); // en minutes
            $table->unsignedInteger('min_order')->nullable();     // en FCFA
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};