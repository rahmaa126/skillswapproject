<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. user_skills: add is_active & updated_at for single source of truth
        if (Schema::hasTable('user_skills')) {
            Schema::table('user_skills', function (Blueprint $table): void {
                if (! Schema::hasColumn('user_skills', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('level');
                }
                if (! Schema::hasColumn('user_skills', 'updated_at')) {
                    $table->dateTime('updated_at')->nullable()->after('created_at');
                }
            });
        }

        // 2. battle_queues: Smart Matchmaking Queue (with skill_level, platform, status, expires_at)
        if (! Schema::hasTable('battle_queues')) {
            Schema::create('battle_queues', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('skill_id');
                $table->enum('skill_level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
                $table->unsignedInteger('xp_tier')->default(50);
                $table->enum('platform', ['web', 'mobile'])->default('web');
                $table->enum('status', ['waiting', 'matched', 'cancelled', 'expired'])->default('waiting');
                $table->unsignedBigInteger('matched_battle_id')->nullable();
                $table->dateTime('joined_at', 3)->useCurrent();
                $table->dateTime('expires_at', 3);

                $table->index(['skill_id', 'skill_level', 'status', 'joined_at'], 'idx_bq_match');
                $table->index(['user_id', 'status'], 'idx_bq_user_status');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('skill_id')->references('id')->on('skills')->onDelete('cascade');
            });
        }

        // 3. battle_challenges: Direct Challenge invitations + expiration
        if (! Schema::hasTable('battle_challenges')) {
            Schema::create('battle_challenges', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('challenger_id');
                $table->unsignedBigInteger('opponent_id');
                $table->unsignedInteger('skill_id');
                $table->enum('skill_level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
                $table->enum('platform', ['web', 'mobile'])->default('web');
                $table->enum('status', ['pending', 'accepted', 'declined', 'expired'])->default('pending');
                $table->unsignedBigInteger('battle_id')->nullable();
                $table->dateTime('expires_at');
                $table->dateTime('responded_at')->nullable();
                $table->dateTime('created_at')->useCurrent();

                $table->index(['opponent_id', 'status', 'expires_at'], 'idx_bc_opp_status');
                $table->index(['challenger_id', 'status'], 'idx_bc_challenger');
                $table->foreign('challenger_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('opponent_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('skill_id')->references('id')->on('skills')->onDelete('cascade');
            });
        }

        // 4. battles: support AI bot nullable player2_id, draw, accuracy + ms tracking, & unified statuses
        if (Schema::hasTable('battles')) {
            DB::statement('ALTER TABLE `battles` DROP FOREIGN KEY `fk_battles_p2`');
            DB::statement('ALTER TABLE `battles` MODIFY COLUMN `player2_id` BIGINT UNSIGNED NULL');
            DB::statement("ALTER TABLE `battles` MODIFY COLUMN `status` ENUM('pending','waiting','active','ongoing','finished','completed','cancelled','abandoned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting'");
            DB::statement('ALTER TABLE `battles` ADD CONSTRAINT `fk_battles_p2` FOREIGN KEY (`player2_id`) REFERENCES `users` (`id`) ON DELETE SET NULL');

            Schema::table('battles', function (Blueprint $table): void {
                if (! Schema::hasColumn('battles', 'skill_level')) {
                    $table->enum('skill_level', ['beginner', 'intermediate', 'advanced'])->default('beginner')->after('skill_id');
                }
                if (! Schema::hasColumn('battles', 'source')) {
                    $table->enum('source', ['matchmaking', 'direct_challenge', 'bot_fallback', 'chat_copilot'])->default('matchmaking')->after('skill_level');
                }
                if (! Schema::hasColumn('battles', 'is_bot_match')) {
                    $table->boolean('is_bot_match')->default(false)->after('player2_id');
                }
                if (! Schema::hasColumn('battles', 'is_draw')) {
                    $table->boolean('is_draw')->default(false)->after('winner_id');
                }
                if (! Schema::hasColumn('battles', 'current_round_no')) {
                    $table->unsignedTinyInteger('current_round_no')->default(1)->after('status');
                }
                if (! Schema::hasColumn('battles', 'total_rounds')) {
                    $table->unsignedTinyInteger('total_rounds')->default(3)->after('current_round_no');
                }
                if (! Schema::hasColumn('battles', 'player1_correct')) {
                    $table->unsignedTinyInteger('player1_correct')->default(0)->after('player2_score');
                }
                if (! Schema::hasColumn('battles', 'player2_correct')) {
                    $table->unsignedTinyInteger('player2_correct')->default(0)->after('player1_correct');
                }
                if (! Schema::hasColumn('battles', 'player1_total_time_ms')) {
                    $table->unsignedInteger('player1_total_time_ms')->default(0)->after('player2_correct');
                }
                if (! Schema::hasColumn('battles', 'player2_total_time_ms')) {
                    $table->unsignedInteger('player2_total_time_ms')->default(0)->after('player1_total_time_ms');
                }
            });
        }

        // 5. battle_questions: add skill_level
        if (Schema::hasTable('battle_questions') && ! Schema::hasColumn('battle_questions', 'skill_level')) {
            Schema::table('battle_questions', function (Blueprint $table): void {
                $table->enum('skill_level', ['beginner', 'intermediate', 'advanced'])->default('beginner')->after('skill_id');
            });
        }

        // 6. battle_rounds: default 60s + question_started_at(3) for mobile/web reconnect sync
        if (Schema::hasTable('battle_rounds')) {
            DB::statement('ALTER TABLE `battle_rounds` MODIFY COLUMN `time_limit_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 60');
            Schema::table('battle_rounds', function (Blueprint $table): void {
                if (! Schema::hasColumn('battle_rounds', 'question_started_at')) {
                    $table->dateTime('question_started_at', 3)->nullable()->after('started_at');
                }
                if (! Schema::hasColumn('battle_rounds', 'question_ended_at')) {
                    $table->dateTime('question_ended_at', 3)->nullable()->after('question_started_at');
                }
            });
        }

        // 7. battle_answers: millisecond precision 0..60000 ms & timeout flag
        if (Schema::hasTable('battle_answers')) {
            Schema::table('battle_answers', function (Blueprint $table): void {
                if (! Schema::hasColumn('battle_answers', 'round_no')) {
                    $table->unsignedTinyInteger('round_no')->default(1)->after('battle_id');
                }
                if (! Schema::hasColumn('battle_answers', 'is_timeout')) {
                    $table->boolean('is_timeout')->default(false)->after('is_correct');
                }
                if (! Schema::hasColumn('battle_answers', 'response_time_ms')) {
                    $table->unsignedInteger('response_time_ms')->default(60000)->after('time_taken_ms');
                }
            });
        }

        // 8. notifications: metadata for Web Bell & Mobile Push deep links
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table): void {
                if (! Schema::hasColumn('notifications', 'type')) {
                    $table->string('type', 50)->default('general')->after('user_id');
                }
                if (! Schema::hasColumn('notifications', 'reference_type')) {
                    $table->string('reference_type', 50)->nullable()->after('body');
                }
                if (! Schema::hasColumn('notifications', 'reference_id')) {
                    $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
                }
                if (! Schema::hasColumn('notifications', 'action_url')) {
                    $table->string('action_url', 255)->nullable()->after('reference_id');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('battle_challenges');
        Schema::dropIfExists('battle_queues');
    }
};
