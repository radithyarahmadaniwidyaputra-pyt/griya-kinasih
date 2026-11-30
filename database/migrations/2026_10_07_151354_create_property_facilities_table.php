<?php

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
        Schema::create('property_facilities', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('property_id');
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->string('facility_id');
            $table->foreign('facility_id')->references('id')->on('facilities')->cascadeOnDelete();
            $table->unique(['property_id', 'facility_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('property_facilities');
    }
};
