<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profil Pengguna - SkillSwap</title>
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
            --bg-card-hover: #1c154a;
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
            min-height: 100vh;
            display: flex;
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            width: calc(100% - 250px);
        }

        /* ================= TOPBAR ================= */
        .user-topbar {
            height: 68px;
            padding: 0 2.25rem;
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

        /* ================= CONTENT AREA ================= */
        .content-area {
            padding: 2rem 2.25rem;
            flex-grow: 1;
        }

        /* Profile Banner Card */
        .profile-banner-card {
            background: linear-gradient(135deg, rgba(21, 16, 58, 0.95), rgba(30, 23, 78, 0.9));
            border: 1px solid var(--primary-border);
            border-radius: var(--radius-card);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        .profile-banner-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .profile-user-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .profile-large-avatar-box {
            position: relative;
            width: 84px;
            height: 84px;
        }
        .profile-large-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid var(--primary);
            object-fit: cover;
            box-shadow: 0 0 20px rgba(124, 92, 255, 0.4);
        }
        .profile-online-badge {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--accent);
            border: 3px solid var(--bg-card);
        }
        .profile-name {
            font-size: 1.6rem;
            font-weight: 900;
            color: #fff;
            letter-spacing: -0.02em;
            margin-bottom: 0.25rem;
        }
        .profile-meta-row {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            font-size: 0.84rem;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
            flex-wrap: wrap;
        }
        .profile-meta-item {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .profile-pills-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
        }
        .pill-badge {
            font-size: 0.74rem;
            font-weight: 800;
            padding: 0.28rem 0.75rem;
            border-radius: var(--radius-pill);
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .pill-purple { background: rgba(124, 92, 255, 0.2); border: 1px solid var(--primary-border); color: #d1c4ff; }
        .pill-gold { background: rgba(245, 185, 66, 0.18); border: 1px solid rgba(245, 185, 66, 0.4); color: var(--warning); }
        .pill-red { background: rgba(239, 68, 68, 0.18); border: 1px solid rgba(239, 68, 68, 0.35); color: #f87171; }
        .pill-mint { background: rgba(47, 216, 160, 0.15); border: 1px solid var(--accent-border); color: var(--accent); }

        .streak-pill-lit {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.28), rgba(239, 68, 68, 0.24));
            border: 1px solid rgba(249, 115, 22, 0.7);
            color: #fdba74;
            box-shadow: 0 0 16px rgba(249, 115, 22, 0.45);
            animation: streakFlameGlow 1.6s ease-in-out infinite alternate;
        }
        @keyframes streakFlameGlow {
            from { box-shadow: 0 0 10px rgba(249, 115, 22, 0.35); }
            to { box-shadow: 0 0 22px rgba(249, 115, 22, 0.72); }
        }
        .streak-pill-risk {
            background: rgba(245, 185, 66, 0.16);
            border: 1px solid rgba(245, 185, 66, 0.45);
            color: #fcd34d;
        }
        .streak-pill-lost {
            background: rgba(148, 163, 184, 0.12);
            border: 1px solid rgba(148, 163, 184, 0.3);
            color: #94a3b8;
        }

        .avatar-camera-btn {
            position: absolute;
            bottom: -4px;
            left: -4px;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid #17123d;
            background: var(--primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(124, 92, 255, 0.5);
        }
        .avatar-required-banner {
            background: linear-gradient(135deg, rgba(245, 185, 66, 0.16), rgba(239, 68, 68, 0.16));
            border: 1px solid rgba(245, 185, 66, 0.5);
            border-radius: 14px;
            padding: 0.95rem 1.25rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .streak-days-row {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.45rem;
            margin-top: 0.85rem;
        }
        .streak-day-cell {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 0.5rem 0.25rem;
            text-align: center;
            font-size: 0.72rem;
            color: var(--text-muted);
        }
        .streak-day-cell.lit {
            background: linear-gradient(180deg, rgba(249, 115, 22, 0.24), rgba(239, 68, 68, 0.14));
            border-color: rgba(249, 115, 22, 0.65);
            color: #fed7aa;
            box-shadow: 0 0 12px rgba(249, 115, 22, 0.28);
        }
        .streak-day-cell.today {
            outline: 1.5px solid var(--accent);
        }

        .profile-bio-box {
            margin-top: 1.25rem;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            color: #c5c0e5;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .profile-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .btn-edit-profile {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 0.65rem 1.4rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.4);
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-edit-profile:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            color: #fff;
        }
        .btn-logout {
            background: rgba(255, 92, 122, 0.12);
            border: 1px solid rgba(255, 92, 122, 0.35);
            color: var(--danger);
            padding: 0.65rem 1.2rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s ease;
        }
        .btn-logout:hover {
            background: var(--danger);
            color: #fff;
        }

        /* 2-Column Layout */
        .profile-grid {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        .account-info-grid {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1.1rem;
        }
        .account-info-box {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 12px;
            padding: 0.75rem 0.9rem;
            min-width: 0;
        }
        .account-info-val {
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
            margin-top: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pw-input-wrap {
            position: relative;
        }
        .pw-input-wrap .form-input {
            width: 100%;
            padding-right: 2.4rem;
        }
        .pw-toggle-btn {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.85rem;
            padding: 2px;
        }
        .pw-toggle-btn:hover {
            color: #fff;
        }
        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
            .account-info-grid {
                grid-template-columns: 1fr;
            }
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: border-color 0.2s;
        }
        .panel-card:hover {
            border-color: var(--border-card-hover);
        }
        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
        }
        .panel-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }
        .btn-add-mini {
            background: rgba(124, 92, 255, 0.15);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-pill);
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-add-mini:hover {
            background: var(--primary);
            color: #fff;
        }

        /* Skill list pills */
        .skill-chips-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
        }
        .skill-chip-box {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 0.6rem 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            transition: all 0.2s;
        }
        .skill-chip-box:hover {
            border-color: var(--primary-border);
        }
        .skill-chip-name {
            font-size: 0.86rem;
            font-weight: 700;
            color: #fff;
        }
        .skill-chip-lvl {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-pill);
            letter-spacing: 0.01em;
        }
        .lvl-teach { background: rgba(124, 92, 255, 0.18); color: #d1c4ff; border: 1px solid var(--primary-border); }
        .lvl-learn { background: rgba(47, 216, 160, 0.15); color: var(--accent); border: 1px solid var(--accent-border); }
        .btn-chip-del {
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.78rem;
            padding: 2px 4px;
            transition: color 0.15s;
        }
        .btn-chip-del:hover {
            color: var(--danger);
        }

        /* Badges Shelf */
        .badges-shelf-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 0.85rem;
        }
        .badge-shelf-item {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            padding: 1rem 0.75rem;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: all 0.2s;
        }
        .badge-shelf-item.unlocked {
            border-color: rgba(245, 185, 66, 0.35);
            background: rgba(245, 185, 66, 0.04);
        }
        .badge-shelf-item.locked {
            opacity: 0.45;
            filter: grayscale(0.8);
        }
        .badge-icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 0.55rem;
            color: var(--warning);
        }
        .badge-shelf-name {
            font-size: 0.8rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.2rem;
        }
        .badge-shelf-desc {
            font-size: 0.7rem;
            color: var(--text-muted);
            line-height: 1.3;
        }

        /* Gamification XP Progress */
        .level-progress-box {
            background: var(--bg-card-inner);
            border-radius: 14px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .progress-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.84rem;
            font-weight: 700;
            margin-bottom: 0.65rem;
        }
        .progress-track {
            background: rgba(255, 255, 255, 0.07);
            height: 10px;
            border-radius: var(--radius-pill);
            overflow: hidden;
            position: relative;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: var(--radius-pill);
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transition: width 0.4s ease;
        }

        .stats-2x2-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
            margin-bottom: 1rem;
        }
        .stat-mini-card {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1rem;
        }
        .stat-mini-label {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
            margin-bottom: 0.25rem;
        }
        .stat-mini-val {
            font-size: 1.35rem;
            font-weight: 900;
            color: #fff;
        }

        /* Audit Transactions List */
        .tx-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .tx-item {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
        }
        .tx-reason {
            font-weight: 600;
            color: #e0e7ff;
        }
        .tx-time {
            font-size: 0.72rem;
            color: var(--text-muted);
        }
        .tx-amount {
            color: var(--accent);
            font-weight: 800;
            white-space: nowrap;
        }

        /* Review Items */
        .review-item {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            margin-bottom: 0.75rem;
        }
        .review-user-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.4rem;
        }
        .review-reviewer {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 0.85rem;
            color: #fff;
        }
        .review-reviewer img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
        }
        .review-stars {
            color: var(--warning);
            font-size: 0.78rem;
        }
        .review-comment {
            font-size: 0.8rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(6, 4, 18, 0.85);
            backdrop-filter: blur(8px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow-y: auto;
        }
        .modal-card {
            background: #140e36;
            border: 1px solid var(--primary-border);
            border-radius: 20px;
            width: 100%;
            max-width: 520px;
            max-height: calc(100vh - 2rem);
            padding: 1.5rem 1.75rem;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.6);
            position: relative;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .modal-card form {
            display: flex;
            flex-direction: column;
            min-height: 0;
            flex: 1;
        }
        .modal-body-scroll {
            overflow-y: auto;
            flex: 1;
            min-height: 0;
            padding-right: 0.35rem;
        }
        .modal-footer-sticky {
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
            padding-top: 1rem;
            margin-top: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
        }
        .photo-upload-card {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(124, 92, 255, 0.08);
            border: 1px dashed rgba(124, 92, 255, 0.45);
            border-radius: 14px;
            padding: 0.9rem;
            margin-bottom: 1rem;
        }
        .photo-pick-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: linear-gradient(135deg, #7c5cff, #6366f1);
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 0.5rem 0.95rem;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .photo-pick-btn:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }
        .photo-file-meta {
            font-size: 0.74rem;
            color: var(--accent);
            font-weight: 600;
            margin-top: 0.35rem;
            word-break: break-all;
        }
        .modal-close-btn {
            position: absolute;
            top: 1.25rem; right: 1.25rem;
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 1.15rem;
            cursor: pointer;
        }
        .modal-close-btn:hover { color: #fff; }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.4rem;
        }
        .modal-desc {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.15rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .form-label {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
        }
        .form-input {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #fff;
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            color-scheme: dark;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.15);
        }
        select.form-input option {
            background: #140e36;
            color: #ffffff;
        }
        .web-filter-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 0.65rem;
        }
        .web-filter-wrap {
            position: relative;
            flex-shrink: 0;
        }
        .btn-web-filter-lines {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: rgba(124, 92, 255, 0.14);
            border: 1px solid rgba(124, 92, 255, 0.34);
            color: #e2dcf7;
            border-radius: 10px;
            padding: 0.62rem 0.9rem;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .btn-web-filter-lines:hover,
        .btn-web-filter-lines.open {
            background: rgba(124, 92, 255, 0.24);
            border-color: var(--primary);
            color: #fff;
        }
        .web-filter-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 245px;
            max-height: 240px;
            overflow-y: auto;
            background: #17113e;
            border: 1px solid rgba(124, 92, 255, 0.45);
            border-radius: 12px;
            padding: 0.35rem;
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.65);
            z-index: 250;
            display: none;
        }
        .web-filter-menu.show {
            display: block;
        }
        .web-filter-item {
            width: 100%;
            text-align: left;
            background: transparent;
            border: none;
            color: #cbd5e1;
            padding: 0.52rem 0.75rem;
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
        .web-filter-item:hover {
            background: rgba(124, 92, 255, 0.15);
            color: #fff;
        }
        .web-filter-item.active {
            background: rgba(47, 216, 160, 0.15);
            color: #2fd8a0;
            font-weight: 700;
        }
        .skill-search-results-box::-webkit-scrollbar,
        .web-filter-menu::-webkit-scrollbar {
            width: 6px;
        }
        .skill-search-results-box::-webkit-scrollbar-track,
        .web-filter-menu::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 6px;
        }
        .skill-search-results-box::-webkit-scrollbar-thumb,
        .web-filter-menu::-webkit-scrollbar-thumb {
            background: rgba(124, 92, 255, 0.35);
            border-radius: 6px;
        }

        /* Web Skill Picker & Search */
        .btn-cat-chip {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s;
        }
        .btn-cat-chip:hover {
            color: #fff;
            border-color: var(--primary-border);
        }
        .btn-cat-chip.active {
            background: rgba(124, 92, 255, 0.22);
            border-color: var(--primary);
            color: #fff;
            font-weight: 700;
        }
        .web-skill-pick-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.55rem 0.75rem;
            margin-bottom: 0.35rem;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
            background: rgba(255, 255, 255, 0.02);
        }
        .web-skill-pick-item:hover {
            background: rgba(124, 92, 255, 0.1);
            border-color: rgba(124, 92, 255, 0.3);
        }
        .web-skill-pick-item.selected {
            background: rgba(124, 92, 255, 0.22);
            border-color: var(--primary);
        }
        .web-skill-item-name {
            font-size: 0.85rem;
            font-weight: 700;
            color: #fff;
        }
        .web-skill-item-cat {
            font-size: 0.72rem;
            color: #a78bfa;
            margin-top: 0.15rem;
        }
        .pick-check-icon {
            color: rgba(255, 255, 255, 0.25);
            font-size: 1rem;
            transition: all 0.15s;
        }
        .web-skill-pick-item.selected .pick-check-icon {
            color: var(--primary);
        }

        /* Toast notification */
        .toast-notification {
            position: fixed;
            bottom: 2rem; right: 2rem;
            background: #17113e;
            border: 1px solid var(--accent-border);
            color: #fff;
            padding: 1rem 1.4rem;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 1100;
        }

        /* Footer */
        .profile-footer {
            margin-top: 2.5rem;
            padding: 1.5rem 0 0.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            color: var(--text-muted);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .footer-links {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }
        .footer-link {
            color: var(--text-muted);
            text-decoration: none;
            transition: color 0.2s;
        }
        .footer-link:hover, .footer-link.active {
            color: var(--primary);
        }

        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; width: 100%; }
            .profile-grid { grid-template-columns: 1fr; }
            .content-area { padding: 1.5rem 1.25rem; }
            .user-topbar { padding: 0 1.25rem; }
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
                <a href="{{ route('user.profile') }}" class="user-nav-link active">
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
                    <span>Profil &amp; Pengaturan Akun</span>
                    <span class="topbar-pill-lvl">
                        <i class="fas fa-bolt" style="color: var(--warning);"></i> LVL {{ $user->level ?? 1 }}
                    </span>
                </div>
            </div>

            <div class="topbar-right">
                @include('partials.notification-dropdown')
                <div class="icon-btn" title="Pengaturan">
                    <i class="fas fa-cog"></i>
                </div>
                <a href="{{ route('user.profile') }}" class="icon-btn" title="Profile Saya">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </header>

        <!-- Content Area -->
        <div class="content-area">
            
            @if(session('success'))
                <div class="toast-notification" id="toastMsg">
                    <i class="fas fa-check-circle" style="color: var(--accent); font-size: 1.2rem;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div class="toast-notification" id="toastErr" style="border-color: rgba(255, 92, 122, 0.55);">
                    <i class="fas fa-exclamation-triangle" style="color: var(--danger); font-size: 1.2rem;"></i>
                    <span>{{ session('error') ?: $errors->first() }}</span>
                </div>
            @endif

            @if($user && ! $user->has_profile_photo)
                <div class="avatar-required-banner">
                    <div style="display:flex; align-items:center; gap:0.85rem;">
                        <div style="width:40px; height:40px; border-radius:12px; background:rgba(245,185,66,0.2); display:flex; align-items:center; justify-content:center; color:#f5b942; font-size:1.1rem;">
                            <i class="fas fa-camera"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-size:0.92rem; color:#fff;">Foto Profil Wajib Ditambahkan!</div>
                            <div style="font-size:0.78rem; color:#e2dcf7;">Unggah foto profil aslimu agar profil lebih terpercaya sebelum bertukar skill atau berduel.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-edit-profile" onclick="openEditProfileModal(true)">
                        <i class="fas fa-upload"></i> Upload Foto Profil Sekarang
                    </button>
                </div>
            @endif

            <!-- Profile Banner Card -->
            <div class="profile-banner-card">
                <div class="profile-banner-top">
                    <div class="profile-user-left">
                        <div class="profile-large-avatar-box">
                            <img src="{{ $user->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80' }}" class="profile-large-avatar" alt="Avatar" style="{{ ($user && ! $user->has_profile_photo) ? 'border-color: #f5b942;' : '' }}">
                            <button type="button" class="avatar-camera-btn" title="Ganti / Upload Foto Profil" onclick="openEditProfileModal(true)">
                                <i class="fas fa-camera"></i>
                            </button>
                            @if($user && $user->is_online_status)
                                <span class="profile-online-badge"></span>
                            @endif
                        </div>
                        <div>
                            <h1 class="profile-name">{{ $user->name ?? 'Pengguna SkillSwap' }}</h1>
                            <div class="profile-meta-row">
                                <span class="profile-meta-item"><i class="fas fa-at"></i> {{ $user->username ?? 'user' }}</span>
                                <span>&bull;</span>
                                <span class="profile-meta-item"><i class="fas fa-envelope"></i> {{ $user->email ?? 'user@skillswap.id' }}</span>
                                <span>&bull;</span>
                                <span class="profile-meta-item"><i class="fas fa-map-marker-alt" style="color: var(--accent);"></i> {{ $user->location ?? 'Indonesia' }}</span>
                            </div>

                            @php
                                $streakStatus = $user->streak_status ?? 'lost';
                                $streakCount = (int) ($user->streak_count ?? 0);
                                $streakClass = $streakStatus === 'lit' ? 'streak-pill-lit' : ($streakStatus === 'at_risk' ? 'streak-pill-risk' : 'streak-pill-lost');
                                $streakLabel = $streakStatus === 'lit'
                                    ? "🔥 Streak {$streakCount} Hari • MENYALA"
                                    : ($streakStatus === 'at_risk'
                                        ? "⏳ Streak {$streakCount} Hari (Latihan/Swap Hari Ini)"
                                        : "💨 Streak 0 Hari (Padam H+1)");
                            @endphp
                            <div class="profile-pills-row">
                                <span class="pill-badge pill-purple"><i class="fas fa-star"></i> Level {{ $user->level ?? 1 }}</span>
                                <span class="pill-badge pill-gold"><i class="fas fa-bolt"></i> Tier {{ $user->xp_tier ?? 0 }}</span>
                                <span class="pill-badge {{ $streakClass }}">{{ $streakLabel }}</span>
                                <span class="pill-badge pill-mint"><i class="fas fa-award"></i> Rating {{ number_format($user->rating ?? 5.0, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <button type="button" class="btn-edit-profile" onclick="openEditProfileModal()">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profil</span>
                        </button>
                        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn-logout" title="Keluar">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </button>
                        </form>
                    </div>
                </div>

                <div class="profile-bio-box">
                    <i class="fas fa-quote-left" style="color: var(--primary); margin-right: 0.35rem; opacity: 0.7;"></i>
                    {{ $user->bio ?? 'Member aktif SkillSwap siap bertukar keahlian dan belajar hal baru!' }}
                </div>
            </div>

            <!-- Profile 2-Column Grid -->
            <div class="profile-grid">
                
                <!-- LEFT COLUMN -->
                <div>
                    <!-- Teach Skills -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i>
                                <span>Keahlian yang Diajarkan</span>
                                <span class="pill-badge pill-purple" style="font-size: 0.7rem;">{{ $user->teachSkills->count() ?? 0 }} Skill</span>
                            </div>
                            <button type="button" class="btn-add-mini" onclick="openAddSkillModal('teach')">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                        </div>

                        <div class="skill-chips-wrap">
                            @forelse($user->teachSkills as $ts)
                                <div class="skill-chip-box">
                                    <span class="skill-chip-name">{{ $ts->name }}</span>
                                    <span class="skill-chip-lvl lvl-teach">{{ $ts->category->name ?? 'Umum' }}</span>
                                    <form action="{{ route('user.profile.removeSkill', ['skillId' => $ts->id, 'type' => 'teach']) }}" method="POST" style="display: inline;" onsubmit="return confirm('Hapus keahlian ajar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-chip-del" title="Hapus"><i class="fas fa-times"></i></button>
                                    </form>
                                </div>
                            @empty
                                <div style="color: var(--text-muted); font-size: 0.85rem; padding: 1rem 0;">
                                    Belum ada keahlian yang didaftarkan untuk diajarkan.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Learn Skills -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-bullseye" style="color: var(--accent);"></i>
                                <span>Target Keahlian yang Dipelajari</span>
                                <span class="pill-badge pill-mint" style="font-size: 0.7rem;">{{ $user->learnSkills->count() ?? 0 }} Target</span>
                            </div>
                            <button type="button" class="btn-add-mini" onclick="openAddSkillModal('learn')">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                        </div>

                        <div class="skill-chips-wrap">
                            @forelse($user->learnSkills as $ls)
                                <div class="skill-chip-box">
                                    <span class="skill-chip-name">{{ $ls->name }}</span>
                                    <span class="skill-chip-lvl lvl-learn">{{ $ls->category->name ?? 'Umum' }}</span>
                                    <form action="{{ route('user.profile.removeSkill', ['skillId' => $ls->id, 'type' => 'learn']) }}" method="POST" style="display: inline;" onsubmit="return confirm('Hapus target belajar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-chip-del" title="Hapus"><i class="fas fa-times"></i></button>
                                    </form>
                                </div>
                            @empty
                                <div style="color: var(--text-muted); font-size: 0.85rem; padding: 1rem 0;">
                                    Belum ada keahlian yang ditargetkan untuk dipelajari.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Badges Shelf -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-award" style="color: var(--warning);"></i>
                                <span>Koleksi Lencana Kehormatan</span>
                            </div>
                        </div>

                        <div class="badges-shelf-grid">
                            @php
                                $earnedBadgeIds = $user->badges->pluck('id')->toArray();
                            @endphp
                            @foreach($allBadges as $b)
                                @php $isUnlocked = in_array($b->id, $earnedBadgeIds); @endphp
                                <div class="badge-shelf-item {{ $isUnlocked ? 'unlocked' : 'locked' }}" title="{{ $b->description }}">
                                    <div class="badge-icon-circle">
                                        @if($b->criteria_key === 'battle_champ') 🏆
                                        @elseif($b->criteria_key === 'top_mentor') ⭐
                                        @elseif($b->criteria_key === 'streak_7') 🔥
                                        @elseif($b->criteria_key === 'streak_30') ⚡
                                        @else 🏅
                                        @endif
                                    </div>
                                    <div class="badge-shelf-name">{{ $b->name }}</div>
                                    <div class="badge-shelf-desc">{{ $b->description }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Pengaturan Akun & Keamanan Password -->
                    <div class="panel-card" id="accountSecurityPanel">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-shield-alt" style="color: var(--accent);"></i>
                                <span>Pengaturan Akun &amp; Password</span>
                            </div>
                            <span class="pill-badge pill-mint" style="font-size: 0.68rem;">
                                <i class="fas fa-check-circle"></i> Terverifikasi
                            </span>
                        </div>

                        <div class="account-info-grid">
                            <div class="account-info-box" title="{{ $user->email }}">
                                <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Email Terdaftar</div>
                                <div class="account-info-val">{{ $user->email }}</div>
                            </div>
                            <div class="account-info-box" title="{{ '@' . ($user->username ?? 'member') }}">
                                <div style="font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em;">Username</div>
                                <div class="account-info-val" style="color: #a78bfa;">{{ '@' . ($user->username ?? 'member') }}</div>
                            </div>
                        </div>

                        <form action="{{ route('user.profile.changePassword') }}" method="POST">
                            @csrf
                            <div class="form-group" style="margin-bottom: 0.85rem;">
                                <label class="form-label">PASSWORD SAAT INI</label>
                                <div class="pw-input-wrap">
                                    <input type="password" name="current_password" id="pwCurrent" class="form-input" placeholder="Masukkan password saat ini" required>
                                    <button type="button" class="pw-toggle-btn" onclick="togglePwField('pwCurrent', this)" title="Tampilkan/Sembunyikan">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1.05rem;">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label">PASSWORD BARU</label>
                                    <div class="pw-input-wrap">
                                        <input type="password" name="new_password" id="pwNew" class="form-input" placeholder="Min. 6 karakter" minlength="6" required>
                                        <button type="button" class="pw-toggle-btn" onclick="togglePwField('pwNew', this)" title="Tampilkan/Sembunyikan">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label">KONFIRMASI PASSWORD</label>
                                    <div class="pw-input-wrap">
                                        <input type="password" name="new_password_confirmation" id="pwConfirm" class="form-input" placeholder="Ulangi password baru" minlength="6" required>
                                        <button type="button" class="pw-toggle-btn" onclick="togglePwField('pwConfirm', this)" title="Tampilkan/Sembunyikan">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn-edit-profile" style="width: 100%; justify-content: center;">
                                <i class="fas fa-key"></i> Perbarui Password Akun
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RIGHT COLUMN -->
                <div>
                    <!-- Gamification & XP Progress -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-chart-line" style="color: var(--accent);"></i>
                                <span>Gamifikasi &amp; Level XP</span>
                            </div>
                        </div>

                        <div class="level-progress-box">
                            @php
                                $currentXp = (int) ($user->xp ?? 0);
                                $progressInLevel = $currentXp % 300;
                                $targetNext = 300;
                                $progressPct = min(100, (int) round(($progressInLevel / $targetNext) * 100));
                            @endphp
                            <div class="progress-header">
                                <span>Progres Level {{ $user->level ?? 1 }}</span>
                                <span style="color: var(--accent);">{{ $progressInLevel }} / {{ $targetNext }} XP (+50 XP saat naik level!)</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-bar-fill" style="width: {{ max(4, $progressPct) }}%;"></div>
                            </div>
                        </div>

                        <!-- Daily Streak Card (7 Hari Terakhir) -->
                        <div style="background: rgba(255,255,255,0.025); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 0.95rem 1rem; margin-bottom: 1rem;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; flex-wrap:wrap;">
                                <div style="font-weight:800; font-size:0.86rem; color:#fff; display:flex; align-items:center; gap:0.45rem;">
                                    <span style="font-size:1.1rem; {{ ($user->is_streak_active_today ?? false) ? 'filter:drop-shadow(0 0 8px #f97316);' : 'opacity:0.45; filter:grayscale(1);' }}">🔥</span>
                                    <span>Streak Harian: {{ $user->streak_count ?? 0 }} Hari</span>
                                </div>
                                <span style="font-size:0.74rem; font-weight:700; color: {{ ($user->is_streak_active_today ?? false) ? '#fdba74' : (($user->streak_status ?? 'lost') === 'at_risk' ? '#fcd34d' : '#94a3b8') }};">
                                    @if($user->is_streak_active_today ?? false)
                                        Menyala Hari Ini!
                                    @elseif(($user->streak_status ?? 'lost') === 'at_risk')
                                        Lakukan latihan / swap hari ini (H+1 reset besok)
                                    @else
                                        Belum aktif / hilang H+1 — ayo latihan atau swap hari ini!
                                    @endif
                                </span>
                            </div>
                            @if(isset($streakCalendarDays) && count($streakCalendarDays) > 0)
                                <div class="streak-days-row">
                                    @foreach($streakCalendarDays as $day)
                                        <div class="streak-day-cell {{ $day['is_active'] ? 'lit' : '' }} {{ $day['is_today'] ? 'today' : '' }}">
                                            <div style="font-weight:800;">{{ $day['label'] }}</div>
                                            <div style="font-size:1rem; margin: 2px 0;">{{ $day['is_active'] ? '🔥' : '•' }}</div>
                                            <div style="font-size:0.65rem;">{{ $day['day_num'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="stats-2x2-grid">
                            <div class="stat-mini-card">
                                <div class="stat-mini-label">Total XP Terkumpul</div>
                                <div class="stat-mini-val" style="color: #d1c4ff;">{{ $user->xp ?? 0 }} XP</div>
                            </div>
                            <div class="stat-mini-card">
                                <div class="stat-mini-label">Swap Berhasil</div>
                                <div class="stat-mini-val" style="color: var(--accent);">{{ $user->total_swaps ?? 0 }} Sesi</div>
                            </div>
                            <div class="stat-mini-card">
                                <div class="stat-mini-label">Streak Terpanjang</div>
                                <div class="stat-mini-val" style="color: #f87171;">🔥 {{ $user->longest_streak ?? 0 }} Hari</div>
                            </div>
                            <div class="stat-mini-card">
                                <div class="stat-mini-label">Tier Arena Battle</div>
                                <div class="stat-mini-val" style="color: var(--warning);">Tier {{ $user->xp_tier ?? 0 }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- XP Transactions Audit Log -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-history" style="color: var(--primary);"></i>
                                <span>Audit Transaksi XP Terbaru</span>
                            </div>
                        </div>

                        <div class="tx-list">
                            @forelse($user->xpTransactions as $tx)
                                <div class="tx-item">
                                    <div>
                                        <div class="tx-reason">{{ $tx->reason }}</div>
                                        <div class="tx-time">{{ $tx->created_at ? $tx->created_at->diffForHumans() : '' }}</div>
                                    </div>
                                    <div class="tx-amount">+{{ $tx->amount }} XP</div>
                                </div>
                            @empty
                                <div style="color: var(--text-muted); font-size: 0.85rem; padding: 0.5rem 0;">
                                    Belum ada transaksi XP tercatat.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Reviews Received -->
                    <div class="panel-card">
                        <div class="panel-header">
                            <div class="panel-title">
                                <i class="fas fa-star" style="color: var(--warning);"></i>
                                <span>Ulasan dari Komunitas</span>
                            </div>
                        </div>

                        <div>
                            @forelse($user->reviewsReceived as $rev)
                                <div class="review-item">
                                    <div class="review-user-row">
                                        <div class="review-reviewer">
                                            <img src="{{ $rev->reviewer->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" alt="Avatar">
                                            <span>{{ $rev->reviewer->name ?? 'Mitra' }}</span>
                                        </div>
                                        <div class="review-stars">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="fas fa-star" style="{{ $i <= $rev->rating ? 'color: var(--warning);' : 'opacity: 0.2;' }}"></i>
                                            @endfor
                                        </div>
                                    </div>
                                    <div class="review-comment">"{{ $rev->comment }}"</div>
                                </div>
                            @empty
                                <div style="color: var(--text-muted); font-size: 0.85rem; padding: 0.5rem 0;">
                                    Belum ada ulasan yang diterima dari sesi pertukaran.
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

            </div>

            <!-- Footer -->
            <footer class="profile-footer">
                <div>
                    &copy; 2026 <strong>SkillSwap</strong> &bull; Platform Pertukaran Skill dengan Gamifikasi.
                </div>
                <div class="footer-links">
                    <a href="{{ route('user.dashboard') }}" class="footer-link">Dashboard</a>
                    <a href="{{ route('user.discover') }}" class="footer-link">Discover</a>
                    <a href="{{ route('user.battle') }}" class="footer-link">Battle 1v1</a>
                    <a href="{{ route('user.chat') }}" class="footer-link">Chat</a>
                    <a href="{{ route('user.profile') }}" class="footer-link active">Profile</a>
                </div>
            </footer>

        </div>
    </main>

    <!-- ================= MODAL: EDIT PROFIL ================= -->
    <div class="modal-overlay" id="editProfileModal">
        <div class="modal-card">
            <button type="button" class="modal-close-btn" onclick="closeEditProfileModal()">&times;</button>
            <h2 class="modal-title">
                <i class="fas fa-user-edit" style="color: var(--primary);"></i>
                Edit Informasi Profil
            </h2>
            <p class="modal-desc" style="margin-bottom: 1rem;">Perbarui foto profil, data diri, lokasi, kontak, dan bio kamu di SkillSwap.</p>

            @if($errors->hasAny(['avatar_file', 'avatar', 'name', 'location', 'phone', 'bio']))
                <div style="background: rgba(255, 92, 122, 0.15); border: 1px solid rgba(255, 92, 122, 0.45); color: #fecdd3; border-radius: 10px; padding: 0.65rem 0.85rem; font-size: 0.8rem; margin-bottom: 0.85rem;">
                    <i class="fas fa-exclamation-circle" style="margin-right: 0.35rem;"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('user.profile.update') }}" method="POST" enctype="multipart/form-data" onsubmit="return validateWebProfileForm()">
                @csrf
                <div class="modal-body-scroll">
                    <div class="photo-upload-card">
                        <img id="editAvatarPreview" src="{{ $user->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}" style="width:72px; height:72px; border-radius:50%; object-fit:cover; border:2px solid var(--primary); flex-shrink:0; background:#0c0822;" alt="Preview">
                        <div style="flex:1; min-width:0;">
                            <label class="form-label" style="display:block; margin-bottom:0.4rem;">FOTO PROFIL (WAJIB) *</label>
                            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                                <label for="avatarFileInput" class="photo-pick-btn">
                                    <i class="fas fa-camera"></i>
                                    <span>Pilih Foto dari Perangkat</span>
                                </label>
                                <input type="file" name="avatar_file" id="avatarFileInput" accept=".png,.jpeg,.jpg,image/png,image/jpeg" style="display:none;" onchange="previewWebAvatarFile(this)">
                            </div>
                            <div id="avatarFileMeta" class="photo-file-meta" style="display:none;"></div>
                            <div style="font-size:0.72rem; color:var(--text-muted); margin-top:0.3rem;">Format PNG, JPEG, atau JPG (maks. 10 MB).</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">ATAU URL FOTO AVATAR (OPSIONAL)</label>
                        <input type="text" name="avatar" id="avatarUrlInput" class="form-input" value="{{ old('avatar', ($user && $user->has_profile_photo) ? $user->avatar : '') }}" placeholder="https://contoh.com/foto.jpg">
                    </div>

                    <div class="form-group">
                        <label class="form-label">NAMA LENGKAP</label>
                        <input type="text" name="name" class="form-input" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">LOKASI / KOTA</label>
                        <input type="text" name="location" class="form-input" value="{{ old('location', $user->location) }}" placeholder="Contoh: Bandung, Indonesia">
                    </div>

                    <div class="form-group">
                        <label class="form-label">NOMOR TELEPON / WHATSAPP</label>
                        <input type="text" name="phone" class="form-input" value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 08123456789">
                    </div>

                    <div class="form-group" style="margin-bottom: 0.25rem;">
                        <label class="form-label">BIO SINGKAT</label>
                        <textarea name="bio" class="form-input" rows="3" style="resize: vertical;">{{ old('bio', $user->bio) }}</textarea>
                    </div>
                </div>

                <div class="modal-footer-sticky">
                    <button type="button" class="btn-logout" style="border-color: rgba(255,255,255,0.2); color: #fff; background: transparent;" onclick="closeEditProfileModal()">Batal</button>
                    <button type="submit" id="btnSaveWebProfile" class="btn-edit-profile">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: TAMBAH SKILL ================= -->
    <div class="modal-overlay" id="addSkillModal">
        <div class="modal-card" style="max-width: 580px;">
            <button type="button" class="modal-close-btn" onclick="closeAddSkillModal()">&times;</button>
            <h2 class="modal-title" id="addSkillModalTitle">
                <i class="fas fa-plus-circle" style="color: var(--primary);"></i>
                Tambah Keahlian
            </h2>
            <p class="modal-desc" id="addSkillModalDesc">Pilih keahlian yang ingin kamu tambahkan ke profil.</p>

            <form action="{{ route('user.profile.addSkill') }}" method="POST" id="addSkillForm" onsubmit="return validateSkillSelection()">
                @csrf
                <input type="hidden" name="type" id="skillTypeInput" value="teach">
                <input type="hidden" name="level" value="beginner">

                <div class="modal-body-scroll">
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
                        <label class="form-label" style="margin: 0;">CARI &amp; PILIH KEAHLIAN / SKILL</label>
                        <span style="font-size: 0.74rem; color: var(--text-muted); font-weight: 600;">
                            Tersedia <strong id="webVisibleSkillCount" style="color: #a78bfa;">{{ $allSkills->count() }}</strong> keahlian
                        </span>
                    </div>

                    @php
                        $categories = $allSkills->pluck('category.name')->unique()->filter()->values();
                    @endphp
                    <div class="web-filter-row">
                        <div style="position: relative; flex: 1;">
                            <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.85rem;"></i>
                            <input type="text" id="skillSearchWebInput" class="form-input" placeholder="Ketik nama keahlian (Umum, SMK, SMP, SD...)" onkeyup="filterWebSkills()" style="padding-left: 2.5rem; padding-right: 2.2rem; width: 100%;">
                            <button type="button" id="clearSkillSearchBtn" onclick="clearWebSkillSearch()" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: var(--text-muted); cursor: pointer; display: none; font-size: 0.9rem;">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        </div>

                        <div class="web-filter-wrap" id="webSkillFilterWrap">
                            <button type="button" class="btn-web-filter-lines" id="webSkillFilterBtn" onclick="toggleWebFilterMenu(event)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <line x1="6" y1="12" x2="18" y2="12"></line>
                                    <line x1="10" y1="18" x2="14" y2="18"></line>
                                </svg>
                                <span id="webSkillFilterLabel">Semua Kategori</span>
                                <i class="fas fa-chevron-down" style="font-size: 0.65rem; opacity: 0.75;"></i>
                            </button>
                            <div class="web-filter-menu" id="webSkillFilterMenu">
                                <button type="button" class="web-filter-item active" data-cat="Semua" onclick="setWebCategoryFilter('Semua')">
                                    <span>Semua Kategori</span>
                                    <i class="fas fa-check text-xs"></i>
                                </button>
                                @foreach($categories as $cat)
                                    <button type="button" class="web-filter-item" data-cat="{{ $cat }}" onclick="setWebCategoryFilter('{{ addslashes($cat) }}')">
                                        <span>{{ $cat }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Searchable Skill List -->
                    <div class="skill-search-results-box" id="skillSearchResultsBox" style="max-height: 260px; overflow-y: auto; background: var(--bg-card-inner); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px; padding: 0.45rem;">
                        @foreach($allSkills as $s)
                            <div class="web-skill-pick-item" data-id="{{ $s->id }}" data-name="{{ strtolower($s->name) }}" data-category="{{ $s->category->name ?? 'Umum' }}" onclick="selectWebSkill({{ $s->id }}, '{{ addslashes($s->name) }}', this)">
                                <div style="flex: 1;">
                                    <div class="web-skill-item-name">{{ $s->name }}</div>
                                    <div class="web-skill-item-cat">{{ $s->category->name ?? 'Umum' }}</div>
                                </div>
                                <i class="far fa-circle pick-check-icon"></i>
                            </div>
                        @endforeach
                        <div id="noSkillsFoundMsg" style="display: none; padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem;">
                            <i class="fas fa-search" style="font-size: 1.5rem; margin-bottom: 0.5rem; display: block; opacity: 0.5;"></i>
                            Tidak ada keahlian yang cocok dengan kata kunci pencarian.
                        </div>
                    </div>

                    <!-- Hidden input submitted with form -->
                    <input type="hidden" name="skill_id" id="selectedWebSkillId" required>
                    <div id="selectedSkillNotice" style="margin-top: 0.45rem; font-size: 0.8rem; color: var(--accent); font-weight: 600;">
                        Silakan klik salah satu keahlian pada daftar di atas.
                    </div>
                </div>
                </div>

                <div class="modal-footer-sticky">
                    <button type="button" class="btn-logout" style="border-color: rgba(255,255,255,0.2); color: #fff; background: transparent;" onclick="closeAddSkillModal()">Batal</button>
                    <button type="submit" class="btn-edit-profile">
                        <i class="fas fa-check"></i> Tambahkan ke Profil
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentWebCategory = 'Semua';

        function openEditProfileModal(focusPhoto = false) {
            document.getElementById('editProfileModal').style.display = 'flex';
            if (focusPhoto) {
                const f = document.getElementById('avatarFileInput');
                if (f) f.focus();
            }
        }
        function closeEditProfileModal() {
            document.getElementById('editProfileModal').style.display = 'none';
        }
        function previewWebAvatarFile(input) {
            const meta = document.getElementById('avatarFileMeta');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const allowedTypes = ['image/png', 'image/jpeg', 'image/jpg'];
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!allowedTypes.includes((file.type || '').toLowerCase()) && !['png', 'jpeg', 'jpg'].includes(ext)) {
                    alert('Format foto profil harus PNG, JPEG, atau JPG.');
                    input.value = '';
                    if (meta) meta.style.display = 'none';
                    return;
                }
                if (file.size > 10 * 1024 * 1024) {
                    alert('Ukuran foto profil maksimal 10 MB. Silakan pilih file foto yang lebih kecil.');
                    input.value = '';
                    if (meta) meta.style.display = 'none';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('editAvatarPreview');
                    if (img) img.src = e.target.result;
                };
                reader.readAsDataURL(file);
                if (meta) {
                    const sizeKb = Math.max(1, Math.round(file.size / 1024));
                    meta.textContent = 'Terpilih: ' + file.name + ' (' + sizeKb + ' KB)';
                    meta.style.display = 'block';
                }
            }
        }
        function validateWebProfileForm() {
            const hasPhotoAlready = {{ ($user && $user->has_profile_photo) ? 'true' : 'false' }};
            const fileInput = document.getElementById('avatarFileInput');
            const urlInput = document.getElementById('avatarUrlInput');
            const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            const hasUrl = urlInput && urlInput.value.trim().length > 0;
            if (!hasPhotoAlready && !hasFile && !hasUrl) {
                alert('Foto profil wajib ditambahkan! Unggah file foto atau isi URL foto profil terlebih dahulu.');
                return false;
            }
            const saveBtn = document.getElementById('btnSaveWebProfile');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            }
            return true;
        }
        @if($errors->hasAny(['avatar_file', 'avatar', 'name', 'location', 'phone', 'bio']))
        document.addEventListener('DOMContentLoaded', function() {
            openEditProfileModal(true);
        });
        @endif

        function openAddSkillModal(type) {
            document.getElementById('skillTypeInput').value = type;
            const title = document.getElementById('addSkillModalTitle');
            const desc = document.getElementById('addSkillModalDesc');
            if (type === 'teach') {
                title.innerHTML = '<i class="fas fa-chalkboard-teacher" style="color: var(--primary);"></i> Tambah Keahlian Ajar';
                desc.textContent = 'Pilih keahlian yang ingin kamu ajarkan kepada rekan komunitas SkillSwap.';
            } else {
                title.innerHTML = '<i class="fas fa-bullseye" style="color: var(--accent);"></i> Tambah Target Belajar';
                desc.textContent = 'Pilih keahlian yang ingin kamu pelajari dari partner pertukaran skill.';
            }
            clearWebSkillSearch();
            document.getElementById('addSkillModal').style.display = 'flex';
        }
        function closeAddSkillModal() {
            document.getElementById('addSkillModal').style.display = 'none';
        }

        function toggleWebFilterMenu(e) {
            if (e) e.stopPropagation();
            const menu = document.getElementById('webSkillFilterMenu');
            const btn = document.getElementById('webSkillFilterBtn');
            if (!menu || !btn) return;
            const open = menu.classList.contains('show');
            menu.classList.toggle('show', !open);
            btn.classList.toggle('open', !open);
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#webSkillFilterWrap')) {
                const menu = document.getElementById('webSkillFilterMenu');
                const btn = document.getElementById('webSkillFilterBtn');
                if (menu) menu.classList.remove('show');
                if (btn) btn.classList.remove('open');
            }
        });

        function setWebCategoryFilter(cat) {
            currentWebCategory = cat || 'Semua';
            const lbl = document.getElementById('webSkillFilterLabel');
            if (lbl) lbl.textContent = currentWebCategory === 'Semua' ? 'Semua Kategori' : currentWebCategory;
            document.querySelectorAll('#webSkillFilterMenu .web-filter-item').forEach(btn => {
                const active = btn.getAttribute('data-cat') === currentWebCategory;
                btn.classList.toggle('active', active);
                const chk = btn.querySelector('.fa-check');
                if (chk) chk.remove();
                if (active) {
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-check text-xs';
                    btn.appendChild(icon);
                }
            });
            const menu = document.getElementById('webSkillFilterMenu');
            const btn = document.getElementById('webSkillFilterBtn');
            if (menu) menu.classList.remove('show');
            if (btn) btn.classList.remove('open');
            filterWebSkills();
        }

        function filterWebSkills() {
            const query = (document.getElementById('skillSearchWebInput').value || '').toLowerCase().trim();
            const clearBtn = document.getElementById('clearSkillSearchBtn');
            if (clearBtn) clearBtn.style.display = query.length > 0 ? 'block' : 'none';

            const items = document.querySelectorAll('.web-skill-pick-item');
            let visibleCount = 0;

            items.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const category = item.getAttribute('data-category') || '';

                const matchesCat = currentWebCategory === 'Semua' || category === currentWebCategory;
                const matchesQuery = !query || name.includes(query) || category.toLowerCase().includes(query);

                if (matchesCat && matchesQuery) {
                    item.style.display = 'flex';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            const countEl = document.getElementById('webVisibleSkillCount');
            if (countEl) countEl.textContent = visibleCount;

            const noFound = document.getElementById('noSkillsFoundMsg');
            if (noFound) {
                noFound.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        function clearWebSkillSearch() {
            const input = document.getElementById('skillSearchWebInput');
            if (input) input.value = '';
            const clearBtn = document.getElementById('clearSkillSearchBtn');
            if (clearBtn) clearBtn.style.display = 'none';
            setWebCategoryFilter('Semua');
        }

        function selectWebSkill(id, name, elem) {
            document.getElementById('selectedWebSkillId').value = id;
            document.querySelectorAll('.web-skill-pick-item').forEach(it => {
                it.classList.remove('selected');
                const icon = it.querySelector('.pick-check-icon');
                if (icon) {
                    icon.className = 'far fa-circle pick-check-icon';
                }
            });

            if (elem) {
                elem.classList.add('selected');
                const icon = elem.querySelector('.pick-check-icon');
                if (icon) {
                    icon.className = 'fas fa-check-circle pick-check-icon';
                }
            }

            const notice = document.getElementById('selectedSkillNotice');
            if (notice) {
                notice.innerHTML = '<i class="fas fa-check-circle"></i> Keahlian terpilih: <strong>' + name + '</strong>';
                notice.style.color = 'var(--accent)';
            }
        }

        function validateSkillSelection() {
            const val = document.getElementById('selectedWebSkillId').value;
            if (!val) {
                alert('Silakan pilih salah satu keahlian terlebih dahulu.');
                return false;
            }
            return true;
        }

        function togglePwField(inputId, btn) {
            const inp = document.getElementById(inputId);
            if (!inp) return;
            const isHidden = inp.type === 'password';
            inp.type = isHidden ? 'text' : 'password';
            const icon = btn?.querySelector('i');
            if (icon) icon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
        }

        // Auto hide toast
        setTimeout(() => {
            ['toastMsg', 'toastErr'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
        }, 4500);

        // Close modal on click outside
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) {
                e.target.style.display = 'none';
            }
        });
    </script>
</body>
</html>

