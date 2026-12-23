<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dunia NYAKOLA: tetes (poin usaha), runtut harian, lencana, profil & personalisasi,
 * pendamping (orang tua/kakak), Ruang Bersama (sesi video), sampul Balai Karsa, ilustrasi modul.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('daily_goal')->default(40)->after('weekly_target_days');
            $table->unsignedInteger('tetes_total')->default(0)->after('daily_goal');
            $table->unsignedInteger('streak_current')->default(0)->after('tetes_total');
            $table->unsignedInteger('streak_longest')->default(0)->after('streak_current');
            $table->string('streak_last_day', 10)->nullable()->after('streak_longest');
            $table->unsignedTinyInteger('streak_freezes')->default(0)->after('streak_last_day');
            $table->json('learner_profile_json')->nullable()->after('streak_freezes');
            $table->boolean('leaderboard_visible')->default(true)->after('learner_profile_json');
            $table->string('bio', 160)->nullable()->after('leaderboard_visible');
            $table->string('guardian_token', 64)->nullable()->unique()->after('bio');
        });

        Schema::table('learning_days', function (Blueprint $table) {
            $table->unsignedInteger('tetes')->default(0)->after('actions');
        });

        Schema::create('tetes_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('key', 160);          // kunci unik per aksi, mencegah poin ganda
            $table->unsignedSmallInteger('amount');
            $table->string('reason', 40);        // kategori: materi, lab, misi, soal, ujian, bantu, sesi ...
            $table->string('label', 190);        // kalimat yang ditampilkan ke siswa
            $table->string('day', 10);           // Y-m-d menurut zona waktu aplikasi
            $table->timestamp('created_at')->nullable();
            $table->unique(['user_id', 'key']);
            $table->index(['user_id', 'day']);
            $table->index(['day']);
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('badge', 40);
            $table->timestamp('awarded_at');
            $table->boolean('seen')->default(false);
            $table->unique(['user_id', 'badge']);
        });

        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->unsignedTinyInteger('topic_index')->nullable();
            $table->string('kind', 12);          // mentor | bareng
            $table->string('title', 140);
            $table->text('agenda')->nullable();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->unsignedSmallInteger('capacity')->default(12);
            $table->string('room_code', 40)->unique();
            $table->string('external_url')->nullable();
            $table->text('summary')->nullable();
            $table->string('status', 12)->default('scheduled'); // scheduled | cancelled
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('study_session_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_session_id')->constrained('study_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['study_session_id', 'user_id']);
        });

        Schema::table('forum_threads', function (Blueprint $table) {
            $table->string('cover_path')->nullable()->after('body');
            $table->foreignId('module_id')->nullable()->after('forum_category_id')->constrained('modules')->nullOnDelete();
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->string('illustration', 40)->nullable()->after('strand');
        });

        // Kotak Surat: kategori bebas (bukan enum) dan status sudah dibaca.
        Schema::table('email_logs', function (Blueprint $table) {
            $table->string('category', 40)->default('info')->change();
            $table->timestamp('read_at')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', fn (Blueprint $table) => $table->dropColumn('read_at'));
        Schema::table('modules', fn (Blueprint $table) => $table->dropColumn('illustration'));
        Schema::table('forum_threads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('module_id');
            $table->dropColumn('cover_path');
        });
        Schema::dropIfExists('study_session_participants');
        Schema::dropIfExists('study_sessions');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('tetes_events');
        Schema::table('learning_days', fn (Blueprint $table) => $table->dropColumn('tetes'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['guardian_token']);
            $table->dropColumn([
                'daily_goal', 'tetes_total', 'streak_current', 'streak_longest', 'streak_last_day',
                'streak_freezes', 'learner_profile_json', 'leaderboard_visible', 'bio', 'guardian_token',
            ]);
        });
    }
};
