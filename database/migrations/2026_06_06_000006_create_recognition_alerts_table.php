<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognition_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recognition_detection_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('known_person_id')->nullable()->constrained('known_persons')->nullOnDelete();
            $table->string('status', 30)->default('new');
            $table->string('risk_level', 30)->default('medium');
            $table->text('message')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'risk_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recognition_alerts');
    }
};
