<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fondasi belajar NYAKOLA yang umum (bukan lagi berpusat pada EBT):
 * - modul punya kelas (10/11/12) dan rumpun STEM, dan bisa berupa paket HTML interaktif;
 * - bank soal bersama untuk Latihan Asah dan Ujian Ketuntasan;
 * - sesi asesmen yang bisa dilanjutkan, jejak hari belajar, dan statistik bentuk soal per siswa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->unsignedTinyInteger('grade')->nullable()->after('category');
            $table->string('strand', 20)->nullable()->after('grade');
            $table->string('delivery', 20)->default('native')->after('strand');
            $table->string('package_path')->nullable()->after('delivery');
            $table->string('package_store_key', 120)->nullable()->after('package_path');
            $table->json('topics_json')->nullable()->after('package_store_key');
            $table->json('learning_goals_json')->nullable()->after('topics_json');
            $table->unsignedSmallInteger('estimated_minutes')->nullable()->after('learning_goals_json');
            $table->index(['grade', 'strand', 'status']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('grade')->nullable()->after('institution');
            $table->string('focus_strand', 20)->nullable()->after('grade');
            $table->unsignedTinyInteger('weekly_target_days')->default(4)->after('focus_strand');
            $table->timestamp('onboarded_at')->nullable()->after('weekly_target_days');
        });

        Schema::table('user_module_progress', function (Blueprint $table) {
            $table->longText('package_state_json')->nullable()->after('detected_misconceptions_json');
            $table->unsignedTinyInteger('topics_total')->default(0)->after('package_state_json');
            $table->unsignedTinyInteger('topics_done')->default(0)->after('topics_total');
            $table->unsignedTinyInteger('missions_passed')->default(0)->after('topics_done');
            $table->boolean('module_passed')->default(false)->after('missions_passed');
            $table->unsignedTinyInteger('mastery_exam_best')->nullable()->after('module_passed');
            $table->timestamp('mastered_at')->nullable()->after('mastery_exam_best');
            $table->timestamp('durable_at')->nullable()->after('mastered_at');
            $table->timestamp('last_activity_at')->nullable()->after('durable_at');
        });

        Schema::create('question_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('topic_index')->nullable();
            $table->string('external_id', 40)->nullable();
            $table->string('origin_phase', 16)->nullable(); // diagnostik | latihan | evaluasi | drill | ujian
            $table->string('type', 16)->default('mcq'); // mcq | multi | truefalse | short | essay
            $table->text('stem');
            $table->json('options_json')->nullable();
            $table->json('answer_json');
            $table->text('explanation')->nullable();
            $table->string('concept_tag', 80)->nullable();
            $table->string('cognitive_level', 4)->nullable(); // C1..C6
            $table->boolean('is_hots')->default(false);
            $table->unsignedTinyInteger('difficulty')->default(2); // 1 mudah, 2 sedang, 3 menantang
            $table->string('source', 16)->default('mentor'); // package | nyakola | mentor | ai | legacy
            $table->string('review_status', 16)->default('verified'); // verified | unreviewed | rejected
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('times_served')->default(0);
            $table->unsignedInteger('times_correct')->default(0);
            $table->timestamps();
            $table->unique(['module_id', 'external_id']);
            $table->index(['module_id', 'review_status', 'type']);
        });

        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->string('kind', 16); // drill | mastery
            $table->unsignedTinyInteger('topic_index')->nullable();
            $table->string('status', 16)->default('in_progress'); // in_progress | submitted
            $table->json('item_ids_json');
            $table->json('responses_json')->nullable();
            $table->json('result_json')->nullable();
            $table->unsignedTinyInteger('score')->nullable();
            $table->decimal('cbm_index', 5, 1)->nullable();
            $table->text('reflection')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'module_id', 'kind', 'status']);
        });

        Schema::create('learner_format_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 16);
            $table->unsignedInteger('served')->default(0);
            $table->unsignedInteger('correct')->default(0);
            $table->unsignedInteger('recovered')->default(0); // salah sebelumnya pada konsep sama, kini benar
            $table->unsignedBigInteger('total_time_ms')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'type']);
        });

        Schema::create('learning_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('actions')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_days');
        Schema::dropIfExists('learner_format_stats');
        Schema::dropIfExists('assessment_attempts');
        Schema::dropIfExists('question_items');

        Schema::table('user_module_progress', function (Blueprint $table) {
            $table->dropColumn([
                'package_state_json', 'topics_total', 'topics_done', 'missions_passed', 'module_passed',
                'mastery_exam_best', 'mastered_at', 'durable_at', 'last_activity_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['grade', 'focus_strand', 'weekly_target_days', 'onboarded_at']);
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->dropIndex(['grade', 'strand', 'status']);
            $table->dropColumn([
                'grade', 'strand', 'delivery', 'package_path', 'package_store_key',
                'topics_json', 'learning_goals_json', 'estimated_minutes',
            ]);
        });
    }
};
