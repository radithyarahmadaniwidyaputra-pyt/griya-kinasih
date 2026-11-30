<?php

use App\Enums\NotificationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_notifications', function (Blueprint $table) {
            $table->string('id')->primary();
            
            $table->string('rental_id')->nullable();
            $table->foreign('rental_id')->references('id')->on('rentals')->nullOnDelete();

            $table->string('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            
            $table->string('title');
            $table->text('message');
            $table->string('type')->default(NotificationType::SYSTEM_ANNOUNCEMENT->value);
            $table->string('target_audience')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
    }
};
