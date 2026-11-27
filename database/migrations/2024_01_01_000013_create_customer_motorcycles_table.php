<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_motorcycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('motorcycle_model_id')->nullable()->constrained('motorcycle_models')->nullOnDelete();
            $table->string('registration_number', 50)->nullable()->index();
            $table->string('chassis_number', 100)->nullable();
            $table->string('engine_number', 100)->nullable();
            $table->string('colour', 50)->nullable();
            $table->unsignedSmallInteger('model_year')->nullable();
            $table->unsignedBigInteger('current_odometer')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_motorcycles');
    }
};