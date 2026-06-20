<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('known_persons', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('full_name');
            $table->string('aliases')->nullable();
            $table->string('risk_level', 30)->default('medium');
            $table->string('status', 30)->default('active');
            $table->string('consent_reference')->nullable();
            $table->string('primary_image_path')->nullable();
            $table->longText('face_template')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'risk_level']);
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('known_persons');
    }
};
