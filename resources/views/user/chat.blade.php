<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages &amp; Exchanges - SkillSwap</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark.png') }}">
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --bg-main: #0c0822;
            --bg-sidebar: #100b2c;
            --bg-card: #15103a;
            --bg-card-inner: #0d0928;
            --bg-chat-pane: #120d31;
            --border-card: rgba(255, 255, 255, 0.07);
            --border-card-hover: rgba(124, 92, 255, 0.38);
            
            --primary: #7c5cff;
            --primary-hover: #6c4af5;
            --primary-light: rgba(124, 92, 255, 0.16);
            --primary-border: rgba(124, 92, 255, 0.35);
            
            --accent: #2fd8a0;
            --accent-light: rgba(47, 216, 160, 0.14);
            --accent-border: rgba(47, 216, 160, 0.35);
            
            --warning: #f5b942;
            --danger: #ff5c7a;
            
            --text-main: #ffffff;
            --text-muted: #8e8bb3;
            --text-sub: #b3aed8;
            
            --radius-card: 18px;
            --radius-pill: 999px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-main);
            height: 100vh;
            display: flex;
            overflow: hidden;
        }

        /* ================= SIDEBAR ================= */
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
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.35);
        }
        .user-brand-title {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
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
            padding: 0.72rem 1rem;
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

        /* ================= MAIN CONTAINER ================= */
        .user-main {
            margin-left: 250px;
            flex-grow: 1;
            height: 100vh;
            display: flex;
            flex-direction: column;
            width: calc(100% - 250px);
            overflow: hidden;
        }

        /* ================= TOPBAR ================= */
        .user-topbar {
            height: 68px;
            padding: 0 2.25rem;
            border-bottom: 1px solid var(--border-card);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--bg-main);
            z-index: 90;
            flex-shrink: 0;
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
            background: #1c154a;
        }
        .topbar-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }
        .topbar-pill-lvl {
            background: rgba(124, 92, 255, 0.22);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 0.22rem 0.65rem;
            border-radius: var(--radius-pill);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            letter-spacing: 0.03em;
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
            top: 7px;
            right: 7px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--danger);
            box-shadow: 0 0 6px var(--danger);
        }

        /* ================= CHAT LAYOUT WRAPPER ================= */
        .chat-layout {
            display: flex;
            height: calc(100vh - 68px);
            width: 100%;
            overflow: hidden;
        }

        /* ================= LEFT PANE: CONVERSATIONS & CONNECTIONS ================= */
        .chat-left-pane {
            width: 380px;
            background: var(--bg-chat-pane);
            border-right: 1px solid var(--border-card);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            overflow: hidden;
            padding: 1.25rem;
        }

        /* Search Bar */
        .search-box-wrap {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .search-box-wrap i {
            position: absolute;
            left: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        .search-input {
            width: 100%;
            background: #0c0822;
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 999px;
            color: #fff;
            padding: 0.65rem 1rem 0.65rem 2.6rem;
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }
        .search-input:focus {
            border-color: var(--primary);
        }
        .search-input::placeholder {
            color: #656185;
        }

        /* Active Connections Section */
        .section-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.65rem;
        }
        .section-title {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
        }
        .badge-count {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #d1c4ff;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.15rem 0.55rem;
            border-radius: var(--radius-pill);
        }
        .connections-empty-text {
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .connections-empty-text a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: color 0.15s;
        }
        .connections-empty-text a:hover {
            text-decoration: underline;
        }

        /* Active Connections Carousel/Row */
        .connections-carousel {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            overflow-x: auto;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .connection-avatar-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.35rem;
            cursor: pointer;
            text-decoration: none;
            flex-shrink: 0;
        }
        .conn-avatar-box {
            position: relative;
            width: 44px;
            height: 44px;
        }
        .conn-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 2px solid var(--primary-border);
            object-fit: cover;
        }
        .conn-online-dot {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: var(--accent);
            border: 2px solid var(--bg-chat-pane);
        }
        .conn-name {
            font-size: 0.72rem;
            color: #d1c4ff;
            font-weight: 600;
            max-width: 52px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* All Discussions Section */
        .discussions-wrapper {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            overflow: hidden;
        }

        /* Empty State in Left Pane (Mockup exact) */
        .discussions-empty-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1.5rem;
            margin: auto 0;
        }
        .empty-chat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.03);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.15rem;
            color: #655e8c;
            font-size: 1.5rem;
        }
        .empty-chat-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.4rem;
        }
        .empty-chat-desc {
            font-size: 0.82rem;
            color: var(--text-muted);
            max-width: 260px;
            line-height: 1.5;
            margin-bottom: 1.4rem;
        }
        .btn-discover-pill {
            background: linear-gradient(135deg, #4f46e5, #7c5cff);
            color: #fff;
            padding: 0.6rem 1.4rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.35);
            transition: all 0.2s ease;
        }
        .btn-discover-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(124, 92, 255, 0.5);
            color: #fff;
        }

        /* Populated Discussions List */
        .conversation-list {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            overflow-y: auto;
            flex-grow: 1;
            padding-right: 4px;
        }
        .conv-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }
        .conv-item:hover {
            background: rgba(124, 92, 255, 0.08);
        }
        .conv-item.active {
            background: rgba(124, 92, 255, 0.16);
            border-color: var(--primary-border);
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.15);
        }
        .conv-avatar-box {
            position: relative;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
        }
        .conv-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--primary-border);
        }
        .conv-info {
            flex-grow: 1;
            min-width: 0;
        }
        .conv-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .conv-name {
            font-size: 0.9rem;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .conv-time {
            font-size: 0.72rem;
            color: var(--text-muted);
            white-space: nowrap;
        }
        .conv-snippet {
            font-size: 0.78rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ================= RIGHT PANE: ACTIVE CHAT OR PLACEHOLDER ================= */
        .chat-right-pane {
            flex-grow: 1;
            background: var(--bg-main);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        /* Placeholder Centered (Mockup exact) */
        .chat-placeholder-center {
            margin: auto;
            text-align: center;
            padding: 2rem;
            max-width: 540px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .circle-icon-outer {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            border: 2px dashed rgba(124, 92, 255, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 35px rgba(124, 92, 255, 0.22);
            margin-bottom: 1.75rem;
        }
        .circle-icon-inner {
            width: 66px;
            height: 66px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4f46e5, #7c5cff);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.75rem;
            box-shadow: 0 4px 16px rgba(124, 92, 255, 0.4);
        }
        .placeholder-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.01em;
            margin-bottom: 0.65rem;
        }
        .placeholder-desc {
            font-size: 0.88rem;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 1.75rem;
        }
        .btn-outline-users {
            background: rgba(124, 92, 255, 0.06);
            border: 1px solid rgba(124, 92, 255, 0.4);
            color: #e0e7ff;
            padding: 0.7rem 1.6rem;
            border-radius: var(--radius-pill);
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            transition: all 0.2s ease;
        }
        .btn-outline-users:hover {
            background: rgba(124, 92, 255, 0.18);
            border-color: var(--primary);
            color: #fff;
            transform: translateY(-1px);
        }

        /* Active Chat View */
        .chat-active-header {
            height: 68px;
            padding: 0 1.75rem;
            border-bottom: 1px solid var(--border-card);
            background: var(--bg-chat-pane);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .active-user-meta {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .active-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid var(--primary);
            object-fit: cover;
        }
        .active-user-name {
            font-size: 0.95rem;
            font-weight: 800;
            color: #fff;
        }
        .active-user-status {
            font-size: 0.74rem;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .chat-messages-container {
            flex-grow: 1;
            padding: 1.5rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .chat-bubble {
            max-width: 65%;
            padding: 0.85rem 1.15rem;
            border-radius: 16px;
            font-size: 0.88rem;
            line-height: 1.5;
            position: relative;
            word-wrap: break-word;
        }
        .chat-bubble.sent {
            align-self: flex-end;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            color: #fff;
            border-bottom-right-radius: 4px;
        }
        .chat-bubble.received {
            align-self: flex-start;
            background: #1c154a;
            color: #e0e7ff;
            border-bottom-left-radius: 4px;
            border: 1px solid var(--border-card);
        }
        .bubble-time {
            font-size: 0.68rem;
            opacity: 0.75;
            margin-top: 4px;
            text-align: right;
        }

        /* Message Input Bar */
        .chat-input-bar {
            padding: 1rem 1.5rem;
            background: var(--bg-chat-pane);
            border-top: 1px solid var(--border-card);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-shrink: 0;
        }
        .chat-input-field {
            flex-grow: 1;
            background: #0c0822;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 999px;
            color: #fff;
            padding: 0.75rem 1.25rem;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }
        .chat-input-field:focus {
            border-color: var(--primary);
        }
        .btn-send-msg {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.05rem;
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.4);
            transition: all 0.2s ease;
        }
        .btn-send-msg:hover {
            background: var(--primary-hover);
            transform: scale(1.05);
        }

        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; width: 100%; }
            .chat-left-pane { width: 100%; }
            .chat-right-pane { display: none; }
            .chat-layout.show-active .chat-left-pane { display: none; }
            .chat-layout.show-active .chat-right-pane { display: flex; }
        }
    </style>
</head>
<body>

    <!-- ================= LEFT SIDEBAR ================= -->
    <aside class="user-sidebar">
        <a href="{{ url('/') }}" class="user-brand">
            <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap" style="height: 30px; width: auto; object-fit: contain; filter: drop-shadow(0 2px 8px rgba(124, 92, 255, 0.4));">
            <span class="user-brand-title">Skill<span style="color: var(--primary);">Swap</span></span>
        </a>

        <ul class="user-nav-list">
            <li class="user-nav-item">
                <a href="{{ route('user.dashboard') }}" class="user-nav-link">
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
                    <i class="fas fa-bolt" style="color: var(--warning);"></i>
                    <span>Skill Battle 1v1</span>
                </a>
            </li>
            <li class="user-nav-item">
                <a href="{{ route('user.chat') }}" class="user-nav-link active">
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
            @if(isset($user) && $user && $user->isAdmin())
                <li class="user-nav-item" style="margin-top: 1rem;">
                    <a href="{{ url('/admin') }}" class="user-nav-link" style="border: 1px dashed var(--primary-border); color: #c7b9ff;">
                        <i class="fas fa-user-shield" style="color: var(--primary);"></i>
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

    <!-- ================= MAIN SECTION ================= -->
    <main class="user-main">
        <!-- Topbar -->
        <header class="user-topbar">
            <div class="topbar-left">
                <i class="fas fa-bars" style="color: var(--text-muted); cursor: pointer;" id="sidebarToggle"></i>
                <img src="{{ $user->avatar ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80' }}" class="topbar-avatar" alt="Avatar">
                <div class="topbar-title">
                    <span>Messages &amp; Exchanges</span>
                    <span class="topbar-pill-lvl">
                        <i class="fas fa-bolt" style="color: var(--warning);"></i> LVL {{ $user->level ?? 1 }}
                    </span>
                </div>
            </div>

            <div class="topbar-right">
                <div class="icon-btn" title="Notifikasi">
                    <i class="fas fa-bell"></i>
                    <span class="badge-dot"></span>
                </div>
                <div class="icon-btn" title="Pengaturan">
                    <i class="fas fa-cog"></i>
                </div>
                <a href="{{ route('user.profile') }}" class="icon-btn" title="Profile Saya">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </header>

        <!-- 2-Pane Chat Layout -->
        <div class="chat-layout {{ $selectedConversation ? 'show-active' : '' }}">
            
            <!-- ================= LEFT PANE: CONVERSATIONS & CONNECTIONS ================= -->
            <div class="chat-left-pane">
                
                <!-- Search Box -->
                <div class="search-box-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="convSearchInput" class="search-input" placeholder="Search conversations..." oninput="filterConversations(this.value)">
                </div>

                <!-- Section: ACTIVE CONNECTIONS -->
                <div class="section-header-row">
                    <span class="section-title">ACTIVE CONNECTIONS</span>
                    <span class="badge-count">{{ $activeConnections->count() }}</span>
                </div>

                @if($activeConnections->isEmpty())
                    <p class="connections-empty-text">
                        Belum ada koneksi aktif. Buat pertukaran di <a href="{{ route('user.discover') }}">Discover</a>.
                    </p>
                @else
                    <div class="connections-carousel">
                        @foreach($activeConnections as $conn)
                            <a href="{{ route('user.chat.start', $conn->id) }}" class="connection-avatar-item" title="{{ $conn->name }}">
                                <div class="conn-avatar-box">
                                    <img src="{{ $conn->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="conn-avatar" alt="{{ $conn->name }}">
                                    @if($conn->is_online)
                                        <span class="conn-online-dot"></span>
                                    @endif
                                </div>
                                <span class="conn-name">{{ explode(' ', $conn->name)[0] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Section: ALL DISCUSSIONS -->
                <div class="discussions-wrapper">
                    <div class="section-header-row">
                        <span class="section-title">ALL DISCUSSIONS ({{ $conversations->count() }})</span>
                    </div>

                    @if($conversations->isEmpty())
                        <!-- Empty State in Left Pane (Mockup exact) -->
                        <div class="discussions-empty-box">
                            <div class="empty-chat-icon">
                                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#5d5786" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                                </svg>
                            </div>
                            <h4 class="empty-chat-title">Belum ada percakapan</h4>
                            <p class="empty-chat-desc">Temukan partner ideal di halaman Discover untuk mulai mengobrol.</p>
                            <a href="{{ route('user.discover') }}" class="btn-discover-pill">
                                <i class="fas fa-check-circle"></i>
                                <span>Buka Discover</span>
                            </a>
                        </div>
                    @else
                        <!-- List of Conversations -->
                        <div class="conversation-list" id="conversationsContainer">
                            @foreach($conversations as $conv)
                                @php
                                    $partner = ($user && $conv->user_one_id === $user->id) ? $conv->userTwo : $conv->userOne;
                                    $lastMsg = $conv->messages->first();
                                    $isActive = $selectedConversation && $selectedConversation->id === $conv->id;
                                @endphp
                                <a href="{{ route('user.chat', ['conversation_id' => $conv->id]) }}" class="conv-item {{ $isActive ? 'active' : '' }}" data-name="{{ strtolower($partner->name ?? '') }}">
                                    <div class="conv-avatar-box">
                                        <img src="{{ $partner->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="conv-avatar" alt="Avatar">
                                        @if($partner && $partner->is_online)
                                            <span class="conn-online-dot"></span>
                                        @endif
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-row">
                                            <span class="conv-name">{{ $partner->name ?? 'Pengguna SkillSwap' }}</span>
                                            <span class="conv-time">{{ $conv->last_message_at ? $conv->last_message_at->format('H:i') : '' }}</span>
                                        </div>
                                        <div class="conv-snippet">
                                            {{ $lastMsg ? $lastMsg->body : 'Belum ada pesan terkirim.' }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            <!-- ================= RIGHT PANE: ACTIVE CHAT OR PLACEHOLDER ================= -->
            <div class="chat-right-pane">
                
                @if(!$selectedConversation)
                    <!-- Empty State in Right Pane (Mockup exact) -->
                    <div class="chat-placeholder-center">
                        <div class="circle-icon-outer">
                            <div class="circle-icon-inner">
                                <i class="fas fa-comment-dots"></i>
                            </div>
                        </div>

                        <h2 class="placeholder-title">Pilih percakapan untuk mulai mengobrol</h2>
                        <p class="placeholder-desc">
                            Pilih salah satu teman diskusi di panel kiri, atau klik avatar pada koneksi aktif untuk memulai pertukaran ilmu dan ide baru.
                        </p>

                        <a href="{{ route('user.discover') }}" class="btn-outline-users">
                            <i class="fas fa-users"></i>
                            <span>Temukan Partner di Discover</span>
                        </a>
                    </div>
                @else
                    <!-- Active Conversation Feed -->
                    @php
                        $activePartner = ($user && $selectedConversation->user_one_id === $user->id) ? $selectedConversation->userTwo : $selectedConversation->userOne;
                    @endphp
                    <div class="chat-active-header">
                        <div class="active-user-meta">
                            <img src="{{ $activePartner->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="active-user-avatar" alt="Avatar">
                            <div>
                                <div class="active-user-name">{{ $activePartner->name ?? 'Pengguna SkillSwap' }}</div>
                                <div class="active-user-status">
                                    <span class="status-dot-pulse" style="width: 6px; height: 6px;"></span>
                                    <span>{{ $activePartner->is_online ? 'Sedang Online' : 'Aktif' }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <a href="{{ route('user.chat') }}" class="btn-outline-users" style="padding: 0.45rem 1rem; font-size: 0.78rem;">
                                <i class="fas fa-times"></i> Tutup
                            </a>
                        </div>
                    </div>

                    <!-- Messages Feed -->
                    <div class="chat-messages-container" id="chatFeed">
                        @forelse($activeMessages as $msg)
                            @php $isMe = ($user && $msg->sender_id === $user->id); @endphp
                            <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}">
                                <div>{{ $msg->body }}</div>
                                <div class="bubble-time">{{ $msg->created_at ? $msg->created_at->format('H:i') : '' }}</div>
                            </div>
                        @empty
                            <div style="text-align: center; color: var(--text-muted); margin: auto; font-size: 0.85rem;">
                                Mulai percakapan pertamamu dengan {{ $activePartner->name ?? 'mitra' }}! 💬
                            </div>
                        @endforelse
                    </div>

                    <!-- Input Bar -->
                    <form id="chatSendForm" action="{{ route('user.chat.send') }}" method="POST" class="chat-input-bar">
                        @csrf
                        <input type="hidden" name="conversation_id" value="{{ $selectedConversation->id }}">
                        <input type="text" name="body" id="chatBodyInput" class="chat-input-field" placeholder="Ketik pesan..." required autocomplete="off">
                        <button type="submit" class="btn-send-msg" title="Kirim Pesan">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                @endif

            </div>

        </div>
    </main>

    <script>
        // Search Filter for Discussions
        function filterConversations(val) {
            const query = val.toLowerCase().trim();
            const items = document.querySelectorAll('.conv-item');
            items.forEach(item => {
                const name = item.dataset.name || '';
                const text = item.textContent.toLowerCase();
                if (name.includes(query) || text.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Auto Scroll Chat to Bottom
        const chatFeed = document.getElementById('chatFeed');
        if (chatFeed) {
            chatFeed.scrollTop = chatFeed.scrollHeight;
        }

        // AJAX Send Message for smooth UX
        const chatSendForm = document.getElementById('chatSendForm');
        if (chatSendForm) {
            chatSendForm.addEventListener('submit', function(e) {
                const input = document.getElementById('chatBodyInput');
                const text = input.value.trim();
                if (!text) {
                    e.preventDefault();
                    return;
                }

                // Smooth immediate bubble
                const bubble = document.createElement('div');
                bubble.className = 'chat-bubble sent';
                const now = new Date();
                const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
                bubble.innerHTML = `<div>${escapeHtml(text)}</div><div class="bubble-time">${timeStr}</div>`;
                chatFeed.appendChild(bubble);
                chatFeed.scrollTop = chatFeed.scrollHeight;
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>

