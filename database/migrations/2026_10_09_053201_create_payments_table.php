<?php

use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->string('id')->primary();
            
            $table->string('bill_id');
            $table->foreign('bill_id')->references('id')->on('bills')->restrictOnDelete();
            
            $table->string('transaction_id')->nullable()->unique();
            $table->string('payment_type')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('status')->default(PaymentStatus::PENDING->value);
            $table->string('midtrans_status')->nullable();
            $table->text('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            
            $table->timestamp('transaction_time')->nullable();
            $table->timestamp('settlement_time')->nullable();
            $table->timestamp('expires_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
