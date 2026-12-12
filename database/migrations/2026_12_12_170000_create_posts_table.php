<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            // Deleting a user deletes their posts.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Dictionaries. Rows that are used by posts cannot be deleted (also enforced in the models).
            $table->foreignId('vehicle_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_model_id')->constrained()->restrictOnDelete();
            $table->foreignId('body_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('transmission_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('fuel_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('condition_id')->constrained()->restrictOnDelete();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();

            // Generated from brand, model and year; the slug is "<title>-<id>".
            $table->string('title');
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();

            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('mileage')->comment('Kilometres');
            $table->string('vin', 17)->nullable()->index();

            $table->unsignedInteger('price')->comment('Whole currency units');
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_negotiable')->default(false);
            $table->boolean('is_exchange_possible')->default(false);

            $table->unsignedSmallInteger('engine_power')->nullable()->comment('Horsepower');
            $table->unsignedSmallInteger('engine_volume')->nullable()->comment('Cubic centimetres, empty for electric vehicles');
            $table->string('emission_standard', 10)->nullable();
            $table->string('drive_type', 10)->nullable();
            $table->unsignedTinyInteger('doors')->nullable();
            $table->string('color', 20)->nullable();

            $table->string('status', 20)->default('draft');
            // Set when the post is published for the first time.
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
