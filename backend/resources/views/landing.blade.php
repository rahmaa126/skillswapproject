<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillSwap - Platform Pertukaran Keahlian & 1v1 Battle Arena</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark.png') }}">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.4);
            --secondary: #ec4899;
            --bg-dark: #090d16;
            --bg-card: rgba(22, 29, 47, 0.7);
            --border-card: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-gold: #fbbf24;
            --accent-cyan: #06b6d4;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-main);
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Glassmorphism Classes */
        .glass {
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-card);
            border-radius: 1rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Navbar */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            padding: 1.25rem 0;
            transition: all 0.3s ease;
            background: rgba(9, 13, 22, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: #fff;
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .logo-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px var(--primary-glow);
        }
        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
        }
        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.2s;
        }
        .nav-links a:hover { color: #fff; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.75rem;
            border-radius: 9999px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.25s ease;
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            box-shadow: 0 8px 20px var(--primary-glow);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(99, 102, 241, 0.6);
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }

        /* Hero Section */
        .hero {
            padding: 10rem 0 5rem;
            position: relative;
            text-align: center;
        }
        .hero-glow {
            position: absolute;
            top: 20%;
            left: 50%;
            transform: translateX(-50%);
            width: 600px;
            height: 400px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, rgba(236, 72, 153, 0.15) 50%, transparent 70%);
            filter: blur(80px);
            z-index: -1;
            pointer-events: none;
        }
        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1.2rem;
            border-radius: 9999px;
            background: rgba(99, 102, 241, 0.15);
            border: 1px solid rgba(99, 102, 241, 0.3);
            color: #a5b4fc;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        .hero-title {
            font-size: 3.5rem;
            font-weight: 900;
            line-height: 1.15;
            letter-spacing: -1.5px;
            margin-bottom: 1.5rem;
        }
        .gradient-text {
            background: linear-gradient(135deg, #a5b4fc 0%, #818cf8 40%, #ec4899 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-desc {
            max-width: 680px;
            margin: 0 auto 2.5rem;
            color: var(--text-muted);
            font-size: 1.15rem;
        }
        .hero-actions {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 4rem;
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            padding: 2rem;
            margin-bottom: 6rem;
        }
        .stat-item { text-align: center; }
        .stat-value {
            font-size: 2.2rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.25rem;
        }
        .stat-label {
            color: var(--text-muted);
            font-size: 0.88rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Section Headers */
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        .section-title {
            font-size: 2.4rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
        }
        .section-subtitle {
            color: var(--text-muted);
            font-size: 1.05rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* How It Works Grid */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 6rem;
        }
        .step-card {
            padding: 2rem 1.5rem;
            text-align: left;
            position: relative;
            transition: transform 0.3s ease;
        }
        .step-card:hover { transform: translateY(-5px); }
        .step-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: rgba(99, 102, 241, 0.25);
            margin-bottom: 1rem;
        }
        .step-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .step-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Battle Showcase Section */
        .battle-showcase {
            margin-bottom: 6rem;
            padding: 3.5rem;
            border-radius: 1.5rem;
            background: linear-gradient(135deg, rgba(22, 29, 47, 0.9) 0%, rgba(30, 27, 75, 0.8) 100%);
            border: 1px solid rgba(99, 102, 241, 0.2);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }
        .battle-quiz-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(99, 102, 241, 0.3);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .timer-badge {
            background: #ef4444;
            color: #fff;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .option-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s;
        }
        .option-item.selected {
            background: rgba(99, 102, 241, 0.2);
            border-color: #6366f1;
            color: #a5b4fc;
            font-weight: 600;
        }

        /* Categories Section */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 6rem;
        }
        .cat-card {
            padding: 1.75rem;
            transition: all 0.3s;
        }
        .cat-card:hover {
            border-color: rgba(99, 102, 241, 0.4);
            transform: translateY(-4px);
        }
        .cat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(99, 102, 241, 0.15);
            color: #818cf8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1.25rem;
        }

        /* Mobile Promo Section */
        .mobile-banner {
            margin-bottom: 6rem;
            padding: 3rem;
            border-radius: 1.5rem;
            background: linear-gradient(135deg, rgba(30, 27, 75, 0.9) 0%, rgba(15, 23, 42, 0.9) 100%);
            border: 1px solid rgba(99, 102, 241, 0.3);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 3rem;
        }
        .network-badge {
            display: inline-block;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
            padding: 0.3rem 0.8rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        /* Footer */
        footer {
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding: 3rem 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        @media (max-width: 900px) {
            .hero-title { font-size: 2.5rem; }
            .stats-bar, .steps-grid, .categories-grid { grid-template-columns: repeat(2, 1fr); }
            .battle-showcase, .mobile-banner { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .stats-bar, .steps-grid, .categories-grid { grid-template-columns: 1fr; }
            .nav-links { display: none; }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav>
        <div class="container nav-content">
            <a href="#" class="logo">
                <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap" style="height: 34px; width: auto; object-fit: contain; filter: drop-shadow(0 2px 8px rgba(124, 92, 255, 0.4));">
                Skill<span>Swap</span>
            </a>
            <ul class="nav-links">
                <li><a href="{{ route('user.discover') }}"><i class="fas fa-compass" style="color: var(--primary);"></i> Discover</a></li>
                <li><a href="#cara-kerja">Cara Kerja</a></li>
                <li><a href="#battle-arena">Arena Battle 1v1</a></li>
                <li><a href="#kategori">Keahlian</a></li>
                <li><a href="#leaderboard">Leaderboard</a></li>
                <li><a href="#mobile-app">Aplikasi Mobile</a></li>
            </ul>
            <div style="display: flex; gap: 0.75rem; align-items: center;">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="btn btn-primary">
                            <i class="fas fa-user-shield"></i> Admin Panel
                        </a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="btn btn-primary">
                            <i class="fas fa-user"></i> Dashboard ({{ Auth::user()->name }})
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline">
                        <i class="fas fa-right-to-bracket"></i> Masuk Pengguna
                    </a>
                    <a href="{{ url('/admin') }}" class="btn btn-primary">
                        <i class="fas fa-user-shield"></i> Admin Panel
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero container">
        <div class="hero-glow"></div>
        <div class="hero-tag">
            <i class="fas fa-sparkles text-warning"></i> Platform Pertukaran Skill & Gamifikasi #1 di Indonesia
        </div>
        <h1 class="hero-title">
            Tukar Keahlian, Taklukkan Arena,<br>
            <span class="gradient-text">Tingkatkan Level Pengalamanmu!</span>
        </h1>
        <p class="hero-desc">
            Platform barter skill peer-to-peer pertama yang menggabungkan <strong>1v1 Battle Arena</strong> dengan soal otomatis buatan AI, sesi video call 1-on-1 berdurasi 10–30 menit, dan sistem streak harian ala Duolingo.
        </p>
        <div class="hero-actions">
            <a href="{{ route('user.discover') }}" class="btn btn-primary" style="font-size: 1.05rem; padding: 0.85rem 2rem;">
                <i class="fas fa-compass"></i> Discover Skills & People
            </a>
            <a href="{{ url('/admin') }}" class="btn btn-outline" style="font-size: 1.05rem; padding: 0.85rem 2rem;">
                <i class="fas fa-gauge-high"></i> Buka Admin Panel
            </a>
        </div>

        <!-- Live Telemetry Stats Bar -->
        <div class="glass stats-bar">
            <div class="stat-item">
                <div class="stat-value gradient-text">{{ $stats['total_users'] }}+</div>
                <div class="stat-label">Pengguna Terdaftar</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #34d399;">{{ $stats['total_skills'] }}</div>
                <div class="stat-label">Keahlian Tersedia</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #60a5fa;">{{ $stats['completed_swaps'] }}</div>
                <div class="stat-label">Sesi Swap Selesai</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #fbbf24;">{{ number_format($stats['total_xp_awarded']) }}</div>
                <div class="stat-label">Total XP Didistribusikan</div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="cara-kerja" class="container" style="padding-bottom: 4rem;">
        <div class="section-header">
            <h2 class="section-title">Bagaimana SkillSwap Bekerja</h2>
            <p class="section-subtitle">Empat langkah mudah untuk menukarkan keahlianmu dengan mentor terbaik tanpa biaya sepeserpun.</p>
        </div>
        <div class="steps-grid">
            <div class="glass step-card">
                <div class="step-number">01</div>
                <h3 class="step-title">Daftarkan Keahlian</h3>
                <p class="step-desc">Tentukan skill yang kamu kuasai (Teach) dan skill yang ingin kamu pelajari (Learn).</p>
            </div>
            <div class="glass step-card">
                <div class="step-number">02</div>
                <h3 class="step-title">Smart Matchmaking</h3>
                <p class="step-desc">Algoritma AI mencocokkan pasangan barter skill yang saling melengkapi dengan jadwal ideal.</p>
            </div>
            <div class="glass step-card">
                <div class="step-number">03</div>
                <h3 class="step-title">Video Call 10-30 Menit</h3>
                <p class="step-desc">Lakukan 2 sesi inti video call terstruktur. Sistem memverifikasi durasi valid untuk klaim XP.</p>
            </div>
            <div class="glass step-card">
                <div class="step-number">04</div>
                <h3 class="step-title">XP, Badges &amp; Streak</h3>
                <p class="step-desc">Dapatkan XP, pertahankan streak harianmu, dan buka lencana kehormatan.</p>
            </div>
        </div>
    </section>

    <!-- Battle 1v1 Arena Showcase -->
    <section id="battle-arena" class="container">
        <div class="battle-showcase">
            <div>
                <span class="badge" style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 0.3rem 0.8rem; border-radius: 9999px; font-weight: 700; font-size: 0.85rem;">
                    <i class="fas fa-fire mr-1"></i> FITUR UNGGULAN
                </span>
                <h2 style="font-size: 2.3rem; font-weight: 800; margin: 1rem 0 1rem; line-height: 1.2;">
                    Arena Battle 1v1 Berbasis XP Tier &amp; Soal AI
                </h2>
                <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
                    Buktikan penguasaan skillmu melawan pengguna lain di Tier yang sama! Soal dibuat otomatis oleh AI dengan batas waktu <strong>6 detik per ronde</strong>.
                </p>
                <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255,255,255,0.08); padding: 1rem 1.25rem; border-radius: 0.75rem; margin-bottom: 1.5rem;">
                    <h5 style="color: #fbbf24; font-size: 0.95rem; margin-bottom: 0.25rem;"><i class="fas fa-bolt mr-1"></i> Rumus Bonus Kecepatan (Speed Bonus):</h5>
                    <code style="color: #38bdf8; font-size: 0.88rem;">Skor = 100 + 100 * (Sisa Waktu / 6 Detik) &rarr; Max 200 Poin!</code>
                </div>
                <p style="color: #94a3b8; font-size: 0.9rem;">
                    <i class="fas fa-lock text-warning mr-1"></i> Syarat: Minimal <strong>XP Tier 50</strong> untuk membuka matchmaking 1v1.
                </p>
            </div>

            <!-- Quiz Preview Card -->
            <div class="battle-quiz-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <span style="font-size: 0.85rem; color: #a5b4fc; font-weight: 700;">RONDE 2 DARI 3 &bull; LARAVEL</span>
                    <span class="timer-badge"><i class="fas fa-stopwatch"></i> 4.2 DETIK</span>
                </div>
                <p style="font-weight: 600; font-size: 1rem; margin-bottom: 1rem;">
                    Method Eloquent apa yang digunakan untuk mencegah N+1 query problem saat mengambil relasi?
                </p>
                <div class="option-item selected">
                    <span style="width: 22px; height: 22px; border-radius: 50%; background: #6366f1; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">A</span>
                    <span>with() &mdash; Eager Loading</span>
                    <i class="fas fa-check-circle" style="margin-left: auto; color: #34d399;"></i>
                </div>
                <div class="option-item">
                    <span style="width: 22px; height: 22px; border-radius: 50%; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">B</span>
                    <span>load()</span>
                </div>
                <div class="option-item">
                    <span style="width: 22px; height: 22px; border-radius: 50%; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.75rem;">C</span>
                    <span>join()</span>
                </div>
                <div style="margin-top: 1rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; color: #94a3b8;">
                    <span>Bonus Kecepatan: <strong style="color: #34d399;">+170 Poin</strong></span>
                    <span>XP Pool: <strong style="color: #fbbf24;">250 XP</strong></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section id="kategori" class="container" style="padding-bottom: 4rem;">
        <div class="section-header">
            <h2 class="section-title">Kategori Keahlian Terpopuler</h2>
            <p class="section-subtitle">Temukan partner belajar dan mentor ahli di berbagai bidang industri modern.</p>
        </div>
        <div class="categories-grid">
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #10b981; background: rgba(16, 185, 129, 0.15);"><i class="fas fa-file-invoice-dollar"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Akuntansi &amp; Keuangan</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Excel Finansial, Siklus Pembukuan, Brevet Pajak A/B, Analisis Keuangan Bisnis.</p>
                <span class="badge" style="background: rgba(16, 185, 129, 0.15); color: #6ee7b7; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">6 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #059669; background: rgba(5, 150, 105, 0.15);"><i class="fas fa-table"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Microsoft Excel &amp; Admin</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">VLOOKUP, XLOOKUP, Pivot Table, Google Sheets, Word &amp; PPT Bisnis.</p>
                <span class="badge" style="background: rgba(5, 150, 105, 0.15); color: #34d399; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">6 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #ec4899; background: rgba(236, 72, 153, 0.15);"><i class="fas fa-palette"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Desain Grafis &amp; Video</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Canva, Photoshop, Illustrator Logo, Video Editing CapCut &amp; Premiere Pro.</p>
                <span class="badge" style="background: rgba(236, 72, 153, 0.15); color: #f472b6; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">11 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #f59e0b; background: rgba(245, 158, 11, 0.15);"><i class="fas fa-bullhorn"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Pemasaran &amp; Konten</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Social Media Management, Copywriting Iklan, Content Creator, Meta Ads &amp; SEO.</p>
                <span class="badge" style="background: rgba(245, 158, 11, 0.15); color: #fde68a; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">8 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #6366f1; background: rgba(99, 102, 241, 0.15);"><i class="fas fa-briefcase"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Bisnis, Manajemen &amp; Karir</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Kewirausahaan UMKM, Public Speaking, Pembuatan CV ATS &amp; Simulasi Interview.</p>
                <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">5 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #3b82f6; background: rgba(59, 130, 246, 0.15);"><i class="fas fa-language"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Bahasa Asing &amp; Komunikasi</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">English Conversation, TOEFL/IELTS, Bahasa Jepang JLPT, Mandarin &amp; Korea.</p>
                <span class="badge" style="background: rgba(59, 130, 246, 0.15); color: #93c5fd; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">9 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #06b6d4; background: rgba(6, 182, 212, 0.15);"><i class="fas fa-camera"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Fotografi &amp; Videografi</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Foto Produk HP, Segitiga Eksposur Kamera DSLR/Mirrorless, Sinematografi B-roll.</p>
                <span class="badge" style="background: rgba(6, 182, 212, 0.15); color: #67e8f9; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">3 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #a855f7; background: rgba(168, 85, 247, 0.15);"><i class="fas fa-guitar"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">Musik &amp; Audio</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Gitar Akustik &amp; Fingerstyle, Piano Pemula, Olah Vokal &amp; Podcast Mixing.</p>
                <span class="badge" style="background: rgba(168, 85, 247, 0.15); color: #d8b4fe; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">4 Skill Aktif</span>
            </div>
            <div class="glass cat-card">
                <div class="cat-icon" style="color: #6366f1; background: rgba(99, 102, 241, 0.15);"><i class="fas fa-code"></i></div>
                <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 0.5rem;">IT &amp; Pemrograman</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Web Development (Laravel, Vue), Mobile Apps (React Native, Flutter), Data &amp; AI.</p>
                <span class="badge" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem;">13 Skill Aktif</span>
            </div>
        </div>
    </section>

    <!-- Mobile App Gateway Section -->
    <section id="mobile-app" class="container">
        <div class="mobile-banner">
            <div>
                <span class="badge" style="background: rgba(99, 102, 241, 0.2); color: #a5b4fc; padding: 0.3rem 0.8rem; border-radius: 9999px; font-weight: 700; font-size: 0.85rem;">
                    <i class="fas fa-mobile-alt mr-1"></i> REACT NATIVE EXPO SDK 58
                </span>
                <h2 style="font-size: 2.2rem; font-weight: 800; margin: 1rem 0; line-height: 1.2;">
                    Akses SkillSwap di Perangkat Mobile Kamu
                </h2>
                <p style="color: var(--text-muted); margin-bottom: 1rem; max-width: 500px;">
                    Jalankan aplikasi <code>mobileskillswapproject</code> di HP Android atau iOS kamu secara real-time melalui Expo Go.
                </p>
                <div>
                    <span style="color: #94a3b8; font-size: 0.85rem; display: block;">Host Jaringan Server:</span>
                    <span class="network-badge"><i class="fas fa-wifi mr-1"></i> http://192.168.1.7:8000/api/v1</span>
                </div>
            </div>
            <div style="text-align: center; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1); padding: 2rem; border-radius: 1rem;">
                <div style="width: 140px; height: 140px; background: #fff; border-radius: 12px; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; color: #000; font-size: 2rem;">
                    <i class="fas fa-qrcode fa-2x"></i>
                </div>
                <strong style="display: block; font-size: 0.95rem;">Scan via Expo Go App</strong>
                <small style="color: var(--text-muted);">Tersedia di Google Play &amp; App Store</small>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p><strong>SkillSwap Pro Platform &copy; {{ date('Y') }}.</strong> Ditenagai oleh Laravel 12 &amp; React Native Expo.</p>
            <p style="margin-top: 0.5rem; font-size: 0.8rem; color: #64748b;">
                Alamat Server: <code>http://192.168.1.7:8000</code> &bull; Database: MySQL <code>db_skillswap2</code> (28 Tabel)
            </p>
        </div>
    </footer>

</body>
</html>
