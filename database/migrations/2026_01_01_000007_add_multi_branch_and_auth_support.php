<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('address', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 80)->nullable()->unique()->after('name');
            $table->string('role', 30)->default('branch_admin')->after('password'); // superadmin | branch_admin
            $table->foreignId('branch_id')->nullable()->after('role')->constrained('branches')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('branch_id');
        });

        Schema::table('budget_settings', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->unique()->after('id')->constrained('branches')->cascadeOnDelete();
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->index('branch_id');
        });

        Schema::table('purchase_transactions', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->index('branch_id');
        });

        // Create default Branch #1 and attach existing data non-destructively
        $now = now();
        $defaultBranchId = DB::table('branches')->insertGetId([
            'code' => 'PUSAT',
            'name' => 'Snaprint Pusat',
            'address' => 'Dukuh Zamrud',
            'phone' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('budget_settings')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
        DB::table('suppliers')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
        DB::table('purchase_transactions')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);

        // Ensure Superadmin account exists
        if (!DB::table('users')->where('username', 'superadmin')->exists()) {
            DB::table('users')->insert([
                'name' => 'Superadmin Snaprint',
                'username' => 'superadmin',
                'email' => 'superadmin@snaprint.local',
                'password' => Hash::make('dukuhzamrud@j7'),
                'role' => 'superadmin',
                'branch_id' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Ensure default branch user exists for Branch #1
        if (!DB::table('users')->where('username', 'pusat')->exists()) {
            DB::table('users')->insert([
                'name' => 'Admin Snaprint Pusat',
                'username' => 'pusat',
                'email' => 'pusat@snaprint.local',
                'password' => Hash::make('snaprint123'),
                'role' => 'branch_admin',
                'branch_id' => $defaultBranchId,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('purchase_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('budget_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['username', 'role', 'is_active']);
        });

        Schema::dropIfExists('branches');
    }
};
