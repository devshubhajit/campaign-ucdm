<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('department_id')
                ->nullable()
                ->after('email')
                ->constrained('departments')
                ->nullOnDelete();
            $table->enum('role', ['super_admin', 'bm', 'adm', 'additional_account'])
                ->default('adm')
                ->after('department_id');
            $table->enum('status', ['active', 'inactive'])
                ->default('active')
                ->after('role');
        });

        DB::table('users')->update([
            'role' => 'super_admin',
            'status' => 'active',
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['role', 'status']);
        });
    }
};
