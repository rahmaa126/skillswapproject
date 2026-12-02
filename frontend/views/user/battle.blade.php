<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

        /* Live Battle Arena Modal & Incoming Challenge Banner */
        .incoming-challenge-banner {
            background: linear-gradient(135deg, rgba(124, 92, 255, 0.16), rgba(236, 72, 153, 0.14));
            border: 1px solid rgba(124, 92, 255, 0.42);
            border-radius: 16px;
            padding: 1rem 1.35rem;
            margin-bottom: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .incoming-challenge-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .arena-hud {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-card);
            border-radius: 14px;
            padding: 0.9rem 1.1rem;
            margin-bottom: 0.85rem;
        }
        .arena-player {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-width: 0;
        }
        .arena-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }
        .arena-timer-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-weight: 800;
            font-size: 0.9rem;
            background: rgba(47, 216, 160, 0.15);
            border: 1px solid var(--accent-border);
            color: var(--accent);
        }
        .arena-timer-pill.danger {
            background: rgba(255, 92, 122, 0.16);
            border-color: rgba(255, 92, 122, 0.45);
            color: var(--danger);
        }
        .arena-progress-track {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            overflow: hidden;
            margin-bottom: 1.15rem;
        }
        .arena-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--accent);
            transition: width 0.15s linear;
        }
        .arena-question-box {
            background: rgba(12, 8, 34, 0.6);
            border: 1px solid rgba(124, 92, 255, 0.28);
            border-radius: 14px;
            padding: 1.15rem;
            margin-bottom: 1rem;
        }
        .arena-options-grid {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .arena-opt-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            text-align: left;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s;
        }
        .arena-opt-btn:hover:not(:disabled) {
            background: rgba(124, 92, 255, 0.15);
            border-color: var(--primary);
        }
        .arena-opt-btn.correct {
            background: rgba(47, 216, 160, 0.16);
            border-color: var(--accent);
            color: #d9fff0;
        }
        .arena-opt-btn.wrong {
            background: rgba(255, 92, 122, 0.16);
            border-color: var(--danger);
            color: #ffdce3;
        }
        .arena-opt-letter {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.8rem;
            flex-shrink: 0;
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
            @if(session('error'))
                <div class="toast-notification" id="toastErr" style="border-color: rgba(255, 92, 122, 0.55);">
                    <i class="fas fa-exclamation-triangle" style="color: var(--danger); font-size: 1.2rem;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(isset($incomingChallenges) && $incomingChallenges->isNotEmpty())
                <div class="incoming-challenge-banner">
                    <div style="display:flex; align-items:center; gap:0.5rem; font-weight:800; font-size:0.9rem; color:#fff;">
                        <i class="fas fa-bolt" style="color: var(--warning);"></i>
                        <span>Tantangan Duel 1v1 Menunggu Konfirmasi ({{ $incomingChallenges->count() }})</span>
                    </div>
                    @foreach($incomingChallenges as $ch)
                        <div class="incoming-challenge-row" id="bannerChallenge-{{ $ch->id }}">
                            <div style="display:flex; align-items:center; gap:0.75rem;">
                                <img src="{{ $ch->challenger->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:2px solid var(--primary);" alt="Challenger">
                                <div>
                                    <div style="font-weight:800; font-size:0.92rem; color:#fff;">
                                        {{ $ch->challenger->name ?? 'Penantang' }} menantangmu berduel!
                                    </div>
                                    <div style="font-size:0.78rem; color: var(--text-muted);">
                                        Skill: <strong style="color: var(--accent);">{{ $ch->skill->name ?? 'SkillSwap' }}</strong> ({{ strtoupper($ch->skill_level ?? 'BEGINNER') }}) • 60 Detik/Soal • Hadiah +65 XP
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex; gap:0.5rem;">
                                <button type="button" class="btn-quick-challenge" style="background: var(--accent); color:#0c0822; font-weight:800;" onclick="respondChallengeBanner({{ $ch->id }}, 'accept')">
                                    <i class="fas fa-check"></i> Terima &amp; Mulai
                                </button>
                                <button type="button" class="btn-history-pill" onclick="respondChallengeBanner({{ $ch->id }}, 'decline')">
                                    <i class="fas fa-times"></i> Tolak
                                </button>
                            </div>
                        </div>
                    @endforeach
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
                            <span class="hero-badge-smart">SMART MATCHING • 60 DETIK/SOAL</span>
                        </div>
                        <p class="hero-desc">
                            Uji keahlianmu dalam duel pilihan ganda AI melawan rekan dengan skill profil yang sama. Penilaian berdasarkan akurasi benar terbanyak dan kecepatan milidetik. Raih <strong>+65 XP</strong> untuk pemenang (33 XP jika imbang)!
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
                        <!-- Populated State: User has skills (Single Source of Truth with Profile) -->
                        <div class="skills-list-container">
                            @foreach($userSkills as $skill)
                                <div class="skill-select-card {{ $loop->first ? 'active' : '' }}" data-skill-id="{{ $skill['skill_id'] }}" data-skill-name="{{ $skill['skill_name'] }}" onclick="selectSkillForMatch(this, {{ $skill['skill_id'] }}, @js($skill['skill_name']))">
                                    <div>
                                        <div class="skill-card-name">{{ $skill['skill_name'] }}</div>
                                        <div class="skill-card-cat">{{ $skill['category_name'] }} • Level {{ strtoupper($skill['skill_level']) }}</div>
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
                        Pilih skill dari profilmu untuk memfilter rekan komunitas yang menguasai skill yang sama dan memenuhi minimal 50 XP.
                    </p>

                    <form id="challengeForm" action="{{ route('user.battle.challenge') }}" method="POST">
                        @csrf
                        <div class="form-row-grid">
                            <div class="field-group">
                                <label for="skillSelect" class="field-label">PILIH SKILL DUEL (DARI PROFILMU)</label>
                                <select id="skillSelect" name="skill_id" class="select-dark" onchange="handleSkillChange(this.value)">
                                    <option value="">-- Pilih Skill Profil --</option>
                                    @foreach($userSkills as $s)
                                        <option value="{{ $s['skill_id'] }}">{{ $s['display_label'] }}</option>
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
                <div class="field-group" style="margin-bottom: 1rem;">
                    <label class="field-label">PILIH KEAHLIAN / SKILL</label>
                    <select name="skill_id" class="select-dark" required>
                        <option value="">-- Pilih Skill --</option>
                        @foreach($allSkills as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->category->name ?? 'Umum' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row-grid" style="margin-bottom: 0.75rem;">
                    <div class="field-group">
                        <label class="field-label">TIPE KEAHLIAN DI PROFIL</label>
                        <select name="type" class="select-dark">
                            <option value="teach">Keahlian Ajar (Teach)</option>
                            <option value="learn">Target Belajar (Learn)</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label class="field-label">LEVEL KEMAHIRAN</label>
                        <select name="level" class="select-dark">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1.5rem;">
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
                    @php
                        $oppDisplay = $b->is_bot_match ? 'SwapBot AI Rival' : ($b->player2->name ?? 'Player 2');
                        $isDone = in_array($b->status, ['finished', 'completed'], true);
                    @endphp
                    <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 0.85rem 1rem; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-weight: 700; font-size: 0.9rem; color: #fff;">
                                {{ $b->skill->name ?? 'Duel Skill' }}
                                <span style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">({{ strtoupper($b->skill_level ?? 'BEGINNER') }})</span>
                            </div>
                            <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">
                                {{ $b->player1->name ?? 'Player 1' }} ({{ $b->player1_correct ?? 0 }} benar • {{ number_format(($b->player1_total_time_ms ?? 0) / 1000, 1) }}s)
                                vs
                                {{ $oppDisplay }} ({{ $b->player2_correct ?? 0 }} benar • {{ number_format(($b->player2_total_time_ms ?? 0) / 1000, 1) }}s)
                            </div>
                        </div>

                        <div>
                            @if($isDone)
                                @if($b->is_draw || $b->result === 'draw')
                                    <span style="background: rgba(245, 185, 66, 0.15); border: 1px solid rgba(245, 185, 66, 0.35); color: var(--warning); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                        Imbang +33 XP
                                    </span>
                                @elseif($user && (int) $b->winner_id === (int) $user->id)
                                    <span style="background: rgba(47, 216, 160, 0.15); border: 1px solid var(--accent-border); color: var(--accent); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                        Menang +65 XP
                                    </span>
                                @else
                                    <span style="background: rgba(255, 92, 122, 0.15); border: 1px solid rgba(255, 92, 122, 0.35); color: var(--danger); padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 800;">
                                        Kalah • 0 XP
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
                Mencari lawan seimbang di antrean... (00:08)
            </div>
            <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                Hadiah Pemenang: <span style="color: var(--accent); font-weight: 800;">+65 XP</span> • Imbang: <span style="color: var(--warning); font-weight: 800;">+33 XP</span> • 60 Detik/Soal
            </div>

            <div style="display:flex; gap:0.75rem; justify-content:center; flex-wrap:wrap;">
                <button type="button" id="btnBotFallback" class="btn-blue-pill" style="display:none;" onclick="startWithBotFallback()">
                    <i class="fas fa-robot"></i> Lawan AI Master Bot
                </button>
                <button type="button" class="btn-history-pill" onclick="cancelMatchmaking()">
                    Batalkan Antrean
                </button>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: LIVE 1V1 BATTLE ARENA (60 DETIK/SOAL) ================= -->
    <div class="modal-overlay" id="battleArenaModal">
        <div class="modal-card" style="max-width: 660px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.85rem;">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <i class="fas fa-bolt" style="color: var(--warning);"></i>
                    <span id="arenaSkillTitle" style="font-weight:800; color:#fff; font-size:0.95rem;">Battle Arena 1v1</span>
                </div>
                <span id="arenaRoundBadge" style="background: rgba(124,92,255,0.2); border: 1px solid var(--primary-border); color: #c4b5fd; font-size:0.75rem; font-weight:800; padding:0.25rem 0.65rem; border-radius:999px;">RONDE 1/3</span>
            </div>

            <div id="arenaActiveBody">
                <div class="arena-hud">
                    <div class="arena-player">
                        <img id="arenaP1Avatar" src="{{ $user->avatar ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100' }}" class="arena-avatar" alt="P1">
                        <div>
                            <div id="arenaP1Name" style="font-weight:800; font-size:0.86rem; color:#fff;">Kamu</div>
                            <div id="arenaP1Stats" style="font-size:0.75rem; color: var(--accent); font-weight:700;">0 Benar • 0.0s</div>
                        </div>
                    </div>

                    <div id="arenaTimerPill" class="arena-timer-pill">
                        <i class="fas fa-clock"></i>
                        <span id="arenaTimerValue">60.0s</span>
                    </div>

                    <div class="arena-player" style="flex-direction: row-reverse; text-align:right;">
                        <img id="arenaP2Avatar" src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100" class="arena-avatar" style="border-color:#ec4899;" alt="P2">
                        <div>
                            <div id="arenaP2Name" style="font-weight:800; font-size:0.86rem; color:#fff;">Lawan</div>
                            <div id="arenaP2Stats" style="font-size:0.75rem; color: #f472b6; font-weight:700;">0 Benar • 0.0s</div>
                        </div>
                    </div>
                </div>

                <div class="arena-progress-track">
                    <div id="arenaProgressFill" class="arena-progress-fill" style="width: 100%;"></div>
                </div>

                <div class="arena-question-box">
                    <div id="arenaQuestionText" style="font-size: 1rem; font-weight: 700; color: #fff; line-height: 1.55;">Memuat soal...</div>
                </div>

                <div id="arenaOptionsGrid" class="arena-options-grid"></div>

                <div id="arenaFeedbackBox" style="display:none; margin-top: 1rem; padding: 0.9rem 1rem; border-radius: 12px;">
                    <div id="arenaFeedbackTitle" style="font-weight:800; font-size:0.9rem; margin-bottom:0.35rem;"></div>
                    <div id="arenaFeedbackExp" style="font-size:0.82rem; color: var(--text-muted); line-height:1.45;"></div>
                    <div style="margin-top:0.85rem; display:flex; justify-content:flex-end;">
                        <button type="button" id="btnNextArenaRound" class="btn-blue-pill" onclick="nextArenaRound()">
                            Lanjut Soal Berikutnya <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div id="arenaWaitingBody" style="display:none; text-align:center; padding: 2rem 1rem;">
                <i class="fas fa-hourglass-half fa-spin" style="font-size:2.4rem; color: var(--warning); margin-bottom: 1rem;"></i>
                <h3 style="font-size:1.15rem; font-weight:800; color:#fff; margin-bottom:0.4rem;">Semua Soal Sudah Dijawab!</h3>
                <p style="font-size:0.86rem; color: var(--text-muted);">Menunggu lawan menyelesaikan kuis untuk menghitung akurasi &amp; waktu tercepat...</p>
            </div>

            <div id="arenaResultBody" style="display:none; text-align:center; padding: 1.25rem 0.5rem;">
                <div id="arenaResultIcon" style="font-size:3rem; margin-bottom: 0.65rem;">🏆</div>
                <h2 id="arenaResultTitle" style="font-size:1.35rem; font-weight:900; color:#fff; margin-bottom:0.35rem;">Hasil Duel</h2>
                <p id="arenaResultSubtitle" style="font-size:0.86rem; color: var(--text-muted); margin-bottom: 1.25rem;"></p>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; margin-bottom: 1.25rem;">
                    <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--border-card); border-radius: 12px; padding: 0.9rem;">
                        <div id="resP1Label" style="font-weight:800; color:#fff; font-size:0.88rem;">Player 1</div>
                        <div id="resP1Detail" style="font-size:0.8rem; color: var(--accent); margin-top:0.3rem;">0 Benar • 0.00s</div>
                    </div>
                    <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--border-card); border-radius: 12px; padding: 0.9rem;">
                        <div id="resP2Label" style="font-weight:800; color:#fff; font-size:0.88rem;">Player 2</div>
                        <div id="resP2Detail" style="font-size:0.8rem; color: #f472b6; margin-top:0.3rem;">0 Benar • 0.00s</div>
                    </div>
                </div>

                <div id="arenaXpRewardPill" style="display:inline-flex; align-items:center; gap:0.5rem; background: rgba(47,216,160,0.14); border:1px solid var(--accent-border); color: var(--accent); padding: 0.55rem 1.2rem; border-radius:999px; font-weight:800; font-size:0.9rem; margin-bottom: 1.25rem;">
                    +65 XP
                </div>

                <div>
                    <button type="button" class="btn-blue-pill" onclick="window.location.href='{{ route('user.battle') }}'">
                        Selesai &amp; Kembali ke Lobby
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Single Source of Truth Battle JS (60s/soal, Server Reconnect Sync, Accuracy -> Speed Tie-Breaker) -->
    <script>
        const currentUserId = {{ (int) ($user->id ?? 0) }};
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
        const initialUserSkills = @json($userSkills);
        const initialActiveBattle = @json($activeBattlePayload);

        let selectedSkillId = initialUserSkills.length ? initialUserSkills[0].skill_id : null;
        let selectedSkillName = initialUserSkills.length ? initialUserSkills[0].skill_name : '';
        let matchPollInterval = null;
        let matchCountdownInterval = null;

        let liveBattle = null;
        let arenaRoundIdx = 0;
        let arenaTimeLeft = 60.0;
        let arenaTimerInterval = null;
        let arenaWaitingPoll = null;
        let arenaRoundLocked = false;

        // Auto-resume ongoing battle if redirected from notification or reconnect
        document.addEventListener('DOMContentLoaded', () => {
            if (initialActiveBattle && ['ongoing', 'active'].includes(initialActiveBattle.status)) {
                openLiveBattleArena(initialActiveBattle);
            }
        });

        function selectSkillForMatch(el, skillId, skillName) {
            document.querySelectorAll('.skill-select-card').forEach(c => {
                c.classList.remove('active');
                const icon = c.querySelector('i');
                if (icon) icon.className = 'fas fa-circle text-muted';
            });
            el.classList.add('active');
            const icon = el.querySelector('i');
            if (icon) icon.className = 'fas fa-check-circle text-primary';
            selectedSkillId = skillId;
            selectedSkillName = skillName;
        }

        // Dynamic Cascading Filter: Fetch eligible opponents sharing the exact skill_id via centralized backend query
        async function handleSkillChange(skillId) {
            const opponentSelect = document.getElementById('opponentSelect');
            const placeholder = document.getElementById('candidatesPlaceholder');
            const list = document.getElementById('candidatesList');

            if (!skillId) {
                opponentSelect.disabled = true;
                opponentSelect.innerHTML = '<option value="">-- Pilih Skill Terlebih Dahulu --</option>';
                placeholder.style.display = 'block';
                placeholder.textContent = 'Pilih skill di atas untuk melihat kandidat lawan yang sepadan.';
                list.style.display = 'none';
                list.innerHTML = '';
                return;
            }

            opponentSelect.disabled = true;
            opponentSelect.innerHTML = '<option value="">Memuat rekan komunitas...</option>';
            placeholder.style.display = 'block';
            placeholder.textContent = 'Mencari rekan komunitas dengan skill yang sama...';
            list.style.display = 'none';

            try {
                const res = await fetch(`{{ route('user.battle.opponents') }}?skill_id=${encodeURIComponent(skillId)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();
                const eligible = (res.ok && json.data) ? json.data : [];

                if (eligible.length === 0) {
                    opponentSelect.disabled = true;
                    opponentSelect.innerHTML = '<option value="">-- Tidak ada kandidat (>= 50 XP) untuk skill ini --</option>';
                    placeholder.style.display = 'block';
                    placeholder.textContent = 'Belum ada rekan komunitas dengan skill ini yang memenuhi minimal 50 XP.';
                    list.style.display = 'none';
                    list.innerHTML = '';
                    return;
                }

                opponentSelect.disabled = false;
                opponentSelect.innerHTML = '<option value="">-- Pilih Calon Lawan --</option>';
                eligible.forEach(u => {
                    const opt = document.createElement('option');
                    opt.value = u.id;
                    const levelTag = u.is_same_skill_level ? ' ★ Level Setara' : ` • ${String(u.skill_level || '').toUpperCase()}`;
                    opt.textContent = `${u.name} (LVL ${u.level || 1} • ${u.xp || 0} XP${levelTag})`;
                    opponentSelect.appendChild(opt);
                });

                placeholder.style.display = 'none';
                list.style.display = 'flex';
                list.innerHTML = '';

                eligible.forEach(u => {
                    const item = document.createElement('div');
                    item.className = 'candidate-item';
                    const sameBadge = u.is_same_skill_level
                        ? '<span style="color:#2fd8a0;font-weight:800;">★ Level Setara</span>'
                        : `<span>Level ${String(u.skill_level || 'beginner').toUpperCase()}</span>`;
                    const onlineDot = u.is_online ? '<span style="color:#2fd8a0;">● Online</span>' : '<span>Offline</span>';

                    item.innerHTML = `
                        <div class="candidate-left">
                            <img src="${u.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100'}" class="candidate-avatar" alt="${u.name}">
                            <div>
                                <div class="candidate-name">${u.name}</div>
                                <div class="candidate-meta">
                                    ${sameBadge}
                                    <span>&bull;</span>
                                    <span><i class="fas fa-bolt" style="color: var(--warning);"></i> LVL ${u.level || 1} (${u.xp || 0} XP)</span>
                                    <span>&bull;</span>
                                    ${onlineDot}
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-quick-challenge" onclick="chooseAndChallenge(${u.id})">
                            Tantang Duel
                        </button>
                    `;
                    list.appendChild(item);
                });
            } catch (err) {
                opponentSelect.disabled = true;
                opponentSelect.innerHTML = '<option value="">-- Gagal memuat kandidat --</option>';
                placeholder.style.display = 'block';
                placeholder.textContent = 'Gagal memuat kandidat lawan. Coba pilih ulang skill.';
            }
        }

        function chooseAndChallenge(opponentId) {
            document.getElementById('opponentSelect').value = opponentId;
            document.getElementById('challengeForm').submit();
        }

        document.getElementById('challengeForm').addEventListener('submit', function(e) {
            const skill = document.getElementById('skillSelect').value;
            const opp = document.getElementById('opponentSelect').value;
            if (!skill || !opp) {
                e.preventDefault();
                alert('Silakan pilih Skill Duel dan Calon Lawan terlebih dahulu!');
            }
        });

        async function respondChallengeBanner(challengeId, action) {
            try {
                const res = await fetch(`/battle/challenges/${challengeId}/respond`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ action }),
                });
                const json = await res.json();
                if (!res.ok || json.status !== 'success') {
                    alert(json.message || 'Gagal memproses tantangan duel.');
                    return;
                }
                if (action === 'accept' && json.data && json.data.battle) {
                    const bannerEl = document.getElementById(`bannerChallenge-${challengeId}`);
                    if (bannerEl) bannerEl.remove();
                    openLiveBattleArena(json.data.battle);
                } else {
                    window.location.reload();
                }
            } catch (e) {
                alert('Terjadi gangguan koneksi.');
            }
        }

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

        // Smart Matchmaking (real backend queue + AI bot fallback after countdown)
        async function startMatchmaking() {
            if (!selectedSkillId) {
                alert('Tambahkan dan pilih minimal 1 skill dari profilmu terlebih dahulu.');
                return;
            }

            const modal = document.getElementById('matchModal');
            const text = document.getElementById('matchSkillText');
            const timerEl = document.getElementById('matchTimer');
            const botBtn = document.getElementById('btnBotFallback');

            text.textContent = `Mencari lawan sepadan untuk skill ${selectedSkillName}...`;
            botBtn.style.display = 'none';
            modal.style.display = 'flex';

            clearInterval(matchPollInterval);
            clearInterval(matchCountdownInterval);

            try {
                const res = await fetch(`{{ route('user.battle.queueJoin') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ skill_id: selectedSkillId, allow_bot_fallback: false }),
                });
                const json = await res.json();
                if (!res.ok) {
                    modal.style.display = 'none';
                    alert(json.message || (json.errors ? Object.values(json.errors).flat()[0] : 'Gagal masuk antrean battle.'));
                    return;
                }

                if (json.status === 'matched' && json.data && json.data.battle) {
                    modal.style.display = 'none';
                    openLiveBattleArena(json.data.battle);
                    return;
                }

                let seconds = 8;
                timerEl.textContent = `Mencari lawan seimbang di antrean... (00:0${seconds})`;

                matchCountdownInterval = setInterval(() => {
                    seconds--;
                    if (seconds > 0) {
                        timerEl.textContent = `Mencari lawan seimbang di antrean... (00:0${seconds})`;
                    } else {
                        clearInterval(matchCountdownInterval);
                        timerEl.innerHTML = '<span style="color: var(--warning);">Belum ada lawan online. Kamu bisa tunggu atau lawan AI Master Bot!</span>';
                        botBtn.style.display = 'inline-flex';
                    }
                }, 1000);

                matchPollInterval = setInterval(async () => {
                    try {
                        const sRes = await fetch(`{{ route('user.battle.queueStatus') }}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const sJson = await sRes.json();
                        if (sRes.ok && sJson.status === 'matched' && sJson.battle) {
                            clearInterval(matchPollInterval);
                            clearInterval(matchCountdownInterval);
                            modal.style.display = 'none';
                            openLiveBattleArena(sJson.battle);
                        }
                    } catch (err) {}
                }, 1500);
            } catch (e) {
                modal.style.display = 'none';
                alert('Terjadi kesalahan jaringan saat memulai matchmaking.');
            }
        }

        async function startWithBotFallback() {
            clearInterval(matchPollInterval);
            clearInterval(matchCountdownInterval);
            try {
                const res = await fetch(`{{ route('user.battle.queueJoin') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ skill_id: selectedSkillId, allow_bot_fallback: true }),
                });
                const json = await res.json();
                document.getElementById('matchModal').style.display = 'none';
                if (res.ok && json.data && json.data.battle) {
                    openLiveBattleArena(json.data.battle);
                } else {
                    alert(json.message || 'Gagal menyiapkan AI Master Bot.');
                }
            } catch (e) {
                alert('Gagal memulai battle dengan AI Bot.');
            }
        }

        async function cancelMatchmaking() {
            clearInterval(matchPollInterval);
            clearInterval(matchCountdownInterval);
            document.getElementById('matchModal').style.display = 'none';
            try {
                await fetch(`{{ route('user.battle.queueCancel') }}`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                });
            } catch (e) {}
        }

        // ================= LIVE 1V1 BATTLE ARENA (60 DETIK/SOAL + RECONNECT SYNC) =================
        function openLiveBattleArena(battleData) {
            liveBattle = battleData;
            document.getElementById('battleArenaModal').style.display = 'flex';
            document.getElementById('arenaSkillTitle').textContent = `${battleData.skill?.name || 'Battle 1v1'} • ${String(battleData.skill_level || 'beginner').toUpperCase()}`;

            const p1 = battleData.player1 || {};
            const p2 = battleData.player2 || { name: 'SwapBot AI Rival' };
            document.getElementById('arenaP1Name').textContent = p1.name || 'Player 1';
            document.getElementById('arenaP2Name').textContent = p2.name || 'Player 2';
            if (p1.avatar) document.getElementById('arenaP1Avatar').src = p1.avatar;
            if (p2.avatar) document.getElementById('arenaP2Avatar').src = p2.avatar;

            updateArenaHudStats(battleData);

            if (battleData.is_finished || ['completed', 'finished'].includes(battleData.status)) {
                showArenaFinalResult(battleData);
                return;
            }

            if (battleData.waiting_opponent) {
                showArenaWaitingState();
                return;
            }

            // Pick first unanswered round (or resume server current round)
            const answered = battleData.viewer_answered_rounds || [];
            let resumeIdx = (battleData.rounds || []).findIndex(r => !answered.includes(r.round_no));
            if (resumeIdx < 0) resumeIdx = 0;

            arenaRoundIdx = resumeIdx;
            const remainingSecs = Math.max(0.5, (battleData.remaining_ms ?? 60000) / 1000);
            renderArenaRound(remainingSecs);
        }

        function updateArenaHudStats(b) {
            document.getElementById('arenaP1Stats').textContent = `${b.player1_correct || 0} Benar • ${((b.player1_total_time_ms || 0) / 1000).toFixed(1)}s`;
            document.getElementById('arenaP2Stats').textContent = `${b.player2_correct || 0} Benar • ${((b.player2_total_time_ms || 0) / 1000).toFixed(1)}s`;
        }

        function renderArenaRound(initialSecs = 60.0) {
            clearInterval(arenaTimerInterval);
            clearInterval(arenaWaitingPoll);
            arenaRoundLocked = false;

            document.getElementById('arenaActiveBody').style.display = 'block';
            document.getElementById('arenaWaitingBody').style.display = 'none';
            document.getElementById('arenaResultBody').style.display = 'none';
            document.getElementById('arenaFeedbackBox').style.display = 'none';

            const rounds = liveBattle.rounds || [];
            const round = rounds[arenaRoundIdx];
            if (!round) {
                showArenaWaitingState();
                return;
            }

            document.getElementById('arenaRoundBadge').textContent = `RONDE ${round.round_no}/${rounds.length}`;
            document.getElementById('arenaQuestionText').textContent = round.question;

            const optsGrid = document.getElementById('arenaOptionsGrid');
            optsGrid.innerHTML = '';
            (round.options || []).forEach((optText, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'arena-opt-btn';
                btn.innerHTML = `<span class="arena-opt-letter">${String.fromCharCode(65 + idx)}</span><span>${optText}</span>`;
                btn.onclick = () => submitArenaAnswer(idx, false);
                optsGrid.appendChild(btn);
            });

            arenaTimeLeft = Math.min(60.0, Math.max(0.5, initialSecs));
            updateArenaTimerUI();

            arenaTimerInterval = setInterval(() => {
                arenaTimeLeft = Math.max(0, Math.round((arenaTimeLeft - 0.1) * 10) / 10);
                updateArenaTimerUI();
                if (arenaTimeLeft <= 0) {
                    clearInterval(arenaTimerInterval);
                    submitArenaAnswer(null, true);
                }
            }, 100);
        }

        function updateArenaTimerUI() {
            const pill = document.getElementById('arenaTimerPill');
            const val = document.getElementById('arenaTimerValue');
            const fill = document.getElementById('arenaProgressFill');
            val.textContent = `${arenaTimeLeft.toFixed(1)}s`;
            fill.style.width = `${Math.max(0, Math.min(100, (arenaTimeLeft / 60.0) * 100))}%`;
            if (arenaTimeLeft <= 10.0) {
                pill.classList.add('danger');
                fill.style.background = '#ff5c7a';
            } else {
                pill.classList.remove('danger');
                fill.style.background = '#2fd8a0';
            }
        }

        async function submitArenaAnswer(chosenIdx, isTimeout) {
            if (arenaRoundLocked || !liveBattle) return;
            arenaRoundLocked = true;
            clearInterval(arenaTimerInterval);

            const round = (liveBattle.rounds || [])[arenaRoundIdx];
            const elapsedMs = isTimeout ? 60000 : Math.min(60000, Math.max(100, Math.round((60.0 - arenaTimeLeft) * 1000)));

            const buttons = document.querySelectorAll('#arenaOptionsGrid .arena-opt-btn');
            buttons.forEach(b => b.disabled = true);

            try {
                const res = await fetch(`/battle/${liveBattle.id}/answer`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        round_no: round.round_no,
                        chosen_option: chosenIdx,
                        response_time_ms: elapsedMs,
                        is_timeout: isTimeout,
                    }),
                });
                const json = await res.json();
                const data = json.data || {};
                if (data.battle) {
                    liveBattle = data.battle;
                    updateArenaHudStats(liveBattle);
                }

                const correctOpt = data.correct_option ?? round.correct_option;
                buttons.forEach((b, idx) => {
                    if (idx === correctOpt) b.classList.add('correct');
                    else if (idx === chosenIdx && !data.is_correct) b.classList.add('wrong');
                });

                const fbBox = document.getElementById('arenaFeedbackBox');
                const fbTitle = document.getElementById('arenaFeedbackTitle');
                const fbExp = document.getElementById('arenaFeedbackExp');
                fbBox.style.display = 'block';
                fbBox.style.background = data.is_correct ? 'rgba(47,216,160,0.1)' : 'rgba(255,92,122,0.1)';
                fbBox.style.border = data.is_correct ? '1px solid var(--accent-border)' : '1px solid rgba(255,92,122,0.35)';
                fbTitle.style.color = data.is_correct ? '#2fd8a0' : '#ff5c7a';
                fbTitle.textContent = isTimeout
                    ? 'Waktu Habis! (0 Benar • 60.000 ms)'
                    : (data.is_correct ? `Benar! (${((data.response_time_ms || elapsedMs) / 1000).toFixed(2)} detik)` : `Kurang Tepat! (${((data.response_time_ms || elapsedMs) / 1000).toFixed(2)} detik)`);
                fbExp.textContent = data.explanation || round.explanation || '';

                const nextBtn = document.getElementById('btnNextArenaRound');
                nextBtn.textContent = (arenaRoundIdx + 1 < (liveBattle.rounds || []).length)
                    ? 'Lanjut Soal Berikutnya →'
                    : 'Lihat Hasil Duel 🏆';
            } catch (err) {
                alert('Gagal mengirim jawaban. Periksa koneksi lalu coba lagi.');
                arenaRoundLocked = false;
            }
        }

        function nextArenaRound() {
            if (!liveBattle) return;
            if (liveBattle.is_finished || ['completed', 'finished'].includes(liveBattle.status)) {
                showArenaFinalResult(liveBattle);
                return;
            }
            if (arenaRoundIdx + 1 < (liveBattle.rounds || []).length) {
                arenaRoundIdx++;
                renderArenaRound(60.0);
                return;
            }
            showArenaWaitingState();
        }

        function showArenaWaitingState() {
            clearInterval(arenaTimerInterval);
            clearInterval(arenaWaitingPoll);
            document.getElementById('arenaActiveBody').style.display = 'none';
            document.getElementById('arenaResultBody').style.display = 'none';
            document.getElementById('arenaWaitingBody').style.display = 'block';

            arenaWaitingPoll = setInterval(async () => {
                try {
                    const res = await fetch(`/battle/${liveBattle.id}/sync`, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    if (res.ok && json.data) {
                        liveBattle = json.data;
                        if (liveBattle.is_finished || ['completed', 'finished'].includes(liveBattle.status)) {
                            clearInterval(arenaWaitingPoll);
                            showArenaFinalResult(liveBattle);
                        }
                    }
                } catch (e) {}
            }, 2000);
        }

        function showArenaFinalResult(b) {
            clearInterval(arenaTimerInterval);
            clearInterval(arenaWaitingPoll);
            document.getElementById('arenaActiveBody').style.display = 'none';
            document.getElementById('arenaWaitingBody').style.display = 'none';
            document.getElementById('arenaResultBody').style.display = 'block';

            const isP1 = Number(b.player1_id) === Number(currentUserId);
            const myXp = isP1 ? (b.player1_xp_gain || 0) : (b.player2_xp_gain || 0);
            const isDraw = Boolean(b.is_draw || b.result === 'draw');
            const isWinner = !isDraw && Number(b.winner_id) === Number(currentUserId);

            document.getElementById('arenaResultIcon').textContent = isDraw ? '🤝' : (isWinner ? '🏆' : '🥈');
            document.getElementById('arenaResultTitle').textContent = isDraw
                ? 'Hasil Imbang!'
                : (isWinner ? 'Kamu Memenangkan Duel!' : 'Lawan Lebih Unggul Kali Ini');
            document.getElementById('arenaResultSubtitle').textContent = isDraw
                ? 'Akurasi dan kecepatan milidetik kalian persis sama!'
                : (isWinner ? 'Selamat! Akurasi dan kecepatanmu mengungguli lawan.' : 'Tetap semangat! Terus berlatih untuk merebut +65 XP.');

            document.getElementById('resP1Label').textContent = b.player1?.name || 'Player 1';
            document.getElementById('resP1Detail').textContent = `${b.player1_correct || 0} Benar • ${((b.player1_total_time_ms || 0) / 1000).toFixed(2)} detik`;

            document.getElementById('resP2Label').textContent = b.player2?.name || 'SwapBot AI Rival';
            document.getElementById('resP2Detail').textContent = `${b.player2_correct || 0} Benar • ${((b.player2_total_time_ms || 0) / 1000).toFixed(2)} detik`;

            document.getElementById('arenaXpRewardPill').textContent = isDraw
                ? `+${myXp || 33} XP Imbang`
                : (isWinner ? `+${myXp || 65} XP Kemenangan` : '0 XP (Kalah)');

            if (b.level_up && typeof window.triggerLevelUpCelebration === 'function') {
                window.triggerLevelUpCelebration(b.level_up);
            }
        }

        setTimeout(() => {
            ['toastMsg', 'toastErr'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
        }, 4500);

        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay') && e.target.id !== 'battleArenaModal') {
                e.target.style.display = 'none';
                clearInterval(matchPollInterval);
                clearInterval(matchCountdownInterval);
            }
        });
    </script>
</body>
</html>

