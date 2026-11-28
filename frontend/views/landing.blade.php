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
            --mint: #34d399;
            --gold: #fbbf24;
            --bg-dark: #090d16;
            --bg-card: rgba(22, 29, 47, 0.7);
            --border-card: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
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
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 1.25rem;
        }

        /* Ambient Glows */
        .ambient-glow {
            position: absolute;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            pointer-events: none;
            z-index: -1;
            filter: blur(90px);
        }
        .glow-top {
            top: 0;
            left: 20%;
            background: rgba(99, 102, 241, 0.2);
        }
        .glow-middle {
            top: 800px;
            right: 15%;
            background: rgba(236, 72, 153, 0.12);
        }

        /* Navbar */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            padding: 1rem 0;
            background: rgba(9, 13, 22, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.25s ease;
        }
        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: #fff;
            font-size: 1.25rem;
            font-weight: 900;
            letter-spacing: -0.4px;
        }
        .logo img {
            height: 30px;
            width: auto;
            object-fit: contain;
        }
        .logo span {
            color: #a78bfa;
        }
        .nav-links {
            display: flex;
            gap: 1.75rem;
            list-style: none;
        }
        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: color 0.2s;
        }
        .nav-links a:hover { color: #fff; }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.35rem;
            border-radius: 9999px;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            box-shadow: 0 4px 14px var(--primary-glow);
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.5);
        }
        .btn-outline {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #fff;
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }

        /* Hero Section */
        .hero {
            padding: 8rem 0 3.5rem;
            text-align: center;
            position: relative;
        }
        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1.1rem;
            border-radius: 9999px;
            background: rgba(99, 102, 241, 0.14);
            border: 1px solid rgba(99, 102, 241, 0.32);
            color: #a5b4fc;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 1.25rem;
            letter-spacing: 0.3px;
        }
        .hero-title {
            font-size: 2.8rem;
            font-weight: 900;
            line-height: 1.2;
            letter-spacing: -1px;
            margin-bottom: 1.2rem;
        }
        .gradient-text {
            background: linear-gradient(135deg, #a5b4fc 0%, #818cf8 40%, #ec4899 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-desc {
            max-width: 650px;
            margin: 0 auto 2rem;
            color: var(--text-muted);
            font-size: 1.05rem;
            line-height: 1.7;
        }
        .hero-actions {
            display: flex;
            justify-content: center;
            gap: 0.85rem;
            margin-bottom: 3.5rem;
            flex-wrap: wrap;
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            padding: 1.5rem;
            margin-bottom: 5rem;
            background: rgba(22, 29, 47, 0.65);
        }
        .stat-item { text-align: center; }
        .stat-value {
            font-size: 1.85rem;
            font-weight: 900;
            color: #fff;
            margin-bottom: 0.2rem;
        }
        .stat-label {
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Section Headers */
        .section-header {
            text-align: center;
            margin-bottom: 2.75rem;
        }
        .section-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.85rem;
            border-radius: 9999px;
            background: rgba(99, 102, 241, 0.12);
            border: 1px solid rgba(99, 102, 241, 0.28);
            color: #a5b4fc;
            font-size: 0.75rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            letter-spacing: 0.5px;
        }
        .section-title {
            font-size: 2.1rem;
            font-weight: 900;
            margin-bottom: 0.6rem;
            letter-spacing: -0.5px;
        }
        .section-subtitle {
            color: var(--text-muted);
            font-size: 0.98rem;
            max-width: 580px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* 4 Core Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 5.5rem;
        }
        .feature-card {
            padding: 1.75rem;
            border-radius: 1rem;
            background: rgba(22, 29, 47, 0.65);
            border: 1px solid var(--border-card);
            transition: transform 0.2s, border-color 0.2s;
            display: flex;
            align-items: flex-start;
            gap: 1.15rem;
        }
        .feature-card:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.35);
        }
        .feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .feature-title {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: 0.4rem;
            color: #fff;
        }
        .feature-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* How It Works Steps */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 5.5rem;
        }
        .step-card {
            padding: 1.5rem;
            border-radius: 1rem;
            background: rgba(22, 29, 47, 0.55);
            border: 1px solid var(--border-card);
            position: relative;
        }
        .step-num {
            font-size: 1.8rem;
            font-weight: 900;
            color: rgba(99, 102, 241, 0.35);
            margin-bottom: 0.6rem;
        }
        .step-title {
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 0.35rem;
            color: #fff;
        }
        .step-desc {
            color: var(--text-muted);
            font-size: 0.86rem;
            line-height: 1.55;
        }

        /* Categories Section */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 5.5rem;
        }
        .cat-card {
            padding: 1.25rem;
            border-radius: 0.85rem;
            background: rgba(22, 29, 47, 0.55);
            border: 1px solid var(--border-card);
            text-align: left;
            transition: all 0.2s;
        }
        .cat-card:hover {
            border-color: rgba(99, 102, 241, 0.3);
            transform: translateY(-2px);
        }
        .cat-icon-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        .cat-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .cat-badge {
            font-size: 0.72rem;
            font-weight: 800;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
        }
        .cat-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.25rem;
        }
        .cat-desc {
            color: var(--text-muted);
            font-size: 0.8rem;
            line-height: 1.45;
        }

        /* Security & Trust Grid */
        .security-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 5.5rem;
        }
        .security-card {
            padding: 1.4rem;
            border-radius: 0.85rem;
            background: rgba(22, 29, 47, 0.55);
            border: 1px solid var(--border-card);
        }
        .security-card i {
            font-size: 1.4rem;
            margin-bottom: 0.75rem;
            display: inline-block;
        }
        .security-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.3rem;
        }
        .security-desc {
            color: var(--text-muted);
            font-size: 0.82rem;
            line-height: 1.5;
        }

        /* Bottom CTA Card */
        .bottom-cta {
            padding: 3rem 2rem;
            border-radius: 1.25rem;
            background: linear-gradient(135deg, rgba(30, 27, 75, 0.75) 0%, rgba(15, 23, 42, 0.85) 100%);
            border: 1px solid rgba(99, 102, 241, 0.35);
            text-align: center;
            margin-bottom: 5rem;
        }
        .bottom-cta h3 {
            font-size: 1.9rem;
            font-weight: 900;
            margin-bottom: 0.6rem;
            color: #fff;
        }
        .bottom-cta p {
            color: var(--text-muted);
            font-size: 0.98rem;
            max-width: 520px;
            margin: 0 auto 1.75rem;
        }

        /* Footer */
        footer {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding: 2.25rem 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        .footer-brand {
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.3rem;
        }
        .footer-sub {
            color: #64748b;
            font-size: 0.8rem;
        }

        /* Mobile Drawer Menu */
        .mobile-menu-btn {
            display: none;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 0.4rem;
        }
        .mobile-menu-overlay {
            display: none;
            position: fixed;
            top: 60px;
            left: 0;
            width: 100%;
            background: rgba(9, 13, 22, 0.98);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.25rem;
            z-index: 999;
            flex-direction: column;
            gap: 1rem;
        }
        .mobile-menu-overlay a {
            color: #f1f5f9;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* ================= RESPONSIVE QUERIES ================= */
        @media (max-width: 992px) {
            .hero-title { font-size: 2.3rem; }
            .features-grid { grid-template-columns: 1fr; }
            .categories-grid { grid-template-columns: repeat(2, 1fr); }
            .security-grid { grid-template-columns: repeat(2, 1fr); }
            .stats-bar { grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
            .steps-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .nav-links { display: none; }
            .mobile-menu-btn { display: block; }
            .hero { padding: 6.5rem 0 2.5rem; }
            .hero-title { font-size: 1.85rem; line-height: 1.25; }
            .hero-desc { font-size: 0.95rem; margin-bottom: 1.5rem; }
            .section-title { font-size: 1.65rem; }
            .stats-bar { grid-template-columns: repeat(2, 1fr); padding: 1.25rem; margin-bottom: 3.5rem; }
            .stat-value { font-size: 1.5rem; }
            .steps-grid { grid-template-columns: 1fr; gap: 1rem; margin-bottom: 3.5rem; }
            .features-grid { margin-bottom: 3.5rem; }
            .categories-grid { grid-template-columns: 1fr; gap: 0.85rem; margin-bottom: 3.5rem; }
            .security-grid { grid-template-columns: 1fr; gap: 0.85rem; margin-bottom: 3.5rem; }
            .bottom-cta { padding: 2rem 1.25rem; margin-bottom: 3.5rem; }
            .bottom-cta h3 { font-size: 1.45rem; }
            .btn { width: 100%; justify-content: center; }
            .nav-actions { display: none; }
        }
    </style>
</head>
<body>

    <div class="ambient-glow glow-top"></div>
    <div class="ambient-glow glow-middle"></div>

    <!-- Navbar -->
    <nav>
        <div class="container nav-content">
            <a href="{{ url('/') }}" class="logo">
                <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap">
                Skill<span>Swap</span>
            </a>
            <ul class="nav-links">
                <li><a href="#fitur">Fitur Utama</a></li>
                <li><a href="#cara-kerja">Cara Kerja</a></li>
                <li><a href="#kategori">Bidang Keahlian</a></li>
                <li><a href="#keamanan">Keamanan</a></li>
            </ul>
            <div class="nav-actions">
                @auth
                    @if(Auth::user()->isAdmin())
                        <a href="{{ url('/admin') }}" class="btn btn-primary" style="padding: 0.5rem 1.1rem; font-size: 0.85rem;">
                            <i class="fas fa-user-shield"></i> Admin Panel
                        </a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="btn btn-primary" style="padding: 0.5rem 1.1rem; font-size: 0.85rem;">
                            <i class="fas fa-user"></i> Dashboard ({{ Auth::user()->name }})
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline" style="padding: 0.5rem 0.9rem; font-size: 0.85rem;">
                            <i class="fas fa-sign-out-alt"></i>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline" style="padding: 0.5rem 1.1rem; font-size: 0.85rem;">
                        <i class="fas fa-right-to-bracket"></i> Masuk
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-primary" style="padding: 0.5rem 1.1rem; font-size: 0.85rem;">
                        Daftar Gratis
                    </a>
                @endauth
            </div>

            <!-- Mobile Hamburger Toggle -->
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <!-- Mobile Drawer Menu Dropdown -->
        <div class="mobile-menu-overlay" id="mobileMenu">
            <a href="#fitur" onclick="toggleMobileMenu()"><i class="fas fa-cube mr-2"></i> Fitur Utama</a>
            <a href="#cara-kerja" onclick="toggleMobileMenu()"><i class="fas fa-route mr-2"></i> Cara Kerja</a>
            <a href="#kategori" onclick="toggleMobileMenu()"><i class="fas fa-th-large mr-2"></i> Bidang Keahlian</a>
            <a href="#keamanan" onclick="toggleMobileMenu()"><i class="fas fa-shield-alt mr-2"></i> Keamanan</a>
            @auth
                <a href="{{ route('user.dashboard') }}"><i class="fas fa-user mr-2"></i> Buka Dashboard</a>
            @else
                <a href="{{ route('login') }}"><i class="fas fa-right-to-bracket mr-2"></i> Masuk Akun</a>
                <a href="{{ route('register') }}" style="color: #a78bfa; font-weight: 800;"><i class="fas fa-user-plus mr-2"></i> Daftar Akun Baru</a>
            @endauth
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero container">
        <div class="hero-tag">
            <i class="fas fa-info-circle" style="color: #818cf8;"></i> Tentang Platform SkillSwap
        </div>
        <h1 class="hero-title">
            Platform Barter Keahlian Peer-to-Peer<br>
            <span class="gradient-text">&amp; Gamifikasi Edukatif</span>
        </h1>
        <p class="hero-desc">
            SkillSwap adalah platform komunitas di mana Anda dapat bertukar keahlian secara langsung melalui video call 1-on-1 (10–30 menit), didampingi asisten SwapBot AI, dan arena kuis 1v1 adaptif tanpa biaya transaksi uang.
        </p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="btn btn-primary" style="font-size: 0.95rem; padding: 0.75rem 1.75rem;">
                <i class="fas fa-user-plus"></i> Mulai Bergabung Gratis 🚀
            </a>
            <a href="{{ route('user.discover') }}" class="btn btn-outline" style="font-size: 0.95rem; padding: 0.75rem 1.75rem;">
                <i class="fas fa-compass"></i> Jelajahi Keahlian &amp; Mitra ➔
            </a>
        </div>

        <!-- Platform Telemetry Stats Bar -->
        <div class="glass stats-bar">
            <div class="stat-item">
                <div class="stat-value" style="color: #818cf8;">{{ $stats['total_users'] ?? 500 }}+</div>
                <div class="stat-label">Pengguna Aktif</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #34d399;">{{ $stats['total_skills'] ?? 40 }}+</div>
                <div class="stat-label">Keahlian Siap</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #60a5fa;">{{ $stats['completed_swaps'] ?? 120 }}+</div>
                <div class="stat-label">Sesi Selesai</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #fbbf24;">100%</div>
                <div class="stat-label">Bebas Biaya (Barter)</div>
            </div>
        </div>
    </section>

    <!-- 4 Core Features Section -->
    <section id="fitur" class="container">
        <div class="section-header">
            <div class="section-badge">
                <i class="fas fa-cube"></i> FITUR UTAMA APLIKASI
            </div>
            <h2 class="section-title">Empat Pilar Ekosistem SkillSwap</h2>
            <p class="section-subtitle">
                Dirancang terstruktur agar pertukaran pengetahuan berjalan fokus, adil, dan bernilai tinggi.
            </p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon" style="background: rgba(99, 102, 241, 0.15); color: #818cf8;">
                    <i class="fas fa-people-arrows"></i>
                </div>
                <div>
                    <h3 class="feature-title">Barter Keahlian Peer-to-Peer</h3>
                    <p class="feature-desc">
                        Tukarkan skill yang Anda kuasai (Teach) dengan materi yang ingin Anda pelajari (Learn). Seluruh proses belajar berbasis gotong-royong ilmu tanpa transaksi uang.
                    </p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="background: rgba(52, 211, 153, 0.15); color: #34d399;">
                    <i class="fas fa-video"></i>
                </div>
                <div>
                    <h3 class="feature-title">Sesi Video Call Terstruktur (10–30 Menit)</h3>
                    <p class="feature-desc">
                        Pertemuan tatap muka langsung 1-on-1 berdurasi efisien. Menggunakan teknologi WebRTC peer-to-peer yang terenkripsi aman dan langsung antar perangkat.
                    </p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="background: rgba(139, 92, 246, 0.15); color: #a78bfa;">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <h3 class="feature-title">SwapBot AI Facilitator</h3>
                    <p class="feature-desc">
                        Asisten cerdas di dalam ruang obrolan yang otomatis menyelaraskan jadwal, merangkum catatan materi penting, serta menjaga alokasi waktu bicara agar adil 50:50.
                    </p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24;">
                    <i class="fas fa-bolt"></i>
                </div>
                <div>
                    <h3 class="feature-title">Arena Kuis Battle 1v1</h3>
                    <p class="feature-desc">
                        Uji pemahaman dan kecepatan berpikir Anda melawan sesama pengguna dalam duel kuis berbatas waktu 6 detik per ronde dengan bank soal adaptif berbasis AI.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="cara-kerja" class="container">
        <div class="section-header">
            <div class="section-badge">
                <i class="fas fa-route"></i> ALUR PENGGUNA
            </div>
            <h2 class="section-title">Bagaimana SkillSwap Bekerja</h2>
            <p class="section-subtitle">
                Empat langkah mudah dari menentukan keahlian hingga mendapatkan reputasi dan level XP baru.
            </p>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">01</div>
                <h4 class="step-title">Tentukan Keahlian</h4>
                <p class="step-desc">Tentukan skill yang Anda kuasai untuk diajarkan dan materi yang ingin dipelajari.</p>
            </div>
            <div class="step-card">
                <div class="step-num">02</div>
                <h4 class="step-title">Temukan Mitra</h4>
                <p class="step-desc">Algoritma cerdas mencocokkan pasangan barter skill yang saling melengkapi.</p>
            </div>
            <div class="step-card">
                <div class="step-num">03</div>
                <h4 class="step-title">Sesi Video Call</h4>
                <p class="step-desc">Lakukan sesi barter 10-30 menit dengan bimbingan catatan dari SwapBot AI.</p>
            </div>
            <div class="step-card">
                <div class="step-num">04</div>
                <h4 class="step-title">Klaim XP &amp; Badge</h4>
                <p class="step-desc">Selesaikan barter, berikan ulasan, dan raih XP untuk meningkatkan level profil.</p>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section id="kategori" class="container">
        <div class="section-header">
            <div class="section-badge">
                <i class="fas fa-th-large"></i> KATALOG
            </div>
            <h2 class="section-title">Bidang Keahlian yang Tersedia</h2>
            <p class="section-subtitle">
                Temukan mitra belajar di berbagai bidang industri modern:
            </p>
        </div>

        <div class="categories-grid">
            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(99, 102, 241, 0.15); color: #818cf8;"><i class="fas fa-code"></i></div>
                    <span class="cat-badge" style="background: rgba(99, 102, 241, 0.15); color: #a5b4fc;">13 Skill</span>
                </div>
                <h4 class="cat-title">IT &amp; Pemrograman</h4>
                <p class="cat-desc">Laravel, React Native, Python, Database &amp; AI.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(236, 72, 153, 0.15); color: #f472b6;"><i class="fas fa-palette"></i></div>
                    <span class="cat-badge" style="background: rgba(236, 72, 153, 0.15); color: #f472b6;">11 Skill</span>
                </div>
                <h4 class="cat-title">Desain &amp; Multimedia</h4>
                <p class="cat-desc">Figma UI/UX, Canva, Photoshop &amp; CapCut Video.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(5, 150, 105, 0.15); color: #34d399;"><i class="fas fa-table"></i></div>
                    <span class="cat-badge" style="background: rgba(5, 150, 105, 0.15); color: #34d399;">6 Skill</span>
                </div>
                <h4 class="cat-title">Microsoft Excel &amp; Data</h4>
                <p class="cat-desc">VLOOKUP, XLOOKUP, Pivot &amp; Google Sheets.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(16, 185, 129, 0.15); color: #6ee7b7;"><i class="fas fa-file-invoice-dollar"></i></div>
                    <span class="cat-badge" style="background: rgba(16, 185, 129, 0.15); color: #6ee7b7;">6 Skill</span>
                </div>
                <h4 class="cat-title">Akuntansi &amp; Pajak</h4>
                <p class="cat-desc">Excel Finansial, Pembukuan &amp; Brevet Pajak A/B.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(245, 158, 11, 0.15); color: #fde68a;"><i class="fas fa-bullhorn"></i></div>
                    <span class="cat-badge" style="background: rgba(245, 158, 11, 0.15); color: #fde68a;">8 Skill</span>
                </div>
                <h4 class="cat-title">Pemasaran Digital</h4>
                <p class="cat-desc">Social Media, Copywriting, Ads &amp; SEO.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(59, 130, 246, 0.15); color: #93c5fd;"><i class="fas fa-language"></i></div>
                    <span class="cat-badge" style="background: rgba(59, 130, 246, 0.15); color: #93c5fd;">9 Skill</span>
                </div>
                <h4 class="cat-title">Bahasa Asing</h4>
                <p class="cat-desc">English Speaking, TOEFL, JLPT Jepang &amp; Mandarin.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(139, 92, 246, 0.15); color: #c4b5fd;"><i class="fas fa-briefcase"></i></div>
                    <span class="cat-badge" style="background: rgba(139, 92, 246, 0.15); color: #c4b5fd;">5 Skill</span>
                </div>
                <h4 class="cat-title">Bisnis &amp; Karir</h4>
                <p class="cat-desc">Kewirausahaan, Public Speaking &amp; CV ATS.</p>
            </div>

            <div class="cat-card">
                <div class="cat-icon-row">
                    <div class="cat-icon" style="background: rgba(168, 85, 247, 0.15); color: #d8b4fe;"><i class="fas fa-music"></i></div>
                    <span class="cat-badge" style="background: rgba(168, 85, 247, 0.15); color: #d8b4fe;">4 Skill</span>
                </div>
                <h4 class="cat-title">Musik &amp; Audio</h4>
                <p class="cat-desc">Gitar Akustik, Piano Pemula &amp; Olah Vokal.</p>
            </div>
        </div>
    </section>

    <!-- Security & Standards Section -->
    <section id="keamanan" class="container">
        <div class="section-header">
            <div class="section-badge">
                <i class="fas fa-shield-alt"></i> STANDAR SISTEM
            </div>
            <h2 class="section-title">Keamanan, Privasi &amp; Teknologi</h2>
            <p class="section-subtitle">
                Fondasi teknologi yang menjamin kenyamanan belajar di setiap sesi.
            </p>
        </div>

        <div class="security-grid">
            <div class="security-card">
                <i class="fas fa-lock" style="color: #34d399;"></i>
                <h4 class="security-title">Privasi WebRTC Langsung</h4>
                <p class="security-desc">Sesi video call terenkripsi peer-to-peer tanpa penyimpanan rekaman data di server.</p>
            </div>
            <div class="security-card">
                <i class="fas fa-fire" style="color: #f59e0b;"></i>
                <h4 class="security-title">Gamifikasi &amp; Streak</h4>
                <p class="security-desc">Pelacakan streak harian dan XP untuk memotivasi kebiasaan bertukar ilmu secara konsisten.</p>
            </div>
            <div class="security-card">
                <i class="fas fa-mobile-alt" style="color: #818cf8;"></i>
                <h4 class="security-title">Ekosistem Terpadu</h4>
                <p class="security-desc">Akses data yang sama baik melalui website browser maupun aplikasi mobile Expo.</p>
            </div>
            <div class="security-card">
                <i class="fas fa-hand-holding-heart" style="color: #ec4899;"></i>
                <h4 class="security-title">100% Bebas Biaya</h4>
                <p class="security-desc">Murni barter keahlian gotong-royong tanpa ada biaya langganan berbayar.</p>
            </div>
        </div>
    </section>

    <!-- Bottom Call to Action -->
    <section class="container">
        <div class="bottom-cta">
            <h3>Siap Memulai Pertukaran Keahlian?</h3>
            <p>
                Daftarkan diri Anda sekarang secara gratis dan temukan mitra belajar yang saling melengkapi kebutuhan Anda.
            </p>
            <div style="display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                <a href="{{ route('register') }}" class="btn btn-primary" style="padding: 0.75rem 1.75rem;">
                    Buat Akun Gratis 🚀
                </a>
                <a href="{{ route('login') }}" class="btn btn-outline" style="padding: 0.75rem 1.75rem;">
                    Masuk ke Akun ➔
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p class="footer-brand">SkillSwap Platform &copy; {{ date('Y') }}.</p>
            <p class="footer-sub">
                Ditenagai oleh Laravel 12 API Monorepo &amp; React Native Expo SDK 58
            </p>
        </div>
    </footer>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            if (menu.style.display === 'flex') {
                menu.style.display = 'none';
            } else {
                menu.style.display = 'flex';
            }
        }
    </script>
</body>
</html>
