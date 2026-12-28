<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal modul bab dibagi menjadi set Cek awal ('pre') dan Evaluasi ('post'). Kosong berarti dipakai di keduanya,
 * misalnya soal tambahan mentor. seed_key mengenali soal bawaan repo walau teksnya sudah diubah mentor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnostic_questions', function (Blueprint $table) {
            $table->string('phase', 4)->nullable()->after('module_id');
            $table->string('seed_key', 40)->nullable()->after('phase');
            $table->unique(['module_id', 'seed_key']);
        });
    }

    public function down(): void
    {
        Schema::table('diagnostic_questions', function (Blueprint $table) {
            // Indeks biasa menggantikan indeks unik yang di MySQL juga dipakai kunci asing module_id.
            $table->index('module_id');
            $table->dropUnique(['module_id', 'seed_key']);
            $table->dropColumn(['phase', 'seed_key']);
        });
    }
};
