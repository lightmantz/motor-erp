<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorcycle_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('motorcycle_model_id')->constrained('motorcycle_models')->cascadeOnDelete();
            $table->unsignedSmallInteger('model_year_from')->nullable();
            $table->unsignedSmallInteger('model_year_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'motorcycle_model_id'], 'compat_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorcycle_compatibilities');
    }
};