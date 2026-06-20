<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognition_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_number')->unique();
            $table->foreignId('footage_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_type', 30)->default('image_batch');
            $table->string('status', 30)->default('pending');
            $table->decimal('threshold', 7, 5)->nullable();
            $table->unsignedInteger('frames_processed')->default(0);
            $table->unsignedInteger('detections_count')->default(0);
            $table->text('error_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('source_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recognition_jobs');
    }
};
