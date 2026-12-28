<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lamaran mentor dari halaman /gabung-mentor dan mentor yang ditambahkan langsung oleh admin.
 * Pelamar belum punya akun: user_id baru terisi saat lamarannya disetujui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mentor_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 190)->index();
            $table->string('institution', 120);
            $table->json('strands_json');
            $table->text('experience')->nullable();
            $table->string('portfolio_url', 500)->nullable();
            $table->text('reason')->nullable();
            $table->string('source', 16)->default('form'); // form | admin
            $table->string('status', 16)->default('pending')->index(); // pending | approved | rejected
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Tautan "atur kata sandi" untuk akun mentor baru. Terpisah dari tautan lupa sandi karena masa berlakunya lebih panjang.
        Schema::create('mentor_invite_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_invite_tokens');
        Schema::dropIfExists('mentor_applications');
    }
};
