<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 120)->default('SNAPRINT');
            $table->string('global_limit_mode', 20)->default('manual'); // manual | auto_sum
            $table->unsignedBigInteger('global_limit')->default(220000000);
            $table->string('overlimit_policy', 20)->default('block'); // block | warn
            $table->unsignedTinyInteger('warning_threshold_pct')->default(85);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_settings');
    }
};
