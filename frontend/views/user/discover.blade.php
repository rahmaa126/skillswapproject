<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Discover Skills &amp; People - SkillSwap</title>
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
            overflow-x: hidden;
            width: 100%;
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
            max-width: calc(100% - 250px);
            overflow-x: hidden;
        }

        /* ================= TOPBAR ================= */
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
        .topbar-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .topbar-pill-lvl {
            background: var(--primary-light);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 0.22rem 0.65rem;
            border-radius: var(--radius-pill);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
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
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        /* ================= HERO HEADER ================= */
        .discover-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.75rem;
        }
        .discover-hero-left {
            display: flex;
            align-items: center;
            gap: 1.15rem;
        }
        .hero-icon-box {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(124, 92, 255, 0.25), rgba(236, 72, 153, 0.25));
            border: 1px solid var(--primary-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #c7b9ff;
            font-size: 1.45rem;
            box-shadow: 0 6px 18px rgba(124, 92, 255, 0.2);
        }
        .hero-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin-bottom: 0.35rem;
        }
        .hero-subtitle {
            font-size: 0.92rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        .registered-users-badge {
            background: rgba(124, 92, 255, 0.12);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            padding: 0.55rem 1.15rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            white-space: nowrap;
        }

        /* ================= SEARCH & FILTER BAR ================= */
        .filter-container {
            background: #140f35;
            border: 1px solid var(--border-card);
            border-radius: 14px;
            padding: 0.85rem 1.15rem;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.85rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            width: 100%;
        }
        .search-box-wrapper {
            position: relative;
            flex-grow: 1;
            min-width: 250px;
        }
        .search-box-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.95rem;
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            background: #100b2a;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 0.7rem 1rem 0.7rem 2.5rem;
            color: #ffffff;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .search-input:focus {
            border-color: var(--primary);
            background: #120d30;
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.2);
        }
        .search-input::placeholder {
            color: #726e95;
        }

        .filter-select {
            background-color: #100b2a;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            color: #e2e8f0;
            padding: 0.7rem 2.2rem 0.7rem 1rem;
            font-size: 0.86rem;
            font-weight: 500;
            font-family: inherit;
            outline: none;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%238e8bb3'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1rem;
            transition: all 0.2s;
            min-width: 145px;
        }
        .filter-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.2);
        }
        .filter-select option {
            background-color: #15103a;
            color: #ffffff;
        }

        /* ================= USER CARDS GRID (2 KOLOM: KANAN & KIRI) ================= */
        .user-cards-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.35rem;
            width: 100%;
        }

        .user-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
            position: relative;
            min-width: 0;
            width: 100%;
        }
        .user-card:hover {
            transform: translateY(-3px);
            border-color: var(--border-card-hover);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
        }

        .card-skills-row {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            margin-bottom: 0.5rem;
        }

        /* Card Header */
        .card-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.85rem;
            flex-wrap: wrap;
        }
        .card-user-profile {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-grow: 1;
            min-width: 0;
        }
        .card-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 2px solid rgba(124, 92, 255, 0.45);
            object-fit: cover;
            flex-shrink: 0;
            background: #1d1847;
        }
        .card-user-meta {
            min-width: 0;
            flex-grow: 1;
        }
        .card-name {
            font-size: 1rem;
            font-weight: 700;
            color: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
            margin-bottom: 0.2rem;
        }
        .card-handle-loc {
            font-size: 0.77rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin-bottom: 0.25rem;
        }
        .card-handle-loc i {
            color: var(--accent);
            font-size: 0.72rem;
        }
        .card-dist-pill {
            background: rgba(47, 216, 160, 0.12);
            border: 1px solid rgba(47, 216, 160, 0.35);
            color: #2fd8a0;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.12rem 0.5rem;
            border-radius: var(--radius-pill);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin-left: 0.35rem;
            flex-shrink: 0;
        }
        .card-dist-pill.is-closest {
            background: rgba(124, 92, 255, 0.22);
            border-color: rgba(124, 92, 255, 0.5);
            color: #d1c4ff;
        }
        .card-rating-row {
            font-size: 0.78rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .card-rating-row i {
            color: var(--warning);
            font-size: 0.75rem;
        }
        .card-rating-val {
            font-weight: 700;
            color: #ffffff;
        }
        .card-rating-count {
            color: var(--text-muted);
        }

        .match-badge {
            background: rgba(124, 92, 255, 0.18);
            border: 1px solid var(--primary-border);
            color: #ffffff;
            padding: 0.35rem 0.85rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .match-badge i {
            color: var(--warning);
            font-size: 0.78rem;
        }

        /* Bio */
        .card-bio {
            font-size: 0.86rem;
            color: #b3aed8;
            line-height: 1.55;
            margin-bottom: 1.15rem;
        }

        /* Skills Sections */
        .skills-group {
            margin-bottom: 1.15rem;
        }
        .skills-group:last-of-type {
            margin-bottom: 1rem;
        }
        .skills-label {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 0.55rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .label-teach {
            color: #9d98c2;
        }
        .label-learn {
            color: var(--accent);
        }

        .chips-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        /* Teach Chip (Purple Theme) */
        .chip-teach {
            background: rgba(124, 92, 255, 0.14);
            border: 1px solid rgba(124, 92, 255, 0.32);
            color: #e2dbff;
            padding: 0.35rem 0.65rem 0.35rem 0.75rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }
        .chip-teach i {
            color: #a78bfa;
            font-size: 0.72rem;
        }
        .badge-teach-level {
            background: #7c5cff;
            color: #ffffff;
            font-size: 0.62rem;
            font-weight: 800;
            padding: 0.15rem 0.5rem;
            border-radius: var(--radius-pill);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Learn Chip (Emerald Theme) */
        .chip-learn {
            background: rgba(47, 216, 160, 0.1);
            border: 1px solid rgba(47, 216, 160, 0.32);
            color: #a7f3d0;
            padding: 0.35rem 0.65rem 0.35rem 0.75rem;
            border-radius: var(--radius-pill);
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }
        .chip-learn i {
            color: var(--accent);
            font-size: 0.72rem;
        }
        .badge-learn-level {
            background: var(--accent);
            color: #062e22;
            font-size: 0.62rem;
            font-weight: 800;
            padding: 0.15rem 0.5rem;
            border-radius: var(--radius-pill);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .empty-chip-text {
            font-size: 0.8rem;
            font-style: italic;
            color: #726e95;
            padding: 0.2rem 0;
        }

        /* Card Footer Action */
        .card-footer {
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }
        .btn-swap-req {
            background: linear-gradient(135deg, rgba(124, 92, 255, 0.25), rgba(236, 72, 153, 0.25));
            border: 1px solid var(--primary-border);
            color: #ffffff;
            padding: 0.55rem 1.25rem;
            border-radius: var(--radius-pill);
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-swap-req:hover {
            background: linear-gradient(135deg, var(--primary), #ec4899);
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.3);
            transform: translateY(-1px);
        }
        .btn-swap-req.btn-swap-pending {
            background: rgba(245, 185, 66, 0.14) !important;
            border-color: rgba(245, 185, 66, 0.45) !important;
            color: #f5b942 !important;
            cursor: not-allowed;
            box-shadow: none !important;
            transform: none !important;
        }
        .btn-swap-req.btn-swap-incoming {
            background: rgba(47, 216, 160, 0.15) !important;
            border-color: rgba(47, 216, 160, 0.45) !important;
            color: #2fd8a0 !important;
        }
        .btn-swap-req.btn-swap-active {
            background: rgba(124, 92, 255, 0.18) !important;
            border-color: rgba(124, 92, 255, 0.5) !important;
            color: #c7b9ff !important;
        }

        /* ================= EMPTY SEARCH STATE ================= */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            background: var(--bg-card);
            border: 1px dashed var(--border-card);
            border-radius: var(--radius-card);
            display: none;
        }
        .empty-state-icon {
            font-size: 3rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        .empty-state-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .empty-state-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .btn-reset-filters {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 0.6rem 1.4rem;
            border-radius: var(--radius-pill);
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-reset-filters:hover {
            background: var(--primary-hover);
        }

        /* ================= MODAL AJUKAN SWAP ================= */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(8, 5, 22, 0.75);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 1.5rem;
        }
        .modal-box {
            background: #17123d;
            border: 1px solid var(--primary-border);
            border-radius: 20px;
            width: 100%;
            max-width: 520px;
            padding: 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
            animation: modal-pop 0.25s ease-out;
        }
        @keyframes modal-pop {
            from { transform: scale(0.92); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
        }
        .modal-close {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.3rem;
            cursor: pointer;
        }
        .modal-close:hover { color: #fff; }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-sub);
            margin-bottom: 0.5rem;
        }
        .modal-select, .modal-textarea {
            width: 100%;
            background: #100b2a;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #fff;
            padding: 0.75rem 1rem;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
        }
        .modal-select:focus, .modal-textarea:focus {
            border-color: var(--primary);
        }
        .modal-btn-submit {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            color: #fff;
            border: none;
            padding: 0.85rem;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(124, 92, 255, 0.4);
            transition: all 0.2s;
        }
        .modal-btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 92, 255, 0.5);
        }

        /* ================= RESPONSIVE ================= */
        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; width: 100%; max-width: 100%; }
            .filter-container { flex-wrap: wrap; }
            .search-box-wrapper { min-width: 100%; }
            .filter-select { flex-grow: 1; }
        }
        @media (max-width: 768px) {
            .user-cards-grid { grid-template-columns: 1fr; }
            .discover-hero { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .content-area { padding: 1.25rem 1rem; }
            .user-topbar { padding: 0 1rem; }
            .card-top-row { flex-direction: column; align-items: flex-start; gap: 0.75rem; }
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
                <a href="{{ route('user.discover') }}" class="user-nav-link active">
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
                    <span>Discover Skills &amp; People</span>
                    <span class="topbar-pill-lvl">
                        <i class="fas fa-bolt" style="color: var(--warning);"></i> LVL {{ $user->level ?? 1 }}
                    </span>
                </div>
            </div>

            <div class="topbar-right">
                @include('partials.notification-dropdown')
                <div class="icon-btn" title="Pengaturan">
                    <i class="fas fa-gear"></i>
                </div>
                <a href="{{ route('user.dashboard') }}" class="icon-btn" title="Profil Pengguna">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </header>

        <!-- Body Content -->
        <div class="content-area">
            
            <!-- Hero Header -->
            <div class="discover-hero">
                <div class="discover-hero-left">
                    <div class="hero-icon-box">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <div>
                        <h1 class="hero-title">Discover Skills &amp; People</h1>
                        <p class="hero-subtitle">
                            Temukan mitra ideal untuk bertukar ilmu dan keahlian berdasarkan sistem kecocokan AI & gamifikasi.
                            @if(!empty($user?->location))
                                <span style="display: inline-flex; align-items: center; gap: 4px; margin-left: 6px; color: #2fd8a0; font-weight: 700; background: rgba(47, 216, 160, 0.12); padding: 2px 8px; border-radius: 999px;">
                                    <i class="fas fa-location-dot"></i> Prioritas Lokasi Anda: {{ $user->location }}
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="registered-users-badge">
                    <i class="fas fa-users" style="color: #a78bfa;"></i>
                    <span>{{ $totalUsersCount }} Pengguna Terdaftar</span>
                </div>
            </div>

            @if(empty($user))
                <div style="background: rgba(124, 92, 255, 0.1); border: 1px solid rgba(124, 92, 255, 0.3); border-radius: 12px; padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.75rem; color: #d1c4ff; font-size: 0.88rem;">
                        <i class="fas fa-info-circle" style="color: #a78bfa; font-size: 1.1rem;"></i>
                        <span>Anda sedang menjelajah sebagai <strong>Tamu</strong>. Masuk ke akun Anda untuk memprioritaskan mitra di sekitar lokasi Anda (seperti Karawang) secara otomatis dan mengajukan barter ilmu!</span>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <a href="{{ route('login') }}" style="background: var(--primary); color: #fff; text-decoration: none; padding: 0.45rem 0.95rem; border-radius: 8px; font-size: 0.82rem; font-weight: 700;">Masuk</a>
                        <a href="{{ route('register') }}" style="background: rgba(255, 255, 255, 0.08); color: #fff; text-decoration: none; padding: 0.45rem 0.95rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600;">Daftar</a>
                    </div>
                </div>
            @endif

            <!-- Search and Filter Bar -->
            <div class="filter-container">
                <div class="search-box-wrapper">
                    <i class="fas fa-search search-box-icon"></i>
                    <input type="text" id="searchInput" class="search-input" placeholder="Cari nama, @username, atau skill..." autocomplete="off">
                </div>

                <select id="skillFilter" class="filter-select">
                    <option value="">Semua Keahlian</option>
                    @foreach($allSkills as $skill)
                        <option value="{{ strtolower($skill->name) }}">{{ $skill->name }}</option>
                    @endforeach
                </select>

                <select id="levelFilter" class="filter-select">
                    <option value="">Semua Level</option>
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advanced">Advanced</option>
                </select>

                <select id="locationFilter" class="filter-select">
                    <option value="">Semua Lokasi</option>
                    @foreach($locations as $loc)
                        <option value="{{ strtolower($loc) }}">{{ $loc }}</option>
                    @endforeach
                </select>

                <select id="sortFilter" class="filter-select">
                    <option value="distance" selected>📍 Lokasi Terdekat (Rekomendasi)</option>
                    <option value="match">⚡ Match Tertinggi</option>
                    <option value="rating">⭐ Rating Tertinggi</option>
                    <option value="level">🏆 Level Tertinggi</option>
                    <option value="name">🔤 Nama (A - Z)</option>
                </select>
            </div>

            <!-- User Cards Grid -->
            <div class="user-cards-grid" id="userCardsGrid">
                @foreach($users as $u)
                    <div class="user-card"
                         data-name="{{ strtolower($u->name) }}"
                         data-username="{{ strtolower($u->username) }}"
                         data-location="{{ strtolower($u->location ?? '') }}"
                         data-distance="{{ $u->distance_km ?? 9999 }}"
                         data-teach="{{ strtolower($u->teachSkills->pluck('name')->implode(',')) }}"
                         data-learn="{{ strtolower($u->learnSkills->pluck('name')->implode(',')) }}"
                         data-levels="{{ strtolower($u->teachSkills->pluck('pivot.level')->concat($u->learnSkills->pluck('pivot.level'))->implode(',')) }}"
                         data-match="{{ $u->match_percentage ?? 0 }}"
                         data-rating="{{ $u->rating ?? 0 }}"
                         data-level="{{ $u->level ?? 1 }}">
                        
                        <!-- Top Row Profile -->
                        <div class="card-top-row">
                            <div class="card-user-profile">
                                <img src="{{ $u->avatar ?: 'https://ui-avatars.com/api/?name='.urlencode($u->name).'&background=7c5cff&color=fff' }}" 
                                     alt="{{ $u->name }}" 
                                     class="card-avatar"
                                     onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($u->name) }}&background=7c5cff&color=fff'">
                                
                                <div class="card-user-meta">
                                    <h3 class="card-name">{{ $u->name }}</h3>
                                    <div class="card-handle-loc">
                                        <span>@<span>{{ $u->username }}</span></span>
                                        <span>•</span>
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span>{{ Str::limit($u->location ?: 'Global Community', 20) }}</span>
                                        @if(!empty($u->distance_text))
                                            <span class="card-dist-pill {{ ($u->distance_km ?? 9999) <= 15 ? 'is-closest' : '' }}">
                                                <i class="fas fa-location-arrow"></i> {{ $u->distance_text }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="card-rating-row">
                                        <i class="fas fa-star"></i>
                                        <span class="card-rating-val">{{ number_format($u->rating, 2) }}</span>
                                        <span class="card-rating-count">({{ $u->reviews_received_count ?? $u->reviewsReceived->count() }} ulasan)</span>
                                    </div>
                                </div>
                            </div>

                            <div class="match-badge">
                                <i class="fas fa-bolt"></i>
                                <span>{{ $u->match_percentage ?? 0 }}% Match</span>
                            </div>
                        </div>

                        <!-- Bio -->
                        <p class="card-bio">
                            {{ $u->bio ?: 'Pengguna antusias dalam bertukar keahlian dan belajar hal baru bersama komunitas SkillSwap.' }}
                        </p>

                        <!-- Skills Grid (2 Columns on Desktop) -->
                        <div class="card-skills-row">
                            <!-- Bisa Mengajar -->
                            <div class="skills-group">
                                <div class="skills-label label-teach">
                                    <span>BISA MENGAJAR:</span>
                                </div>
                                <div class="chips-list">
                                    @forelse($u->teachSkills as $ts)
                                        <span class="chip-teach">
                                            <i class="fas fa-wand-magic-sparkles"></i>
                                            <span>{{ $ts->name }}</span>
                                            <span class="badge-teach-level">{{ strtoupper($ts->pivot->level ?? 'INTERMEDIATE') }}</span>
                                        </span>
                                    @empty
                                        <span class="empty-chip-text">Belum ada keahlian mengajar</span>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Target Belajar -->
                            <div class="skills-group">
                                <div class="skills-label label-learn">
                                    <i class="fas fa-bookmark" style="font-size: 0.68rem;"></i>
                                    <span>TARGET BELAJAR:</span>
                                </div>
                                <div class="chips-list">
                                    @forelse($u->learnSkills as $ls)
                                        <span class="chip-learn">
                                            <i class="fas fa-bookmark"></i>
                                            <span>{{ $ls->name }}</span>
                                            <span class="badge-learn-level">{{ strtoupper($ls->pivot->level ?? 'BEGINNER') }}</span>
                                        </span>
                                    @empty
                                        <span class="empty-chip-text">Belum ada target belajar</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Footer Action -->
                        <div class="card-footer">
                            @if(!empty($u->swap_info))
                                @if($u->swap_info['status'] === 'pending')
                                    @if($u->swap_info['is_requester'])
                                        <button type="button" class="btn-swap-req btn-swap-pending" disabled title="Permintaan swap telah dikirim dan sedang menunggu respon">
                                            <i class="fas fa-clock"></i>
                                            <span>Menunggu Konfirmasi</span>
                                        </button>
                                    @else
                                        <a href="{{ route('user.chat') }}" class="btn-swap-req btn-swap-incoming" title="Mitra ini mengajak swap skill, klik untuk merespon">
                                            <i class="fas fa-envelope-open-text"></i>
                                            <span>Permintaan Masuk</span>
                                        </a>
                                    @endif
                                @elseif(in_array($u->swap_info['status'], ['accepted', 'ongoing']))
                                    <a href="{{ route('user.chat') }}" class="btn-swap-req btn-swap-active" title="Sesi barter aktif, klik untuk membuka obrolan">
                                        <i class="fas fa-comments"></i>
                                        <span>Swap Aktif</span>
                                    </a>
                                @else
                                    <button type="button" class="btn-swap-req" onclick="openSwapModal('{{ $u->id }}', '{{ addslashes($u->name) }}', {{ json_encode($u->teachSkills) }}, {{ json_encode($u->learnSkills) }})">
                                        <i class="fas fa-handshake"></i>
                                        <span>Ajukan Swap</span>
                                    </button>
                                @endif
                            @else
                                <button type="button" class="btn-swap-req" onclick="openSwapModal('{{ $u->id }}', '{{ addslashes($u->name) }}', {{ json_encode($u->teachSkills) }}, {{ json_encode($u->learnSkills) }})">
                                    <i class="fas fa-handshake"></i>
                                    <span>Ajukan Swap</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- Empty State -->
                <div class="empty-state" id="emptyState" @if($users->isEmpty()) style="display: block;" @endif>
                    <div class="empty-state-icon">
                        <i class="fas @if($users->isEmpty()) fa-users-slash @else fa-search-minus @endif"></i>
                    </div>
                    <h3 class="empty-state-title" id="emptyStateTitle">
                        @if($users->isEmpty())
                            Belum Ada Pengguna Lain Terdaftar
                        @else
                            Tidak ada mitra yang cocok
                        @endif
                    </h3>
                    <p class="empty-state-desc" id="emptyStateDesc">
                        @if($users->isEmpty())
                            Saat ini belum ada pengguna reguler lain yang terdaftar. Ajak rekanmu bergabung di SkillSwap untuk mulai bertukar keahlian!
                        @else
                            Coba sesuaikan kata kunci pencarian atau bersihkan filter yang aktif.
                        @endif
                    </p>
                    @if($users->isNotEmpty())
                        <button type="button" class="btn-reset-filters" onclick="resetFilters()">Reset Semua Filter</button>
                    @endif
                </div>
            </div>

        </div>
    </main>

    <!-- ================= MODAL AJUKAN SWAP ================= -->
    <div class="modal-overlay" id="swapModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 class="modal-title">Ajukan Pertukaran Skill</h3>
                <button type="button" class="modal-close" onclick="closeSwapModal()">&times;</button>
            </div>
            
            <form id="swapForm" onsubmit="handleSwapSubmit(event)">
                <input type="hidden" id="partnerId" name="partner_id">
                
                <div class="form-group">
                    <label class="form-label">Mitra Pertukaran</label>
                    <input type="text" id="partnerNameDisplay" class="modal-select" readonly style="opacity: 0.8; cursor: not-allowed;">
                </div>

                <div class="form-group">
                    <label class="form-label">Skill yang Ingin Kamu Pelajari dari Mitra</label>
                    <select id="partnerSkillSelect" class="modal-select" required>
                        <option value="">Pilih Skill Mitra...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Skill yang Akan Kamu Ajarkan</label>
                    <select id="mySkillSelect" class="modal-select" required>
                        <option value="">Pilih Skill Kamu...</option>
                        @if(isset($user) && $user && $user->teachSkills && $user->teachSkills->isNotEmpty())
                            @foreach($user->teachSkills as $mySkill)
                                <option value="{{ $mySkill->id }}">{{ $mySkill->name }} ({{ ucfirst($mySkill->pivot->level ?? 'INTERMEDIATE') }})</option>
                            @endforeach
                        @else
                            @foreach($allSkills as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Pesan Ajakan (Opsional)</label>
                    <textarea id="swapMessage" class="modal-textarea" rows="3" placeholder="Halo! Saya ingin bertukar ilmu dan jadwal belajar..."></textarea>
                </div>

                <button type="submit" class="modal-btn-submit">
                    <i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i> Kirim Permintaan Swap
                </button>
            </form>
        </div>
    </div>

    <!-- ================= JAVASCRIPT LOGIC ================= -->
    <script>
        // DOM Elements
        const searchInput = document.getElementById('searchInput');
        const skillFilter = document.getElementById('skillFilter');
        const levelFilter = document.getElementById('levelFilter');
        const locationFilter = document.getElementById('locationFilter');
        const sortFilter = document.getElementById('sortFilter');
        const cardsGrid = document.getElementById('userCardsGrid');
        const emptyState = document.getElementById('emptyState');
        const swapModal = document.getElementById('swapModal');

        // Filter and Sort Handler
        function applyFilters() {
            const query = searchInput.value.trim().toLowerCase();
            const selectedSkill = skillFilter.value.toLowerCase();
            const selectedLevel = levelFilter.value.toLowerCase();
            const selectedLoc = locationFilter.value.toLowerCase();
            const sortBy = sortFilter.value;

            const cards = Array.from(document.querySelectorAll('.user-card'));
            let visibleCount = 0;

            cards.forEach(card => {
                const name = card.dataset.name || '';
                const username = card.dataset.username || '';
                const location = card.dataset.location || '';
                const teach = card.dataset.teach || '';
                const learn = card.dataset.learn || '';
                const levels = card.dataset.levels || '';

                // Text search match
                const matchesQuery = !query || 
                    name.includes(query) || 
                    username.includes(query) || 
                    teach.includes(query) || 
                    learn.includes(query) ||
                    location.includes(query);

                // Skill dropdown match
                const matchesSkill = !selectedSkill || 
                    teach.includes(selectedSkill) || 
                    learn.includes(selectedSkill);

                // Level dropdown match
                const matchesLevel = !selectedLevel || levels.includes(selectedLevel);

                // Location dropdown match
                const matchesLoc = !selectedLoc || location.includes(selectedLoc);

                if (matchesQuery && matchesSkill && matchesLevel && matchesLoc) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Sorting visible cards
            const visibleCards = cards.filter(c => c.style.display !== 'none');
            visibleCards.sort((a, b) => {
                if (sortBy === 'distance') {
                    return parseFloat(a.dataset.distance || 99999) - parseFloat(b.dataset.distance || 99999);
                } else if (sortBy === 'match') {
                    return parseFloat(b.dataset.match) - parseFloat(a.dataset.match);
                } else if (sortBy === 'rating') {
                    return parseFloat(b.dataset.rating) - parseFloat(a.dataset.rating);
                } else if (sortBy === 'level') {
                    return parseInt(b.dataset.level) - parseInt(a.dataset.level);
                } else if (sortBy === 'name') {
                    return a.dataset.name.localeCompare(b.dataset.name);
                }
                return 0;
            });

            // Re-append sorted cards
            visibleCards.forEach(c => cardsGrid.appendChild(c));

            // Empty state toggle
            emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        }

        // Attach Event Listeners
        searchInput.addEventListener('input', applyFilters);
        skillFilter.addEventListener('change', applyFilters);
        levelFilter.addEventListener('change', applyFilters);
        locationFilter.addEventListener('change', applyFilters);
        sortFilter.addEventListener('change', applyFilters);

        // Jalankan filter dan sorting awal saat halaman dimuat
        applyFilters();

        // Reset All Filters
        function resetFilters() {
            searchInput.value = '';
            skillFilter.value = '';
            levelFilter.value = '';
            locationFilter.value = '';
            sortFilter.value = 'distance';
            applyFilters();
        }

        // Modal Handlers
        function openSwapModal(partnerId, partnerName, teachSkills, learnSkills) {
            document.getElementById('partnerId').value = partnerId;
            document.getElementById('partnerNameDisplay').value = partnerName;

            const partnerSkillSelect = document.getElementById('partnerSkillSelect');
            partnerSkillSelect.innerHTML = '<option value="">Pilih Skill Mitra...</option>';
            
            if (teachSkills && teachSkills.length > 0) {
                teachSkills.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = `${s.name} (${s.pivot?.level ? s.pivot.level.toUpperCase() : 'INTERMEDIATE'})`;
                    partnerSkillSelect.appendChild(opt);
                });
            } else {
                @foreach($allSkills as $s)
                    const opt{{ $s->id }} = document.createElement('option');
                    opt{{ $s->id }}.value = '{{ $s->id }}';
                    opt{{ $s->id }}.textContent = '{{ addslashes($s->name) }}';
                    partnerSkillSelect.appendChild(opt{{ $s->id }});
                @endforeach
            }

            swapModal.style.display = 'flex';
        }

        function closeSwapModal() {
            swapModal.style.display = 'none';
        }

        async function handleSwapSubmit(e) {
            e.preventDefault();
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn.innerHTML;

            const partnerId = document.getElementById('partnerId').value;
            const partnerSkillId = document.getElementById('partnerSkillSelect').value;
            const requesterSkillId = document.getElementById('mySkillSelect').value;
            const message = document.getElementById('swapMessage').value;
            const partnerName = document.getElementById('partnerNameDisplay').value;

            if (!partnerSkillId || !requesterSkillId) {
                alert('Silakan pilih skill yang ingin dipelajari dan skill yang akan diajarkan.');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim Ajakan...';

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch('{{ route('user.swaps.request') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        partner_id: partnerId,
                        partner_skill_id: partnerSkillId,
                        requester_skill_id: requesterSkillId,
                        message: message,
                    })
                });

                const data = await response.json();

                if (response.ok && data.status === 'success') {
                    alert(`🎉 Berhasil!\n\nPermintaan swap skill telah dikirimkan ke ${partnerName}.\nNotifikasi telah dikirimkan ke akun mitra untuk persetujuan.`);
                    closeSwapModal();
                    document.getElementById('swapMessage').value = '';
                } else if (response.status === 401) {
                    alert('Sesi login telah berakhir atau Anda belum login. Mengarahkan ke halaman login...');
                    window.location.href = '{{ route('login') }}';
                } else {
                    alert(`⚠️ ${data.message || 'Gagal mengajukan pertukaran skill.'}`);
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan jaringan saat mengirim permintaan swap.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        }

        // Close modal on click outside
        window.addEventListener('click', (e) => {
            if (e.target === swapModal) {
                closeSwapModal();
            }
        });
    </script>
</body>
</html>
