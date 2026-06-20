<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footage_sources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('source_type', 30)->default('image_batch');
            $table->string('source_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('recorded_at')->nullable();
            $table->string('lighting_condition')->nullable();
            $table->string('camera_distance')->nullable();
            $table->string('status', 30)->default('uploaded');
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['source_type', 'status']);
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footage_sources');
    }
};
