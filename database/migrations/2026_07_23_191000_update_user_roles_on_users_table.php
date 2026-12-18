<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        // Expand enum so existing values can be remapped safely.
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'officer', 'viewer', 'super_admin', 'bm', 'adm', 'additional_account') NOT NULL DEFAULT 'adm'");

        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);
        DB::table('users')->where('role', 'officer')->update(['role' => 'adm']);
        DB::table('users')->where('role', 'viewer')->update(['role' => 'additional_account']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bm', 'adm', 'additional_account') NOT NULL DEFAULT 'adm'");
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bm', 'adm', 'additional_account', 'admin', 'officer', 'viewer') NOT NULL DEFAULT 'officer'");

        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        DB::table('users')->whereIn('role', ['bm', 'adm'])->update(['role' => 'officer']);
        DB::table('users')->where('role', 'additional_account')->update(['role' => 'viewer']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'officer', 'viewer') NOT NULL DEFAULT 'officer'");
    }
};
