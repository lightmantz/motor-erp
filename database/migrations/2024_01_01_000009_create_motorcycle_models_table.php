<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorcycle_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_brand_id')->constrained('motorcycle_brands')->cascadeOnDelete();
            $table->string('model_name', 100);
            $table->unsignedInteger('engine_capacity_cc')->nullable();
            $table->unsignedSmallInteger('model_year_from')->nullable();
            $table->unsignedSmallInteger('model_year_to')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorcycle_models');
    }
};