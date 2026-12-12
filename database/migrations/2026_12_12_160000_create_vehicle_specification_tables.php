<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vehicle specifications managed in the admin panel. Fixed value lists
 * (drive type, emission standard, color, currency) are PHP enums in app/Enums.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sedan, SUV, ... for cars; Cruiser, Enduro, ... for motorcycles. Ordered per vehicle type.
        Schema::create('body_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['vehicle_type_id', 'slug']);
        });

        foreach (['transmissions', 'fuel_types', 'conditions'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('conditions');
        Schema::dropIfExists('fuel_types');
        Schema::dropIfExists('transmissions');
        Schema::dropIfExists('body_types');
    }
};
