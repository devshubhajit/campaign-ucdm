<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caa_operations', function (Blueprint $table) {
            $table->id();
            $table->string('file_no')->unique();
            $table->string('form_section')->nullable();
            $table->string('applicant_name');
            $table->text('address')->nullable();
            $table->date('form_submission_date')->nullable();
            $table->string('nationality')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('mobile_number', 30)->nullable();
            $table->string('email_id')->nullable();
            $table->string('file_status_raw')->nullable();
            $table->string('status_group', 40);
            $table->string('process_status', 80)->nullable();
            $table->string('allotted_userid')->nullable();
            $table->string('allotted_username')->nullable();
            $table->string('import_batch')->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status_group', 'process_status']);
            $table->index('applicant_name');
            $table->index('mobile_number');
            $table->index('form_submission_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caa_operations');
    }
};
