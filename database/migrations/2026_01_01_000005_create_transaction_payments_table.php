<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_transaction_id')
                ->constrained('purchase_transactions')
                ->cascadeOnDelete();
            $table->date('payment_date');
            $table->unsignedBigInteger('amount');
            $table->string('method', 80)->default('Transfer Bank');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_payments');
    }
};
