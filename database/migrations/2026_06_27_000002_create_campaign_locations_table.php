<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('block')->nullable();
            $table->string('sl_no')->nullable();
            $table->string('booth_name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('google_map_link')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'block']);
            $table->index(['campaign_id', 'booth_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_locations');
    }
};
