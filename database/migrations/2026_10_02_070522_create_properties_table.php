<?php

use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('type');
            $table->decimal('price', 15, 2);
            $table->text('address');
            $table->text('description')->nullable();
            $table->string('status')->default(PropertyStatus::AVAILABLE->value);
            $table->unsignedInteger('unit')->default(0);
            $table->unsignedInteger('occupied_unit')->default(0);
            $table->string('duration')->default(PropertyDuration::MONTHLY->value);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
