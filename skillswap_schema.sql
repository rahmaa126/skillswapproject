-- =====================================================
-- SkillSwap Database Schema (MySQL 8.0.16+ / InnoDB)
-- Versi final: sudah dirapikan sesuai aturan terbaru
-- =====================================================
-- Aturan bisnis yang tercermin di schema ini:
--  * Battle: tier otomatis dari XP (kelipatan 50). Hanya user dengan
--    xp_tier >= 50 yang boleh battle, dan lawan harus tier + skill sama.
--  * Soal battle dibuat AI per battle (battle_rounds + ai_logs).
--  * Skor per soal = ketepatan + bonus kecepatan (battle_answers.points_earned).
--    Pemenang = skor total tertinggi. Skor sama persis = draw.
--  * XP battle dibagi proporsional dari xp_pool; skor sama = dibagi 2.
--  * Swap skill: request -> accepted (chat terbuka, untuk merundingkan jadwal)
--    -> sesi inti 1 & 2 via video call (swap_meetings) -> completed -> review.
--    Video call sah jika 10-30 menit. XP hanya untuk sesi inti 1 & 2 (sesuai durasi, minimal 20);
--    sesi tambahan / ulang (meeting_no >= 3) = 0 XP. XP satu pasangan maks 2 sesi per hari.
--    Tidak hadir (toleransi 5 menit): sesi 'missed', swap dibatalkan (no_show), user bebas cari partner lain.
--    Kedua user tidak hadir: sesi 'missed' tanpa no_show_user_id (tanpa pihak yang disalahkan);
--    swap boleh dijadwal ulang atau dibatalkan.
--  * Streak ala Duolingo: runtutan hilang jika 3 hari berturut-turut tanpa aktivitas swap.
--    Tanggal streak memakai tanggal lokal Asia/Jakarta (kolom DATE), bukan UTC.
--    Badge streak di 7 dan 30 hari (lihat seed badges di bagian 9).
--  * Semua waktu disimpan dalam UTC (set timezone aplikasi = UTC).
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- 1. REGISTRASI, LOGIN, PROFIL & PENGGUNA
--    (profil digabung ke users, tabel profiles dihapus)
-- =====================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name              VARCHAR(100)    NOT NULL,
    username          VARCHAR(60)     NULL,
    email             VARCHAR(150)    NOT NULL,
    password          VARCHAR(255)    NOT NULL,          -- hash (bcrypt/argon), dipakai Laravel
    avatar            VARCHAR(255)    NULL,
    bio               TEXT            NULL,
    location          VARCHAR(150)    NULL,
    phone             VARCHAR(20)     NULL,
    role              ENUM('user','admin') NOT NULL DEFAULT 'user',
    level             INT UNSIGNED    NOT NULL DEFAULT 1,
    xp                INT UNSIGNED    NOT NULL DEFAULT 0,
    -- tier battle otomatis: 0-49 => 0 (belum bisa battle), 50-99 => 50, 100-149 => 100, dst.
    xp_tier           INT UNSIGNED GENERATED ALWAYS AS ((xp DIV 50) * 50) STORED,
    rating            DECIMAL(3,2)    NOT NULL DEFAULT 0.00,  -- rata-rata rating dari reviews
    total_swaps       INT UNSIGNED    NOT NULL DEFAULT 0,
    streak_count      INT UNSIGNED    NOT NULL DEFAULT 0,   -- runtutan hari aktif saat ini
    longest_streak    INT UNSIGNED    NOT NULL DEFAULT 0,
    last_activity_date DATE           NULL,                 -- tanggal lokal (WIB) aktivitas swap terakhir
    is_active         TINYINT(1)      NOT NULL DEFAULT 1,
    is_online         TINYINT(1)      NOT NULL DEFAULT 0,
    email_verified_at DATETIME        NULL,
    last_login_at     DATETIME        NULL,
    last_seen_at      TIMESTAMP       NULL,
    remember_token    VARCHAR(100)    NULL,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_xp_tier (xp_tier),
    KEY idx_users_xp (xp DESC)   -- leaderboard
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS auth_sessions;
CREATE TABLE auth_sessions (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       BIGINT UNSIGNED NOT NULL,
    refresh_token VARCHAR(255)    NOT NULL,
    user_agent    VARCHAR(255)    NULL,
    ip_address    VARCHAR(45)     NULL,
    expires_at    DATETIME        NOT NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_auth_refresh_token (refresh_token),
    CONSTRAINT fk_auth_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS password_resets;
CREATE TABLE password_resets (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    token      VARCHAR(255)    NOT NULL,
    expires_at DATETIME        NOT NULL,
    used_at    DATETIME        NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS email_verification_codes;
CREATE TABLE email_verification_codes (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    email      VARCHAR(150)    NOT NULL,
    code       VARCHAR(10)     NOT NULL,
    expires_at DATETIME        NOT NULL,
    created_at TIMESTAMP       NULL,
    updated_at TIMESTAMP       NULL,
    PRIMARY KEY (id),
    KEY idx_email_verification_user (user_id),
    KEY idx_email_verification_email (email),
    KEY idx_email_verification_code (user_id, code),
    CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. KATEGORI & KEAHLIAN (SKILLS)
--    (min_score & user_skill_scores dihapus: syarat battle sekarang XP)
-- =====================================================
DROP TABLE IF EXISTS skill_categories;
CREATE TABLE skill_categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_skill_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS skills;
CREATE TABLE skills (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NULL,
    name        VARCHAR(100) NOT NULL,
    description TEXT         NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_skills_name (name),
    CONSTRAINT fk_skills_category FOREIGN KEY (category_id) REFERENCES skill_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- teach = skill yang bisa diajarkan, learn = skill yang ingin dipelajari
DROP TABLE IF EXISTS user_skills;
CREATE TABLE user_skills (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     BIGINT UNSIGNED NOT NULL,
    skill_id    INT UNSIGNED    NOT NULL,
    type        ENUM('teach','learn') NOT NULL,
    level       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    is_verified TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_skill_type (user_id, skill_id, type),
    KEY idx_user_skills_skill (skill_id, type),
    CONSTRAINT fk_user_skills_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_user_skills_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. BATTLE (1v1, soal dibuat AI, tier otomatis dari XP)
-- =====================================================
DROP TABLE IF EXISTS battles;
CREATE TABLE battles (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    skill_id        INT UNSIGNED    NULL,
    player1_id      BIGINT UNSIGNED NOT NULL,
    player2_id      BIGINT UNSIGNED NOT NULL,
    winner_id       BIGINT UNSIGNED NULL,               -- NULL jika draw / belum selesai
    tier            INT UNSIGNED    NOT NULL,           -- tier saat battle dibuat (50, 100, 150, ...)
    difficulty      ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    status          ENUM('pending','active','finished','cancelled') NOT NULL DEFAULT 'pending',
    player1_score   INT UNSIGNED    NOT NULL DEFAULT 0,
    player2_score   INT UNSIGNED    NOT NULL DEFAULT 0,
    result          ENUM('player1','player2','draw') NULL,
    xp_pool         INT UNSIGNED    NOT NULL DEFAULT 0, -- total XP dibagi; rumus: 100 + tier (dihitung backend)
    player1_xp_gain INT UNSIGNED    NULL,
    player2_xp_gain INT UNSIGNED    NULL,
    started_at      DATETIME        NULL,
    finished_at     DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NULL,
    PRIMARY KEY (id),
    KEY idx_battles_p1 (player1_id, status),
    KEY idx_battles_p2 (player2_id, status),
    KEY idx_battles_tier (tier, status),
    CONSTRAINT chk_battles_tier CHECK (tier >= 50 AND tier % 50 = 0),
    CONSTRAINT fk_battles_skill  FOREIGN KEY (skill_id)   REFERENCES skills(id) ON DELETE SET NULL,
    CONSTRAINT fk_battles_p1     FOREIGN KEY (player1_id) REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_battles_p2     FOREIGN KEY (player2_id) REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_battles_winner FOREIGN KEY (winner_id)  REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Antrean matchmaking: lawan = skill sama + tier sama
DROP TABLE IF EXISTS battle_queue;
CREATE TABLE battle_queue (
    user_id   BIGINT UNSIGNED NOT NULL,
    skill_id  INT UNSIGNED    NOT NULL,
    tier      INT UNSIGNED    NOT NULL,                 -- snapshot users.xp_tier saat masuk antrean
    joined_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    KEY idx_queue_match (skill_id, tier, joined_at),
    CONSTRAINT fk_queue_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_queue_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. AI ENGINE (generate soal battle & smart matching)
-- =====================================================
DROP TABLE IF EXISTS ai_logs;
CREATE TABLE ai_logs (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    feature           ENUM('matching','question_generation') NOT NULL,
    user_id           BIGINT UNSIGNED NULL,
    skill_id          INT UNSIGNED    NULL,
    battle_id         BIGINT UNSIGNED NULL,
    model             VARCHAR(100)    NOT NULL,
    prompt_tokens     INT UNSIGNED    NOT NULL DEFAULT 0,
    completion_tokens INT UNSIGNED    NOT NULL DEFAULT 0,
    status            ENUM('success','failed') NOT NULL DEFAULT 'success',
    error_message     TEXT            NULL,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_logs_feature_time (feature, created_at),
    KEY idx_ai_logs_user (user_id),
    KEY idx_ai_logs_battle (battle_id),
    CONSTRAINT fk_ai_logs_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE SET NULL,
    CONSTRAINT fk_ai_logs_skill  FOREIGN KEY (skill_id)  REFERENCES skills(id)  ON DELETE SET NULL,
    CONSTRAINT fk_ai_logs_battle FOREIGN KEY (battle_id) REFERENCES battles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS battle_questions;
CREATE TABLE battle_questions (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    skill_id          INT UNSIGNED    NOT NULL,
    question          TEXT            NOT NULL,
    options           JSON            NOT NULL,
    correct_option    SMALLINT        NOT NULL,
    points            INT             NOT NULL DEFAULT 10,
    difficulty        ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    explanation       TEXT            NULL,
    source            ENUM('manual','ai') NOT NULL DEFAULT 'ai',
    status            ENUM('draft','approved','rejected') NOT NULL DEFAULT 'approved',
    ai_model          VARCHAR(100)    NULL,
    generation_log_id BIGINT UNSIGNED NULL,
    reviewed_by       BIGINT UNSIGNED NULL,
    reviewed_at       DATETIME        NULL,
    question_hash     CHAR(64) GENERATED ALWAYS AS (SHA2(question, 256)) STORED,
    created_by        BIGINT UNSIGNED NULL,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_question_per_skill (skill_id, question_hash),
    KEY idx_questions_pick (skill_id, status, difficulty),
    CONSTRAINT chk_correct_option CHECK (correct_option >= 0),
    CONSTRAINT chk_options_array  CHECK (JSON_TYPE(options) = 'ARRAY' AND JSON_LENGTH(options) >= 2),
    CONSTRAINT fk_questions_skill      FOREIGN KEY (skill_id)          REFERENCES skills(id)  ON DELETE CASCADE,
    CONSTRAINT fk_questions_created_by FOREIGN KEY (created_by)        REFERENCES users(id)   ON DELETE SET NULL,
    CONSTRAINT fk_questions_reviewed   FOREIGN KEY (reviewed_by)       REFERENCES users(id)   ON DELETE SET NULL,
    CONSTRAINT fk_questions_ai_log     FOREIGN KEY (generation_log_id) REFERENCES ai_logs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Soal yang dipakai di satu battle (kedua pemain mendapat soal & urutan yang sama)
DROP TABLE IF EXISTS battle_rounds;
CREATE TABLE battle_rounds (
    battle_id          BIGINT UNSIGNED NOT NULL,
    round_no           TINYINT UNSIGNED NOT NULL,
    question_id        BIGINT UNSIGNED NOT NULL,
    time_limit_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 6,
    started_at         DATETIME(3)     NULL,            -- diisi SERVER saat soal ditampilkan
    PRIMARY KEY (battle_id, round_no),
    UNIQUE KEY uq_round_question (battle_id, question_id),
    CONSTRAINT fk_rounds_battle   FOREIGN KEY (battle_id)   REFERENCES battles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rounds_question FOREIGN KEY (question_id) REFERENCES battle_questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jawaban pemain. Contoh rumus points_earned (dihitung di backend):
--   salah / habis waktu = 0
--   benar = 100 + 100 * (sisa_waktu / batas_waktu)   -> 100..200
DROP TABLE IF EXISTS battle_answers;
CREATE TABLE battle_answers (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    battle_id     BIGINT UNSIGNED NOT NULL,
    question_id   BIGINT UNSIGNED NOT NULL,
    user_id       BIGINT UNSIGNED NOT NULL,
    chosen_option SMALLINT        NULL,
    is_correct    TINYINT(1)      NULL,
    points_earned INT             NOT NULL DEFAULT 0,
    answered_at   DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    time_taken_ms INT UNSIGNED    NULL,                 -- answered_at - battle_rounds.started_at
    PRIMARY KEY (id),
    UNIQUE KEY uq_battle_question_user (battle_id, question_id, user_id),
    KEY idx_answers_question (question_id),
    KEY idx_answers_user (user_id),
    CONSTRAINT fk_answers_battle   FOREIGN KEY (battle_id)   REFERENCES battles(id)          ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES battle_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_user     FOREIGN KEY (user_id)     REFERENCES users(id)            ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS skill_embeddings;
CREATE TABLE skill_embeddings (
    skill_id     INT UNSIGNED NOT NULL,
    model        VARCHAR(100) NOT NULL,
    embedding    JSON         NOT NULL,
    content_hash CHAR(64)     NOT NULL,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (skill_id, model),
    CONSTRAINT fk_skill_embeddings_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saran partner swap (rule-based atau AI semantic)
DROP TABLE IF EXISTS matches;
CREATE TABLE matches (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_a_id       BIGINT UNSIGNED NOT NULL,
    user_b_id       BIGINT UNSIGNED NOT NULL,
    skill_a_id      INT UNSIGNED    NOT NULL,           -- skill yang diajarkan A
    skill_b_id      INT UNSIGNED    NOT NULL,           -- skill yang diajarkan B
    match_score     DECIMAL(5,2)    NOT NULL DEFAULT 0.00,
    status          ENUM('suggested','accepted','rejected','expired') NOT NULL DEFAULT 'suggested',
    match_source    ENUM('rule_based','ai_semantic') NOT NULL DEFAULT 'rule_based',
    score_breakdown JSON            NULL,
    ai_reason       TEXT            NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_match_pair (user_a_id, user_b_id, skill_a_id, skill_b_id),
    KEY idx_matches_users (user_a_id, user_b_id),
    KEY idx_matches_b (user_b_id),
    CONSTRAINT fk_matches_user_a  FOREIGN KEY (user_a_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_matches_user_b  FOREIGN KEY (user_b_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_matches_skill_a FOREIGN KEY (skill_a_id) REFERENCES skills(id),
    CONSTRAINT fk_matches_skill_b FOREIGN KEY (skill_b_id) REFERENCES skills(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. CHAT (terbuka sejak request swap diterima)
-- =====================================================
-- Aturan: simpan pasangan dengan user_one_id < user_two_id (dicek di backend)
DROP TABLE IF EXISTS conversations;
CREATE TABLE conversations (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_one_id     BIGINT UNSIGNED NOT NULL,
    user_two_id     BIGINT UNSIGNED NOT NULL,
    last_message_at TIMESTAMP       NULL,
    created_at      TIMESTAMP       NULL,
    updated_at      TIMESTAMP       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY unique_conversation_users (user_one_id, user_two_id),
    KEY idx_conversations_last_message (last_message_at),
    CONSTRAINT fk_conversations_user_one FOREIGN KEY (user_one_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_user_two FOREIGN KEY (user_two_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS messages;
CREATE TABLE messages (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_id       BIGINT UNSIGNED NOT NULL,
    body            TEXT            NOT NULL,
    type            VARCHAR(30)     NOT NULL DEFAULT 'text',
    read_at         DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NULL,
    PRIMARY KEY (id),
    KEY idx_messages_conv_time (conversation_id, created_at),
    KEY idx_messages_sender (sender_id),
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender       FOREIGN KEY (sender_id)       REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WebRTC Video Call Sessions & Signaling (Aktif dipakai Web & Mobile)
DROP TABLE IF EXISTS call_sessions;
CREATE TABLE call_sessions (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id  BIGINT UNSIGNED NOT NULL,
    caller_id        BIGINT UNSIGNED NOT NULL,
    receiver_id      BIGINT UNSIGNED NOT NULL,
    room_id          VARCHAR(100)    NOT NULL,
    status           ENUM('calling','accepted','rejected','ended','missed') NOT NULL DEFAULT 'calling',
    started_at       DATETIME        NULL,
    ended_at         DATETIME        NULL,
    duration_seconds INT UNSIGNED    NULL,
    offer_sdp        LONGTEXT        NULL,
    answer_sdp       LONGTEXT        NULL,
    candidates       JSON            NULL,
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_call_sessions_receiver_status (receiver_id, status),
    KEY idx_call_sessions_conv_status (conversation_id, status),
    CONSTRAINT fk_call_sessions_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_call_sessions_caller       FOREIGN KEY (caller_id)       REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_call_sessions_receiver     FOREIGN KEY (receiver_id)     REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. PERTUKARAN SKILL (tabel exchanges dihapus; cukup swap_sessions)
-- =====================================================
-- Satu swap = request dari requester ke partner.
-- Chat boleh dipakai jika status IN ('accepted','ongoing','completed').
DROP TABLE IF EXISTS swap_sessions;
CREATE TABLE swap_sessions (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    match_id           BIGINT UNSIGNED NULL,
    conversation_id    BIGINT UNSIGNED NULL,
    requester_id       BIGINT UNSIGNED NOT NULL,
    partner_id         BIGINT UNSIGNED NOT NULL,
    requester_skill_id INT UNSIGNED    NOT NULL,         -- skill yang diajarkan requester
    partner_skill_id   INT UNSIGNED    NOT NULL,         -- skill yang diajarkan partner
    status             ENUM('pending','accepted','rejected','ongoing','completed','cancelled','expired') NOT NULL DEFAULT 'pending',
    message            TEXT            NULL,             -- pesan saat mengirim request
    accepted_at        DATETIME        NULL,
    expires_at         DATETIME        NULL,             -- request pending kedaluwarsa otomatis
    cancelled_by       BIGINT UNSIGNED NULL,
    cancel_reason      ENUM('user_cancelled','no_show') NULL,
    -- kunci unik: hanya 1 swap aktif (pending/accepted/ongoing) per pasangan user.
    -- pair_low_id/pair_high_id diisi otomatis oleh trigger di bawah tabel ini.
    pair_low_id        BIGINT UNSIGNED NOT NULL,
    pair_high_id       BIGINT UNSIGNED NOT NULL,
    active_flag        TINYINT GENERATED ALWAYS AS (
        IF(status IN ('pending','accepted','ongoing'), 1, NULL)
    ) STORED,
    completed_at       DATETIME        NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_one_active_swap (pair_low_id, pair_high_id, active_flag),
    KEY idx_swap_requester (requester_id, status),
    KEY idx_swap_partner (partner_id, status),
    CONSTRAINT fk_swap_match           FOREIGN KEY (match_id)           REFERENCES matches(id)       ON DELETE SET NULL,
    CONSTRAINT fk_swap_conversation    FOREIGN KEY (conversation_id)    REFERENCES conversations(id) ON DELETE SET NULL,
    CONSTRAINT fk_swap_requester       FOREIGN KEY (requester_id)       REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_swap_partner         FOREIGN KEY (partner_id)         REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_swap_requester_skill FOREIGN KEY (requester_skill_id) REFERENCES skills(id),
    CONSTRAINT fk_swap_partner_skill   FOREIGN KEY (partner_skill_id)   REFERENCES skills(id),
    CONSTRAINT fk_swap_cancelled_by    FOREIGN KEY (cancelled_by)       REFERENCES users(id)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TRIGGER IF EXISTS trg_swap_sessions_pair;
CREATE TRIGGER trg_swap_sessions_pair BEFORE INSERT ON swap_sessions
FOR EACH ROW SET NEW.pair_low_id  = LEAST(NEW.requester_id, NEW.partner_id),
                 NEW.pair_high_id = GREATEST(NEW.requester_id, NEW.partner_id);

-- Sesi inti 1 (A mengajar B) & 2 (peran ditukar); meeting_no >= 3 = sesi tambahan.
-- Jadwal + reminder. Sesi 'completed' hanya sah jika durasi valid 10-30 menit (600-1800 detik).
-- Durasi valid = lama KEDUANYA terhubung (video_call_participants), maks 30 menit.
-- Satu sesi boleh punya beberapa percobaan call (video_calls) jika sebelumnya belum selesai.
-- XP: hanya sesi inti (meeting_no 1-2), minimal 20 jika diberikan; 0 jika batas 2 sesi/hari/pasangan
-- tercapai. Sesi tambahan (meeting_no >= 3) selalu 0 XP.
DROP TABLE IF EXISTS swap_meetings;
CREATE TABLE swap_meetings (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    swap_id          BIGINT UNSIGNED NOT NULL,
    meeting_no       TINYINT UNSIGNED NOT NULL,          -- 1 atau 2
    teacher_id       BIGINT UNSIGNED NOT NULL,
    learner_id       BIGINT UNSIGNED NOT NULL,
    skill_id         INT UNSIGNED    NOT NULL,
    status           ENUM('scheduled','ongoing','completed','missed','cancelled') NOT NULL DEFAULT 'scheduled',
    scheduled_at     DATETIME        NULL,
    proposed_by      BIGINT UNSIGNED NULL,               -- siapa yang mengusulkan jadwal
    confirmed_at     DATETIME        NULL,               -- saat pihak lain menyetujui jadwal
    reminder_sent_at DATETIME        NULL,
    started_at       DATETIME        NULL,
    completed_at     DATETIME        NULL,
    no_show_user_id  BIGINT UNSIGNED NULL,               -- siapa yang tidak hadir (status 'missed')
    valid_duration_seconds INT UNSIGNED NULL,            -- overlap kedua user, dibatasi maks 1800
    xp_awarded       INT UNSIGNED    NULL,               -- XP per user (sama untuk keduanya)
    PRIMARY KEY (id),
    UNIQUE KEY uq_swap_meeting (swap_id, meeting_no),
    KEY idx_meetings_schedule (scheduled_at, reminder_sent_at),
    KEY idx_meetings_completed (status, completed_at),
    CONSTRAINT chk_meeting_no CHECK (meeting_no >= 1),
    CONSTRAINT chk_meeting_valid CHECK (status <> 'completed' OR (
        COALESCE(valid_duration_seconds, 0) BETWEEN 600 AND 1800
        AND (COALESCE(xp_awarded, 0) = 0 OR (meeting_no <= 2 AND xp_awarded >= 20))
    )),
    CONSTRAINT fk_meetings_swap    FOREIGN KEY (swap_id)    REFERENCES swap_sessions(id) ON DELETE CASCADE,
    CONSTRAINT fk_meetings_teacher FOREIGN KEY (teacher_id) REFERENCES users(id),
    CONSTRAINT fk_meetings_learner FOREIGN KEY (learner_id) REFERENCES users(id),
    CONSTRAINT fk_meetings_skill   FOREIGN KEY (skill_id)   REFERENCES skills(id),
    CONSTRAINT fk_meetings_proposer FOREIGN KEY (proposed_by)     REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_meetings_no_show  FOREIGN KEY (no_show_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS video_calls;
CREATE TABLE video_calls (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    meeting_id       BIGINT UNSIGNED NOT NULL,
    room_id          VARCHAR(100)    NOT NULL,
    started_at       DATETIME        NULL,
    ended_at         DATETIME        NULL,
    duration_seconds INT UNSIGNED    NULL,               -- call otomatis berakhir di 30 menit (1800 detik)
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_video_calls_room (room_id),
    KEY idx_video_calls_meeting (meeting_id),
    CONSTRAINT fk_video_calls_meeting FOREIGN KEY (meeting_id) REFERENCES swap_meetings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bukti kehadiran: swap hanya boleh 'completed' jika kedua user pernah join
-- dan durasi call memenuhi minimum (aturan dicek di backend).
DROP TABLE IF EXISTS video_call_participants;
CREATE TABLE video_call_participants (
    id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    call_id   BIGINT UNSIGNED NOT NULL,
    user_id   BIGINT UNSIGNED NOT NULL,
    joined_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    left_at   DATETIME        NULL,
    PRIMARY KEY (id),
    KEY idx_vcp_call_user (call_id, user_id),
    CONSTRAINT fk_vcp_call FOREIGN KEY (call_id) REFERENCES video_calls(id) ON DELETE CASCADE,
    CONSTRAINT fk_vcp_user FOREIGN KEY (user_id) REFERENCES users(id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. RATING, REVIEW, XP & BADGES
-- =====================================================
-- Satu review per reviewer per swap (reviewer <> reviewee dicek di backend)
DROP TABLE IF EXISTS reviews;
CREATE TABLE reviews (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    session_id  BIGINT UNSIGNED  NOT NULL,
    reviewer_id BIGINT UNSIGNED  NOT NULL,
    reviewee_id BIGINT UNSIGNED  NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     TEXT             NULL,
    is_hidden   TINYINT(1)       NOT NULL DEFAULT 0,
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_once (session_id, reviewer_id),
    KEY idx_reviews_reviewee (reviewee_id),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_session  FOREIGN KEY (session_id)  REFERENCES swap_sessions(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_reviews_reviewee FOREIGN KEY (reviewee_id) REFERENCES users(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Riwayat XP (audit & leaderboard). users.xp di-update dalam transaksi yang sama.
DROP TABLE IF EXISTS xp_transactions;
CREATE TABLE xp_transactions (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    amount     INT             NOT NULL,
    reason     ENUM('meeting_completed','review','battle_win','battle_lose','battle_draw','badge','admin_adjust') NOT NULL,
    ref_type   VARCHAR(30)     NULL,                    -- 'battle', 'meeting', ...
    ref_id     BIGINT UNSIGNED NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_xp_user_time (user_id, created_at),
    KEY idx_xp_ref (ref_type, ref_id),
    UNIQUE KEY uq_xp_once (user_id, reason, ref_type, ref_id),
    CONSTRAINT fk_xp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hari-hari aktif swap (untuk streak & kalender aktivitas). activity_date = tanggal lokal WIB.
-- Aktivitas yang dihitung: sesi video call sah (>= 10 menit), termasuk sesi tambahan.
-- Aturan streak: selisih hari aktivitas <= 3 -> lanjut (+1); >= 4 (3 hari penuh kosong) -> reset ke 1.
DROP TABLE IF EXISTS user_activity_days;
CREATE TABLE user_activity_days (
    user_id       BIGINT UNSIGNED NOT NULL,
    activity_date DATE            NOT NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, activity_date),
    CONSTRAINT fk_activity_days_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS badges;
CREATE TABLE badges (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(100)    NOT NULL,
    description  TEXT            NULL,
    icon         VARCHAR(50)     NOT NULL DEFAULT 'bi-award',
    criteria_key VARCHAR(50)     NOT NULL,
    created_at   TIMESTAMP       NULL,
    updated_at   TIMESTAMP       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_badges_criteria (criteria_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS user_badges;
CREATE TABLE user_badges (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    badge_id   BIGINT UNSIGNED NOT NULL,
    earned_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP       NULL,
    updated_at TIMESTAMP       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_badge (user_id, badge_id),
    CONSTRAINT fk_user_badges_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_user_badges_badge FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. NOTIFIKASI & LAPORAN
-- =====================================================
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED NOT NULL,
    title      VARCHAR(150)    NOT NULL,
    body       TEXT            NULL,
    is_read    TINYINT(1)      NOT NULL DEFAULT 0,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS reports;
CREATE TABLE reports (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_id BIGINT UNSIGNED NOT NULL,
    reported_id BIGINT UNSIGNED NOT NULL,
    session_id  BIGINT UNSIGNED NULL,
    reason      TEXT            NOT NULL,
    status      ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    handled_by  BIGINT UNSIGNED NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reports_status (status),
    KEY idx_reports_reporter (reporter_id),
    KEY idx_reports_reported (reported_id),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_reports_reported FOREIGN KEY (reported_id) REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_reports_session  FOREIGN KEY (session_id)  REFERENCES swap_sessions(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_handler  FOREIGN KEY (handled_by)  REFERENCES users(id)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. DATA AWAL (SEED)
-- =====================================================
-- Badge streak. Diberikan backend saat streak_count mencapai 7 / 30 hari.
INSERT INTO badges (name, description, icon, criteria_key, created_at, updated_at) VALUES
    ('Streak 7 Hari',  'Aktif swap skill 7 hari berturut-turut',  'bi-fire',     'streak_7',  NOW(), NOW()),
    ('Streak 30 Hari', 'Aktif swap skill 30 hari berturut-turut', 'bi-lightning','streak_30', NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon);

SET FOREIGN_KEY_CHECKS = 1;
