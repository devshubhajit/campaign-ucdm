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

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bm', 'adm', 'additional_account', 'caa_officer') NOT NULL DEFAULT 'adm'");

        // Officers previously synced during CAA import used additional_account.
        DB::table('users')
            ->whereNotNull('allotted_userid')
            ->where('allotted_userid', '!=', '')
            ->where('role', 'additional_account')
            ->update(['role' => 'caa_officer']);
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->where('role', 'caa_officer')
            ->update(['role' => 'additional_account']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'bm', 'adm', 'additional_account') NOT NULL DEFAULT 'adm'");
    }
};
