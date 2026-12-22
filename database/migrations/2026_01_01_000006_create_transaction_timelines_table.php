<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_timelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_transaction_id')
                ->constrained('purchase_transactions')
                ->cascadeOnDelete();
            $table->string('event_time', 32);
            $table->string('action', 120);
            $table->text('detail');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_timelines');
    }
};
