<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Car, Truck, Motorcycle. Ordered manually in the admin panel.
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // A brand is shared by all vehicle types (BMW makes cars and motorcycles).
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // A model belongs to a brand AND a vehicle type (BMW X5 is a car, BMW R 1250 GS is a motorcycle).
        // Brands and types that still have models cannot be deleted (also enforced in the models).
        Schema::create('vehicle_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['brand_id', 'vehicle_type_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_models');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('vehicle_types');
    }
};
