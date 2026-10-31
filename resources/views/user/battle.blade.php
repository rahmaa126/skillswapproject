<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Battle Arena 1v1 - SkillSwap</title>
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

        /* ================= HERO HEADER ================= */
        .battle-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1.25rem;
        }
        .battle-hero-left {
            display: flex;
            align-items: center;
            gap: 1.15rem;
        }
        .hero-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(124, 92, 255, 0.35), rgba(236, 72, 153, 0.35));
            border: 1px solid var(--primary-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.35rem;
            box-shadow: 0 8px 20px rgba(124, 92, 255, 0.25);
        }
        .hero-title-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.3rem;
        }
        .hero-title {
            font-size: 1.55rem;
            font-weight: 900;
            letter-spacing: -0.02em;
            color: #fff;
        }
        .hero-badge-smart {
            background: rgba(124, 92, 255, 0.18);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.2rem 0.65rem;
            border-radius: var(--radius-pill);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .hero-desc {
            font-size: 0.85rem;
            color: var(--text-muted);
            line-height: 1.5;
            max-width: 720px;
        }

        .btn-history-pill {
            background: rgba(124, 92, 255, 0.06);
            border: 1px solid rgba(124, 92, 255, 0.4);
            color: #e0e7ff;
            padding: 0.6rem 1.3rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-history-pill:hover {
            background: rgba(124, 92, 255, 0.18);
            border-color: var(--primary);
            color: #fff;
            transform: translateY(-1px);
        }

        /* ================= 2-COLUMN CARDS GRID ================= */
        .battle-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 1.5rem;
            align-items: stretch;
            margin-bottom: 2.5rem;
        }

        .card-panel {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            transition: border-color 0.2s ease;
        }
        .card-panel:hover {
            border-color: var(--border-card-hover);
        }

        .card-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.35rem;
        }
        .card-header-left {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 1.15rem;
            font-weight: 800;
            color: #fff;
        }
        .card-header-pill {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #d1c4ff;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-pill);
        }
        .card-header-subtext {
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 600;
        }
        .card-desc {
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 1.5rem;
        }

        /* Inner Box / Empty State in Left Card */
        .card-inner-box {
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 14px;
            padding: 2.5rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex-grow: 1;
            min-height: 240px;
        }

        .empty-icon-wrap {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .empty-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 0.4rem;
        }
        .empty-desc {
            font-size: 0.82rem;
            color: var(--text-muted);
            max-width: 320px;
            margin-bottom: 1.4rem;
            line-height: 1.5;
        }
        .btn-blue-pill {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 0.6rem 1.4rem;
            border-radius: var(--radius-pill);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-blue-pill:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.45);
            color: #ffffff;
        }

        /* Populated Skills List (if user has registered skills) */
        .skills-list-container {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            width: 100%;
        }
        .skill-select-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: all 0.2s;
        }
        .skill-select-card:hover {
            background: rgba(124, 92, 255, 0.08);
            border-color: var(--primary-border);
        }
        .skill-select-card.active {
            background: rgba(124, 92, 255, 0.16);
            border-color: var(--primary);
            box-shadow: 0 0 14px rgba(124, 92, 255, 0.25);
        }
        .skill-card-name {
            font-weight: 700;
            font-size: 0.9rem;
            color: #fff;
        }
        .skill-card-cat {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .btn-start-matching {
            background: linear-gradient(135deg, var(--primary), #ec4899);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-pill);
            font-size: 0.88rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 6px 20px rgba(124, 92, 255, 0.35);
            margin-top: 1.25rem;
            width: 100%;
            transition: all 0.2s;
        }
        .btn-start-matching:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(124, 92, 255, 0.5);
        }

        /* Right Card Controls */
        .form-row-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .field-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        .field-label {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
        }
        .select-dark {
            background-color: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            font-size: 0.85rem;
            font-weight: 500;
            outline: none;
            cursor: pointer;
            transition: border-color 0.2s;
            width: 100%;
        }
        .select-dark:focus {
            border-color: var(--primary);
        }
        .select-dark:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .select-dark option {
            background: #100b2c;
            color: #fff;
        }

        .btn-send-challenge {
            background: #17123d;
            border: 1px solid rgba(124, 92, 255, 0.35);
            color: #e0e7ff;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 0.65rem 1.4rem;
            border-radius: 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-left: auto;
            transition: all 0.2s ease;
        }
        .btn-send-challenge:hover {
            background: rgba(124, 92, 255, 0.25);
            border-color: var(--primary);
            color: #fff;
            transform: translateY(-1px);
        }

        .card-divider {
            border: none;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            margin: 1.5rem 0;
        }

        .community-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 1.15rem;
        }
        .candidates-placeholder {
            color: #7b779b;
            font-size: 0.85rem;
            text-align: center;
            padding: 1.75rem 1rem;
            background: rgba(255, 255, 255, 0.015);
            border-radius: 12px;
            border: 1px dashed rgba(255, 255, 255, 0.06);
        }

        .candidates-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .candidate-item {
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s;
        }
        .candidate-item:hover {
            background: rgba(124, 92, 255, 0.08);
            border-color: var(--primary-border);
        }
        .candidate-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .candidate-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--primary-border);
        }
        .candidate-name {
            font-weight: 700;
            font-size: 0.88rem;
            color: #fff;
        }
        .candidate-meta {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-top: 2px;
        }
        .btn-quick-challenge {
            background: rgba(124, 92, 255, 0.15);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-pill);
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-quick-challenge:hover {
            background: var(--primary);
            color: #fff;
        }

        /* ================= FOOTER ================= */
        .battle-footer {
            margin-top: auto;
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

        /* ================= MODAL STYLING ================= */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(6, 4, 18, 0.85);
            backdrop-filter: blur(8px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-card {
            background: #140e36;
            border: 1px solid var(--primary-border);
            border-radius: 20px;
            width: 100%;
            max-width: 520px;
            padding: 2rem;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.6);
            animation: modalFadeIn 0.2s ease;
            position: relative;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .modal-close-btn {
            position: absolute;
            top: 1.25rem;
            right: 1.25rem;
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 1.15rem;
            cursor: pointer;
            transition: color 0.2s;
        }
        .modal-close-btn:hover {
            color: #fff;
        }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .modal-desc {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        /* Radar animation for smart matching */
        .radar-box {
            width: 120px;
            height: 120px;
            margin: 1.5rem auto;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .radar-circle {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 2px solid var(--primary);
            opacity: 0;
            animation: radarPulse 2s infinite ease-out;
        }
        .radar-circle:nth-child(2) { animation-delay: 0.6s; }
        .radar-circle:nth-child(3) { animation-delay: 1.2s; }
        .radar-center-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.4rem;
            z-index: 2;
            box-shadow: 0 0 20px rgba(124, 92, 255, 0.6);
        }
        @keyframes radarPulse {
            0% { transform: scale(0.3); opacity: 0.8; }
            100% { transform: scale(1.3); opacity: 0; }
        }

        /* Flash message toast */
        .toast-notification {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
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
            animation: toastSlideUp 0.3s ease;
        }
        @keyframes toastSlideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; width: 100%; }
            .battle-cards-grid { grid-template-columns: 1fr; }
            .content-area { padding: 1.5rem 1.25rem; }
            .user-topbar { padding: 0 1.25rem; }
            .form-row-grid { grid-template-columns: 1fr; }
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
                <a href="{{ route('user.battle') }}" class="user-nav-link active">
                    <i class="fas fa-bolt" style="color: var(--warning);"></i>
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
                    <span>Battle Arena 1v1</span>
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

        <!-- Content Area -->
        <div class="content-area">
            
            @if(session('success'))
                <div class="toast-notification" id="toastMsg">
                    <i class="fas fa-check-circle" style="color: var(--accent); font-size: 1.2rem;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Hero Section -->
            <div class="battle-hero">
                <div class="battle-hero-left">
                    <div class="hero-icon-box">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <div class="hero-title-row">
                            <h1 class="hero-title">Duel Soal 1v1</h1>
                            <span class="hero-badge-smart">SMART MATCHING</span>
                        </div>
                        <p class="hero-desc">
                            Uji keahlianmu dalam duel soal pilihan ganda berbasis AI melawan pengguna lain pada skill yang sama. Raih +100 XP untuk setiap kemenangan!
                        </p>
                    </div>
                </div>

                <div>
                    <button type="button" class="btn-history-pill" onclick="openHistoryModal()">
                        <i class="fas fa-clock-rotate-left"></i>
                        <span>Riwayat Duel</span>
                    </button>
                </div>
            </div>

            <!-- Two Cards Grid -->
            <div class="battle-cards-grid">
                
                <!-- ================= LEFT CARD: PILIH SKILL & MATCHMAKING ================= -->
                <div class="card-panel">
                    <div class="card-header-row">
                        <div class="card-header-left">
                            <i class="fas fa-bolt" style="color: var(--warning);"></i>
                            <span>Pilih Skill & Matchmaking</span>
                        </div>
                        <span class="card-header-pill">{{ $userSkills->count() }} Skill Kamu</span>
                    </div>
                    <p class="card-desc">
                        Pilih salah satu skill yang sudah kamu kuasai. Sistem akan secara otomatis mencari lawan tanding yang seimbang.
                    </p>

                    @if($userSkills->isEmpty())
                        <!-- Empty State (Matching Mockup) -->
                        <div class="card-inner-box">
                            <div class="empty-icon-wrap">
                                <svg width="52" height="52" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="7" y="9" width="34" height="30" rx="8" stroke="#48426d" stroke-width="2" stroke-dasharray="4 4" fill="rgba(255,255,255,0.01)"/>
                                    <path d="M19 19L29 29M29 19L19 29" stroke="#68609c" stroke-width="2.5" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <h3 class="empty-title">Belum Ada Skill Terdaftar</h3>
                            <p class="empty-desc">
                                Tambahkan keahlian di profilmu terlebih dahulu agar dapat berduel.
                            </p>
                            <button type="button" class="btn-blue-pill" onclick="openAddSkillModal()">
                                <i class="fas fa-plus"></i>
                                <span>Tambah Skill di Profil</span>
                            </button>
                        </div>
                    @else
                        <!-- Populated State: User has skills -->
                        <div class="skills-list-container">
                            @foreach($userSkills as $skill)
                                <div class="skill-select-card {{ $loop->first ? 'active' : '' }}" onclick="selectSkillForMatch(this, {{ $skill->id }}, '{{ $skill->name }}')">
                                    <div>
                                        <div class="skill-card-name">{{ $skill->name }}</div>
                                        <div class="skill-card-cat">{{ $skill->category->name ?? 'SkillSwap' }} • Level {{ strtoupper($skill->pivot->level ?? 'INTERMEDIATE') }}</div>
                                    </div>
                                    <i class="fas {{ $loop->first ? 'fa-check-circle text-primary' : 'fa-circle text-muted' }}" style="font-size: 1.1rem;"></i>
                                </div>
                            @endforeach

                            <button type="button" class="btn-start-matching" onclick="startMatchmaking()">
                                <i class="fas fa-bolt"></i>
                                <span>Mulai Smart Matchmaking</span>
                            </button>

                            <button type="button" class="btn-history-pill" style="margin-top: 0.5rem; justify-content: center;" onclick="openAddSkillModal()">
                                <i class="fas fa-plus"></i> Tambah Keahlian Lain
                            </button>
                        </div>
                    @endif
                </div>

                <!-- ================= RIGHT CARD: TANTANG PENGGUNA LAIN SECARA LANGSUNG ================= -->
                <div class="card-panel">
                    <div class="card-header-row">
                        <div class="card-header-left">
                            <i class="fas fa-users" style="color: var(--primary);"></i>
                            <span>Tantang Pengguna Lain Secara Langsung</span>
                        </div>
                        <span class="card-header-subtext">Pilih Lawan & Kirim Duel</span>
                    </div>
                    <p class="card-desc">
                        Tantang rekan komunitas yang memiliki skill yang sama dan sudah mencapai batas minimum XP.
                    </p>

                    <form id="challengeForm" action="{{ route('user.battle.challenge') }}" method="POST">
                        @csrf
                        <div class="form-row-grid">
                            <div class="field-group">
                                <label for="skillSelect" class="field-label">PILIH SKILL DUEL</label>
                                <select id="skillSelect" name="skill_id" class="select-dark" onchange="handleSkillChange(this.value)">
                                    <option value="">-- Pilih Skill --</option>
                                    @foreach($allSkills as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="field-group">
                                <label for="opponentSelect" class="field-label">PILIH CALON LAWAN</label>
                                <select id="opponentSelect" name="opponent_id" class="select-dark" disabled>
                                    <option value="">-- Pilih Skill Terlebih Dahulu --</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end; margin-top: 0.5rem;">
                            <button type="submit" id="btnSendChallenge" class="btn-send-challenge">
                                <i class="fas fa-paper-plane"></i>
                                <span>Kirim Tantangan Duel</span>
                            </button>
                        </div>
                    </form>

                    <hr class="card-divider">

                    <!-- Community Section Below Divider -->
                    <div>
                        <div class="community-header">
                            <i class="fas fa-star" style="color: var(--warning);"></i>
                            <span>Rekan Komunitas yang Siap Ditandingi</span>
                        </div>

                        <div id="candidatesPlaceholder" class="candidates-placeholder">
                            Pilih skill di atas untuk melihat kandidat lawan yang sepadan.
                        </div>

                        <div id="candidatesList" class="candidates-list" style="display: none;">
                            <!-- Populated dynamically via JavaScript -->
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <footer class="battle-footer">
                <div>
                    &copy; 2026 <strong>SkillSwap</strong> &bull; Platform Pertukaran Skill dengan Gamifikasi.
                </div>
                <div class="footer-links">
                    <a href="{{ route('user.dashboard') }}" class="footer-link">Dashboard</a>
                    <a href="{{ route('user.discover') }}" class="footer-link">Discover</a>
                    <a href="{{ route('user.battle') }}" class="footer-link active">Battle 1v1</a>
                    <a href="{{ url('/') }}" class="footer-link">Chat</a>
                    <a href="{{ route('user.dashboard') }}" class="footer-link">Profile</a>
                </div>
            </footer>

        </div>
    </main>

    <!-- ================= MODAL: TAMBAH SKILL DI PROFIL ================= -->
    <div class="modal-overlay" id="addSkillModal">
        <div class="modal-card">
            <button type="button" class="modal-close-btn" onclick="closeAddSkillModal()">&times;</button>
            <h2 class="modal-title">
                <i class="fas fa-plus-circle" style="color: var(--primary);"></i>
                Tambah Keahlian ke Profil
            </h2>
            <p class="modal-desc">
                Pilih bidang keahlian yang ingin kamu ajarkan atau uji dalam Duel 1v1 Arena.
            </p>

            <form action="{{ route('user.battle.quickAddSkill') }}" method="POST">
                @csrf
                <div class="field-group" style="margin-bottom: 1.25rem;">
                    <label class="field-label">PILIH KEAHLIAN / SKILL</label>
                    <select name="skill_id" class="select-dark" required>
                        <option value="">-- Pilih Skill --</option>
                        @foreach($allSkills as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->category->name ?? 'Umum' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="field-group" style="margin-bottom: 1.75rem;">
                    <label class="field-label">TINGKAT KEMAHIRAN (LEVEL)</label>
                    <select name="level" class="select-dark" required>
                        <option value="beginner">Beginner (Pemula)</option>
                        <option value="intermediate" selected>Intermediate (Menengah)</option>
                        <option value="advanced">Advanced (Mahir / Pro)</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                    <button type="button" class="btn-history-pill" onclick="closeAddSkillModal()">Batal</button>
                    <button type="submit" class="btn-blue-pill">
                        <i class="fas fa-check"></i> Simpan Keahlian
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: RIWAYAT DUEL ================= -->
    <div class="modal-overlay" id="historyModal">
        <div class="modal-card" style="max-width: 620px;">
            <button type="button" class="modal-close-btn" onclick="closeHistoryModal()">&times;</button>
            <h2 class="modal-title">
                <i class="fas fa-clock-rotate-left" style="color: var(--warning);"></i>
                Riwayat Duel 1v1
            </h2>
            <p class="modal-desc">
                Daftar pertarungan duel AI pilihan ganda terbaru yang telah kamu selesaikan.
            </p>

            <div style="max-height: 340px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem;">
                @forelse($recentBattles as $b)
                    <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 0.85rem 1rem; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-weight: 700; font-size: 0.9rem; color: #fff;">
                                {{ $b->skill->name ?? 'Duel Skill' }}
                            </div>
                            <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">
                                {{ $b->player1->name ?? 'Player 1' }} ({{ $b->player1_score }}) vs {{ $b->player2->name ?? 'Player 2' }} ({{ $b->player2_score }})
                            </div>
                        </div>

                        <div>
                            @if($b->status === 'finished')
                                @if($user && $b->winner_id === $user->id)
                                    <span style="background: rgba(47, 216, 160, 0.15); border: 1px solid var(--accent-border); color: var(--accent); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                        Menang +100 XP
                                    </span>
                                @else
                                    <span style="background: rgba(255, 92, 122, 0.15); border: 1px solid rgba(255, 92, 122, 0.35); color: var(--danger); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                        Selesai
                                    </span>
                                @endif
                            @else
                                <span style="background: rgba(245, 185, 66, 0.15); border: 1px solid rgba(245, 185, 66, 0.35); color: var(--warning); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                    {{ ucfirst($b->status) }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; padding: 2rem 1rem; color: var(--text-muted); font-size: 0.88rem;">
                        <i class="fas fa-trophy" style="font-size: 2rem; display: block; margin-bottom: 0.6rem; opacity: 0.3;"></i>
                        Belum ada riwayat duel. Mulai duel pertamamu sekarang!
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ================= MODAL: SMART MATCHMAKING ================= -->
    <div class="modal-overlay" id="matchModal">
        <div class="modal-card" style="text-align: center;">
            <h2 class="modal-title" style="justify-content: center;">
                <i class="fas fa-bolt" style="color: var(--warning);"></i>
                Smart Matchmaking
            </h2>
            <p class="modal-desc" id="matchSkillText">
                Mencari rekan komunitas dengan level XP dan skill yang seimbang...
            </p>

            <div class="radar-box">
                <div class="radar-circle"></div>
                <div class="radar-circle"></div>
                <div class="radar-circle"></div>
                <div class="radar-center-icon">
                    <i class="fas fa-swords"></i>
                </div>
            </div>

            <div style="font-size: 0.95rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;" id="matchTimer">
                Menghubungkan ke lawan... (00:03)
            </div>
            <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.5rem;">
                Pool Hadiah: <span style="color: var(--accent); font-weight: 800;">+100 XP Kemenangan</span>
            </div>

            <button type="button" class="btn-history-pill" onclick="cancelMatchmaking()">
                Batalkan Antrean
            </button>
        </div>
    </div>

    <!-- Data Opponents JSON for Dynamic Filtering -->
    <script>
        const potentialOpponents = @json($potentialOpponents);
        let selectedSkillId = null;
        let selectedSkillName = '';
        let matchInterval = null;

        // Skill Selection for Left Card
        function selectSkillForMatch(el, skillId, skillName) {
            document.querySelectorAll('.skill-select-card').forEach(c => {
                c.classList.remove('active');
                const icon = c.querySelector('i');
                if (icon) {
                    icon.className = 'fas fa-circle text-muted';
                }
            });
            el.classList.add('active');
            const icon = el.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-check-circle text-primary';
            }
            selectedSkillId = skillId;
            selectedSkillName = skillName;
        }

        // Dropdown Skill Change in Right Card
        function handleSkillChange(skillId) {
            const opponentSelect = document.getElementById('opponentSelect');
            const placeholder = document.getElementById('candidatesPlaceholder');
            const list = document.getElementById('candidatesList');

            if (!skillId) {
                opponentSelect.disabled = true;
                opponentSelect.innerHTML = '<option value="">-- Pilih Skill Terlebih Dahulu --</option>';
                placeholder.style.display = 'block';
                list.style.display = 'none';
                list.innerHTML = '';
                return;
            }

            const sid = parseInt(skillId);
            // Filter opponents who teach this skill
            const eligible = potentialOpponents.filter(user => {
                return user.teach_skills && user.teach_skills.some(s => s.id === sid);
            });

            opponentSelect.disabled = false;
            opponentSelect.innerHTML = '';

            if (eligible.length === 0) {
                opponentSelect.innerHTML = '<option value="">-- Tidak ada kandidat untuk skill ini --</option>';
                placeholder.style.display = 'block';
                placeholder.textContent = 'Belum ada rekan komunitas terdaftar untuk skill ini.';
                list.style.display = 'none';
                list.innerHTML = '';
                return;
            }

            opponentSelect.innerHTML = '<option value="">-- Pilih Calon Lawan --</option>';
            eligible.forEach(u => {
                const opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = `${u.name} (LVL ${u.level || 1} • ${u.xp || 0} XP)`;
                opponentSelect.appendChild(opt);
            });

            // Populate Community Section
            placeholder.style.display = 'none';
            list.style.display = 'flex';
            list.innerHTML = '';

            eligible.forEach(u => {
                const item = document.createElement('div');
                item.className = 'candidate-item';
                item.innerHTML = `
                    <div class="candidate-left">
                        <img src="${u.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100'}" class="candidate-avatar" alt="${u.name}">
                        <div>
                            <div class="candidate-name">${u.name}</div>
                            <div class="candidate-meta">
                                <span><i class="fas fa-bolt" style="color: var(--warning);"></i> LVL ${u.level || 1}</span>
                                <span>&bull;</span>
                                <span><i class="fas fa-trophy" style="color: var(--accent);"></i> ${u.xp || 0} XP</span>
                                <span>&bull;</span>
                                <span><i class="fas fa-star" style="color: var(--warning);"></i> ${parseFloat(u.rating || 5.0).toFixed(1)}</span>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-quick-challenge" onclick="chooseAndChallenge(${u.id})">
                        Tantang Duel
                    </button>
                `;
                list.appendChild(item);
            });
        }

        function chooseAndChallenge(opponentId) {
            document.getElementById('opponentSelect').value = opponentId;
            document.getElementById('challengeForm').submit();
        }

        // Form Submission validation
        document.getElementById('challengeForm').addEventListener('submit', function(e) {
            const skill = document.getElementById('skillSelect').value;
            const opp = document.getElementById('opponentSelect').value;
            if (!skill || !opp) {
                e.preventDefault();
                alert('Silakan pilih Skill Duel dan Calon Lawan terlebih dahulu!');
            }
        });

        // Modals Controls
        function openAddSkillModal() {
            document.getElementById('addSkillModal').style.display = 'flex';
        }
        function closeAddSkillModal() {
            document.getElementById('addSkillModal').style.display = 'none';
        }

        function openHistoryModal() {
            document.getElementById('historyModal').style.display = 'flex';
        }
        function closeHistoryModal() {
            document.getElementById('historyModal').style.display = 'none';
        }

        // Matchmaking Simulation / Trigger
        function startMatchmaking() {
            const modal = document.getElementById('matchModal');
            const text = document.getElementById('matchSkillText');
            if (selectedSkillName) {
                text.textContent = `Mencari lawan sepadan untuk skill ${selectedSkillName}...`;
            }
            modal.style.display = 'flex';

            let seconds = 3;
            const timerEl = document.getElementById('matchTimer');
            clearInterval(matchInterval);

            matchInterval = setInterval(() => {
                seconds--;
                if (seconds >= 0) {
                    timerEl.textContent = `Menghubungkan ke lawan... (00:0${seconds})`;
                }
                if (seconds === 0) {
                    clearInterval(matchInterval);
                    timerEl.innerHTML = '<span style="color: var(--accent);">Lawan ditemukan! Menyiapkan 3 Soal Pilihan Ganda...</span>';
                    setTimeout(() => {
                        alert('🎉 Match Ditemukan! Kamu dipasangkan dengan lawan seimbang. Bersiaplah menjawab soal duel!');
                        modal.style.display = 'none';
                    }, 1200);
                }
            }, 1000);
        }

        function cancelMatchmaking() {
            clearInterval(matchInterval);
            document.getElementById('matchModal').style.display = 'none';
        }

        // Auto hide toast
        setTimeout(() => {
            const toast = document.getElementById('toastMsg');
            if (toast) toast.style.display = 'none';
        }, 4000);

        // Close modal when click outside card
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) {
                e.target.style.display = 'none';
                clearInterval(matchInterval);
            }
        });
    </script>
</body>
</html>

