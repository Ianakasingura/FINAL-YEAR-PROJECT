<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_face_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('known_person_id')->constrained('known_persons')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('capture_label')->nullable();
            $table->json('quality_payload')->nullable();
            $table->timestamps();

            $table->index('known_person_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_face_images');
    }
};
