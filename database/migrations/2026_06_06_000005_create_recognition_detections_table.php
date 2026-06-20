<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognition_detections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recognition_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('known_person_id')->nullable()->constrained('known_persons')->nullOnDelete();
            $table->string('probe_image_path')->nullable();
            $table->unsignedInteger('frame_timestamp_ms')->nullable();
            $table->json('bbox')->nullable();
            $table->decimal('score', 7, 5)->nullable();
            $table->decimal('threshold', 7, 5)->nullable();
            $table->boolean('matched')->default(false);
            $table->string('status', 30)->default('candidate');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['recognition_job_id', 'matched']);
            $table->index(['known_person_id', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recognition_detections');
    }
};
