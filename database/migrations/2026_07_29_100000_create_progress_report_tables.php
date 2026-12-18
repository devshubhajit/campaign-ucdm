<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_report_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('entry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Uniqueness for active rows is enforced in the controller (soft deletes).
            $table->index(['department_id', 'user_id', 'entry_date'], 'progress_report_entries_day_lookup');
            $table->index(['user_id', 'entry_date']);
            $table->index(['department_id', 'entry_date']);
        });

        Schema::create('progress_report_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_report_entry_id')->constrained('progress_report_entries')->cascadeOnDelete();
            $table->foreignId('department_parameter_id')->nullable()->constrained('department_parameters')->nullOnDelete();
            $table->string('field_key');
            $table->text('value')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();

            $table->unique(['progress_report_entry_id', 'field_key'], 'progress_report_values_entry_field_unique');
        });

        Schema::create('progress_report_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_report_entry_id')->nullable()->constrained('progress_report_entries')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('changes')->nullable();
            $table->timestamps();

            $table->index(['progress_report_entry_id', 'created_at'], 'progress_report_activities_entry_created');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_report_activities');
        Schema::dropIfExists('progress_report_values');
        Schema::dropIfExists('progress_report_entries');
    }
};
