<?php

use App\Enums\WaitingListStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waiting_lists', function (Blueprint $table) {
            $table->string('id')->primary();
            
            $table->string('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            
            $table->string('property_id');
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            
            $table->string('status')->default(WaitingListStatus::WAITING->value);
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('confirmation_deadline_at')->nullable();
            
            $table->timestamps();
            
            $table->index(['property_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waiting_lists');
    }
};
