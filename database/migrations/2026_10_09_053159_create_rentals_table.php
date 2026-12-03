<?php

use App\Enums\RentalStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->string('id')->primary();
            
            $table->string('user_id');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            
            $table->string('property_id');
            $table->foreign('property_id')->references('id')->on('properties')->restrictOnDelete();
            
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('duration_count')->default(1);
            $table->string('status')->default(RentalStatus::PAYMENT->value);
            $table->text('termination_reason')->nullable();
            $table->timestamp('terminated_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
