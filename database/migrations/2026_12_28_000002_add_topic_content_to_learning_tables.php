<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isi topik dari paket (rumus, istilah, langkah studio) disimpan per bab, supaya semua modul
 * dirender oleh halaman yang sama. Modul resmi tim NYAKOLA ditandai sebagai modul unggulan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->json('content_json')->nullable()->after('key_takeaway');
        });
        Schema::table('modules', function (Blueprint $table) {
            $table->boolean('is_flagship')->default(false)->after('delivery');
        });
    }

    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn('content_json');
        });
        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn('is_flagship');
        });
    }
};
