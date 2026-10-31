<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Pengguna - SkillSwap</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark.png') }}">
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --bg-main: #0f0b24;
            --bg-sidebar: #130f2e;
            --bg-card: #1a1540;
            --bg-card-hover: #1f194d;
            --border-card: rgba(255, 255, 255, 0.06);
            --border-card-hover: rgba(124, 92, 255, 0.28);
            
            --primary: #7c5cff;
            --primary-hover: #6c4af5;
            --primary-light: rgba(124, 92, 255, 0.15);
            --primary-border: rgba(124, 92, 255, 0.35);
            
            --accent: #2fd8a0;
            --accent-light: rgba(47, 216, 160, 0.15);
            --accent-border: rgba(47, 216, 160, 0.35);
            
            --warning: #f5b942;
            --warning-light: rgba(245, 185, 66, 0.15);
            --danger: #ff5c7a;
            --info: #38bdf8;
            
            --text-main: #ffffff;
            --text-muted: #8f8bb0;
            
            --radius-card: 16px;
            --radius-btn: 10px;
            --radius-pill: 999px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
        }

        /* Sidebar */
        .user-sidebar {
            width: 250px;
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border-card);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
        }

        .user-brand {
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid var(--border-card);
            text-decoration: none;
            color: #fff;
        }
        .user-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            box-shadow: 0 4px 12px rgba(124, 92, 255, 0.35);
        }
        .user-brand-title {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .user-nav-list {
            padding: 1rem 0.75rem;
            list-style: none;
            flex-grow: 1;
        }
        .user-nav-item {
            margin-bottom: 4px;
        }
        .user-nav-link {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.7rem 1rem;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 10px;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }
        .user-nav-link:hover {
            color: #fff;
            background: rgba(124, 92, 255, 0.08);
        }
        .user-nav-link.active {
            color: #fff;
            background: rgba(124, 92, 255, 0.16);
            border-color: var(--primary-border);
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.18);
        }
        .user-nav-link i {
            width: 20px;
            text-align: center;
        }
        .user-nav-link.active i {
            color: var(--primary);
        }

        .user-sidebar-bottom {
            padding: 1rem;
            border-top: 1px solid var(--border-card);
        }
        .status-pill {
            background: rgba(47, 216, 160, 0.08);
            border: 1px solid var(--accent-border);
            color: var(--accent);
            padding: 0.55rem 0.9rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .status-dot-pulse {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 0 0 rgba(47, 216, 160, 0.7);
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(47, 216, 160, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(47, 216, 160, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(47, 216, 160, 0); }
        }

        /* Main Content Container */
        .user-main {
            margin-left: 250px;
            flex-grow: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Topbar */
        .user-topbar {
            height: 68px;
            padding: 0 2rem;
            border-bottom: 1px solid var(--border-card);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            background: var(--bg-main);
            z-index: 90;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .topbar-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 2px solid var(--primary);
            object-fit: cover;
        }
        .topbar-greeting {
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .topbar-pill-lvl {
            background: var(--primary-light);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 0.22rem 0.65rem;
            border-radius: var(--radius-pill);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .icon-btn {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-card);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            cursor: pointer;
            text-decoration: none;
            position: relative;
            transition: all 0.2s;
        }
        .icon-btn:hover {
            color: #fff;
            border-color: var(--primary-border);
            background: rgba(124, 92, 255, 0.15);
        }
        .icon-btn .badge-dot {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--danger);
            box-shadow: 0 0 6px var(--danger);
        }

        /* Body container */
        .content-area {
            padding: 1.75rem 2rem;
            flex-grow: 1;
        }

        /* Mint Alert Banner */
        .alert-mint-banner {
            background: rgba(47, 216, 160, 0.08);
            border: 1px solid var(--accent-border);
            border-radius: var(--radius-card);
            color: var(--text-main);
            padding: 1rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        .alert-mint-icon {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(47, 216, 160, 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            margin-right: 0.75rem;
            font-size: 0.85rem;
        }

        /* 3 Stat Cards Top Row */
        .top-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 1.25rem 1.35rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            border-color: var(--border-card-hover);
        }
        .stat-label {
            font-size: 0.68rem;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.35rem;
        }
        .stat-val {
            font-size: 1.85rem;
            font-weight: 900;
            color: #fff;
            line-height: 1.1;
            margin-bottom: 0.25rem;
        }
        .stat-desc {
            font-size: 0.76rem;
            color: var(--text-muted);
        }
        .stat-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .icon-box-yellow { background: var(--warning-light); color: var(--warning); }
        .icon-box-mint { background: var(--accent-light); color: var(--accent); }
        .icon-box-purple { background: var(--primary-light); color: var(--primary); }

        /* Level & Swap Row */
        .level-swap-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .card-panel {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: border-color 0.2s;
        }
        .card-panel:hover {
            border-color: var(--border-card-hover);
        }

        .level-banner-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
        }
        .level-badge-large {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.25rem;
            margin-right: 1rem;
        }
        .progress-track {
            background: rgba(255, 255, 255, 0.06);
            height: 8px;
            border-radius: 999px;
            overflow: hidden;
            margin: 1rem 0 0.5rem;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), #ec4899);
            border-radius: 999px;
        }

        /* Bottom Skills Grid */
        .bottom-skills-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
        }
        .btn-add-pill {
            padding: 0.35rem 0.95rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
        }
        .btn-add-purple {
            background: var(--primary);
            color: #fff;
        }
        .btn-add-mint {
            background: var(--accent);
            color: #0b221b;
        }

        .skill-chip {
            display: inline-flex;
            align-items: center;
            background: var(--primary-light);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            padding: 0.4rem 0.85rem;
            border-radius: var(--radius-pill);
            font-size: 0.82rem;
            font-weight: 600;
            margin: 0.3rem 0.3rem 0.3rem 0;
        }

        .btn-jelajahi {
            display: inline-flex;
            align-items: center;
            background: var(--accent);
            color: #0b221b;
            padding: 0.55rem 1.15rem;
            border-radius: var(--radius-pill);
            font-size: 0.82rem;
            font-weight: 800;
            text-decoration: none;
            margin-top: 1rem;
            gap: 0.4rem;
            transition: transform 0.15s;
        }
        .btn-jelajahi:hover {
            transform: translateY(-1px);
        }

        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; }
            .top-stats-grid { grid-template-columns: 1fr; }
            .level-swap-grid { grid-template-columns: 1fr; }
            .bottom-skills-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- Left Sidebar (Matching Reference Image 1) -->
    <aside class="user-sidebar">
        <a href="{{ url('/') }}" class="user-brand">
            <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap" style="height: 30px; width: auto; object-fit: contain; filter: drop-shadow(0 2px 8px rgba(124, 92, 255, 0.4));">
            <span class="user-brand-title">Skill<span style="color: var(--primary);">Swap</span></span>
        </a>

        <ul class="user-nav-list">
            <li class="user-nav-item">
                <a href="{{ route('user.dashboard') }}" class="user-nav-link active">
                    <i class="fas fa-th-large"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="user-nav-item">
                <a href="{{ route('user.discover') }}" class="user-nav-link">
                    <i class="fas fa-compass"></i>
                    <span>Discover</span>
                </a>
            </li>
            <li class="user-nav-item">
                <a href="{{ route('user.battle') }}" class="user-nav-link">
                    <i class="fas fa-bolt text-warning"></i>
                    <span>Skill Battle 1v1</span>
                </a>
            </li>
            <li class="user-nav-item">
                <a href="{{ route('user.chat') }}" class="user-nav-link">
                    <i class="fas fa-comment-dots"></i>
                    <span>Chat</span>
                </a>
            </li>
            <li class="user-nav-item">
                <a href="{{ route('user.profile') }}" class="user-nav-link">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
            @if($user->isAdmin())
                <li class="user-nav-item" style="margin-top: 1rem;">
                    <a href="{{ url('/admin') }}" class="user-nav-link" style="border: 1px dashed var(--primary-border); color: #c7b9ff;">
                        <i class="fas fa-user-shield text-primary"></i>
                        <span>Admin Panel</span>
                    </a>
                </li>
            @endif
        </ul>

        <div class="user-sidebar-bottom">
            <div class="status-pill">
                <span class="status-dot-pulse"></span>
                <span>Database Terhubung</span>
            </div>
        </div>
    </aside>

    <!-- Main Section -->
    <main class="user-main">
        <!-- Topbar -->
        <header class="user-topbar">
            <div class="topbar-left">
                <i class="fas fa-bars text-muted" style="cursor: pointer;"></i>
                <img src="{{ $user->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name) }}" class="topbar-avatar" alt="Avatar">
                <span class="topbar-greeting">
                    Selamat Siang, {{ explode(' ', $user->name)[0] }} <span style="font-size: 1.15rem;">👋</span>
                </span>
                <span class="topbar-pill-lvl">
                    <i class="fas fa-bolt text-warning"></i> LVL {{ $user->level }}
                </span>
            </div>

            <div class="topbar-right">
                @include('partials.notification-dropdown')
                <div class="icon-btn" title="Pengaturan">
                    <i class="fas fa-cog"></i>
                </div>
                <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="submit" class="icon-btn" title="Keluar / Logout" style="border: 1px solid rgba(255,92,122,0.3); color: var(--danger);">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            </div>
        </header>

        <!-- Content Area -->
        <div class="content-area">
            @if(isset($pendingSwapRequests) && $pendingSwapRequests->isNotEmpty())
                <div style="background: linear-gradient(135deg, rgba(124, 92, 255, 0.22), rgba(236, 72, 153, 0.22)); border: 1px solid rgba(124, 92, 255, 0.45); border-radius: 16px; padding: 1.1rem 1.4rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; box-shadow: 0 8px 24px rgba(124, 92, 255, 0.15);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 44px; height: 44px; border-radius: 12px; background: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: #fff; flex-shrink: 0; box-shadow: 0 4px 12px rgba(124, 92, 255, 0.4);">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 1.05rem; font-weight: 800; color: #fff; margin-bottom: 0.2rem;">
                                {{ $pendingSwapRequests->count() }} Ajakan Swap Menunggu Persetujuan Kamu!
                            </h4>
                            <p style="font-size: 0.84rem; color: #cbd5e1; margin: 0;">
                                Rekan belajar ingin bertukar keahlian denganmu. Buka notifikasi untuk meninjau dan menyetujui ajakan ini.
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="toggleNotifDropdown(event)" style="background: #2fd8a0; color: #0c0822; border: none; padding: 0.55rem 1.1rem; border-radius: 10px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.4rem; flex-shrink: 0;">
                        <i class="fas fa-bell"></i> Lihat &amp; Setujui
                    </button>
                </div>
            @endif

            <!-- Welcome Alert Banner -->
            <div class="alert-mint-banner">
                <div style="display: flex; align-items: center;">
                    <div class="alert-mint-icon">
                        <i class="fas fa-check"></i>
                    </div>
                    <span>Halo {{ $user->name }}, selamat datang di SkillSwap!</span>
                </div>
                <span style="cursor: pointer; color: var(--text-muted); font-size: 1.1rem;">&times;</span>
            </div>

            <!-- 3 Stat Cards Top Row -->
            <div class="top-stats-grid">
                <div class="stat-card">
                    <div>
                        <div class="stat-label">RATING REPUTASI</div>
                        <div class="stat-val">{{ number_format($user->rating ?? 5.0, 1) }} <span style="color: var(--warning); font-size: 1.3rem;">★</span></div>
                        <p class="stat-desc">Berdasarkan ulasan swap aktif</p>
                    </div>
                    <div class="stat-icon-box icon-box-yellow">
                        <i class="fas fa-star"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <div class="stat-label">EXCHANGES</div>
                        <div class="stat-val">{{ $activeSwaps->where('status', 'completed')->count() }} <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">selesai</span></div>
                        <p class="stat-desc">Pertukaran ilmu sukses</p>
                    </div>
                    <div class="stat-icon-box icon-box-mint">
                        <i class="fas fa-arrows-rotate"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <div class="stat-label">XP POINTS</div>
                        <div class="stat-val">{{ number_format($user->xp) }} <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">XP</span></div>
                        <p class="stat-desc">Total pengalaman diraih</p>
                    </div>
                    <div class="stat-icon-box icon-box-purple">
                        <i class="fas fa-bolt"></i>
                    </div>
                </div>
            </div>

            <!-- Level Progress & Active Swap Row -->
            <div class="level-swap-grid">
                <!-- Level Card -->
                <div class="card-panel">
                    <div class="level-banner-header">
                        <div style="display: flex; align-items: center;">
                            <div class="level-badge-large">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div>
                                <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.2rem;">
                                    LEVEL {{ $user->level }} – {{ $user->xp_tier >= 200 ? 'Master' : ($user->xp_tier >= 100 ? 'Expert' : 'Newcomer') }}
                                </h3>
                                <p style="color: var(--text-muted); font-size: 0.82rem;">Tingkatkan level dengan menyelesaikan sesi swap & battle</p>
                            </div>
                        </div>
                        <div style="font-weight: 800; font-size: 1rem;">
                            {{ $user->xp % 300 }} / 300 XP
                        </div>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill" style="width: {{ min(100, round((($user->xp % 300) / 300) * 100)) }}%;"></div>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <span>{{ round((($user->xp % 300) / 300) * 100) }}% menuju Level {{ $user->level + 1 }}</span>
                        <span>{{ 300 - ($user->xp % 300) }} XP tersisa</span>
                    </div>
                </div>

                <!-- Swap Sesi Status Card -->
                <div class="card-panel" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <span style="font-size: 0.75rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">
                                <i class="fas fa-calendar-alt mr-1"></i> SESI SWAP
                            </span>
                            <span class="status-pill py-0 px-2" style="font-size: 0.7rem;">
                                {{ $activeSwaps->count() > 0 ? 'Aktif' : 'Status: Kosong' }}
                            </span>
                        </div>

                        @if($activeSwaps->count() > 0)
                            @php $latest = $activeSwaps->first(); @endphp
                            <h4 style="font-size: 1.05rem; font-weight: 800; margin-bottom: 0.35rem;">Pertukaran Berjalan</h4>
                            <p style="font-size: 0.82rem; color: var(--text-muted); line-height: 1.4;">
                                Dengan <strong>{{ ($latest->requester_id === $user->id) ? $latest->partner->name : $latest->requester->name }}</strong>
                            </p>
                        @else
                            <h4 style="font-size: 1.05rem; font-weight: 800; margin-bottom: 0.35rem;">Belum Ada Sesi Aktif</h4>
                            <p style="font-size: 0.82rem; color: var(--text-muted); line-height: 1.4;">
                                Kamu belum memiliki pertukaran skill yang sedang berjalan saat ini. Mulai barter keahlian dengan komunitas!
                            </p>
                        @endif
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                        <small style="color: var(--text-muted);">Katalog pengguna & keahlian</small>
                        <a href="{{ url('/') }}#skills" class="btn-jelajahi">
                            Jelajahi Skill &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bottom Row: Keahlian Kamu & Skill Ingin Dipelajari -->
            <div class="bottom-skills-grid">
                <!-- Keahlian Kamu -->
                <div class="card-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <div>
                            <h4 style="font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-sparkles text-warning" style="font-size: 0.9rem;"></i> Keahlian Kamu
                            </h4>
                            <p style="font-size: 0.78rem; color: var(--text-muted);">Keahlian yang siap kamu ajarkan kepada komunitas</p>
                        </div>
                        <a href="{{ url('/') }}" class="btn-add-pill btn-add-purple">
                            + Tambah
                        </a>
                    </div>

                    <div style="min-height: 70px; display: flex; align-items: center; flex-wrap: wrap;">
                        @forelse($user->teachSkills as $ts)
                            <span class="skill-chip">
                                <i class="fas fa-check mr-1 text-accent" style="color: var(--accent);"></i> {{ $ts->name }} ({{ ucfirst($ts->pivot->level ?? 'Inter') }})
                            </span>
                        @empty
                            <div style="width: 100%; text-align: center; padding: 1rem 0; color: var(--text-muted); font-size: 0.85rem;">
                                <i class="fas fa-plus-circle mb-1" style="font-size: 1.2rem; display: block; opacity: 0.4;"></i>
                                Belum ada keahlian mengajar yang ditambahkan.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Skill yang Ingin Dipelajari -->
                <div class="card-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <div>
                            <h4 style="font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-graduation-cap text-accent" style="color: var(--accent); font-size: 0.9rem;"></i> Skill yang Ingin Dipelajari
                            </h4>
                            <p style="font-size: 0.78rem; color: var(--text-muted);">Target belajar aktif untuk pertukaran ilmu</p>
                        </div>
                        <a href="{{ url('/') }}" class="btn-add-pill btn-add-mint">
                            + Tambah
                        </a>
                    </div>

                    <div style="min-height: 70px; display: flex; align-items: center; flex-wrap: wrap;">
                        @forelse($user->learnSkills as $ls)
                            <span class="skill-chip" style="background: var(--accent-light); border-color: var(--accent-border); color: var(--accent);">
                                <i class="fas fa-bullseye mr-1"></i> {{ $ls->name }}
                            </span>
                        @empty
                            <div style="width: 100%; text-align: center; padding: 1rem 0; color: var(--text-muted); font-size: 0.85rem;">
                                <i class="fas fa-bullseye mb-1" style="font-size: 1.2rem; display: block; opacity: 0.4;"></i>
                                Belum ada target belajar yang ditentukan.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </main>

</body>
</html>
