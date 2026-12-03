<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_verifications', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id');
            $table->string('phone_number', 20);
            $table->string('chat_id', 40);
            $table->string('token', 32)->unique();
            $table->string('status', 20)->default('pending');
            $table->string('failure_code', 50)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->string('sender_chat_id', 40)->nullable();
            $table->text('received_message')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'status']);
            $table->index(['chat_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_verifications');
    }
};
