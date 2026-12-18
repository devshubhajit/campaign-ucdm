<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_user_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number', 25)->unique();
            $table->string('state', 40)->default('awaiting_location');
            $table->foreignId('selected_campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->decimal('user_latitude', 10, 7)->nullable();
            $table->decimal('user_longitude', 10, 7)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index('state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_user_sessions');
    }
};
