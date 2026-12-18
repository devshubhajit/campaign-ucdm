<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_resolutions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('meeting_date');
            $table->time('meeting_time')->nullable();
            $table->string('venue')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('chairperson')->nullable();
            $table->text('notes')->nullable();
            $table->longText('generated_resolution')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_original_name')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['meeting_date', 'status']);
            $table->index(['department_id', 'meeting_date']);
        });

        Schema::create('meeting_resolution_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_resolution_id')->constrained('meeting_resolutions')->cascadeOnDelete();
            $table->text('point_text');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['meeting_resolution_id', 'sort_order']);
        });

        Schema::create('meeting_resolution_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_resolution_id')->constrained('meeting_resolutions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('attendance_status', 20)->default('present');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['meeting_resolution_id', 'sort_order'], 'meeting_attendees_meeting_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_resolution_attendees');
        Schema::dropIfExists('meeting_resolution_points');
        Schema::dropIfExists('meeting_resolutions');
    }
};
