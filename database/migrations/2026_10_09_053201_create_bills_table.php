<?php

use App\Enums\BillStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->string('id')->primary();
            
            $table->string('rental_id');
            $table->foreign('rental_id')->references('id')->on('rentals')->restrictOnDelete();
            
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            $table->string('status')->default(BillStatus::PENDING->value);
            $table->date('period_start');
            $table->date('period_end');
            
            $table->timestamps();
            
            $table->index(['rental_id', 'status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
