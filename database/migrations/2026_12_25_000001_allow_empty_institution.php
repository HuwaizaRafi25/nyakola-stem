<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siswa tidak wajib mengisi sekolah saat mendaftar (hanya mentor). Kolom sebelumnya NOT NULL
 * dengan bawaan "Polman Bandung", sehingga pendaftaran siswa gagal di MySQL dengan error 500.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('institution')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->whereNull('institution')->update(['institution' => '']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('institution')->nullable(false)->default('')->change();
        });
    }
};
