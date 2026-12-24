<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penguasaan per topik untuk Latihan Asah yang adaptif. Topik soal Cek awal dan Evaluasi diisi oleh
 * CurriculumSeeder (TopicMap::backfill), bukan di sini: migrasi tidak boleh bergantung pada kode aplikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnostic_questions', function (Blueprint $table) {
            $table->unsignedTinyInteger('topic_index')->nullable()->after('order_index');
        });

        Schema::create('user_topic_masteries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('topic_index');
            $table->decimal('mastery_score', 5, 4)->default(0.5);
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('correct')->default(0);
            $table->unsignedInteger('misconception_count')->default(0); // salah + "Sangat yakin"
            $table->string('last_confidence', 8)->nullable(); // low | medium | high
            $table->timestamp('last_practiced_at')->nullable();
            $table->timestamp('next_review_at')->nullable();
            $table->json('applied_sources_json')->nullable(); // jawaban yang sudah dihitung, agar tidak dihitung dua kali
            $table->timestamps();
            $table->unique(['user_id', 'module_id', 'topic_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_topic_masteries');

        Schema::table('diagnostic_questions', function (Blueprint $table) {
            $table->dropColumn('topic_index');
        });
    }
};
