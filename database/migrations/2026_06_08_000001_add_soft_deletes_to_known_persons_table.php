<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('known_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('known_persons', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('known_persons', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};