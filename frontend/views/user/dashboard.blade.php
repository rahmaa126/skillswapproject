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

    <script>
        try {
            if (localStorage.getItem('skillswap_welcome_banner_closed') === 'true') {
                document.documentElement.classList.add('hide-welcome-banner');
            }
        } catch (e) {}
    </script>
    <style>
        .hide-welcome-banner #welcomeAlertBanner,
        .hide-welcome-banner .alert-mint-banner {
            display: none !important;
        }
    </style>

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
            position: relative;
            overflow: hidden;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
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
            flex-shrink: 0;
        }
        .alert-mint-close-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 1.4rem;
            line-height: 1;
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .alert-mint-close-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
            transform: scale(1.1);
        }
        .alert-mint-close-btn:active {
            transform: scale(0.95);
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
            padding: 0.4rem 1rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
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

        /* Duolingo Practice Arena & 3-Line Filter Dropdown Styles */
        .practice-filter-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 0.85rem;
            position: relative;
        }
        .practice-search-wrap {
            position: relative;
            flex: 1;
        }
        .practice-search-input {
            width: 100%;
            background: rgba(12, 8, 34, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.09);
            color: #fff;
            border-radius: 10px;
            padding: 0.54rem 0.9rem 0.54rem 2.25rem;
            font-size: 0.8rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }
        .practice-search-input:focus {
            border-color: var(--accent);
        }
        .filter-dropdown-wrap {
            position: relative;
            flex-shrink: 0;
        }
        .btn-filter-lines {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: rgba(124, 92, 255, 0.14);
            border: 1px solid rgba(124, 92, 255, 0.32);
            color: #e2dcf7;
            border-radius: 10px;
            padding: 0.52rem 0.85rem;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .btn-filter-lines:hover,
        .btn-filter-lines.open {
            background: rgba(124, 92, 255, 0.24);
            border-color: var(--primary);
            color: #fff;
        }
        .filter-dropdown-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 245px;
            max-height: 260px;
            overflow-y: auto;
            background: #17113e;
            border: 1px solid rgba(124, 92, 255, 0.42);
            border-radius: 12px;
            padding: 0.35rem;
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.65);
            z-index: 200;
            display: none;
        }
        .filter-dropdown-menu.show {
            display: block;
        }
        .filter-dropdown-item {
            width: 100%;
            text-align: left;
            background: transparent;
            border: none;
            color: #cbd5e1;
            padding: 0.55rem 0.75rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            transition: all 0.15s ease;
        }
        .filter-dropdown-item:hover {
            background: rgba(124, 92, 255, 0.14);
            color: #fff;
        }
        .filter-dropdown-item.active {
            background: rgba(47, 216, 160, 0.15);
            color: #2fd8a0;
            font-weight: 700;
        }
        .practice-skills-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            margin-top: 0.25rem;
            max-height: 360px;
            overflow-y: auto;
            padding-right: 4px;
        }
        .practice-skills-list::-webkit-scrollbar,
        .filter-dropdown-menu::-webkit-scrollbar { width: 5px; }
        .practice-skills-list::-webkit-scrollbar-thumb,
        .filter-dropdown-menu::-webkit-scrollbar-thumb { background: rgba(124, 92, 255, 0.35); border-radius: 5px; }

        /* Dashboard Add Skill Modal */
        .dash-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(8, 5, 24, 0.82);
            backdrop-filter: blur(10px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .dash-modal-card {
            background: #140e36;
            border: 1px solid rgba(124, 92, 255, 0.35);
            border-radius: 20px;
            width: 100%;
            max-width: 560px;
            max-height: calc(100vh - 2rem);
            padding: 1.5rem;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.65);
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .dash-skill-pick-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0.8rem;
            margin-bottom: 0.35rem;
            border-radius: 10px;
            border: 1px solid transparent;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.025);
            transition: all 0.15s ease;
        }
        .dash-skill-pick-item:hover {
            background: rgba(124, 92, 255, 0.12);
            border-color: rgba(124, 92, 255, 0.3);
        }
        .dash-skill-pick-item.selected {
            background: rgba(124, 92, 255, 0.22);
            border-color: var(--primary);
        }
        .practice-skill-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            padding: 0.9rem 1.1rem;
            transition: all 0.2s ease;
            gap: 1rem;
        }
        .practice-skill-card:hover {
            border-color: rgba(47, 216, 160, 0.35);
            background: rgba(47, 216, 160, 0.035);
            transform: translateY(-1px);
        }
        .practice-skill-info {
            flex: 1;
            min-width: 0;
        }
        .practice-skill-badges {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.3rem;
            font-size: 0.68rem;
            font-weight: 700;
            flex-wrap: wrap;
        }
        .badge-cat-level {
            background: rgba(124, 92, 255, 0.18);
            color: #c4b5fd;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            letter-spacing: 0.5px;
            border: 1px solid rgba(124, 92, 255, 0.3);
        }
        .badge-streak-xp {
            color: #f5b942;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
        }
        .practice-skill-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .btn-practice-pill {
            background: linear-gradient(135deg, #2fd8a0, #20b885);
            color: #07251d;
            border: none;
            padding: 0.5rem 1.15rem;
            border-radius: var(--radius-pill);
            font-size: 0.8rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            box-shadow: 0 4px 14px rgba(47, 216, 160, 0.25);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            white-space: nowrap;
            text-decoration: none;
        }
        .btn-practice-pill:hover {
            transform: scale(1.04);
            box-shadow: 0 6px 20px rgba(47, 216, 160, 0.4);
            filter: brightness(1.08);
        }

        /* Modal Overlay ala Duolingo */
        .duo-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(8, 5, 24, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .duo-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .duo-container {
            width: 100%;
            max-width: 820px;
            min-height: 580px;
            background: #130e33;
            border: 1px solid rgba(124, 92, 255, 0.25);
            border-radius: 24px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7), 0 0 40px rgba(124, 92, 255, 0.12);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
            transform: scale(0.96) translateY(10px);
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .duo-overlay.active .duo-container {
            transform: scale(1) translateY(0);
        }

        /* Duolingo Modal Header */
        .duo-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            padding: 1.25rem 1.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            background: rgba(255, 255, 255, 0.015);
        }
        .duo-close-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .duo-close-btn:hover {
            background: rgba(255, 92, 122, 0.2);
            border-color: rgba(255, 92, 122, 0.4);
            color: #ff5c7a;
        }
        .duo-progress-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .duo-progress-track {
            background: rgba(255, 255, 255, 0.08);
            height: 12px;
            border-radius: 999px;
            overflow: hidden;
            position: relative;
        }
        .duo-progress-bar {
            height: 100%;
            width: 12.5%;
            background: linear-gradient(90deg, #7c5cff, #2fd8a0);
            border-radius: 999px;
            transition: width 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        }
        .duo-progress-bar::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 4px;
            right: 4px;
            height: 3px;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 999px;
        }
        .duo-progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 700;
        }
        .duo-skill-badge {
            background: rgba(47, 216, 160, 0.15);
            border: 1px solid rgba(47, 216, 160, 0.3);
            color: #2fd8a0;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            flex-shrink: 0;
            max-width: 190px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Duolingo Arena Body */
        .duo-body {
            flex: 1;
            padding: 2rem 2.25rem 1.5rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .duo-subhead {
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 1px;
            color: #a78bfa;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .duo-question-title {
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1.45;
            color: #fff;
            margin-bottom: 1.75rem;
        }
        .duo-options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .duo-option-card {
            background: rgba(255, 255, 255, 0.03);
            border: 2px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 1.1rem 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            user-select: none;
            position: relative;
        }
        .duo-option-card:hover {
            border-color: rgba(124, 92, 255, 0.45);
            background: rgba(124, 92, 255, 0.06);
            transform: translateY(-2px);
        }
        .duo-option-key {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--text-muted);
            flex-shrink: 0;
            transition: all 0.2s;
        }
        .duo-option-text {
            font-size: 0.92rem;
            font-weight: 600;
            color: #e2e8f0;
            line-height: 1.4;
            flex: 1;
        }
        /* Selected State */
        .duo-option-card.selected {
            border-color: #7c5cff;
            background: rgba(124, 92, 255, 0.16);
            box-shadow: 0 0 16px rgba(124, 92, 255, 0.25);
        }
        .duo-option-card.selected .duo-option-key {
            background: #7c5cff;
            color: #fff;
            border-color: #7c5cff;
        }
        /* Correct State */
        .duo-option-card.correct {
            border-color: #2fd8a0 !important;
            background: rgba(47, 216, 160, 0.18) !important;
            box-shadow: 0 0 18px rgba(47, 216, 160, 0.3) !important;
        }
        .duo-option-card.correct .duo-option-key {
            background: #2fd8a0 !important;
            color: #07251d !important;
            border-color: #2fd8a0 !important;
        }
        /* Wrong State */
        .duo-option-card.wrong {
            border-color: #ff5c7a !important;
            background: rgba(255, 92, 122, 0.18) !important;
            box-shadow: 0 0 18px rgba(255, 92, 122, 0.3) !important;
        }
        .duo-option-card.wrong .duo-option-key {
            background: #ff5c7a !important;
            color: #fff !important;
            border-color: #ff5c7a !important;
        }

        /* Duolingo Bottom Action Bar & Instant Feedback */
        .duo-footer {
            padding: 1.25rem 2rem;
            background: #0f0b2a;
            border-top: 2px solid rgba(255, 255, 255, 0.06);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .duo-footer.state-correct {
            background: linear-gradient(135deg, rgba(47, 216, 160, 0.16), rgba(15, 11, 42, 0.95));
            border-top: 2px solid #2fd8a0;
        }
        .duo-footer.state-wrong {
            background: linear-gradient(135deg, rgba(255, 92, 122, 0.16), rgba(15, 11, 42, 0.95));
            border-top: 2px solid #ff5c7a;
        }
        .duo-footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }
        .duo-feedback-panel {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }
        .duo-feedback-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .icon-correct {
            background: rgba(47, 216, 160, 0.2);
            color: #2fd8a0;
            border: 2px solid #2fd8a0;
        }
        .icon-wrong {
            background: rgba(255, 92, 122, 0.2);
            color: #ff5c7a;
            border: 2px solid #ff5c7a;
        }
        .duo-feedback-text h4 {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: 0.2rem;
        }
        .duo-feedback-text p {
            font-size: 0.85rem;
            color: #cbd5e1;
            line-height: 1.35;
        }
        .title-correct { color: #2fd8a0; }
        .title-wrong { color: #ff5c7a; }

        .duo-btn-action {
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            border: none;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 160px;
            justify-content: center;
        }
        .duo-btn-action.disabled {
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.3);
            cursor: not-allowed;
            pointer-events: none;
        }
        .duo-btn-action.ready {
            background: #7c5cff;
            color: #fff;
            box-shadow: 0 4px 15px rgba(124, 92, 255, 0.35);
        }
        .duo-btn-action.ready:hover {
            background: #6d4aff;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 92, 255, 0.45);
        }
        .duo-btn-action.btn-next-correct {
            background: #2fd8a0;
            color: #07251d;
            box-shadow: 0 4px 15px rgba(47, 216, 160, 0.35);
        }
        .duo-btn-action.btn-next-correct:hover {
            filter: brightness(1.08);
            transform: translateY(-2px);
        }
        .duo-btn-action.btn-next-wrong {
            background: #ff5c7a;
            color: #fff;
            box-shadow: 0 4px 15px rgba(255, 92, 122, 0.35);
        }
        .duo-btn-action.btn-next-wrong:hover {
            filter: brightness(1.08);
            transform: translateY(-2px);
        }

        /* Results Screen */
        .duo-result-card {
            text-align: center;
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .duo-trophy-ring {
            width: 86px;
            height: 86px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(245, 185, 66, 0.2), rgba(124, 92, 255, 0.2));
            border: 2px solid #f5b942;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #f5b942;
            margin-bottom: 1.25rem;
            box-shadow: 0 0 30px rgba(245, 185, 66, 0.3);
            animation: bounceTrophy 1.2s infinite alternate ease-in-out;
        }
        @keyframes bounceTrophy {
            from { transform: translateY(0); }
            to { transform: translateY(-8px); }
        }
        .duo-result-title {
            font-size: 1.75rem;
            font-weight: 900;
            color: #fff;
            margin-bottom: 0.4rem;
        }
        .duo-result-subtitle {
            font-size: 0.92rem;
            color: var(--text-muted);
            margin-bottom: 2rem;
        }
        .duo-stats-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
            width: 100%;
            max-width: 520px;
            margin-bottom: 2rem;
        }
        .duo-stat-box {
            background: rgba(255, 255, 255, 0.035);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 1.1rem 0.75rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.25rem;
        }
        .duo-stat-highlight {
            border-color: rgba(47, 216, 160, 0.4);
            background: rgba(47, 216, 160, 0.08);
        }
        .duo-stat-num {
            font-size: 1.5rem;
            font-weight: 900;
            color: #fff;
        }
        .duo-stat-lbl {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
        }
        .duo-btn-claim {
            background: linear-gradient(135deg, #2fd8a0, #7c5cff);
            color: #fff;
            border: none;
            padding: 0.9rem 2.5rem;
            border-radius: 999px;
            font-size: 1.05rem;
            font-weight: 900;
            cursor: pointer;
            box-shadow: 0 6px 25px rgba(47, 216, 160, 0.35);
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            transition: all 0.25s;
        }
        .duo-btn-claim:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 30px rgba(47, 216, 160, 0.5);
            filter: brightness(1.1);
        }

        @media (max-width: 768px) {
            .duo-options-grid { grid-template-columns: 1fr; }
            .duo-stats-row { grid-template-columns: 1fr; gap: 0.6rem; }
            .duo-header { padding: 1rem 1.25rem; }
            .duo-body { padding: 1.25rem 1.25rem 1rem; }
            .duo-footer-inner { flex-direction: column; align-items: stretch; gap: 1rem; }
            .duo-btn-action { width: 100%; }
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
                <a href="{{ route('user.chat') }}" class="user-nav-link" style="justify-content: space-between;">
                    <span style="display: inline-flex; align-items: center; gap: 0.75rem;">
                        <i class="fas fa-comment-dots"></i>
                        <span>Chat</span>
                    </span>
                    @if(isset($unreadChatCount) && $unreadChatCount > 0)
                        <span style="background: linear-gradient(135deg, #ec4899, #7c5cff); color: #fff; font-size: 0.68rem; font-weight: 800; padding: 2px 7px; border-radius: 999px; box-shadow: 0 0 8px rgba(236, 72, 153, 0.5);">{{ $unreadChatCount > 99 ? '99+' : $unreadChatCount }}</span>
                    @endif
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
            <div id="welcomeAlertBanner" class="alert-mint-banner">
                <div style="display: flex; align-items: center;">
                    <div class="alert-mint-icon">
                        <i class="fas fa-check"></i>
                    </div>
                    <span>Halo {{ $user->name }}, selamat datang di SkillSwap!</span>
                </div>
                <button type="button" class="alert-mint-close-btn" onclick="(function(btn){ const banner = btn.closest('#welcomeAlertBanner') || btn.closest('.alert-mint-banner') || document.getElementById('welcomeAlertBanner'); if (banner) { banner.style.transition='opacity 0.2s ease, transform 0.2s ease, max-height 0.25s ease'; banner.style.opacity='0'; banner.style.transform='translateY(-6px)'; setTimeout(function() { banner.style.display='none'; banner.remove(); }, 200); } try { localStorage.setItem('skillswap_welcome_banner_closed', 'true'); sessionStorage.setItem('welcome_banner_dismissed', 'true'); document.documentElement.classList.add('hide-welcome-banner'); } catch(e){} })(this);" title="Tutup pemberitahuan" aria-label="Tutup pemberitahuan">
                    <i class="fas fa-times" style="font-size: 0.95rem; pointer-events: none;"></i>
                </button>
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
                        <div class="stat-val" id="statXpPoints">{{ number_format($user->xp) }} <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">XP</span></div>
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
                                <h3 id="statLevelTitle" style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.2rem;">
                                    LEVEL {{ $user->level }} – {{ $user->xp_tier >= 200 ? 'Master' : ($user->xp_tier >= 100 ? 'Expert' : 'Newcomer') }}
                                </h3>
                                <p style="color: var(--text-muted); font-size: 0.82rem;">Tingkatkan level dengan menyelesaikan sesi swap & battle</p>
                            </div>
                        </div>
                        <div id="statLevelFraction" style="font-weight: 800; font-size: 1rem;">
                            {{ $user->xp % 300 }} / 300 XP
                        </div>
                    </div>

                    <div class="progress-track">
                        <div id="levelProgressBar" class="progress-fill" style="width: {{ min(100, round((($user->xp % 300) / 300) * 100)) }}%; transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);"></div>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <span id="statLevelPercent">{{ round((($user->xp % 300) / 300) * 100) }}% menuju Level {{ $user->level + 1 }}</span>
                        <span id="statXpRemaining">{{ 300 - ($user->xp % 300) }} XP tersisa</span>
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
                        <button type="button" class="btn-add-pill btn-add-purple" onclick="openDashAddSkillModal('teach')">
                            + Tambah
                        </button>
                    </div>

                    <div style="min-height: 70px; display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        @forelse($user->teachSkills as $ts)
                            <span class="skill-chip" style="display: inline-flex; align-items: center; gap: 0.45rem;">
                                <i class="fas fa-check text-accent" style="color: var(--accent);"></i>
                                <span>{{ $ts->name }}</span>
                                <span style="font-size: 0.66rem; background: rgba(124, 92, 255, 0.2); color: #c4b5fd; padding: 0.12rem 0.45rem; border-radius: 999px; font-weight: 700;">{{ $ts->category?->name ?? 'Umum' }}</span>
                            </span>
                        @empty
                            <div style="width: 100%; text-align: center; padding: 1rem 0; color: var(--text-muted); font-size: 0.85rem;">
                                <i class="fas fa-plus-circle mb-1" style="font-size: 1.2rem; display: block; opacity: 0.4;"></i>
                                Belum ada keahlian mengajar yang ditambahkan.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Skill yang Ingin Dipelajari & Latihan -->
                <div class="card-panel">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; gap: 0.75rem;">
                        <div>
                            <h4 style="font-size: 1.05rem; font-weight: 800; display: flex; align-items: center; gap: 0.4rem;">
                                <i class="fas fa-graduation-cap text-accent" style="color: var(--accent); font-size: 0.95rem;"></i> Skill yang Ingin Dipelajari
                            </h4>
                            <p style="font-size: 0.78rem; color: var(--text-muted);">Skill target belajar dari profilmu siap dilatih dengan kuis interaktif</p>
                        </div>
                        <button type="button" class="btn-add-pill btn-add-mint" onclick="openDashAddSkillModal('learn')">
                            + Tambah
                        </button>
                    </div>

                    @php
                        $dashCategories = ($categories ?? collect())->pluck('name')->values();
                        $userLearnCategories = $user->learnSkills->pluck('category.name')->filter()->unique()->values();
                        $practiceFilterCats = $userLearnCategories->count() > 0 ? $userLearnCategories : $dashCategories;
                    @endphp

                    @if($user->learnSkills->count() > 0)
                        <div class="practice-filter-row">
                            <div class="practice-search-wrap">
                                <i class="fas fa-search" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.78rem;"></i>
                                <input type="text" id="dashPracticeSearchInput" class="practice-search-input" placeholder="Cari skill target belajar..." onkeyup="filterDashPracticeSkills()">
                            </div>

                            <div class="filter-dropdown-wrap" id="dashPracticeFilterWrap">
                                <button type="button" class="btn-filter-lines" id="dashPracticeFilterBtn" onclick="toggleDashPracticeFilterMenu(event)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                        <line x1="3" y1="6" x2="21" y2="6"></line>
                                        <line x1="6" y1="12" x2="18" y2="12"></line>
                                        <line x1="10" y1="18" x2="14" y2="18"></line>
                                    </svg>
                                    <span id="dashPracticeFilterLabel">Semua Kategori</span>
                                    <i class="fas fa-chevron-down" style="font-size: 0.65rem; opacity: 0.75;"></i>
                                </button>
                                <div class="filter-dropdown-menu" id="dashPracticeFilterMenu">
                                    <button type="button" class="filter-dropdown-item active" data-cat="Semua" onclick="setDashPracticeCategory('Semua', 'Semua Kategori')">
                                        <span>Semua Kategori</span>
                                        <i class="fas fa-check text-xs"></i>
                                    </button>
                                    @foreach($practiceFilterCats as $catName)
                                        <button type="button" class="filter-dropdown-item" data-cat="{{ $catName }}" onclick="setDashPracticeCategory('{{ addslashes($catName) }}', '{{ addslashes($catName) }}')">
                                            <span>{{ $catName }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="practice-skills-list" id="dashPracticeSkillsList">
                            @foreach($user->learnSkills as $ls)
                                @php $catName = $ls->category?->name ?? 'Umum'; @endphp
                                <div class="practice-skill-card dash-practice-item" data-name="{{ strtolower($ls->name) }}" data-category="{{ $catName }}">
                                    <div class="practice-skill-info">
                                        <div class="practice-skill-badges">
                                            <span class="badge-cat-level">{{ $catName }}</span>
                                            <span class="badge-streak-xp"><i class="fas fa-fire mr-1" style="color: #f5b942;"></i> 10 Soal • +150 XP</span>
                                        </div>
                                        <h5 class="practice-skill-title">{{ $ls->name }}</h5>
                                    </div>
                                    <button type="button" class="btn-practice-pill" onclick="openDuolingoPractice({{ $ls->id }}, '{{ addslashes($ls->name) }}', '{{ addslashes($catName) }}')">
                                        <i class="fas fa-bolt"></i> Latih Skill
                                    </button>
                                </div>
                            @endforeach

                            <div id="dashPracticeEmptyMsg" style="display: none; text-align: center; padding: 1.5rem; color: var(--text-muted); font-size: 0.85rem;">
                                <i class="fas fa-search" style="font-size: 1.4rem; margin-bottom: 0.4rem; display: block; opacity: 0.45;"></i>
                                Tidak ada target belajar yang cocok pada kategori/pencarian ini.
                            </div>
                        </div>
                    @else
                        <div style="text-align: center; padding: 1.75rem 1rem; color: var(--text-muted); font-size: 0.86rem; background: rgba(12, 8, 34, 0.35); border: 1px dashed rgba(255, 255, 255, 0.1); border-radius: 14px;">
                            <i class="fas fa-graduation-cap mb-2" style="font-size: 1.6rem; display: block; color: var(--accent); opacity: 0.65;"></i>
                            Belum ada target belajar yang dipilih di profil.<br>
                            <span style="font-size: 0.78rem; opacity: 0.8;">Klik <strong>+ Tambah</strong> di atas atau atur melalui halaman Profil untuk mulai berlatih.</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </main>

    <!-- Duolingo-Style Arena Modal Overlay -->
    <div id="duolingoModal" class="duo-overlay" aria-hidden="true">
        <div class="duo-container">
            <!-- Header Modal -->
            <div class="duo-header">
                <button type="button" class="duo-close-btn" onclick="confirmExitPractice()" title="Tutup Arena">
                    <i class="fas fa-times"></i>
                </button>
                <div class="duo-progress-col">
                    <div class="duo-progress-track">
                        <div id="duoProgressBar" class="duo-progress-bar" style="width: 12.5%;"></div>
                    </div>
                    <div class="duo-progress-labels">
                        <span id="duoProgressCounter">Soal 1 dari 8</span>
                        <span id="duoXpCounter">+0 XP</span>
                    </div>
                </div>
                <div id="duoSkillBadge" class="duo-skill-badge">
                    <i class="fas fa-bolt"></i>
                    <span id="duoSkillBadgeText">Skill Arena</span>
                </div>
            </div>

            <!-- Body Container -->
            <div id="duoBody" class="duo-body">
                <!-- Quiz Area -->
                <div id="duoQuizView">
                    <div class="duo-subhead">
                        <i class="fas fa-lightbulb"></i> <span id="duoQuestionCategory">STUDI KASUS & KONSEP</span>
                    </div>
                    <h2 id="duoQuestionTitle" class="duo-question-title">Memuat pertanyaan tantangan...</h2>
                    <div id="duoOptionsGrid" class="duo-options-grid">
                        <!-- 4 Option Cards injected by JS -->
                    </div>
                </div>

                <!-- Results / Victory Area -->
                <div id="duoResultView" style="display: none;">
                    <div class="duo-result-card">
                        <div class="duo-trophy-ring">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h2 class="duo-result-title">Latihan Selesai! 🎉</h2>
                        <p class="duo-result-subtitle">Kamu telah menyelesaikan tantangan pemahaman dengan gemilang.</p>

                        <div class="duo-stats-row">
                            <div class="duo-stat-box">
                                <span class="duo-stat-num" id="resAccuracy">8/8</span>
                                <span class="duo-stat-lbl">Jawaban Benar</span>
                            </div>
                            <div class="duo-stat-box duo-stat-highlight">
                                <span class="duo-stat-num" id="resXp" style="color: #2fd8a0;">+120 XP</span>
                                <span class="duo-stat-lbl">XP Profesional</span>
                            </div>
                            <div class="duo-stat-box">
                                <span class="duo-stat-num" id="resAccuracyPct">100%</span>
                                <span class="duo-stat-lbl">Akurasi</span>
                            </div>
                        </div>

                        <button type="button" id="btnClaimRewards" class="duo-btn-claim" onclick="claimPracticeRewards()">
                            <i class="fas fa-sparkles"></i> Klaim XP & Selesai
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Bar & Instant Feedback (Duolingo Style) -->
            <div id="duoFooter" class="duo-footer">
                <div class="duo-footer-inner">
                    <div id="duoFeedbackPanel" class="duo-feedback-panel" style="display: none;">
                        <div id="duoFeedbackIcon" class="duo-feedback-icon icon-correct">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="duo-feedback-text">
                            <h4 id="duoFeedbackTitle" class="title-correct">Tepat sekali!</h4>
                            <p id="duoFeedbackDesc">Penjelasan jawaban ini sangat tepat dan relevan.</p>
                        </div>
                    </div>

                    <div style="margin-left: auto;">
                        <button type="button" id="duoActionBtn" class="duo-btn-action disabled" disabled onclick="handleDuoAction()">
                            Periksa Jawaban
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Duolingo Arena JavaScript Engine -->
    <script>
        // Quiz State
        let duoState = {
            skillId: null,
            skillName: '',
            categoryName: '',
            questions: [],
            currentIndex: 0,
            selectedOption: null,
            isAnswerChecked: false,
            correctCount: 0,
            earnedXp: 0,
            baseXpPerCorrect: 15,
            completionBonusXp: 0,
            isSubmitting: false
        };

        // Web Audio Synthesizer (Zero-latency instant Duolingo sound effects)
        let audioCtx = null;
        function getAudioContext() {
            if (!audioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) {
                    audioCtx = new AudioContextClass();
                }
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            return audioCtx;
        }

        function playTone(freq, type = 'sine', duration = 0.15, startTime = 0, gainLevel = 0.15) {
            try {
                const ctx = getAudioContext();
                if (!ctx) return;
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();

                osc.type = type;
                osc.frequency.setValueAtTime(freq, ctx.currentTime + startTime);

                gain.gain.setValueAtTime(gainLevel, ctx.currentTime + startTime);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + startTime + duration);

                osc.connect(gain);
                gain.connect(ctx.destination);

                osc.start(ctx.currentTime + startTime);
                osc.stop(ctx.currentTime + startTime + duration);
            } catch (e) {
                // Audio synthesis optional fail-safe
            }
        }

        function playAudioSuccess() {
            // Bright cheerful chime: C5 -> E5 -> G5 -> C6
            playTone(523.25, 'triangle', 0.12, 0.00, 0.2);
            playTone(659.25, 'triangle', 0.12, 0.08, 0.2);
            playTone(783.99, 'triangle', 0.14, 0.16, 0.22);
            playTone(1046.50, 'sine', 0.25, 0.24, 0.25);
        }

        function playAudioWrong() {
            // Low soft buzz
            playTone(220.0, 'sawtooth', 0.18, 0.00, 0.14);
            playTone(185.0, 'sawtooth', 0.25, 0.14, 0.14);
        }

        function playAudioVictory() {
            // Triumphant Fanfare
            playTone(523.25, 'sine', 0.14, 0.0, 0.25);
            playTone(659.25, 'sine', 0.14, 0.12, 0.25);
            playTone(783.99, 'sine', 0.14, 0.24, 0.25);
            playTone(1046.50, 'triangle', 0.45, 0.36, 0.3);
        }

        // Smart Client-side Questions Generator (Zero-fail fallback)
        function generateClientFallbackQuestions(skillName) {
            const lower = (skillName || '').toLowerCase();
            let questions = [];

            // 1. Bahasa Jepang (Prioritas dicek lebih dulu dari bahasa umum)
            if (lower.includes('jepang') || lower.includes('japan') || lower.includes('nihon') || lower.includes('jlpt') || lower.includes('keigo') || lower.includes('kanji') || lower.includes('kaiwa')) {
                questions = [
                    {
                        question: 'Dalam konteks bahasa Jepang profesional (Keigo), bentuk bahasa yang digunakan untuk merendahkan tindakan diri sendiri dengan hormat disebut:',
                        options: [
                            'Kenjougo (謙譲語 - Bahasa Merendah)',
                            'Sonkeigo (尊敬語 - Bahasa Menghormati Lawan)',
                            'Tameguchi (タメ口 - Bahasa Kasual)',
                            'Teineigo (丁寧語 - Bahasa Sopan Biasa)'
                        ],
                        correct_option: 0,
                        explanation: 'Kenjougo dipakai saat berbicara tentang tindakan diri sendiri atau pihak internal di hadapan klien/atasan demi meninggikan posisi lawan bicara.'
                    },
                    {
                        question: "Perbedaan fungsi mendasar antara partikel 'は (wa)' dan 'が (ga)' dalam tata bahasa Jepang adalah:",
                        options: [
                            "'は' menandai topik pembicaraan umum, sedangkan 'が' menegaskan subjek spesifik informasi baru",
                            "'は' hanya dipakai untuk kata benda mati, sedangkan 'が' untuk makhluk hidup",
                            "'が' menandai objek penderita, sedangkan 'は' menandai keterangan tempat",
                            "Kedua partikel tersebut identik 100% dan bebas ditukar tanpa mengubah nuansa"
                        ],
                        correct_option: 0,
                        explanation: "Partikel 'wa' berfungsi sebagai penanda topik kalimat, sedangkan 'ga' menekankan subjek yang menjadi fokus informasi baru."
                    },
                    {
                        question: "Ungkapan salam etika kerja yang paling lazim disampaikan kepada rekan kantor saat menyelesaikan pekerjaan harian adalah:",
                        options: [
                            "'Otsukaresama desu' (お疲れ様です)",
                            "'Gokurousama desu' (hanya dari atasan ke bawahan)",
                            "'Sayounara' (perpisahan jangka panjang)",
                            "'Oyasuminasai' (selamat tidur)"
                        ],
                        correct_option: 0,
                        explanation: "'Otsukaresama desu' adalah bentuk penghargaan kesopanan standar antar-rekan kerja di lingkungan profesional Jepang."
                    },
                    {
                        question: "Konjugasi kata kerja bentuk 'Te' (Te-form) dalam bahasa Jepang memiliki fungsi utama untuk:",
                        options: [
                            'Menghubungkan dua atau lebih aktivitas berurutan dan meminta bantuan sopan (~te kudasai)',
                            'Menyatakan bentuk lampau negatif mutlak',
                            'Mengubah kata kerja menjadi kata sifat murni',
                            'Menyatakan larangan kasar tanpa rasa hormat'
                        ],
                        correct_option: 0,
                        explanation: "Bentuk Te sangat fleksibel untuk menghubungkan klausa aksi, memohon bantuan sopan, maupun menyatakan kegiatan yang sedang berlangsung (~te iru)."
                    },
                    {
                        question: "Frasa 'Sumimasen' (すみません) dalam komunikasi sehari-hari masyarakat Jepang memiliki multi-makna berupa:",
                        options: [
                            'Permintaan maaf sopan, ucapan terima kasih atas bantuan, dan permisi memanggil seseorang',
                            'Hanya berarti selamat tinggal di malam hari',
                            'Penolakan tegas tanpa kompromi terhadap penawaran',
                            'Pernyataan setuju mutlak dalam perjanjian bisnis'
                        ],
                        correct_option: 0,
                        explanation: "'Sumimasen' mencerminkan budaya kerendahan hati Jepang yang dapat berarti permisi, maaf merepotkan, sekaligus terima kasih."
                    },
                    {
                        question: "Konsep 'Aizuchi' (相槌) dalam percakapan interpersonal bahasa Jepang merujuk pada:",
                        options: [
                            "Ujaran respons aktif mengangguk (seperti 'sou desu ne', 'naruhodo') untuk menunjukkan kita menyimak pembicara",
                            'Memotong pembicaraan orang lain secara tiba-tiba',
                            'Berbicara dengan volume sangat keras di depan umum',
                            'Teknik membaca cepat karakter Kanji tanpa suara'
                        ],
                        correct_option: 0,
                        explanation: 'Aizuchi adalah etika mendengarkan aktif yang sangat krusial dalam budaya percakapan Jepang agar lawan bicara merasa didengarkan.'
                    },
                    {
                        question: "Partikel akhir 'ね (ne)' dan 'よ (yo)' memiliki nuansa fungsi yang berbeda, yaitu:",
                        options: [
                            "'ね' mencari kesepakatan/konfirmasi bersama, sedangkan 'yo' menyampaikan informasi baru yang belum diketahui lawan bicara",
                            "'ね' menyatakan amarah, sedangkan 'yo' menyatakan kesedihan",
                            "'yo' hanya digunakan wanita, sedangkan 'ne' khusus pria",
                            "Keduanya penanda kalimat tanya formal masa lampau"
                        ],
                        correct_option: 0,
                        explanation: "'Ne' setara dengan tag question ('bukan?'), sedangkan 'Yo' menegaskan pernyataan informatif kepada lawan bicara."
                    },
                    {
                        question: 'Sistem aksara Katakana dalam bahasa Jepang utamanya diperuntukkan bagi:',
                        options: [
                            'Transkripsi kata serapan bahasa asing (gairaigo), nama orang asing, dan istilah ilmiah onomatope',
                            'Menuliskan partikel gramatikal kalimat asli Jepang',
                            'Penulisan naskah hukum tradisional kekaisaran',
                            'Khusus menulis angka matematika dan kalender'
                        ],
                        correct_option: 0,
                        explanation: 'Katakana difungsikan khusus untuk menyerap kosakata luar negeri (seperti Pasokon, Terebi, Koushuu) dan istilah ilmiah.'
                    }
                ];
            }
            // 2. Bahasa Inggris & Business English (100% murni bahasa Inggris, tanpa soal bahasa lain)
            else if (lower.includes('inggris') || lower.includes('english') || lower.includes('grammar') || lower.includes('toefl') || lower.includes('ielts') || lower.includes('conversation') || lower.includes('percakapan')) {
                questions = [
                    {
                        question: 'Pilihlah kalimat dengan struktur tata bahasa baku paling tepat untuk konteks korespondensi email profesional:',
                        options: [
                            "I look forward to hearing from you at your earliest convenience.",
                            "I wait you send me message quickly as soon.",
                            "Looking forward hear you soon very fast.",
                            "I am expect your reply letter right now."
                        ],
                        correct_option: 0,
                        explanation: "Frasa 'I look forward to hearing...' adalah standar kesopanan resmi internasional yang menggunakan gerund (-ing) setelah preposisi 'to'."
                    },
                    {
                        question: 'Dalam percakapan bisnis, frasa mana yang paling elegan untuk menyampaikan ketidaksetujuan secara sopan (polite disagreement)?',
                        options: [
                            "I see your point, however, have we considered this perspective...",
                            "You are completely wrong about this idea.",
                            "That makes no sense at all in our company.",
                            "I refuse to listen to that suggestion."
                        ],
                        correct_option: 0,
                        explanation: 'Menghargai argumen lawan sebelum mengemukakan perspektif berbeda adalah etika diplomasi bahasa yang sangat dianjurkan.'
                    },
                    {
                        question: "Kapan penggunaan 'Present Perfect Tense' (have/has + V3) paling tepat diaplikasikan?",
                        options: [
                            'Menyatakan peristiwa masa lampau yang efek atau relevansinya masih berlangsung hingga saat ini',
                            'Menyatakan rencana yang pasti dilakukan tepat 5 tahun mendatang',
                            'Menjelaskan peristiwa sejarah yang telah selesai berabad-abad lalu dengan tahun spesifik',
                            'Menjelaskan rutinitas sehari-hari setiap pagi'
                        ],
                        correct_option: 0,
                        explanation: 'Present perfect menghubungkan masa lalu dengan kondisi saat ini tanpa perlu menyebutkan waktu spesifik terjadinya kejadian.'
                    },
                    {
                        question: "Istilah 'False Friends' dalam pembelajaran bahasa asing merujuk pada:",
                        options: [
                            'Kata dalam bahasa asing yang bunyinya mirip dengan bahasa ibu namun memiliki arti yang jauh berbeda',
                            'Rekan belajar yang tidak mau diajak berlatih berbicara',
                            'Aplikasi kamus digital yang terjemahannya tidak akurat',
                            'Idiom kuno yang sudah tidak digunakan masyarakat asli'
                        ],
                        correct_option: 0,
                        explanation: 'False Friends (cognates palsu) sering memicu kesalahpahaman karena bentuk kata menyerupai kata lokal tetapi maknanya bertolak belakang.'
                    },
                    {
                        question: 'Manakah pilihan kata penghubung (connector) yang menyatakan hubungan sebab-akibat formal?',
                        options: [
                            "'Consequently' (Oleh karena itu)",
                            "'Nevertheless' (Meskipun demikian)",
                            "'On the contrary' (Sebaliknya)",
                            "'Furthermore' (Selain itu)"
                        ],
                        correct_option: 0,
                        explanation: "'Consequently' dan 'Therefore' menandai kesimpulan logis yang diakibatkan oleh pernyataan sebelumnya."
                    },
                    {
                        question: "Metode 'Shadowing' dalam mengasah kefasihan berbicara (fluency) dilakukan dengan cara:",
                        options: [
                            'Mendengarkan penutur asli dan langsung menirukan intonasi serta ucapannya secara bersamaan',
                            'Menghafal 50 kata per hari tanpa pernah mendengarkan suaranya',
                            'Membaca teks di dalam hati dengan mata tertutup',
                            'Merekam suara sendiri tanpa pernah mendengarkan referensi standar'
                        ],
                        correct_option: 0,
                        explanation: 'Shadowing melatih memori otot bibir dan otak dalam memproduksi ritme serta intonasi bicara alami layaknya penutur asli.'
                    },
                    {
                        question: 'Ketika ingin meminta klarifikasi sopan atas penjelasan rekan kerja di meeting internasional, kalimat manakah yang paling santun dan profesional?',
                        options: [
                            "'Could you please clarify what you mean by that point?'",
                            "'What did you just say? I cannot hear.'",
                            "'Repeat yourself once more quickly.'",
                            "'Your voice was weird, say it again.'"
                        ],
                        correct_option: 0,
                        explanation: "Kalimat 'Could you please clarify...' menyampaikan permohonan kejelasan dengan nada konstruktif tanpa menyalahkan pembicara."
                    },
                    {
                        question: "Makna dari ungkapan idiomatik bahasa Inggris 'Hit the nail on the head' adalah:",
                        options: [
                            'Menyatakan atau menjelaskan sesuatu secara tepat sasaran dan akurat',
                            'Mengalami cedera saat bekerja di lapangan pertukangan',
                            'Gagal menyelesaikan target pekerjaan tepat waktu',
                            'Membuat keributan di ruang rapat'
                        ],
                        correct_option: 0,
                        explanation: "Idiom 'Hit the nail on the head' berarti persis mengenai sasaran pokok atau menyampaikan kebenaran secara tepat."
                    }
                ];
            }
            // 3. Bahasa / Linguistik Umum
            else if (lower.includes('bahasa') || lower.includes('language') || lower.includes('linguistik') || lower.includes('polyglot')) {
                questions = [
                    {
                        question: "Dalam teori pemerolehan bahasa (Second Language Acquisition), konsep 'Comprehensible Input' oleh Stephen Krashen bermakna:",
                        options: [
                            'Materi bahasa yang berada sedikit di atas tingkat kemampuan saat ini (i+1) dan dapat dipahami melalui konteks',
                            'Menghafal kamus 1.000 halaman secara berurutan',
                            'Hanya mendengarkan percakapan yang 100% sudah dikuasai',
                            'Mempelajari rumus tata bahasa teoretis tanpa mendengarkan audio'
                        ],
                        correct_option: 0,
                        explanation: "Konsep input i+1 memastikan otak menerima tantangan baru yang terukur dengan bantuan konteks alami."
                    },
                    {
                        question: "Manfaat utama dari metode Spaced Repetition System (SRS) dalam retensi kosakata baru adalah:",
                        options: [
                            'Mengulang kembali kosakata pada interval waktu yang semakin renggang sebelum memori sempat terlupa',
                            'Menghafal kata sekali saja selama 5 jam tanpa henti',
                            'Menghapus kata-kata sulit dari daftar belajar',
                            'Menulis kosakata berulang kali di kertas dalam satu malam'
                        ],
                        correct_option: 0,
                        explanation: 'SRS memaksimalkan efisiensi kurva memori Ebbinghaus agar memori jangka pendek berpindah menjadi memori jangka panjang.'
                    },
                    {
                        question: "Dalam konteks percakapan komunikatif, pendekatan apa yang paling efektif saat lupa kata tertentu (vocabulary gap)?",
                        options: [
                            'Melakukan parafrase atau mendeskripsikan karakteristik konsep tersebut secara lugas (circumlocution)',
                            'Langsung menghentikan percakapan dan pergi meninggalkan lawan bicara',
                            'Menggunakan bahasa daerah tanpa memberi petunjuk apapun',
                            'Menolak melanjutkan sesi diskusi'
                        ],
                        correct_option: 0,
                        explanation: 'Teknik circumlocution (parafrase deskriptif) adalah tanda kematangan komunikator dalam menjaga kelancaran alur dialog.'
                    },
                    {
                        question: "Penerapan konsep 'Chunking' atau 'Collocations' dalam mempelajari bahasa asing dilakukan melalui:",
                        options: [
                            'Mempelajari kelompok kata yang lazim bersanding bersamaan (contoh: heavy rain, make a decision)',
                            'Menghafal kata per kata secara terisolasi tanpa contoh kalimat',
                            'Menganalisis fonetik huruf per huruf secara acak',
                            'Membaca teks dari belakang ke depan'
                        ],
                        correct_option: 0,
                        explanation: 'Mengingat collocations mempercepat respon berbicara otomatis karena otak memanggil frasa utuh, bukan merakit kata demi kata.'
                    },
                    {
                        question: "Keseimbangan antara 'Fluency' (Kelancaran) dan 'Accuracy' (Ketepatan) dalam tahap belajar berbicara sebaiknya disikapi dengan:",
                        options: [
                            'Memprioritaskan kelancaran penyampaian pesan terlebih dahulu, lalu menyempurnakan ketepatan tata bahasa secara bertahap',
                            'Berhenti bicara sama sekali sampai tata bahasa 100% sempurna tanpa cela',
                            'Hanya fokus pada aksen tanpa mempedulikan arti kalimat',
                            'Mengabaikan pesan lawan bicara asalkan berbicara cepat'
                        ],
                        correct_option: 0,
                        explanation: 'Komunikasi berfokus pada transfer makna. Keberanian berbicara membangun kepercayaan diri sebelum pemolesan tata bahasa.'
                    },
                    {
                        question: "Fenomena 'Language Transfer' atau 'L1 Interference' dalam belajar bahasa baru terjadi ketika:",
                        options: [
                            'Struktur tata bahasa atau pelafalan bahasa ibu secara tidak sadar diterapkan ke bahasa target yang dipelajari',
                            'Seorang penutur melupakan bahasa ibunya sendiri',
                            'Kemampuan bahasa kedua meningkat dua kali lipat dalam sehari',
                            'Aplikasi penerjemah berhenti berfungsi saat digunakan'
                        ],
                        correct_option: 0,
                        explanation: 'Interferensi bahasa ibu wajar terjadi dan dapat diatasi dengan latihan mendengarkan input alami yang konsisten.'
                    },
                    {
                        question: "Teknik imersi bahasa (Language Immersion) mandiri dapat dilakukan secara praktis di rumah dengan cara:",
                        options: [
                            'Mengubah bahasa antarmuka gadget, menonton berita bahasa target, dan aktif berlatih di platform barter keahlian',
                            'Membeli buku mahal namun tidak pernah membukanya',
                            'Hanya belajar 10 menit sebulan sekali saat ujian tiba',
                            'Menghindari komunikasi dengan orang lain'
                        ],
                        correct_option: 0,
                        explanation: 'Mengkondisikan lingkungan sekitar dengan bahasa target mempercepat pembiasaan telinga dan alam bawah sadar.'
                    },
                    {
                        question: "Menurut 'Output Hypothesis' (Merrill Swain), proses mencoba memproduksi bahasa (berbicara & menulis) penting karena:",
                        options: [
                            'Memaksa pembelajar menyadari celah pengetahuan (noticing the gap) dan menguji hipotesis tata bahasanya sendiri',
                            'Menghilangkan kebutuhan akan materi bacaan',
                            'Menjamin pembelajar langsung lancar tanpa perlu koreksi',
                            'Membuat belajar menjadi jauh lebih santai tanpa perlu berpikir'
                        ],
                        correct_option: 0,
                        explanation: 'Output aktif memicu proses kognitif mendalam yang menyadarkan bagian mana yang belum benar-benar dikuasai.'
                    }
                ];
            } else if (lower.includes('figma') || lower.includes('desain') || lower.includes('ui') || lower.includes('canva')) {
                questions = [
                    {
                        question: `Dalam perancangan antarmuka ${skillName}, apa fungsi utama fitur 'Auto Layout'?`,
                        options: [
                            'Membuat komponen responsif otomatis menyesuaikan panjang konten teks dan padding',
                            'Mengubah warna gambar secara acak sesuai palet warna',
                            'Mengompres ukuran file vektor agar lebih ringan',
                            'Menghubungkan frame halaman secara langsung ke server hosting'
                        ],
                        correct_option: 0,
                        explanation: 'Auto Layout memungkinkan frame menyesuaikan ukuran dan jarak antar elemen secara dinamis ketika teks bertambah atau berkurang.'
                    },
                    {
                        question: 'Prinsip hierarki visual mana yang paling krusial untuk memandu mata pengguna ke tombol tindakan utama (Call-to-Action)?',
                        options: [
                            'Kontras warna yang kuat, ukuran lebih dominan, dan ruang negatif (whitespace)',
                            'Memberikan teks sepanjang mungkin agar informasi sangat detail',
                            'Menggunakan animasi kedip berulang tanpa henti',
                            'Menempatkan tombol persis di sudut tersembunyi layar'
                        ],
                        correct_option: 0,
                        explanation: 'Kontras tinggi, skala ukuran terukur, dan whitespace yang cukup membuat elemen penting langsung dikenali tanpa distraksi visual.'
                    },
                    {
                        question: 'Format warna apa yang wajib dipilih saat mendesain karya visual untuk tampilan layar digital?',
                        options: [
                            'RGB (Red, Green, Blue)',
                            'CMYK (Cyan, Magenta, Yellow, Black)',
                            'Pantone Spot Color',
                            'Grayscale 1-Bit'
                        ],
                        correct_option: 0,
                        explanation: 'Layar perangkat digital memancarkan cahaya berbasis RGB, sedangkan CMYK ditujukan untuk media cetak tinta fisik.'
                    },
                    {
                        question: "Apa manfaat utama menerapkan 'Design System' dan Master Component?",
                        options: [
                            'Menjaga konsistensi antarmuka produk dan mempercepat alur kerja kolaborasi tim',
                            'Menghilangkan kebutuhan programmer dalam membuat kode aplikasi',
                            'Membatasi desainer agar tidak bisa mencoba ide warna baru',
                            'Membuat ukuran file desain menjadi 0 kilobyte'
                        ],
                        correct_option: 0,
                        explanation: 'Komponen yang dapat digunakan kembali memastikan seluruh tombol, input, dan tipografi tetap konsisten serta mudah diperbarui secara serentak.'
                    },
                    {
                        question: 'Berapa rasio kontras warna minimal antara teks dan latar belakang menurut standar aksesibilitas WCAG Level AA?',
                        options: [
                            'Minimal 4.5:1 untuk teks normal agar terbaca dengan nyaman',
                            '1:1 agar warna menyatu lembut dengan latar belakang',
                            '100:1 dengan hanya menggunakan warna putih hitam mutlak',
                            'Bebas bergantung pada preferensi artistik tanpa standar'
                        ],
                        correct_option: 0,
                        explanation: 'Standar WCAG Level AA merekomendasikan rasio kontras minimal 4.5:1 untuk teks biasa demi kenyamanan pembaca.'
                    },
                    {
                        question: "Dalam alur UI/UX, apa perbedaan mendasar antara 'Wireframe' dan 'High-Fidelity Prototype'?",
                        options: [
                            'Wireframe fokus pada struktur & layout dasar, prototype menyajikan visual akhir dan interaksi nyata',
                            'Wireframe adalah produk yang sudah dipublikasikan ke Play Store',
                            'Prototype tidak memiliki warna sama sekali sedangkan wireframe sangat berwarna',
                            'Wireframe hanya digambar oleh manajer proyek'
                        ],
                        correct_option: 0,
                        explanation: 'Wireframe adalah kerangka struktural sederhana, sedangkan prototype menyimulasikan pengalaman produk sesungguhnya.'
                    },
                    {
                        question: "Apa fungsi utama Grid System 8pt dalam desain antarmuka digital modern?",
                        options: [
                            'Menjaga konsistensi ritme spasi, proporsi, dan keselarasan antar komponen',
                            'Membatasi kreativitas desainer agar tampilan selalu kaku',
                            'Menambah ukuran file gambar secara otomatis',
                            'Menghapus margin dan padding pada halaman'
                        ],
                        correct_option: 0,
                        explanation: 'Sistem grid 8pt memastikan konsistensi matematis antar elemen visual dan mempermudah kolaborasi dengan developer.'
                    },
                    {
                        question: "Kaidah 'Fitts Law' dalam desain interaksi UX menyatakan bahwa:",
                        options: [
                            'Waktu untuk mencapai target berbanding lurus dengan jarak dan berbanding terbalik dengan ukuran target',
                            'Semakin banyak pilihan tombol, pengguna akan semakin cepat memutuskan',
                            'Warna biru selalu menghasilkan konversi penjualan tertinggi',
                            'Pengguna membaca halaman web dari bawah ke atas secara melingkar'
                        ],
                        correct_option: 0,
                        explanation: 'Semakin besar ukuran target sentuh dan semakin dekat posisinya dari jangkauan ibu jari, semakin cepat dan mudah target tersebut diklik.'
                    }
                ];
            } else {
                questions = [
                    {
                        question: `Dalam mendalami keahlian ${skillName}, fondasi utama yang paling menentukan keberhasilan jangka panjang adalah:`,
                        options: [
                            'Pemahaman konsep inti secara fundamental dan latihan terstruktur berkelanjutan',
                            'Menghafal trik instan tanpa memahami latar belakang teorinya',
                            'Membeli perlengkapan termahal sebelum mulai belajar',
                            'Menghindari evaluasi hasil karya dari mentor berpengalaman'
                        ],
                        correct_option: 0,
                        explanation: 'Penguasaan dasar konseptual yang kuat memungkinkan Anda beradaptasi dengan variasi kasus baru secara mandiri dan percaya diri.'
                    },
                    {
                        question: "Strategi 'Deliberate Practice' (Latihan Terarah) menekankan pada:",
                        options: [
                            'Berlatih pada batas kemampuan dengan fokus spesifik memperbaiki kelemahan di bawah bimbingan umpan balik objektif',
                            'Mengulang-ulang tugas yang sudah sangat mudah tanpa tantangan baru',
                            'Berlatih hanya saat suasana hati sedang ingin saja',
                            'Melakukan aktivitas secara multitasking tanpa konsentrasi mendalam'
                        ],
                        correct_option: 0,
                        explanation: 'Latihan terarah menuntut konsentrasi penuh pada aspek spesifik yang perlu ditingkatkan untuk melompati titik stagnasi kemampuan.'
                    },
                    {
                        question: `Ketika menghadapi studi kasus kompleks pada ${skillName}, langkah awal pemecahan masalah yang paling bijak adalah:`,
                        options: [
                            'Mendekomposisi masalah besar menjadi bagian-bagian kecil yang lebih mudah dikelola (Divide and Conquer)',
                            'Langsung menerapkan kesimpulan pertama yang terlintas tanpa analisis',
                            'Menyalahkan kondisi eksternal dan menunda pekerjaan',
                            'Mengerjakan semua aspek sekaligus secara serampangan'
                        ],
                        correct_option: 0,
                        explanation: 'Memecah masalah menjadi modul-modul kecil mempermudah identifikasi akar penyebab dan perumusan solusi sistematis.'
                    },
                    {
                        question: 'Bagaimana cara terbaik mengukur kemajuan nyata (milestone) dalam proses pembelajaran keahlian ini?',
                        options: [
                            'Membuat portofolio proyek riil yang dapat dipresentasikan dan diuji coba oleh orang lain',
                            'Mengumpulkan sertifikat kehadiran seminar tanpa pernah mempraktikkannya',
                            'Menghitung jumlah jam belajar tanpa menghasilkan output nyata',
                            'Membandingkan diri secara negatif dengan orang lain di media sosial'
                        ],
                        correct_option: 0,
                        explanation: 'Portofolio berbasis hasil nyata adalah bukti konkret kompetensi yang diakui oleh komunitas profesional dan industri.'
                    },
                    {
                        question: "Penerapan konsep 'Feedback Loop' yang sehat dalam komunitas pertukaran skill berfungsi untuk:",
                        options: [
                            'Memperoleh kritik membangun secara berkala guna mengoreksi kekeliruan sebelum menjadi kebiasaan buruk',
                            'Mencari pujian semata untuk menaikkan rasa bangga diri',
                            'Memperdebatkan perbedaan gaya belajar tanpa arah yang jelas',
                            'Menolak masukan orang lain karena merasa sudah paling paham'
                        ],
                        correct_option: 0,
                        explanation: 'Umpan balik yang cepat dan jujur dari rekan swap memangkas waktu belajar dan mempertajam kualitas eksekusi.'
                    },
                    {
                        question: "Prinsip 'Pareto 80/20' saat mempelajari keahlian baru menyarankan kita untuk:",
                        options: [
                            'Mengidentifikasi 20% prinsip utama yang menghasilkan 80% dampak hasil terbesar di lapangan',
                            'Hanya mengerjakan 20% dari seluruh tugas yang diberikan mentor',
                            'Menghabiskan 80% waktu untuk beristirahat santai',
                            'Membaca 80 buku sekaligus dalam satu malam'
                        ],
                        correct_option: 0,
                        explanation: 'Fokus pada 20% pilar keterampilan paling esensial akan mempercepat kemampuan Anda berkarya secara produktif.'
                    },
                    {
                        question: "Sikap mental 'Growth Mindset' saat mengalami kegagalan atau kesalahan dalam sesi latihan adalah:",
                        options: [
                            'Memandang kesalahan sebagai data berharga untuk belajar dan menyempurnakan strategi berikutnya',
                            'Menganggap diri memang tidak berbakat dan langsung menyerah',
                            'Menyembunyikan kesalahan dari mentor agar tidak ditegur',
                            'Menolak mencoba kembali tugas yang serupa di masa depan'
                        ],
                        correct_option: 0,
                        explanation: 'Kegagalan adalah bagian tak terpisahkan dari kurva belajar yang justru memperkuat ketahanan mental dan keahlian.'
                    },
                    {
                        question: 'Dalam ekosistem SkillSwap, cara paling efektif untuk menguji apakah Anda benar-benar telah menguasai keahlian ini adalah:',
                        options: [
                            'Mampu mengajarkannya kembali kepada orang lain dengan bahasa sederhana dan mudah dipahami (Feynman Technique)',
                            'Menyimpan seluruh pengetahuan untuk diri sendiri agar tidak tersaingi',
                            'Menggunakan istilah-istilah rumit agar terdengar sangat ahli di depan pemula',
                            'Menghindari sesi pertukaran ilmu bersama komunitas'
                        ],
                        correct_option: 0,
                        explanation: 'Teknik Feynman membuktikan bahwa jika Anda mampu menjelaskan suatu konsep secara sederhana kepada orang lain, berarti Anda telah memahaminya secara mendalam.'
                    }
                ];
            }

            // Shuffle options for realism
            return questions.map((q, idx) => {
                const correctText = q.options[q.correct_option];
                const shuffledOpts = [...q.options].sort(() => Math.random() - 0.5);
                const newCorrectIdx = shuffledOpts.indexOf(correctText);

                return {
                    id: 2000 + idx + 1,
                    question: q.question,
                    options: shuffledOpts,
                    correct_option: newCorrectIdx !== -1 ? newCorrectIdx : 0,
                    explanation: q.explanation,
                    points: 15,
                    difficulty: 'medium'
                };
            });
        }

        // Open Arena Modal & Fetch Questions
        async function openDuolingoPractice(skillId, skillName, categoryName = 'Universal') {
            duoState.skillId = skillId;
            duoState.skillName = skillName || 'Keahlian Umum';
            duoState.categoryName = categoryName;
            duoState.questions = [];
            duoState.currentIndex = 0;
            duoState.selectedOption = null;
            duoState.isAnswerChecked = false;
            duoState.correctCount = 0;
            duoState.earnedXp = 0;
            duoState.isSubmitting = false;

            const modal = document.getElementById('duolingoModal');
            const quizView = document.getElementById('duoQuizView');
            const resultView = document.getElementById('duoResultView');
            const badgeText = document.getElementById('duoSkillBadgeText');
            const qTitle = document.getElementById('duoQuestionTitle');
            const optGrid = document.getElementById('duoOptionsGrid');

            badgeText.textContent = duoState.skillName;
            quizView.style.display = 'block';
            resultView.style.display = 'none';
            qTitle.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Menyiapkan 8 soal latihan AI...';
            optGrid.innerHTML = '';

            resetFooterToIdle();
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';

            // Fetch from backend (Using relative/origin URL to prevent cross-origin session mismatch)
            try {
                let url = (window.location.origin || '') + '/practice/questions';
                const params = new URLSearchParams();
                params.append('_t', Date.now());
                if (skillId) params.append('skill_id', skillId);
                if (skillName) params.append('skill_name', skillName);
                if (categoryName) params.append('category_name', categoryName);
                if (params.toString()) url += '?' + params.toString();

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error(`Server status ${response.status}`);
                }

                const data = await response.json();
                if (data && data.questions && data.questions.length > 0) {
                    duoState.questions = data.questions;
                    renderCurrentQuestion();
                } else {
                    throw new Error('Pertanyaan kosong');
                }
            } catch (err) {
                console.warn('Backend fetch notice, activating intelligent fallback questions:', err);
                duoState.questions = generateClientFallbackQuestions(duoState.skillName);
                if (!duoState.questions || duoState.questions.length === 0) {
                    duoState.questions = generateClientFallbackQuestions('Umum');
                }
                renderCurrentQuestion();
            }
        }

        function retryDuolingoQuestions() {
            openDuolingoPractice(duoState.skillId, duoState.skillName, duoState.categoryName);
        }

        function escapeQuotes(str) {
            return (str || '').replace(/'/g, "\\'");
        }

        // Render Question at currentIndex
        function renderCurrentQuestion() {
            if (!duoState.questions || duoState.questions.length === 0) {
                duoState.questions = generateClientFallbackQuestions(duoState.skillName);
            }
            const total = duoState.questions.length || 8;
            const current = duoState.questions[duoState.currentIndex] || duoState.questions[0];
            if (!current) return;

            duoState.selectedOption = null;
            duoState.isAnswerChecked = false;

            // Update Progress Header
            const progressPct = Math.round(((duoState.currentIndex) / total) * 100);
            document.getElementById('duoProgressBar').style.width = Math.max(12.5, progressPct) + '%';
            document.getElementById('duoProgressCounter').textContent = `Soal ${duoState.currentIndex + 1} dari ${total}`;
            document.getElementById('duoXpCounter').textContent = `+${duoState.earnedXp} XP`;
            const levelTag = current.level_label ? ` • ${current.level_label.toUpperCase()}` : ' • STUDI KASUS';
            document.getElementById('duoQuestionCategory').textContent = `${(duoState.categoryName || 'UMUM').toUpperCase()}${levelTag}`;

            // Question Title
            document.getElementById('duoQuestionTitle').textContent = current.question;

            // Render Options
            const optGrid = document.getElementById('duoOptionsGrid');
            optGrid.innerHTML = '';

            const keys = ['A', 'B', 'C', 'D'];
            (current.options || []).forEach((opt, idx) => {
                const card = document.createElement('div');
                card.className = 'duo-option-card';
                card.dataset.index = idx;
                card.onclick = () => selectOption(idx);

                card.innerHTML = `
                    <div class="duo-option-key">${keys[idx] || (idx + 1)}</div>
                    <div class="duo-option-text">${opt}</div>
                `;
                optGrid.appendChild(card);
            });

            resetFooterToIdle();
        }

        // User Selects an Option Card
        function selectOption(idx) {
            if (duoState.isAnswerChecked) return;

            duoState.selectedOption = idx;
            const allCards = document.querySelectorAll('.duo-option-card');
            allCards.forEach(c => c.classList.remove('selected'));

            const selectedCard = document.querySelector(`.duo-option-card[data-index="${idx}"]`);
            if (selectedCard) {
                selectedCard.classList.add('selected');
            }

            // Enable "Periksa Jawaban"
            const actionBtn = document.getElementById('duoActionBtn');
            actionBtn.disabled = false;
            actionBtn.classList.remove('disabled');
            actionBtn.classList.add('ready');
            actionBtn.innerHTML = 'Periksa Jawaban';
        }

        // Action Button Click Handler (Toggle between "Periksa" and "Lanjut")
        function handleDuoAction() {
            if (!duoState.isAnswerChecked) {
                checkCurrentAnswer();
            } else {
                nextQuestion();
            }
        }

        // Check Answer & Slide Feedback Panel (Signature Duolingo Flow)
        function checkCurrentAnswer() {
            if (duoState.selectedOption === null || duoState.isAnswerChecked) return;

            duoState.isAnswerChecked = true;
            const current = duoState.questions[duoState.currentIndex];
            const isCorrect = (duoState.selectedOption === current.correct_option);

            const footer = document.getElementById('duoFooter');
            const panel = document.getElementById('duoFeedbackPanel');
            const icon = document.getElementById('duoFeedbackIcon');
            const title = document.getElementById('duoFeedbackTitle');
            const desc = document.getElementById('duoFeedbackDesc');
            const actionBtn = document.getElementById('duoActionBtn');
            const allCards = document.querySelectorAll('.duo-option-card');

            // Style Cards
            allCards.forEach(c => {
                const cardIdx = parseInt(c.dataset.index);
                if (cardIdx === current.correct_option) {
                    c.classList.add('correct');
                } else if (cardIdx === duoState.selectedOption && !isCorrect) {
                    c.classList.add('wrong');
                }
            });

            panel.style.display = 'flex';

            if (isCorrect) {
                duoState.correctCount++;
                const questionPoints = current.points || 15;
                duoState.earnedXp += questionPoints;
                document.getElementById('duoXpCounter').textContent = `+${duoState.earnedXp} XP`;

                footer.className = 'duo-footer state-correct';
                icon.className = 'duo-feedback-icon icon-correct';
                icon.innerHTML = '<i class="fas fa-check"></i>';
                title.className = 'title-correct';
                title.textContent = 'Tepat sekali!';
                desc.textContent = current.explanation || 'Jawaban tepat berdasarkan prinsip keahlian terkait.';

                actionBtn.className = 'duo-btn-action btn-next-correct';
                actionBtn.innerHTML = 'Lanjut <i class="fas fa-arrow-right"></i>';

                playAudioSuccess();
            } else {
                footer.className = 'duo-footer state-wrong';
                icon.className = 'duo-feedback-icon icon-wrong';
                icon.innerHTML = '<i class="fas fa-times"></i>';
                title.className = 'title-wrong';
                title.textContent = 'Kurang tepat';
                desc.textContent = current.explanation ? `Solusi yang tepat: ${current.explanation}` : 'Jawaban belum tepat. Pahami konsepnya dan lanjutkan!';

                actionBtn.className = 'duo-btn-action btn-next-wrong';
                actionBtn.innerHTML = 'Lanjut <i class="fas fa-arrow-right"></i>';

                playAudioWrong();
            }
        }

        // Advance to Next Question or Show Result
        function nextQuestion() {
            if (duoState.currentIndex < duoState.questions.length - 1) {
                duoState.currentIndex++;
                renderCurrentQuestion();
            } else {
                showResultsScreen();
            }
        }

        // Reset Footer to Idle
        function resetFooterToIdle() {
            const footer = document.getElementById('duoFooter');
            const panel = document.getElementById('duoFeedbackPanel');
            const actionBtn = document.getElementById('duoActionBtn');

            footer.className = 'duo-footer';
            panel.style.display = 'none';

            actionBtn.disabled = true;
            actionBtn.className = 'duo-btn-action disabled';
            actionBtn.innerHTML = 'Periksa Jawaban';
        }

        // Show Results Summary Screen
        function showResultsScreen() {
            const total = duoState.questions.length;
            const accuracyPct = Math.round((duoState.correctCount / total) * 100);

            // Bonus completion XP (e.g. 20 XP bonus for completing 8 questions)
            const completionBonus = 20;
            duoState.completionBonusXp = completionBonus;
            const finalXp = duoState.earnedXp + completionBonus;
            duoState.earnedXp = finalXp;

            // Fill Result Stats
            document.getElementById('resAccuracy').textContent = `${duoState.correctCount}/${total} Benar`;
            document.getElementById('resXp').textContent = `+${finalXp} XP`;
            document.getElementById('resAccuracyPct').textContent = `${accuracyPct}%`;

            // Switch views
            document.getElementById('duoQuizView').style.display = 'none';
            document.getElementById('duoResultView').style.display = 'block';

            // Complete progress bar
            document.getElementById('duoProgressBar').style.width = '100%';
            document.getElementById('duoProgressCounter').textContent = `Selesai (${total} Soal)`;
            document.getElementById('duoXpCounter').textContent = `+${finalXp} XP`;

            // Hide action bar at bottom on result screen
            document.getElementById('duoFooter').style.display = 'none';

            playAudioVictory();
        }

        // Claim Rewards & Reactively Update Dashboard Stats
        async function claimPracticeRewards() {
            if (duoState.isSubmitting) return;
            duoState.isSubmitting = true;

            const btnClaim = document.getElementById('btnClaimRewards');
            btnClaim.disabled = true;
            btnClaim.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengklaim & Memperbarui Level...';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const claimUrl = (window.location.origin || '') + '/practice/claim-xp';
                const response = await fetch(claimUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        skill_id: duoState.skillId,
                        skill_name: duoState.skillName,
                        correct_count: duoState.correctCount,
                        total_questions: duoState.questions.length,
                        earned_xp: duoState.earnedXp
                    })
                });

                const res = await response.json();
                if (res && res.status === 'success' && res.data) {
                    const data = res.data;

                    // 1. Reactive Update: XP Points with Counter Animation
                    const xpEl = document.getElementById('statXpPoints');
                    if (xpEl) {
                        animateCounter(xpEl, data.new_xp);
                    }

                    // 2. Reactive Update: Level Title
                    const levelTitleEl = document.getElementById('statLevelTitle');
                    if (levelTitleEl) {
                        const tierName = data.xp_in_level >= 200 ? 'Master' : (data.xp_in_level >= 100 ? 'Expert' : 'Newcomer');
                        levelTitleEl.textContent = `LEVEL ${data.new_level} – ${tierName}`;
                    }

                    // 3. Reactive Update: Level Fraction
                    const fracEl = document.getElementById('statLevelFraction');
                    if (fracEl) {
                        fracEl.textContent = `${data.xp_in_level} / 300 XP`;
                    }

                    // 4. Reactive Update: Progress Bar
                    const barEl = document.getElementById('levelProgressBar');
                    if (barEl) {
                        barEl.style.width = `${data.progress_percent}%`;
                    }

                    // 5. Reactive Update: Percent Subtext & Remaining XP
                    const pctEl = document.getElementById('statLevelPercent');
                    if (pctEl) {
                        pctEl.textContent = `${data.progress_percent}% menuju Level ${data.new_level + 1}`;
                    }
                    const remEl = document.getElementById('statXpRemaining');
                    if (remEl) {
                        remEl.textContent = `${data.xp_remaining} XP tersisa`;
                    }

                    // Close modal smoothly
                    closeDuolingoModal();
                    showSuccessToast(res.message || `+${data.earned_xp} XP berhasil diklaim!`);
                    if (data.level_up && typeof window.triggerLevelUpCelebration === 'function') {
                        window.triggerLevelUpCelebration(data.level_up);
                    }
                } else {
                    throw new Error(res.message || 'Gagal mengklaim XP');
                }
            } catch (err) {
                console.error('Error claiming practice XP:', err);
                btnClaim.disabled = false;
                btnClaim.innerHTML = '<i class="fas fa-sparkles"></i> Coba Klaim Lagi';
                alert('Terjadi kendala saat menyimpan XP ke server. Silakan coba lagi.');
            }
        }

        // Animate XP Number Counter
        function animateCounter(element, targetVal) {
            const startVal = parseInt(element.textContent.replace(/[^0-9]/g, '')) || 0;
            const duration = 1200;
            const startTime = performance.now();

            function updateVal(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                // easeOutQuad
                const ease = 1 - (1 - progress) * (1 - progress);
                const current = Math.floor(startVal + (targetVal - startVal) * ease);

                element.innerHTML = `${current.toLocaleString('id-ID')} <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">XP</span>`;

                if (progress < 1) {
                    requestAnimationFrame(updateVal);
                } else {
                    element.innerHTML = `${targetVal.toLocaleString('id-ID')} <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">XP</span>`;
                }
            }
            requestAnimationFrame(updateVal);
        }

        // Close Modal & Reset State
        function closeDuolingoModal() {
            const modal = document.getElementById('duolingoModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
            document.getElementById('duoFooter').style.display = 'block';
        }

        // Exit confirmation if in the middle of quiz
        function confirmExitPractice() {
            if (!duoState.questions.length || document.getElementById('duoResultView').style.display === 'block') {
                closeDuolingoModal();
                return;
            }

            if (confirm('Keluar dari sesi latihan? Kemajuan soal saat ini belum tersimpan.')) {
                closeDuolingoModal();
            }
        }

        // Floating Toast Notification
        function showSuccessToast(msg) {
            const toast = document.createElement('div');
            toast.style.position = 'fixed';
            toast.style.bottom = '24px';
            toast.style.right = '24px';
            toast.style.zIndex = '999999';
            toast.style.background = 'linear-gradient(135deg, #18123d, #140d33)';
            toast.style.border = '1px solid #2fd8a0';
            toast.style.color = '#fff';
            toast.style.padding = '1rem 1.4rem';
            toast.style.borderRadius = '14px';
            toast.style.boxShadow = '0 10px 30px rgba(0,0,0,0.5), 0 0 20px rgba(47, 216, 160, 0.3)';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '0.75rem';
            toast.style.fontWeight = '700';
            toast.style.fontSize = '0.92rem';
            toast.style.animation = 'duoSlideUp 0.3s ease';

            toast.innerHTML = `
                <div style="width: 32px; height: 32px; border-radius: 50%; background: rgba(47, 216, 160, 0.2); color: #2fd8a0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-check"></i>
                </div>
                <div>${msg}</div>
            `;

            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                setTimeout(() => toast.remove(), 400);
            }, 3500);
        }

        // Dismiss Welcome Alert Banner
        function dismissWelcomeBanner(btn) {
            const banner = btn ? (btn.closest('#welcomeAlertBanner') || btn.closest('.alert-mint-banner')) : document.getElementById('welcomeAlertBanner');
            if (banner) {
                banner.style.transition = 'opacity 0.2s ease, transform 0.2s ease, max-height 0.25s ease, margin 0.25s ease, padding 0.25s ease';
                banner.style.opacity = '0';
                banner.style.transform = 'translateY(-6px)';
                banner.style.maxHeight = banner.scrollHeight + 'px';
                setTimeout(() => {
                    banner.style.maxHeight = '0';
                    banner.style.marginBottom = '0';
                    banner.style.paddingTop = '0';
                    banner.style.paddingBottom = '0';
                    banner.style.borderWidth = '0';
                }, 10);
                setTimeout(() => {
                    banner.style.display = 'none';
                    banner.remove();
                }, 250);
            }
            try {
                localStorage.setItem('skillswap_welcome_banner_closed', 'true');
                sessionStorage.setItem('welcome_banner_dismissed', 'true');
                document.documentElement.classList.add('hide-welcome-banner');
            } catch (e) {}
        }

        // Auto-hide welcome banner if already dismissed
        (function() {
            try {
                if (localStorage.getItem('skillswap_welcome_banner_closed') === 'true' || sessionStorage.getItem('welcome_banner_dismissed') === 'true') {
                    document.documentElement.classList.add('hide-welcome-banner');
                    const banner = document.getElementById('welcomeAlertBanner');
                    if (banner) banner.remove();
                }
            } catch (e) {}
        })();

        // Dashboard Practice Category Filter (3-Line Dropdown)
        let currentDashPracticeCat = 'Semua';
        function toggleDashPracticeFilterMenu(e) {
            if (e) e.stopPropagation();
            const menu = document.getElementById('dashPracticeFilterMenu');
            const btn = document.getElementById('dashPracticeFilterBtn');
            if (!menu || !btn) return;
            const isOpen = menu.classList.contains('show');
            closeAllFilterMenus();
            if (!isOpen) {
                menu.classList.add('show');
                btn.classList.add('open');
            }
        }
        function setDashPracticeCategory(cat, label) {
            currentDashPracticeCat = cat || 'Semua';
            const lblEl = document.getElementById('dashPracticeFilterLabel');
            if (lblEl) lblEl.textContent = label || (currentDashPracticeCat === 'Semua' ? 'Semua Kategori' : currentDashPracticeCat);
            document.querySelectorAll('#dashPracticeFilterMenu .filter-dropdown-item').forEach(btn => {
                const active = btn.getAttribute('data-cat') === currentDashPracticeCat;
                btn.classList.toggle('active', active);
                const chk = btn.querySelector('.fa-check');
                if (chk) chk.remove();
                if (active) {
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-check text-xs';
                    btn.appendChild(icon);
                }
            });
            closeAllFilterMenus();
            filterDashPracticeSkills();
        }
        function filterDashPracticeSkills() {
            const q = (document.getElementById('dashPracticeSearchInput')?.value || '').toLowerCase().trim();
            const items = document.querySelectorAll('.dash-practice-item');
            let visible = 0;
            items.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const cat = item.getAttribute('data-category') || '';
                const matchCat = currentDashPracticeCat === 'Semua' || cat === currentDashPracticeCat;
                const matchQuery = !q || name.includes(q) || cat.toLowerCase().includes(q);

                if (matchCat && matchQuery) {
                    item.style.display = 'flex';
                    visible++;
                } else {
                    item.style.display = 'none';
                }
            });
            const emptyMsg = document.getElementById('dashPracticeEmptyMsg');
            if (emptyMsg) emptyMsg.style.display = visible === 0 ? 'block' : 'none';
        }

        // Dashboard Quick Add Skill Modal
        let dashModalCat = 'Semua';
        function toggleDashModalFilterMenu(e) {
            if (e) e.stopPropagation();
            const menu = document.getElementById('dashModalFilterMenu');
            const btn = document.getElementById('dashModalFilterBtn');
            if (!menu || !btn) return;
            const isOpen = menu.classList.contains('show');
            closeAllFilterMenus();
            if (!isOpen) {
                menu.classList.add('show');
                btn.classList.add('open');
            }
        }
        function closeAllFilterMenus() {
            document.querySelectorAll('.filter-dropdown-menu').forEach(m => m.classList.remove('show'));
            document.querySelectorAll('.btn-filter-lines').forEach(b => b.classList.remove('open'));
        }
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.filter-dropdown-wrap')) {
                closeAllFilterMenus();
            }
        });
        function openDashAddSkillModal(type) {
            const modal = document.getElementById('dashAddSkillModal');
            document.getElementById('dashSkillTypeInput').value = type;
            const title = document.getElementById('dashAddSkillTitle');
            const desc = document.getElementById('dashAddSkillDesc');
            if (type === 'teach') {
                title.innerHTML = '<i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i> Tambah Keahlian Ajar';
                desc.textContent = 'Pilih keahlian yang ingin kamu ajarkan kepada rekan komunitas SkillSwap.';
            } else {
                title.innerHTML = '<i class="fas fa-bullseye" style="color: var(--accent);"></i> Tambah Target Belajar';
                desc.textContent = 'Pilih keahlian yang ingin kamu pelajari dan latih di arena kuis.';
            }
            const inp = document.getElementById('dashSkillSearchInput');
            if (inp) inp.value = '';
            document.getElementById('dashSelectedSkillId').value = '';
            const notice = document.getElementById('dashSelectedNotice');
            if (notice) {
                notice.textContent = 'Silakan klik salah satu keahlian pada daftar di atas.';
                notice.style.color = 'var(--accent)';
            }
            setDashModalCategory('Semua', 'Semua Kategori');
            modal.style.display = 'flex';
        }
        function closeDashAddSkillModal() {
            closeAllFilterMenus();
            document.getElementById('dashAddSkillModal').style.display = 'none';
        }
        function setDashModalCategory(cat, label) {
            dashModalCat = cat || 'Semua';
            const lblEl = document.getElementById('dashModalFilterLabel');
            if (lblEl) lblEl.textContent = label || (dashModalCat === 'Semua' ? 'Semua Kategori' : dashModalCat);
            document.querySelectorAll('#dashModalFilterMenu .filter-dropdown-item').forEach(btn => {
                const active = btn.getAttribute('data-cat') === dashModalCat;
                btn.classList.toggle('active', active);
                const chk = btn.querySelector('.fa-check');
                if (chk) chk.remove();
                if (active) {
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-check text-xs';
                    btn.appendChild(icon);
                }
            });
            closeAllFilterMenus();
            filterDashModalSkills();
        }
        function filterDashModalSkills() {
            const q = (document.getElementById('dashSkillSearchInput')?.value || '').toLowerCase().trim();
            const items = document.querySelectorAll('.dash-skill-pick-item');
            let visible = 0;
            items.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const cat = item.getAttribute('data-category') || '';
                const matchCat = dashModalCat === 'Semua' || cat === dashModalCat;
                const matchQuery = !q || name.includes(q) || cat.toLowerCase().includes(q);
                if (matchCat && matchQuery) {
                    item.style.display = 'flex';
                    visible++;
                } else {
                    item.style.display = 'none';
                }
            });
            const cnt = document.getElementById('dashModalVisibleCount');
            if (cnt) cnt.textContent = visible;
            const empty = document.getElementById('dashModalEmptyMsg');
            if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
        }
        function selectDashModalSkill(id, name, elem) {
            document.getElementById('dashSelectedSkillId').value = id;
            document.querySelectorAll('.dash-skill-pick-item').forEach(it => {
                it.classList.remove('selected');
                const icon = it.querySelector('.dash-pick-icon');
                if (icon) icon.className = 'far fa-circle dash-pick-icon';
            });
            if (elem) {
                elem.classList.add('selected');
                const icon = elem.querySelector('.dash-pick-icon');
                if (icon) icon.className = 'fas fa-check-circle dash-pick-icon';
            }
            const notice = document.getElementById('dashSelectedNotice');
            if (notice) {
                notice.innerHTML = '<i class="fas fa-check-circle"></i> Terpilih: <strong>' + name + '</strong>';
            }
        }
        function validateDashSkillForm() {
            if (!document.getElementById('dashSelectedSkillId').value) {
                alert('Silakan pilih salah satu keahlian terlebih dahulu.');
                return false;
            }
            return true;
        }
    </script>

    <!-- Modal: Tambah Keahlian dari Dashboard -->
    <div class="dash-modal-overlay" id="dashAddSkillModal" onclick="if(event.target === this) closeDashAddSkillModal()">
        <div class="dash-modal-card">
            <button type="button" onclick="closeDashAddSkillModal()" style="position: absolute; top: 1.15rem; right: 1.25rem; background: transparent; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
            <h3 id="dashAddSkillTitle" style="font-size: 1.18rem; font-weight: 800; color: #fff; margin-bottom: 0.3rem; display: flex; align-items: center; gap: 0.5rem;">
                Tambah Keahlian
            </h3>
            <p id="dashAddSkillDesc" style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem;">
                Pilih keahlian yang ingin kamu tambahkan.
            </p>

            <form action="{{ route('user.profile.addSkill') }}" method="POST" onsubmit="return validateDashSkillForm()">
                @csrf
                <input type="hidden" name="type" id="dashSkillTypeInput" value="teach">
                <input type="hidden" name="level" value="beginner">
                <input type="hidden" name="skill_id" id="dashSelectedSkillId" required>

                <div class="practice-filter-row" style="margin-bottom: 0.65rem;">
                    <div class="practice-search-wrap">
                        <i class="fas fa-search" style="position: absolute; left: 0.9rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.82rem;"></i>
                        <input type="text" id="dashSkillSearchInput" class="practice-search-input" style="padding-left: 2.35rem;" placeholder="Cari keahlian (Umum, Mahasiswa, SMK, SMA, SMP, SD...)" onkeyup="filterDashModalSkills()">
                    </div>

                    <div class="filter-dropdown-wrap" id="dashModalFilterWrap">
                        <button type="button" class="btn-filter-lines" id="dashModalFilterBtn" onclick="toggleDashModalFilterMenu(event)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                <line x1="3" y1="6" x2="21" y2="6"></line>
                                <line x1="6" y1="12" x2="18" y2="12"></line>
                                <line x1="10" y1="18" x2="14" y2="18"></line>
                            </svg>
                            <span id="dashModalFilterLabel">Semua Kategori</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.65rem; opacity: 0.75;"></i>
                        </button>
                        <div class="filter-dropdown-menu" id="dashModalFilterMenu">
                            <button type="button" class="filter-dropdown-item active" data-cat="Semua" onclick="setDashModalCategory('Semua', 'Semua Kategori')">
                                <span>Semua Kategori</span>
                                <i class="fas fa-check text-xs"></i>
                            </button>
                            @foreach(($categories ?? collect()) as $cat)
                                <button type="button" class="filter-dropdown-item" data-cat="{{ $cat->name }}" onclick="setDashModalCategory('{{ addslashes($cat->name) }}', '{{ addslashes($cat->name) }}')">
                                    <span>{{ $cat->name }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.05em; color: var(--text-muted);">PILIH KEAHLIAN</span>
                    <span style="font-size: 0.72rem; color: var(--text-muted);">Tersedia <strong id="dashModalVisibleCount" style="color: #a78bfa;">{{ ($allSkills ?? collect())->count() }}</strong> keahlian</span>
                </div>

                <div style="max-height: 240px; overflow-y: auto; background: rgba(12, 8, 34, 0.7); border: 1px solid rgba(255, 255, 255, 0.09); border-radius: 12px; padding: 0.45rem;">
                    @foreach(($allSkills ?? collect()) as $sk)
                        <div class="dash-skill-pick-item" data-name="{{ strtolower($sk->name) }}" data-category="{{ $sk->category?->name ?? 'Umum' }}" onclick="selectDashModalSkill({{ $sk->id }}, '{{ addslashes($sk->name) }}', this)">
                            <div style="flex: 1; padding-right: 0.5rem;">
                                <div style="font-size: 0.84rem; font-weight: 700; color: #fff;">{{ $sk->name }}</div>
                                <div style="font-size: 0.7rem; color: #a78bfa; margin-top: 2px;">{{ $sk->category?->name ?? 'Umum' }}</div>
                            </div>
                            <i class="far fa-circle dash-pick-icon" style="color: rgba(255,255,255,0.28);"></i>
                        </div>
                    @endforeach
                    <div id="dashModalEmptyMsg" style="display: none; text-align: center; padding: 1.5rem; color: var(--text-muted); font-size: 0.82rem;">
                        Tidak ada keahlian yang cocok.
                    </div>
                </div>

                <div id="dashSelectedNotice" style="margin-top: 0.5rem; font-size: 0.78rem; color: var(--accent); font-weight: 600;">
                    Silakan klik salah satu keahlian pada daftar di atas.
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid rgba(255,255,255,0.08);">
                    <button type="button" onclick="closeDashAddSkillModal()" style="padding: 0.55rem 1.1rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.18); background: transparent; color: #fff; font-weight: 600; cursor: pointer;">Batal</button>
                    <button type="submit" style="padding: 0.55rem 1.25rem; border-radius: 10px; border: none; background: linear-gradient(135deg, #7c5cff, #6366f1); color: #fff; font-weight: 700; cursor: pointer;">
                        <i class="fas fa-check mr-1"></i> Simpan ke Profil
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
