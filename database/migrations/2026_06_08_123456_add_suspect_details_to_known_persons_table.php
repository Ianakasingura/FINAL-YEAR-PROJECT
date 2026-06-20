<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('known_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('known_persons', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('full_name');
            }
            if (!Schema::hasColumn('known_persons', 'sex')) {
                $table->enum('sex', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('known_persons', 'nationality')) {
                $table->string('nationality', 100)->nullable()->after('sex');
            }
            if (!Schema::hasColumn('known_persons', 'phone')) {
                $table->string('phone', 30)->nullable()->after('nationality');
            }
            if (!Schema::hasColumn('known_persons', 'national_id')) {
                $table->string('national_id', 50)->nullable()->after('phone')->unique();
            }
            if (!Schema::hasColumn('known_persons', 'passport_number')) {
                $table->string('passport_number', 50)->nullable()->after('national_id')->unique();
            }
        });
    }

    public function down(): void
    {
        Schema::table('known_persons', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'sex', 'nationality', 'phone', 'national_id', 'passport_number']);
        });
    }
};