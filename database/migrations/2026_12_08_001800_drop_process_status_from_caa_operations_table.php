<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caa_operations', function (Blueprint $table) {
            $table->dropIndex(['status_group', 'process_status']);
            $table->dropColumn('process_status');
            $table->index('status_group');
        });
    }

    public function down(): void
    {
        Schema::table('caa_operations', function (Blueprint $table) {
            $table->dropIndex(['status_group']);
            $table->string('process_status', 80)->nullable()->after('status_group');
            $table->index(['status_group', 'process_status']);
        });
    }
};
