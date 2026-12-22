<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 80)->unique();
            $table->date('po_date');
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->string('category_name', 120)->index();
            $table->string('item_desc', 255);
            $table->decimal('qty', 12, 2)->default(1);
            $table->string('unit', 40)->default('Pcs');
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status', 30)->default('BELUM_SJ')->index(); // BELUM_SJ | BELUM_FAKTUR | SUDAH_FAKTUR | LUNAS
            $table->string('sj_number', 80)->nullable();
            $table->date('sj_date')->nullable();
            $table->string('invoice_number', 80)->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->date('paid_date')->nullable();
            $table->string('payment_method', 80)->nullable();
            $table->text('notes')->nullable();
            $table->text('override_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_transactions');
    }
};
