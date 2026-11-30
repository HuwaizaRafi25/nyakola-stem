<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('code', 24);
            $table->string('title');
            $table->string('subtitle');
            $table->string('category', 80)->default('Energi Terbarukan');
            $table->unsignedTinyInteger('order_index')->default(1);
            $table->enum('status', ['draft', 'pending_review', 'published', 'coming_soon'])->default('published');
            $table->enum('engine_type', ['solar_pv_3d', 'battery_ess_3d', 'interactive_diagram', 'coming_soon'])->default('interactive_diagram');
            $table->text('mystery_hook')->nullable();
            $table->text('summary');
            $table->unsignedInteger('roadmap_votes')->default(0);
            $table->string('video_url')->nullable();
            $table->string('video_mentor_name')->default('Anida — Fasilitator Nyakola');
            $table->json('video_choreography_json')->nullable();
            $table->json('simulation_config_json')->nullable();
            $table->json('ai_discussion_summary_json')->nullable();
            $table->unsignedInteger('last_summarized_count')->default(0);
            $table->timestamps();
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('order_index')->default(1);
            $table->string('badge_label', 120);
            $table->string('title');
            $table->unsignedTinyInteger('reading_minutes')->default(4);
            $table->longText('body_narrative');
            $table->text('local_analogy')->nullable();
            $table->json('process_steps_json')->nullable();
            $table->json('worked_example_json')->nullable();
            $table->text('key_takeaway')->nullable();
            $table->timestamps();
        });

        Schema::create('diagnostic_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('order_index')->default(1);
            $table->text('question_text');
            $table->json('options_json');
            $table->string('correct_option', 5);
            $table->text('scientific_explanation');
            $table->timestamps();
        });

        Schema::create('user_module_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('last_chapter_order')->default(1);
            $table->unsignedTinyInteger('pre_score')->nullable();
            $table->unsignedTinyInteger('post_score')->nullable();
            $table->decimal('cbm_mastery_index', 5, 2)->default(0);
            $table->enum('mastery_level', ['belum_mulai', 'perlu_fondasi', 'paham_rentan', 'nyakola_tuntas'])->default('belum_mulai');
            $table->boolean('mission_completed')->default(false);
            $table->json('last_simulation_state_json')->nullable();
            $table->json('detected_misconceptions_json')->nullable();
            $table->unsignedInteger('time_spent_seconds')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'module_id']);
        });

        Schema::create('user_question_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->foreignId('diagnostic_question_id')->constrained('diagnostic_questions')->cascadeOnDelete();
            $table->enum('phase', ['pre', 'post'])->default('pre');
            $table->string('selected_option', 5);
            $table->boolean('is_correct')->default(false);
            $table->enum('confidence_level', ['low', 'medium', 'high'])->default('medium');
            $table->enum('cbm_quadrant', ['mastery', 'lucky_guess', 'knowledge_gap', 'critical_misconception']);
            $table->string('misconception_tag')->nullable();
            $table->string('misconception_title')->nullable();
            $table->timestamps();
        });

        Schema::create('discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('discussions')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_mentor_verified')->default(false);
            $table->unsignedInteger('upvotes')->default(0);
            $table->timestamps();
        });

        Schema::create('forum_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('accent_hex', 16)->default('#398B60');
            $table->unsignedTinyInteger('order_index')->default(1);
            $table->timestamps();
        });

        Schema::create('forum_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_category_id')->constrained('forum_categories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_solved')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('upvotes')->default(0);
            $table->text('ai_summary_text')->nullable();
            $table->timestamps();
        });

        Schema::create('forum_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_best_answer')->default(false);
            $table->boolean('is_mentor_verified')->default(false);
            $table->unsignedInteger('upvotes')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant']);
            $table->text('message');
            $table->json('simulation_snapshot_json')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 30);
            $table->string('action', 80);
            $table->string('target_type', 80)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email');
            $table->string('recipient_name');
            $table->enum('category', ['spaced_repetition_report', 'mentor_reply', 'module_approval', 'welcome'])->default('spaced_repetition_report');
            $table->string('subject');
            $table->longText('body_html');
            $table->enum('delivery_status', ['sent', 'logged_local'])->default('logged_local');
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('ai_chat_logs');
        Schema::dropIfExists('forum_replies');
        Schema::dropIfExists('forum_threads');
        Schema::dropIfExists('forum_categories');
        Schema::dropIfExists('discussions');
        Schema::dropIfExists('user_question_attempts');
        Schema::dropIfExists('user_module_progress');
        Schema::dropIfExists('diagnostic_questions');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('modules');
    }
};
