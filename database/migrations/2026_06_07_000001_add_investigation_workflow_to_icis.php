<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE users MODIFY role VARCHAR(40) NOT NULL DEFAULT 'analyst'");
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('role', 40)->default('analyst')->change();
                });
            }
        }

        Schema::create('incident_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number', 40)->unique();
            $table->string('title', 300);
            $table->string('status', 30)->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('incident_location')->nullable();
            $table->date('incident_date')->nullable();
            $table->time('incident_time')->nullable();
            $table->text('people_involved')->nullable();
            $table->text('summary')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('case_number');
        });

        Schema::table('recognition_alerts', function (Blueprint $table) {
            $table->foreignId('incident_case_id')
                ->nullable()
                ->after('reviewed_at')
                ->constrained('incident_cases')
                ->nullOnDelete();
            $table->text('review_notes')->nullable()->after('incident_case_id');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity_type', 120)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 80)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('evaluation_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number', 50)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('condition_label')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('evaluation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recognition_job_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('true_positives')->default(0);
            $table->unsignedInteger('false_positives')->default(0);
            $table->unsignedInteger('true_negatives')->default(0);
            $table->unsignedInteger('false_negatives')->default(0);
            $table->decimal('precision', 6, 4)->nullable();
            $table->decimal('recall', 6, 4)->nullable();
            $table->decimal('f1_score', 6, 4)->nullable();
            $table->json('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_results');
        Schema::dropIfExists('evaluation_batches');
        Schema::dropIfExists('audit_logs');

        if (Schema::hasTable('recognition_alerts')) {
            Schema::table('recognition_alerts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('incident_case_id');
                $table->dropColumn('review_notes');
            });
        }

        Schema::dropIfExists('incident_cases');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role') && DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(40) NOT NULL DEFAULT 'analyst'");
        }
    }
};
