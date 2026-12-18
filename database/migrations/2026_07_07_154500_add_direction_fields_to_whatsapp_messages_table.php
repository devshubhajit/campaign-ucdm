<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->string('direction', 20)->default('incoming')->after('message_type');
            $table->string('sender_phone', 25)->nullable()->after('phone_number');
            $table->string('receiver_phone', 25)->nullable()->after('sender_phone');
            $table->text('message_body')->nullable()->after('incoming_message');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropColumn(['direction', 'sender_phone', 'receiver_phone', 'message_body']);
        });
    }
};
