<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
        .conv-item.has-unread {
            background: rgba(47, 216, 160, 0.08);
            border-color: rgba(47, 216, 160, 0.35);
            box-shadow: 0 4px 14px rgba(47, 216, 160, 0.1);
        }
        .conv-item.has-unread .conv-name {
            color: #ffffff;
        }
        .conv-item.has-unread .conv-snippet {
            color: #e2e8f0;
            font-weight: 600;
        }
        .conv-item.has-unread .conv-time {
            color: #2fd8a0;
            font-weight: 700;
        }
        .conv-unread-pill {
            background: linear-gradient(135deg, #2fd8a0, #10b981);
            color: #0b0622;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            min-width: 19px;
            text-align: center;
            flex-shrink: 0;
            box-shadow: 0 0 10px rgba(47, 216, 160, 0.45);
        }
        .conv-new-tag {
            background: rgba(236, 72, 153, 0.22);
            color: #f472b6;
            border: 1px solid rgba(236, 72, 153, 0.4);
            font-size: 0.6rem;
            font-weight: 800;
            padding: 1px 5px;
            border-radius: 6px;
            letter-spacing: 0.4px;
            margin-left: 6px;
            flex-shrink: 0;
        }
        .nav-chat-unread-badge {
            background: linear-gradient(135deg, #ec4899, #7c5cff);
            color: #ffffff;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            box-shadow: 0 0 8px rgba(236, 72, 153, 0.5);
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

        /* ================= ATTACHMENTS & VOICE NOTE STYLES ================= */
        .btn-chat-tool {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-sub);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .btn-chat-tool:hover {
            background: rgba(124, 92, 255, 0.2);
            color: #fff;
            border-color: var(--primary);
        }

        .ai-menu-item:hover {
            background: rgba(124, 92, 255, 0.25) !important;
            transform: translateX(3px);
        }

        .btn-action-video {
            background: linear-gradient(135deg, #7c5cff, #ec4899);
            border: none;
            color: #fff;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(124, 92, 255, 0.35);
            transition: all 0.2s;
        }
        .btn-action-video:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        /* Attachment Preview Bar */
        .attachment-preview-bar {
            display: none;
            padding: 0.6rem 1.25rem;
            background: #15103a;
            border-top: 1px solid var(--border-card);
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
        }
        .attachment-preview-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .attachment-preview-thumb {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .attachment-preview-icon {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            background: rgba(124, 92, 255, 0.15);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .btn-remove-att {
            background: transparent;
            border: none;
            color: var(--danger);
            cursor: pointer;
            font-size: 1rem;
            padding: 4px;
        }

        /* Recording Bar */
        .recording-bar {
            display: none;
            flex-grow: 1;
            align-items: center;
            gap: 1rem;
            background: rgba(255, 92, 122, 0.08);
            border: 1px solid rgba(255, 92, 122, 0.3);
            border-radius: 999px;
            padding: 0.5rem 1rem;
        }
        .rec-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #ff5c7a;
            animation: pulseRec 1s infinite;
        }
        @keyframes pulseRec {
            0% { transform: scale(0.9); opacity: 0.6; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(0.9); opacity: 0.6; }
        }
        .rec-timer {
            font-weight: 800;
            font-size: 0.85rem;
            color: #ff5c7a;
            min-width: 45px;
        }
        .rec-waves {
            display: flex;
            align-items: center;
            gap: 3px;
            flex-grow: 1;
        }
        .rec-wave-bar {
            width: 3px;
            height: 14px;
            background: #ff5c7a;
            border-radius: 2px;
            animation: waveBounce 0.8s infinite ease-in-out;
        }
        .rec-wave-bar:nth-child(2) { animation-delay: 0.1s; height: 22px; }
        .rec-wave-bar:nth-child(3) { animation-delay: 0.2s; height: 16px; }
        .rec-wave-bar:nth-child(4) { animation-delay: 0.3s; height: 26px; }
        .rec-wave-bar:nth-child(5) { animation-delay: 0.4s; height: 18px; }
        .rec-wave-bar:nth-child(6) { animation-delay: 0.5s; height: 24px; }
        @keyframes waveBounce {
            0%, 100% { transform: scaleY(0.4); }
            50% { transform: scaleY(1); }
        }

        /* Image Attachment in Bubble */
        .chat-image-attachment {
            max-width: 280px;
            max-height: 240px;
            border-radius: 12px;
            object-fit: cover;
            display: block;
            cursor: pointer;
            transition: opacity 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .chat-image-attachment:hover { opacity: 0.9; }
        .media-caption {
            margin-top: 0.5rem;
            font-size: 0.85rem;
            line-height: 1.4;
        }

        /* Document Attachment Card */
        .chat-doc-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(0, 0, 0, 0.22);
            padding: 0.65rem 0.85rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            min-width: 220px;
        }
        .chat-doc-icon {
            font-size: 1.6rem;
            color: #fbbf24;
        }
        .chat-doc-info {
            flex-grow: 1;
            min-width: 0;
        }
        .chat-doc-name {
            font-size: 0.85rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #fff;
        }
        .chat-doc-meta {
            font-size: 0.7rem;
            color: var(--text-muted);
        }
        .btn-download-doc {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 0.85rem;
            transition: background 0.2s;
        }
        .btn-download-doc:hover { background: var(--primary); }

        /* Voice Note Player */
        .voice-note-player {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 210px;
        }
        .vn-play-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #fff;
            color: var(--primary);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            transition: transform 0.15s;
            flex-shrink: 0;
        }
        .vn-play-btn:hover { transform: scale(1.08); }
        .vn-waveform-wrap {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .vn-bars {
            display: flex;
            align-items: center;
            gap: 2px;
            height: 18px;
        }
        .vn-bars span {
            width: 3px;
            height: 10px;
            background: rgba(255, 255, 255, 0.55);
            border-radius: 2px;
        }
        .vn-bars span:nth-child(2n) { height: 16px; }
        .vn-bars span:nth-child(3n) { height: 12px; }
        .vn-bars span:nth-child(5n) { height: 18px; }
        .vn-progress-track {
            width: 100%;
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 999px;
            overflow: hidden;
            position: relative;
        }
        .vn-progress-fill {
            width: 0%;
            height: 100%;
            background: #2fd8a0;
            transition: width 0.1s linear;
        }
        .vn-duration {
            font-size: 0.72rem;
            font-weight: 700;
            opacity: 0.85;
            min-width: 35px;
            text-align: right;
        }

        /* System Call Message Card */
        .chat-system-call-card {
            align-self: center;
            background: rgba(124, 92, 255, 0.12);
            border: 1px solid rgba(124, 92, 255, 0.3);
            border-radius: 12px;
            padding: 0.6rem 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.8rem;
            color: #e2e8f0;
        }
        .call-card-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .call-card-text {
            display: flex;
            flex-direction: column;
        }
        .call-card-text span {
            font-size: 0.72rem;
            color: var(--text-muted);
        }

        /* ================= VIDEO CALL MODAL ================= */
        .video-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(8, 5, 22, 0.96);
            z-index: 9999;
            flex-direction: column;
            backdrop-filter: blur(20px);
            animation: fadeInModal 0.25s ease-out;
        }
        @keyframes fadeInModal {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .video-modal-header {
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.02);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .call-info-badge {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .call-live-indicator {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #ef4444;
            font-size: 0.75rem;
            font-weight: 800;
            padding: 0.3rem 0.65rem;
            border-radius: 999px;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
        }
        .call-live-indicator.is-calling {
            background: rgba(245, 158, 11, 0.2);
            border-color: rgba(245, 158, 11, 0.45);
            color: #f59e0b;
        }
        .call-live-indicator.is-calling .rec-dot {
            background: #f59e0b;
            box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
        }
        .call-timer-txt {
            color: #fff;
            font-weight: 800;
            font-size: 0.95rem;
            letter-spacing: 0.05em;
        }

        .video-modal-stage {
            flex-grow: 1;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 1.5rem;
        }

        .remote-screen-box {
            width: 100%;
            height: 100%;
            max-width: 1100px;
            max-height: 700px;
            background: #110c30;
            border-radius: 24px;
            border: 1px solid rgba(124, 92, 255, 0.3);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.7);
        }
        .remote-partner-simulation {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            z-index: 2;
        }
        .partner-sim-avatar-wrap {
            position: relative;
            width: 130px;
            height: 130px;
        }
        .partner-sim-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            box-shadow: 0 0 30px rgba(124, 92, 255, 0.5);
        }
        .audio-pulse-ring {
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            border: 2px solid var(--accent);
            border-radius: 50%;
            animation: pulseRing 1.8s infinite cubic-bezier(0.215, 0.61, 0.355, 1);
        }
        @keyframes pulseRing {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.15); opacity: 0.3; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }

        .local-pip-box {
            position: absolute;
            bottom: 2rem;
            right: 2rem;
            width: 220px;
            height: 140px;
            background: #1a143f;
            border-radius: 16px;
            border: 2px solid rgba(124, 92, 255, 0.6);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.6);
            z-index: 10;
            transition: all 0.2s;
        }
        .local-video-element {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
        }
        .local-pip-badge {
            position: absolute;
            bottom: 8px;
            left: 8px;
            background: rgba(0, 0, 0, 0.6);
            color: #fff;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            backdrop-filter: blur(4px);
        }

        .video-modal-controls {
            padding: 1.25rem 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.25rem;
            background: rgba(255, 255, 255, 0.03);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        .btn-call-ctrl {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
            font-size: 1.15rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-call-ctrl:hover {
            background: rgba(255, 255, 255, 0.18);
            transform: scale(1.08);
        }
        .btn-call-ctrl.is-muted {
            background: rgba(239, 68, 68, 0.2);
            border-color: #ef4444;
            color: #ef4444;
        }
        .btn-call-end {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            border: none;
            font-size: 1.35rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 18px rgba(239, 68, 68, 0.5);
            transition: all 0.2s;
        }
        .btn-call-end:hover {
            background: #dc2626;
            transform: scale(1.1);
        }

        /* ================= INCOMING CALL MODAL STYLES ================= */
        .incoming-call-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(8, 5, 22, 0.88);
            backdrop-filter: blur(12px);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            animation: fadeInModal 0.2s ease-out;
        }
        .incoming-call-card {
            background: linear-gradient(135deg, #18113c, #110b2c);
            border: 1px solid rgba(124, 92, 255, 0.4);
            border-radius: 28px;
            padding: 2.5rem 2rem;
            max-width: 420px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8), 0 0 35px rgba(124, 92, 255, 0.25);
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .incoming-pulse-rings {
            position: relative;
            width: 110px;
            height: 110px;
            margin-bottom: 1.5rem;
        }
        .incoming-caller-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            position: relative;
            z-index: 2;
        }
        .ring-pulse-1, .ring-pulse-2 {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            border-radius: 50%;
            border: 2px solid #2fd8a0;
            animation: ringPing 1.8s infinite cubic-bezier(0, 0.2, 0.8, 1);
        }
        .ring-pulse-2 {
            animation-delay: 0.6s;
            border-color: #7c5cff;
        }
        @keyframes ringPing {
            0% { transform: scale(1); opacity: 0.9; }
            100% { transform: scale(1.6); opacity: 0; }
        }
        .incoming-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: rgba(124, 92, 255, 0.18);
            border: 1px solid rgba(124, 92, 255, 0.35);
            color: #a78bfa;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 0.3rem 0.8rem;
            border-radius: 999px;
            margin-bottom: 0.6rem;
        }
        .incoming-caller-name {
            font-size: 1.45rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.35rem;
        }
        .incoming-call-sub {
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.4;
            margin-bottom: 2rem;
        }
        .incoming-action-buttons {
            display: flex;
            gap: 1.25rem;
            width: 100%;
            justify-content: center;
        }
        .btn-incoming-accept {
            flex: 1;
            background: linear-gradient(135deg, #2fd8a0, #059669);
            border: none;
            color: #fff;
            padding: 0.85rem 1rem;
            border-radius: 14px;
            font-weight: 800;
            font-size: 0.88rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 18px rgba(47, 216, 160, 0.4);
            transition: transform 0.15s;
        }
        .btn-incoming-accept:hover {
            transform: scale(1.04);
        }
        .btn-incoming-decline {
            flex: 1;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #ef4444;
            padding: 0.85rem 1rem;
            border-radius: 14px;
            font-weight: 800;
            font-size: 0.88rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: background 0.15s;
        }
        .btn-incoming-decline:hover {
            background: rgba(239, 68, 68, 0.28);
        }

        @media (max-width: 992px) {
            .user-sidebar { display: none; }
            .user-main { margin-left: 0; width: 100%; }
            .chat-left-pane { width: 100%; }
            .chat-right-pane { display: none; }
            .chat-layout.show-active .chat-left-pane { display: none; }
            .chat-layout.show-active .chat-right-pane { display: flex; }
        }

        /* ================= SwapBot UI Styles ================= */
        .chat-swapbot-wrap {
            margin: 1.25rem 0;
            width: 100%;
            max-width: 580px;
            align-self: flex-start;
        }
        .swapbot-header-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            margin-bottom: 0.4rem;
            padding-left: 0.25rem;
        }
        .swapbot-avatar-circle {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #2fd8a0;
            color: #0c0822;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            box-shadow: 0 0 10px rgba(47, 216, 160, 0.4);
        }
        .swapbot-name {
            font-weight: 800;
            font-size: 0.86rem;
            color: #fff;
        }
        .swapbot-badge {
            background: rgba(124, 92, 255, 0.22);
            border: 1px solid rgba(124, 92, 255, 0.5);
            color: #c4b5fd;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .swapbot-time {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-left: 0.25rem;
        }
        .swapbot-bubble {
            background: #161233;
            border: 1px solid rgba(124, 92, 255, 0.35);
            border-radius: 18px;
            border-top-left-radius: 4px;
            padding: 1.15rem 1.35rem;
            box-shadow: 0 6px 20px rgba(12, 8, 34, 0.45);
        }
        .swapbot-text {
            color: #f1f5f9;
            font-size: 0.92rem;
            line-height: 1.55;
            font-weight: 500;
        }
        .swapbot-card {
            margin-top: 0.95rem;
            background: rgba(255, 255, 255, 0.035);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 1rem 1.15rem;
        }
        .swapbot-card-title {
            font-size: 0.9rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }
        .swapbot-date-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(47, 216, 160, 0.12);
            color: #2fd8a0;
            border-radius: 8px;
            padding: 0.35rem 0.75rem;
            font-weight: 700;
            font-size: 0.82rem;
            margin-bottom: 0.4rem;
        }
        .swapbot-card-sub {
            color: var(--text-muted);
            font-size: 0.8rem;
            margin: 0.25rem 0 0.75rem 0;
            line-height: 1.4;
        }
        .btn-swapbot-card {
            background: #2fd8a0;
            color: #0c0822;
            border: none;
            border-radius: 10px;
            padding: 0.55rem 1.1rem;
            font-weight: 800;
            font-size: 0.82rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
        }
        .btn-swapbot-card:hover {
            transform: translateY(-1px);
            filter: brightness(1.08);
        }
        .btn-swapbot-primary {
            background: #7c5cff;
            color: #fff;
        }
        .btn-swapbot-pink {
            background: #ec4899;
            color: #fff;
        }
        .swapbot-snippet-box {
            background: #0c0822;
            border-left: 3px solid #7c5cff;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            color: #cbd5e1;
            font-size: 0.82rem;
            line-height: 1.5;
            white-space: pre-wrap;
            margin: 0.5rem 0;
            font-family: inherit;
        }
        .swapbot-tag {
            font-size: 0.72rem;
            color: #c4b5fd;
            display: inline-flex;
            align-items: center;
            margin-top: 0.35rem;
        }
        .swapbot-section-title {
            font-size: 0.72rem;
            font-weight: 800;
            color: var(--text-muted);
            letter-spacing: 0.6px;
            margin-bottom: 0.4rem;
        }
        .swapbot-takeaways-list {
            list-style: none;
            padding: 0;
            margin: 0 0 0.85rem 0;
        }
        .swapbot-takeaways-list li {
            color: #e2e8f0;
            font-size: 0.84rem;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            margin-bottom: 0.35rem;
        }
        .swapbot-reward-banner {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            margin: 0.5rem 0;
        }
        .swapbot-xp-ring {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #fbbf24;
            color: #0c0822;
            font-weight: 900;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .swapbot-badges-flex {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .swapbot-badge-pill {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            padding: 0.3rem 0.65rem;
            font-size: 0.78rem;
            color: #e2e8f0;
        }
        .btn-swapbot-notes-header {
            background: rgba(47, 216, 160, 0.12);
            border: 1px solid rgba(47, 216, 160, 0.35);
            color: #2fd8a0;
            padding: 0.45rem 0.85rem;
            border-radius: 12px;
            font-size: 0.78rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
        }
        .btn-swapbot-notes-header:hover {
            background: rgba(47, 216, 160, 0.22);
            transform: translateY(-1px);
        }

        /* ================= 1V1 BATTLE IN CHAT STYLES ================= */
        .swapbot-battle-card {
            border: 1px solid rgba(124, 92, 255, 0.4);
            background: linear-gradient(135deg, rgba(20, 15, 52, 0.95), rgba(30, 20, 68, 0.95));
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4), 0 0 16px rgba(124, 92, 255, 0.15);
        }
        .battle-status-badge {
            font-size: 0.72rem;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
        }
        .battle-status-badge.pending {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        .battle-status-badge.active {
            background: rgba(47, 216, 160, 0.15);
            color: #2fd8a0;
            border: 1px solid rgba(47, 216, 160, 0.35);
        }
        .battle-status-badge.cancelled {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        .battle-status-badge.finished {
            background: rgba(124, 92, 255, 0.15);
            color: #c4b5fd;
            border: 1px solid rgba(124, 92, 255, 0.35);
        }
        .battle-vs-banner {
            display: flex;
            align-items: center;
            justify-content: space-around;
            padding: 10px;
            background: rgba(0, 0, 0, 0.25);
            border-radius: 12px;
            margin: 8px 0;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .battle-fighter {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            flex: 1;
        }
        .fighter-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #7c5cff;
            margin-bottom: 4px;
        }
        .fighter-name {
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
        }
        .fighter-skill {
            font-size: 0.7rem;
            color: #2fd8a0;
            font-weight: 600;
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .battle-vs-badge {
            font-size: 1rem;
            font-weight: 900;
            color: #ec4899;
            background: rgba(236, 72, 153, 0.15);
            padding: 6px 10px;
            border-radius: 10px;
            border: 1px solid rgba(236, 72, 153, 0.3);
            margin: 0 8px;
        }
        .battle-meta-info {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.78rem;
            color: #cbd5e1;
        }

        /* Fullscreen Web Battle Arena Modal */
        .web-battle-arena-modal {
            position: fixed;
            inset: 0;
            background: rgba(7, 4, 23, 0.96);
            backdrop-filter: blur(16px);
            z-index: 100000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .arena-box {
            width: 100%;
            max-width: 640px;
            background: #120c34;
            border: 1px solid rgba(124, 92, 255, 0.4);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.7), 0 0 30px rgba(124, 92, 255, 0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .arena-timer-track {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.1);
        }
        .arena-timer-fill {
            height: 100%;
            width: 100%;
            background: #2fd8a0;
            transition: width 0.1s linear, background-color 0.2s ease;
        }
        .arena-opt-btn {
            width: 100%;
            text-align: left;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #e2e8f0;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .arena-opt-btn:hover:not(:disabled) {
            background: rgba(124, 92, 255, 0.2);
            border-color: #7c5cff;
            color: #fff;
            transform: translateY(-1px);
        }
        .arena-opt-btn.correct {
            background: rgba(16, 185, 129, 0.25) !important;
            border-color: #10b981 !important;
            color: #34d399 !important;
        }
        .arena-opt-btn.wrong {
            background: rgba(239, 68, 68, 0.25) !important;
            border-color: #ef4444 !important;
            color: #f87171 !important;
        }

        .swapbot-drawer-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(12, 8, 34, 0.75);
            backdrop-filter: blur(6px);
            z-index: 1050;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .swapbot-drawer-card {
            width: 90%;
            max-width: 520px;
            background: #130f2e;
            border: 1px solid rgba(124, 92, 255, 0.35);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.6);
        }
        .swapbot-drawer-header {
            padding: 1.15rem 1.4rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .swapbot-drawer-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(47, 216, 160, 0.15);
            color: #2fd8a0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .swapbot-drawer-close {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 1.15rem;
            cursor: pointer;
            padding: 4px;
        }
        .swapbot-drawer-body {
            max-height: 420px;
            overflow-y: auto;
            padding: 1.25rem 1.4rem;
        }
        .swapbot-note-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            background: rgba(255, 255, 255, 0.035);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            margin-bottom: 0.65rem;
        }
        .swapbot-note-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: rgba(124, 92, 255, 0.3);
            color: #c4b5fd;
            font-size: 0.72rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .swapbot-rating-card {
            width: 90%;
            max-width: 440px;
            background: #130f2e;
            border: 1px solid rgba(124, 92, 255, 0.35);
            border-radius: 20px;
            padding: 1.6rem;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.6);
        }
        .btn-star-pick {
            background: transparent;
            border: none;
            font-size: 1.8rem;
            color: #475569;
            cursor: pointer;
            transition: transform 0.15s, color 0.15s;
        }
        .btn-star-pick.active {
            color: #fbbf24;
        }
        .btn-star-pick:hover {
            transform: scale(1.15);
        }
        .swap-rating-textarea {
            width: 100%;
            background: #0c0822;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            color: #fff;
            padding: 0.75rem 1rem;
            font-size: 0.85rem;
            resize: none;
            outline: none;
            font-family: inherit;
        }
        .btn-rating-cancel {
            flex: 1;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #cbd5e1;
            border-radius: 12px;
            padding: 0.75rem;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
        }
        .btn-rating-submit {
            flex: 1.5;
            background: #7c5cff;
            border: none;
            color: #fff;
            border-radius: 12px;
            padding: 0.75rem;
            font-weight: 800;
            font-size: 0.85rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(124, 92, 255, 0.4);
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
                <a href="{{ route('user.chat') }}" class="user-nav-link active" style="justify-content: space-between;">
                    <span style="display: inline-flex; align-items: center; gap: 0.75rem;">
                        <i class="fas fa-comment-dots"></i>
                        <span>Chat</span>
                    </span>
                    <span id="navChatUnreadBadge" class="nav-chat-unread-badge" style="{{ ($unreadChatCount ?? 0) > 0 ? '' : 'display: none;' }}">{{ ($unreadChatCount ?? 0) > 99 ? '99+' : ($unreadChatCount ?? 0) }}</span>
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
                @include('partials.notification-dropdown')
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
                    <div class="connections-carousel" id="activeConnectionsRow">
                        @foreach($activeConnections as $conn)
                            <a href="{{ route('user.chat.start', $conn->id) }}" class="connection-avatar-item" data-conn-user-id="{{ $conn->id }}" title="{{ $conn->name }}">
                                <div class="conn-avatar-box">
                                    <img src="{{ $conn->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="conn-avatar" alt="{{ $conn->name }}">
                                    <span class="conn-online-dot" style="{{ $conn->is_online_status ? '' : 'display: none;' }}"></span>
                                </div>
                                <span class="conn-name">{{ explode(' ', $conn->name)[0] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Section: ALL DISCUSSIONS -->
                <div class="discussions-wrapper">
                    <div class="section-header-row">
                        <span class="section-title" id="allDiscussionsTitle">ALL DISCUSSIONS ({{ $conversations->count() }})</span>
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
                                    $lastMsg = $conv->latestMessage ?: $conv->messages->first();
                                    $isActive = $selectedConversation && $selectedConversation->id === $conv->id;
                                    $unreadCount = (int) ($conv->unread_count ?? 0);
                                @endphp
                                <a href="{{ route('user.chat', ['conversation_id' => $conv->id]) }}" class="conv-item {{ $isActive ? 'active' : '' }} {{ $unreadCount > 0 ? 'has-unread' : '' }}" data-conv-id="{{ $conv->id }}" data-name="{{ strtolower($partner->name ?? '') }}">
                                    <div class="conv-avatar-box">
                                        <img src="{{ $partner->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="conv-avatar" alt="Avatar">
                                        <span class="conn-online-dot" style="{{ ($partner && $partner->is_online_status) ? '' : 'display: none;' }}"></span>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-header-row">
                                            <span style="display: inline-flex; align-items: center; min-width: 0; flex: 1; margin-right: 6px;">
                                                <span class="conv-name">{{ $partner->name ?? 'Pengguna SkillSwap' }}</span>
                                                <span class="conv-new-tag" style="{{ $unreadCount > 0 ? '' : 'display: none;' }}">BARU</span>
                                            </span>
                                            <span class="conv-time">{{ $conv->last_message_at ? $conv->last_message_at->setTimezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                            <div class="conv-snippet" style="flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $lastMsg ? $lastMsg->snippet : 'Belum ada pesan terkirim.' }}
                                            </div>
                                            <span class="conv-unread-pill" style="{{ $unreadCount > 0 ? '' : 'display: none;' }}">{{ $unreadCount }}</span>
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
                            <div style="position: relative; display: inline-block;">
                                <img src="{{ $activePartner->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}" class="active-user-avatar" alt="Avatar">
                                <span id="activePartnerAvatarDot" class="conn-online-dot" style="{{ $activePartner && $activePartner->is_online_status ? '' : 'display: none;' }}"></span>
                            </div>
                            <div>
                                <div class="active-user-name">{{ $activePartner->name ?? 'Pengguna SkillSwap' }}</div>
                                <div class="active-user-status" id="partnerPresenceStatusWrap">
                                    <span id="partnerPresenceDot" class="status-dot-pulse" style="width: 6px; height: 6px; background-color: {{ $activePartner && $activePartner->is_online_status ? '#10b981' : '#94a3b8' }}; {{ $activePartner && $activePartner->is_online_status ? '' : 'animation: none;' }}"></span>
                                    <span id="partnerPresenceText" style="color: {{ $activePartner && $activePartner->is_online_status ? '#2fd8a0' : 'var(--text-muted)' }}; font-weight: 500;">{{ $activePartner && $activePartner->is_online_status ? 'Online' : ($activePartner ? $activePartner->last_seen_formatted : 'Offline') }}</span>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <button type="button" class="btn-swapbot-notes-header" onclick="openSwapBotNotesDrawer()" title="Lihat Catatan Materi AI Swappin">
                                <i class="fas fa-sparkles"></i>
                                <span>Catatan AI</span>
                            </button>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px;">
                                <button type="button" class="btn-action-video" id="btnInitiateVideoCall" onclick="openVideoCallModal()" title="Mulai Panggilan Video (Maksimal 30 Menit)">
                                    <i class="fas fa-video"></i>
                                    <span>Video Call</span>
                                </button>
                                <span style="font-size: 0.68rem; color: #2fd8a0; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-infinity" style="font-size: 0.65rem;"></i> Bebas Kuota (Unlimited) &bull; 30 mnt/sesi
                                </span>
                            </div>
                            <a href="{{ route('user.chat') }}" class="btn-outline-users" style="padding: 0.45rem 1rem; font-size: 0.78rem;">
                                <i class="fas fa-times"></i> Tutup
                            </a>
                        </div>
                    </div>

                    <!-- Messages Feed -->
                    <div class="chat-messages-container" id="chatFeed">
                        @forelse($activeMessages as $msg)
                            @php 
                                $isMe = ($user && $msg->sender_id === $user->id); 
                                $att = $msg->attachment;
                            @endphp

                            @if($msg->isVideoCall())
                                <div class="chat-system-call-card">
                                    <div class="call-card-icon">
                                        <i class="fas fa-video"></i>
                                    </div>
                                    <div class="call-card-text">
                                        <strong>Panggilan Video Selesai</strong>
                                        <span>Durasi: {{ $att['duration_formatted'] ?? '00:00' }} &bull; {{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                    </div>
                                </div>
                            @elseif($msg->isImage() && $att && isset($att['url']))
                                <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}">
                                    <a href="{{ $att['url'] }}" target="_blank" title="Klik untuk memperbesar">
                                        <img src="{{ $att['url'] }}" alt="{{ $att['name'] ?? 'Foto' }}" class="chat-image-attachment">
                                    </a>
                                    @if(!empty($att['caption']))
                                        <div class="media-caption">{{ $att['caption'] }}</div>
                                    @endif
                                    <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                        <span>{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        @if($isMe)
                                            <i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 3px; color: {{ $msg->read_at ? '#38bdf8' : '#94a3b8' }};" title="{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}"></i>
                                        @endif
                                    </div>
                                </div>
                            @elseif($msg->isDocument() && $att && isset($att['url']))
                                <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}">
                                    <div class="chat-doc-card">
                                        <div class="chat-doc-icon">
                                            @if(in_array(strtolower($att['extension'] ?? ''), ['pdf']))
                                                <i class="fas fa-file-pdf" style="color: #ff5c7a;"></i>
                                            @elseif(in_array(strtolower($att['extension'] ?? ''), ['doc', 'docx']))
                                                <i class="fas fa-file-word" style="color: #60a5fa;"></i>
                                            @elseif(in_array(strtolower($att['extension'] ?? ''), ['xls', 'xlsx']))
                                                <i class="fas fa-file-excel" style="color: #2fd8a0;"></i>
                                            @elseif(in_array(strtolower($att['extension'] ?? ''), ['zip', 'rar']))
                                                <i class="fas fa-file-archive" style="color: #fbbf24;"></i>
                                            @else
                                                <i class="fas fa-file-alt"></i>
                                            @endif
                                        </div>
                                        <div class="chat-doc-info">
                                            <div class="chat-doc-name" title="{{ $att['name'] }}">{{ \Illuminate\Support\Str::limit($att['name'], 24) }}</div>
                                            <div class="chat-doc-meta">{{ isset($att['size']) ? round($att['size']/1024, 1) . ' KB' : '' }} &bull; {{ strtoupper($att['extension'] ?? 'FILE') }}</div>
                                        </div>
                                        <a href="{{ $att['url'] }}" target="_blank" rel="noopener" download="{{ $att['name'] }}" class="btn-download-doc" title="Unduh / Buka File">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </div>
                                    @if(!empty($att['caption']))
                                        <div class="media-caption">{{ $att['caption'] }}</div>
                                    @endif
                                    <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                        <span>{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        @if($isMe)
                                            <i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 3px; color: {{ $msg->read_at ? '#38bdf8' : '#94a3b8' }};" title="{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}"></i>
                                        @endif
                                    </div>
                                </div>
                            @elseif($msg->isAudio() && $att && isset($att['url']))
                                @php
                                    $vnSec = max(1, (int) ($att['duration'] ?? 0));
                                    $vnFormatted = sprintf('%02d:%02d', floor($vnSec / 60), $vnSec % 60);
                                @endphp
                                <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}">
                                    <div class="voice-note-player" data-audio-url="{{ $att['url'] }}" data-duration-sec="{{ $vnSec }}">
                                        <button type="button" class="vn-play-btn" onclick="togglePlayVoiceNote(this)">
                                            <i class="fas fa-play"></i>
                                        </button>
                                        <div class="vn-waveform-wrap">
                                            <div class="vn-bars">
                                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                            </div>
                                            <div class="vn-progress-track">
                                                <div class="vn-progress-fill"></div>
                                            </div>
                                        </div>
                                        <span class="vn-duration">{{ $vnFormatted }}</span>
                                    </div>
                                    <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                        <span>{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        @if($isMe)
                                            <i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 3px; color: {{ $msg->read_at ? '#38bdf8' : '#94a3b8' }};" title="{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}"></i>
                                        @endif
                                    </div>
                                </div>
                            @elseif($msg->isVideoCall())
                                @php
                                    $callData = $msg->attachment ?? [];
                                    $cStatus = $callData['call_status'] ?? 'completed';
                                    $durText = $callData['duration_formatted'] ?? '00:00';
                                @endphp
                                <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}" style="display: flex; align-items: center; gap: 0.85rem; padding: 0.85rem 1.15rem; min-width: 230px; border: 1px solid rgba(124, 92, 255, 0.25);">
                                    <div style="width: 40px; height: 40px; border-radius: 12px; background: {{ $cStatus === 'completed' ? 'rgba(47, 216, 160, 0.15)' : ($cStatus === 'rejected' ? 'rgba(239, 68, 68, 0.15)' : 'rgba(245, 158, 11, 0.15)') }}; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: {{ $cStatus === 'completed' ? '#2fd8a0' : ($cStatus === 'rejected' ? '#ef4444' : '#f59e0b') }}; flex-shrink: 0;">
                                        @if($cStatus === 'completed')
                                            <i class="fas fa-video"></i>
                                        @elseif($cStatus === 'rejected')
                                            <i class="fas fa-phone-slash"></i>
                                        @else
                                            <i class="fas fa-phone-volume"></i>
                                        @endif
                                    </div>
                                    <div style="flex-grow: 1;">
                                        <div style="font-weight: 800; font-size: 0.88rem; color: #fff;">
                                            @if($cStatus === 'completed')
                                                Panggilan Video
                                            @elseif($cStatus === 'rejected')
                                                Panggilan Ditolak
                                            @else
                                                Panggilan Tak Terjawab
                                            @endif
                                        </div>
                                        <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">
                                            @if($cStatus === 'completed')
                                                Durasi: {{ $durText }}
                                            @elseif($cStatus === 'rejected')
                                                Panggilan tidak diterima
                                            @else
                                                Tidak ada jawaban
                                            @endif
                                        </div>
                                    </div>
                                    <div class="bubble-time" style="margin-left: 0.5rem; align-self: flex-end; display: flex; align-items: center; gap: 4px;">
                                        <span>{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        @if($isMe)
                                            <i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 3px; color: {{ $msg->read_at ? '#38bdf8' : '#94a3b8' }};" title="{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}"></i>
                                        @endif
                                    </div>
                                </div>
                            @elseif($msg->isSwapBot() || $msg->type === 'swapbot' || str_contains($msg->body ?? '', '"action_triggered"'))
                                @php
                                    $botAtt = $msg->attachment ?? [];
                                    if (empty($botAtt) && is_string($msg->body) && str_starts_with(trim($msg->body), '{')) {
                                        $botAtt = json_decode($msg->body, true) ?? [];
                                    }
                                    $uiComp = $botAtt['ui_component'] ?? [];
                                    $uiType = $uiComp['type'] ?? 'NONE';
                                    $payload = $uiComp['payload'] ?? [];
                                    
                                    // Ekstrak teks pesan SwapBot secara fail-safe
                                    $botText = $botAtt['message_to_users'] ?? $botAtt['message'] ?? $botAtt['chat_message'] ?? $botAtt['text'] ?? null;
                                    if (!$botText) {
                                        $curr = $msg->body;
                                        for ($i = 0; $i < 3; $i++) {
                                            if (is_string($curr) && str_starts_with(trim($curr), '{')) {
                                                $dec = json_decode($curr, true);
                                                if (is_array($dec)) {
                                                    $botText = $dec['message_to_users'] ?? $dec['message'] ?? $dec['chat_message'] ?? $dec['text'] ?? null;
                                                    if ($botText) break;
                                                    $curr = $dec;
                                                } elseif (is_string($dec)) {
                                                    $curr = $dec;
                                                } else {
                                                    break;
                                                }
                                            } else {
                                                break;
                                            }
                                        }
                                    }
                                    if (!$botText && is_string($msg->body) && preg_match('/"(?:message_to_users|message|chat_message)"\s*:\s*"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"/u', $msg->body, $m)) {
                                        $botText = stripslashes($m[1]);
                                    }
                                    if (!$botText && is_string($msg->body) && str_starts_with(trim($msg->body), '{')) {
                                        $botText = 'Halo teman-teman! Diskusi swap skill ini seru banget! Biar seimbang, yuk lanjutkan sesi bertukar ilmu!';
                                    }
                                    $botText = $botText ?: $msg->body;
                                @endphp
                                <div class="chat-swapbot-wrap">
                                    <div class="swapbot-header-pill">
                                        <div class="swapbot-avatar-circle">
                                            <i class="fas fa-sparkles"></i>
                                        </div>
                                        <span class="swapbot-name">Swappin</span>
                                        <span class="swapbot-badge">AI FACILITATOR</span>
                                        <span class="swapbot-time">{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                    </div>
                                    <div class="swapbot-bubble">
                                        <div class="swapbot-text">{{ $botText }}</div>

                                        @if($uiType === 'CALENDAR_SYNC_CARD')
                                            <div class="swapbot-card">
                                                <div class="swapbot-card-title">
                                                    <i class="fas fa-calendar-alt text-mint mr-2"></i> Smart Schedule &amp; Timezone Sync
                                                </div>
                                                <div class="swapbot-date-badge">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    {{ !empty($payload['scheduled_datetime_iso']) ? \Carbon\Carbon::parse($payload['scheduled_datetime_iso'])->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB' : 'Waktu Belajar Disepakati' }}
                                                </div>
                                                <p class="swapbot-card-sub">Pengingat otomatis {{ $payload['reminder_minutes_before'] ?? 15 }} menit sebelum sesi barter dimulai.</p>
                                                <button type="button" class="btn-swapbot-card" onclick="syncSwapBotSchedule('{{ $payload['scheduled_datetime_iso'] ?? '' }}', {{ $payload['reminder_minutes_before'] ?? 15 }}, this)">
                                                    <i class="fas fa-calendar-check mr-1"></i> Sinkronkan ke Kalender
                                                </button>
                                            </div>
                                        @elseif($uiType === 'RESOURCE_SNIPPET_CARD')
                                            <div class="swapbot-card">
                                                <div class="swapbot-card-title">
                                                    <i class="fas fa-lightbulb text-purple mr-2"></i> {{ $payload['resource_title'] ?? 'Tips & Referensi Materi' }}
                                                </div>
                                                @if(!empty($payload['resource_content']))
                                                    <pre class="swapbot-snippet-box">{{ $payload['resource_content'] }}</pre>
                                                @endif
                                                <div class="swapbot-tag"><i class="fas fa-magic mr-1"></i> Rangkuman Instan Swappin</div>
                                            </div>
                                        @elseif($uiType === 'SUMMARY_AND_COMPLETE_CARD')
                                            <div class="swapbot-card">
                                                <div class="swapbot-card-title">
                                                    <i class="fas fa-award text-pink mr-2"></i> Rangkuman Materi &amp; Selesaikan Sesi
                                                </div>
                                                <div class="swapbot-section-title">POIN ILMU YANG SUDAH DIBAHAS:</div>
                                                <ul class="swapbot-takeaways-list">
                                                    @foreach(($payload['final_key_takeaways'] ?? []) as $point)
                                                        @php
                                                            $cleanPoint = ltrim(trim($point), "• \t\n\r\0\x0B");
                                                        @endphp
                                                        @if(!str_contains($cleanPoint, '{"') && !str_contains($cleanPoint, 'action_triggered'))
                                                            <li><i class="fas fa-check-circle text-mint mr-2"></i> <span>{{ $cleanPoint }}</span></li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                                <button type="button" class="btn-swapbot-card btn-swapbot-primary" onclick="openSwapBotRatingModal()">
                                                    <i class="fas fa-star mr-1"></i> Selesaikan Sesi &amp; Beri Rating
                                                </button>
                                            </div>
                                        @elseif($uiType === 'GAMIFICATION_AND_BATTLE_CARD')
                                            <div class="swapbot-card">
                                                <div class="swapbot-card-title">
                                                    <i class="fas fa-trophy text-yellow mr-2"></i> Sesi Swap Berhasil Diselesaikan! 🎉
                                                </div>
                                                <div class="swapbot-reward-banner">
                                                    <div class="swapbot-xp-ring">+{{ $payload['xp_awarded'] ?? 150 }} XP</div>
                                                    <div>
                                                        <div style="font-weight: 800; font-size: 0.92rem; color: #fff;">Bonus Barter Keahlian</div>
                                                        <div style="font-size: 0.78rem; color: #cbd5e1;">XP telah ditambahkan ke profil kedua pengguna!</div>
                                                    </div>
                                                </div>
                                                @if(!empty($payload['awarded_badges']))
                                                    <div class="swapbot-section-title" style="margin-top: 8px;">BADGE APRESIASI:</div>
                                                    <div class="swapbot-badges-flex">
                                                        @foreach($payload['awarded_badges'] as $b)
                                                            <span class="swapbot-badge-pill"><i class="fas fa-medal mr-1"></i> {{ $b['user'] }}: <strong>{{ $b['badge_name'] }}</strong></span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                <a href="{{ route('user.battle', ['skill' => $payload['cta_battle_topic'] ?? 'General']) }}" class="btn-swapbot-card btn-swapbot-pink" style="display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-top: 10px;">
                                                    <i class="fas fa-bolt mr-1"></i> Uji di Skill Battle 1v1 ({{ $payload['cta_battle_topic'] ?? 'Keahlian' }})
                                                </a>
                                            </div>
                                        @elseif($uiType === 'BATTLE_CHALLENGE_INVITATION_CARD')
                                            @php
                                                $battleStatus = $payload['status'] ?? 'pending';
                                                $battleId = $payload['battle_id'] ?? 0;
                                                $isChallenger = ($payload['challenger_id'] ?? 0) === $user->id;
                                                $p1Agreed = (bool) ($payload['player1_agreed'] ?? ($battleStatus === 'active' || $battleStatus === 'finished'));
                                                $p2Agreed = (bool) ($payload['player2_agreed'] ?? ($battleStatus === 'active' || $battleStatus === 'finished'));
                                                $iAgreed = $isChallenger ? $p1Agreed : $p2Agreed;
                                                $timeLimitRound = (int) ($payload['time_limit_per_round'] ?? 60);
                                            @endphp
                                            <div class="swapbot-card swapbot-battle-card" id="battleCard_{{ $battleId }}">
                                                <div class="swapbot-card-title" style="display: flex; align-items: center; justify-content: space-between;">
                                                    <span><i class="fas fa-bolt text-yellow mr-2"></i> Arena Duel 1v1 Tantangan AI</span>
                                                    <span class="battle-status-badge {{ $battleStatus }}" id="battleStatusBadge_{{ $battleId }}">
                                                        @if($battleStatus === 'pending')
                                                            <i class="fas fa-clock mr-1"></i> Menunggu Persetujuan
                                                        @elseif($battleStatus === 'active')
                                                            <i class="fas fa-fire mr-1"></i> Battle Aktif
                                                        @elseif($battleStatus === 'cancelled')
                                                            <i class="fas fa-times-circle mr-1"></i> Dibatalkan
                                                        @else
                                                            <i class="fas fa-trophy mr-1"></i> Selesai
                                                        @endif
                                                    </span>
                                                </div>

                                                <!-- VS Banner -->
                                                @php
                                                    $defaultBattleAvatar = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='32' fill='%232e2466'/%3E%3Ccircle cx='32' cy='24' r='11' fill='%23a78bfa'/%3E%3Cpath d='M14 54c0-10 8-16 18-16s18 6 18 16' fill='%23a78bfa'/%3E%3C/svg%3E";
                                                @endphp
                                                <div class="battle-vs-banner">
                                                    <div class="battle-fighter">
                                                        <img src="{{ $payload['challenger_avatar'] ?: $defaultBattleAvatar }}" class="fighter-avatar" onerror="this.onerror=null;this.src='{{ $defaultBattleAvatar }}'">
                                                        <div class="fighter-name">{{ $payload['challenger_name'] ?? 'Pemain 1' }}</div>
                                                        <div class="fighter-skill">{{ $payload['challenger_skill'] ?? 'Skill A' }}</div>
                                                        <div style="margin-top: 4px; font-size: 0.68rem; font-weight: 700; color: {{ $p1Agreed ? '#2fd8a0' : '#fbbf24' }};">
                                                            {{ $p1Agreed ? '✓ Setuju' : '⏳ Belum Setuju' }}
                                                        </div>
                                                    </div>
                                                    <div class="battle-vs-badge">VS</div>
                                                    <div class="battle-fighter">
                                                        <img src="{{ $payload['opponent_avatar'] ?: $defaultBattleAvatar }}" class="fighter-avatar" onerror="this.onerror=null;this.src='{{ $defaultBattleAvatar }}'">
                                                        <div class="fighter-name">{{ $payload['opponent_name'] ?? 'Pemain 2' }}</div>
                                                        <div class="fighter-skill">{{ $payload['opponent_skill'] ?? 'Skill B' }}</div>
                                                        <div style="margin-top: 4px; font-size: 0.68rem; font-weight: 700; color: {{ $p2Agreed ? '#2fd8a0' : '#fbbf24' }};">
                                                            {{ $p2Agreed ? '✓ Setuju' : '⏳ Belum Setuju' }}
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Battle Meta Info -->
                                                <div class="battle-meta-info">
                                                    <div class="battle-meta-item">
                                                        <i class="fas fa-layer-group text-purple mr-1"></i>
                                                        <span><strong>Soal AI Campuran:</strong> {{ implode(' + ', $payload['mixed_categories'] ?? []) }}</span>
                                                    </div>
                                                    <div class="battle-meta-item" style="margin-top: 4px;">
                                                        <i class="fas fa-stopwatch text-mint mr-1"></i>
                                                        <span><strong>Aturan:</strong> {{ $timeLimitRound }} Detik / Soal • Penilaian: XP Terbanyak &amp; Waktu Tercepat</span>
                                                    </div>
                                                </div>

                                                <!-- Action Buttons depending on mutual consent & status -->
                                                <div class="battle-actions-row" id="battleActionsRow_{{ $battleId }}" style="margin-top: 12px;">
                                                    @if($battleStatus === 'pending')
                                                        @if(!$iAgreed)
                                                            <div style="display: flex; gap: 8px; width: 100%;">
                                                                <button type="button" class="btn-swapbot-card btn-swapbot-primary" style="flex: 1; background: linear-gradient(135deg, #10b981, #059669);" onclick="respondToBattleChallenge({{ $selectedConversation->id }}, {{ $battleId }}, 'accept')">
                                                                    <i class="fas fa-check mr-1"></i> Setuju Battle
                                                                </button>
                                                                <button type="button" class="btn-swapbot-card btn-swapbot-danger" style="flex: 1; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171;" onclick="respondToBattleChallenge({{ $selectedConversation->id }}, {{ $battleId }}, 'reject')">
                                                                    <i class="fas fa-times mr-1"></i> Tolak
                                                                </button>
                                                            </div>
                                                        @else
                                                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 10px;">
                                                                <span style="font-size: 0.78rem; color: #2fd8a0; font-weight: 600;">✓ Kamu sudah setuju! Menunggu persetujuan partner...</span>
                                                                <button type="button" class="btn-swapbot-card btn-swapbot-danger" style="padding: 6px 14px; font-size: 0.76rem; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171;" onclick="respondToBattleChallenge({{ $selectedConversation->id }}, {{ $battleId }}, 'reject')">
                                                                    <i class="fas fa-ban mr-1"></i> Batal
                                                                </button>
                                                            </div>
                                                        @endif
                                                    @elseif($battleStatus === 'active')
                                                        <button type="button" class="btn-swapbot-card btn-swapbot-primary" style="width: 100%; background: linear-gradient(135deg, #7c5cff, #ec4899); font-weight: 800;" onclick="launchWebBattleArena({{ $battleId }}, {{ json_encode($payload['rounds'] ?? []) }})">
                                                            <i class="fas fa-gamepad mr-1"></i> KEDUANYA SETUJU • MULAI BATTLE 1V1 ⚔️
                                                        </button>
                                                    @elseif($battleStatus === 'finished')
                                                        <div style="font-size: 0.82rem; color: #2fd8a0; text-align: center; width: 100%; padding: 8px; background: rgba(47, 216, 160, 0.12); border: 1px solid rgba(47, 216, 160, 0.35); border-radius: 8px; font-weight: 700;">
                                                            🏆 Pemenang: {{ $payload['winner_name'] ?? 'Selesai' }} ({{ $payload['player1_score'] ?? 0 }} XP vs {{ $payload['player2_score'] ?? 0 }} XP)
                                                        </div>
                                                    @elseif($battleStatus === 'cancelled')
                                                        <div style="font-size: 0.8rem; color: #f87171; text-align: center; width: 100%; padding: 6px; background: rgba(239, 68, 68, 0.1); border-radius: 8px;">
                                                            <i class="fas fa-times-circle mr-1"></i> Tantangan dibatalkan (salah satu pengguna menolak duel).
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="chat-bubble {{ $isMe ? 'sent' : 'received' }}">
                                    <div>{{ $msg->body }}</div>
                                    <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                        <span>{{ $msg->created_at ? $msg->created_at->timezone('Asia/Jakarta')->format('H.i') : '' }}</span>
                                        @if($isMe)
                                            <i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 3px; color: {{ $msg->read_at ? '#38bdf8' : '#94a3b8' }};" title="{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}"></i>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @empty
                            <div style="text-align: center; color: var(--text-muted); margin: auto; font-size: 0.85rem;">
                                Mulai percakapan pertamamu dengan {{ $activePartner->name ?? 'mitra' }}! 💬
                            </div>
                        @endforelse
                    </div>

                    <!-- Attachment Preview Pill -->
                    <div class="attachment-preview-bar" id="attachmentPreviewBar">
                        <div class="attachment-preview-info">
                            <div id="attIconBox" class="attachment-preview-icon">
                                <i class="fas fa-file"></i>
                            </div>
                            <img id="attImageThumb" class="attachment-preview-thumb" style="display: none;" alt="Preview">
                            <div>
                                <div id="attFileName" style="font-weight: 700; color: #fff;">file.pdf</div>
                                <div id="attFileSize" style="font-size: 0.72rem; color: var(--text-muted);">240 KB</div>
                            </div>
                        </div>
                        <button type="button" class="btn-remove-att" onclick="clearAttachment()" title="Batal Lampiran">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Input Bar -->
                    <form id="chatSendForm" action="{{ route('user.chat.send', [], false) }}" method="POST" enctype="multipart/form-data" class="chat-input-bar">
                        @csrf
                        <input type="hidden" name="conversation_id" id="chatConvId" value="{{ $selectedConversation->id }}">
                        
                        <!-- File Picker Input (Hidden) -->
                        <input type="file" id="chatFileInput" name="file" style="display: none;" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip,.rar" onchange="handleFileSelected(this)">
                        
                        <!-- Voice Audio Input (Hidden for Blob) -->
                        <input type="file" id="chatAudioInput" name="audio" style="display: none;" accept="audio/*">
                        <input type="hidden" name="duration" id="chatAudioDuration" value="0">
                        <input type="hidden" name="type" id="chatTypeInput" value="text">

                        <!-- AI Features 3-Line Filter Menu -->
                        <div class="ai-filter-menu-wrapper" style="position: relative;">
                            <button type="button" class="btn-chat-tool" id="btnAiFilterMenu" onclick="toggleAiFilterMenu(event)" title="Menu Fitur AI SwapBot">
                                <i class="fas fa-sliders-h" style="color: #2fd8a0;"></i>
                            </button>
                            <div id="aiFilterDropdown" class="ai-filter-dropdown" style="display: none; position: absolute; bottom: calc(100% + 14px); left: 0; min-width: 240px; background: rgba(18, 14, 46, 0.98); backdrop-filter: blur(16px); border: 1px solid rgba(124, 92, 255, 0.4); border-radius: 16px; box-shadow: 0 16px 36px rgba(0,0,0,0.6), 0 0 20px rgba(124, 92, 255, 0.25); padding: 8px; z-index: 9999;">
                                <div style="padding: 6px 10px 8px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 4px; display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-size: 0.76rem; font-weight: 700; color: #a78bfa; display: flex; align-items: center; gap: 6px;">
                                        <i class="fas fa-sparkles text-mint"></i> Fitur AI Swappin
                                    </span>
                                    <span style="font-size: 0.68rem; background: rgba(47, 216, 160, 0.15); color: #2fd8a0; padding: 2px 7px; border-radius: 6px; font-weight: 700;">AI Co-Pilot</span>
                                </div>
                                <button type="button" class="ai-menu-item" onclick="triggerWebAiAction('ask')" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: transparent; border: none; border-radius: 10px; color: #e2e8f0; font-size: 0.8rem; font-weight: 500; cursor: pointer; text-align: left; transition: all 0.2s;">
                                    <i class="fas fa-comment-dots" style="color: #2fd8a0; width: 18px; text-align: center;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: #fff;">Tanya AI (@ai)</div>
                                        <div style="font-size: 0.68rem; color: #94a3b8;">Ketik pertanyaan bebas ke AI</div>
                                    </div>
                                </button>
                                <button type="button" class="ai-menu-item" onclick="triggerWebAiAction('schedule')" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: transparent; border: none; border-radius: 10px; color: #e2e8f0; font-size: 0.8rem; font-weight: 500; cursor: pointer; text-align: left; transition: all 0.2s;">
                                    <i class="fas fa-calendar-alt" style="color: #60a5fa; width: 18px; text-align: center;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: #fff;">Buat Jadwal Swap</div>
                                        <div style="font-size: 0.68rem; color: #94a3b8;">Sinkronisasi waktu sesi barter</div>
                                    </div>
                                </button>
                                <button type="button" class="ai-menu-item" onclick="triggerWebAiAction('summary')" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: transparent; border: none; border-radius: 10px; color: #e2e8f0; font-size: 0.8rem; font-weight: 500; cursor: pointer; text-align: left; transition: all 0.2s;">
                                    <i class="fas fa-file-alt" style="color: #ff5c7a; width: 18px; text-align: center;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: #fff;">Rangkum Materi</div>
                                        <div style="font-size: 0.68rem; color: #94a3b8;">Ringkas intisari diskusi chat</div>
                                    </div>
                                </button>
                                <button type="button" class="ai-menu-item" onclick="triggerWebAiAction('quiz')" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: transparent; border: none; border-radius: 10px; color: #e2e8f0; font-size: 0.8rem; font-weight: 500; cursor: pointer; text-align: left; transition: all 0.2s;">
                                    <i class="fas fa-bolt" style="color: #fbbf24; width: 18px; text-align: center;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: #fff;">Kuis Latihan 1v1</div>
                                        <div style="font-size: 0.68rem; color: #94a3b8;">Uji pemahaman bareng partner</div>
                                    </div>
                                </button>
                                <button type="button" class="ai-menu-item" onclick="triggerWebAiAction('tips')" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: transparent; border: none; border-radius: 10px; color: #e2e8f0; font-size: 0.8rem; font-weight: 500; cursor: pointer; text-align: left; transition: all 0.2s;">
                                    <i class="fas fa-lightbulb" style="color: #38bdf8; width: 18px; text-align: center;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: #fff;">Tips & Rumus Cepat</div>
                                        <div style="font-size: 0.68rem; color: #94a3b8;">Formula belajar efektif</div>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Attachment Button -->
                        <button type="button" class="btn-chat-tool" onclick="document.getElementById('chatFileInput').click()" title="Kirim Foto atau Dokumen">
                            <i class="fas fa-paperclip"></i>
                        </button>

                        <!-- Voice Note Button -->
                        <button type="button" class="btn-chat-tool" id="voiceToggleBtn" onclick="toggleVoiceRecording()" title="Kirim Voice Note">
                            <i class="fas fa-microphone"></i>
                        </button>

                        <!-- Recording Bar (when active) -->
                        <div class="recording-bar" id="voiceRecordingBar">
                            <div class="rec-dot"></div>
                            <span class="rec-timer" id="recTimerText">00:00</span>
                            <div class="rec-waves">
                                <div class="rec-wave-bar"></div>
                                <div class="rec-wave-bar"></div>
                                <div class="rec-wave-bar"></div>
                                <div class="rec-wave-bar"></div>
                                <div class="rec-wave-bar"></div>
                                <div class="rec-wave-bar"></div>
                            </div>
                            <button type="button" class="btn-remove-att" onclick="cancelVoiceRecording()" title="Batal Rekam">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button type="button" class="btn-send-msg" style="width: 36px; height: 36px; font-size: 0.9rem;" onclick="sendVoiceRecording()" title="Kirim Voice Note">
                                <i class="fas fa-arrow-up"></i>
                            </button>
                        </div>

                        <!-- Text Input Field -->
                        <input type="text" name="body" id="chatBodyInput" class="chat-input-field" placeholder="Ketik pesan..." autocomplete="off">
                        
                        <!-- Send Button -->
                        <button type="submit" class="btn-send-msg" id="btnSendText" title="Kirim Pesan">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                @endif

            </div>

        </div>
    </main>

    @if($selectedConversation)
        <!-- ================= VIDEO CALL MODAL OVERLAY ================= -->
        <div class="video-modal-overlay" id="videoCallModal">
            <!-- Header Bar -->
            <div class="video-modal-header">
                <div class="call-info-badge">
                    <div class="call-live-indicator" id="callLiveIndicatorBox">
                        <span class="rec-dot" id="callRecDot"></span>
                        <span id="callStatusBadgeText">LIVE</span>
                    </div>
                    <span class="call-timer-txt" id="callDurationTimer">00:00 / 30:00</span>
                    <div id="callRemainingBadge" style="background: rgba(124, 92, 255, 0.2); border: 1px solid rgba(124, 92, 255, 0.4); color: #d1c4ff; font-size: 0.74rem; font-weight: 700; padding: 0.22rem 0.65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: 4px;">
                        <i class="fas fa-hourglass-half" style="color: #f59e0b;"></i> Sisa: <span id="callRemainingTimer">30:00</span>
                    </div>
                    <span style="color: rgba(255,255,255,0.4);">&bull;</span>
                    <span style="font-size: 0.82rem; color: #cbd5e1;"><i class="fas fa-shield-alt" style="color: #2fd8a0; margin-right: 4px;"></i> Terenkripsi End-to-End HD</span>
                </div>

                <div style="font-size: 0.92rem; font-weight: 800; color: #fff;" id="callHeaderTitle">
                    Sesi Video Call: {{ $activePartner->name ?? 'Mitra' }}
                </div>

                <div>
                    <button type="button" class="btn-outline-users" onclick="endVideoCall()" style="padding: 0.4rem 0.85rem; font-size: 0.78rem;">
                        <i class="fas fa-times"></i> Tutup Panggilan
                    </button>
                </div>
            </div>

            <!-- Warning Banner for Limit -->
            <div id="callTimeWarningBanner" style="display: none; align-items: center; justify-content: center; gap: 6px; background: rgba(245, 158, 11, 0.95); color: #1e1138; font-weight: 800; font-size: 0.82rem; padding: 6px 16px; border-bottom: 1px solid rgba(0,0,0,0.15);">
                <i class="fas fa-exclamation-triangle"></i>
                <span id="callTimeWarningText">Tersisa 5 menit sebelum batas waktu 30 menit berakhir!</span>
            </div>

            <!-- Secure Context / Media Permission Banner -->
            <div id="callMediaSecurityBanner" style="display: none; align-items: center; justify-content: space-between; gap: 10px; background: rgba(239, 68, 68, 0.92); color: #fff; font-weight: 600; font-size: 0.8rem; padding: 8px 16px; border-bottom: 1px solid rgba(255,255,255,0.2);">
                <span id="callMediaSecurityText"><i class="fas fa-lock"></i> Kamera &amp; mikrofon diblokir pada HTTP non-localhost. Buka halaman lewat HTTPS atau localhost agar video &amp; audio aktif.</span>
                <button type="button" id="btnSwitchLocalhost" onclick="switchUrlToLocalhost()" style="display: none; background: #fff; color: #b91c1c; border: none; padding: 4px 10px; border-radius: 6px; font-weight: 800; cursor: pointer; white-space: nowrap;">Pindah ke Localhost</button>
            </div>

            <!-- Stage Viewport -->
            <div class="video-modal-stage">
                <!-- Remote Screen Box -->
                <div class="remote-screen-box" style="position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #0c0822;">
                    <!-- Real Remote Video Element for WebRTC Peer Connection -->
                    <video id="remoteVideoElement" autoplay playsinline style="width: 100%; height: 100%; object-fit: cover; display: none;"></video>

                    <div class="remote-partner-simulation" id="remotePartnerSimulation">
                        <div class="partner-sim-avatar-wrap">
                            <div class="audio-pulse-ring" id="callAudioPulseRing"></div>
                            <img src="{{ $activePartner->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}" class="partner-sim-avatar" id="callPartnerAvatar" alt="Avatar">
                        </div>
                        <div>
                            <h3 style="font-size: 1.3rem; font-weight: 800; color: #fff; margin-bottom: 0.25rem;" id="callPartnerName">{{ $activePartner->name ?? 'Mitra Belajar' }}</h3>
                            <p style="font-size: 0.84rem; color: #2fd8a0; font-weight: 600;" id="callPartnerStatusSubtitle"><i class="fas fa-microphone"></i> Audio &amp; Video Aktif</p>
                        </div>
                    </div>

                    <!-- Google Meet Screen Presentation Stage -->
                    <div id="screenPresentationStage" style="display: none; width: 100%; height: 100%; position: absolute; inset: 0; flex-direction: column; background: #0b0f19; z-index: 5;">
                        <!-- Top Google Meet Banner -->
                        <div style="background: rgba(30, 58, 138, 0.9); backdrop-filter: blur(8px); border-bottom: 1px solid rgba(96, 165, 250, 0.35); padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; z-index: 10;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 10px; height: 10px; border-radius: 50%; background: #ef4444; box-shadow: 0 0 10px #ef4444; animation: pulse-dot 1.5s infinite;"></div>
                                <div>
                                    <div style="color: #fff; font-size: 0.82rem; font-weight: 800; letter-spacing: 0.03em;">ANDA SEDANG BERBAGI LAYAR</div>
                                    <div style="color: #bfdbfe; font-size: 0.72rem;">Semua peserta dapat melihat presentasi layar Anda</div>
                                </div>
                            </div>
                            <button type="button" onclick="stopScreenShare()" style="background: #ef4444; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all 0.2s;">
                                <i class="fas fa-stop-circle"></i> Hentikan Berbagi
                            </button>
                        </div>

                        <!-- Real Screen Video Element -->
                        <div style="flex: 1; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; background: #000;">
                            <video id="mainSharedScreenVideo" autoplay playsinline style="width: 100%; height: 100%; object-fit: contain;"></video>
                        </div>
                    </div>

                    <div id="callSignalBadge" style="position: absolute; top: 16px; left: 20px; font-size: 0.75rem; font-weight: 700; color: rgba(255,255,255,0.85); background: rgba(0,0,0,0.55); padding: 5px 12px; border-radius: 999px; z-index: 6;">
                        <i class="fas fa-signal" style="color: #fbbf24; margin-right: 4px;"></i> Menunggu P2P...
                    </div>

                    <button type="button" id="webUnmutePromptBtn" onclick="unmuteWebRemoteFromGesture()" style="display: none; position: absolute; bottom: 22px; left: 50%; transform: translateX(-50%); z-index: 25; border: none; border-radius: 999px; padding: 10px 18px; background: #10b981; color: #062016; font-size: 0.85rem; font-weight: 800; box-shadow: 0 8px 24px rgba(16, 185, 129, 0.45); cursor: pointer;">
                        <i class="fas fa-volume-up" style="margin-right: 6px;"></i> Ketuk untuk Nyalakan Suara Partner
                    </button>
                </div>

                <!-- Local Camera PIP Box (HD Stream with Avatar Fallback matching Mobile) -->
                <div class="local-pip-box" id="localPipBox">
                    <video id="localVideoElement" class="local-video-element" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover; display: none;"></video>
                    <div id="localCameraOffPlaceholder" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #1a143f; position: relative;">
                        <img src="{{ $user->avatar ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}" id="localAvatarPipImg" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;" alt="Kamera Anda">
                        <div id="localCameraStatusBadge" style="position: absolute; bottom: 6px; left: 8px; font-size: 0.65rem; color: #2fd8a0; font-weight: 700; background: rgba(0,0,0,0.65); padding: 2px 6px; border-radius: 4px;">
                            <i class="fas fa-check-circle" style="color: #2fd8a0; margin-right: 2px;"></i> HD Aktif
                        </div>
                    </div>
                    <div class="local-pip-badge">Kamera Anda (HD)</div>
                </div>
            </div>

            <!-- Controls Toolbar -->
            <div class="video-modal-controls">
                <!-- Toggle Mic -->
                <button type="button" class="btn-call-ctrl" id="btnToggleMic" onclick="toggleCallMicrophone()" title="Mute/Unmute Mic">
                    <i class="fas fa-microphone" id="iconMic"></i>
                </button>

                <!-- Toggle Camera -->
                <button type="button" class="btn-call-ctrl" id="btnToggleCam" onclick="toggleCallCamera()" title="Nyalakan/Matikan Kamera">
                    <i class="fas fa-video" id="iconCam"></i>
                </button>

                <!-- Share Screen -->
                <button type="button" class="btn-call-ctrl" id="btnShareScreen" onclick="toggleScreenShare()" title="Bagikan Layar">
                    <i class="fas fa-desktop"></i>
                </button>

                <!-- End Call -->
                <button type="button" class="btn-call-end" onclick="endVideoCall()" title="Akhiri Panggilan">
                    <i class="fas fa-phone-slash"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- ================= INCOMING CALL MODAL OVERLAY ================= -->
    <div class="incoming-call-overlay" id="incomingCallModal" style="display: none;">
        <div class="incoming-call-card">
            <div class="incoming-badge-pill">
                <i class="fas fa-video"></i> Panggilan Video Masuk
            </div>

            <div class="incoming-pulse-rings">
                <div class="ring-pulse-1"></div>
                <div class="ring-pulse-2"></div>
                <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200" id="incomingCallerAvatar" class="incoming-caller-avatar" alt="Caller Avatar">
            </div>

            <div class="incoming-caller-name" id="incomingCallerName">Nama Mitra</div>
            <div class="incoming-call-sub" id="incomingCallSub">Mengajak Anda untuk terhubung dalam sesi Video Call tatap muka SkillSwap.</div>

            <div class="incoming-action-buttons">
                <button type="button" class="btn-incoming-decline" onclick="respondIncomingCall('reject')" id="btnDeclineCall">
                    <i class="fas fa-phone-slash"></i> Tolak
                </button>
                <button type="button" class="btn-incoming-accept" onclick="respondIncomingCall('accept')" id="btnAcceptCall">
                    <i class="fas fa-phone"></i> Terima Panggilan
                </button>
            </div>
        </div>
    </div>

    <!-- ================= SWAPBOT AI NOTES DRAWER ================= -->
    <div id="swapBotNotesDrawer" class="swapbot-drawer-overlay" style="display: none;" onclick="if(event.target === this) closeSwapBotNotesDrawer();">
        <div class="swapbot-drawer-card">
            <div class="swapbot-drawer-header">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <div class="swapbot-drawer-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #fff;">Catatan Materi AI</h4>
                        <p style="margin: 0; font-size: 0.78rem; color: #94a3b8;">Dirangkum otomatis oleh Swappin selama obrolan</p>
                    </div>
                </div>
                <button type="button" class="swapbot-drawer-close" onclick="closeSwapBotNotesDrawer()" title="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="swapbot-drawer-body" id="swapBotNotesList">
                <div style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 0.75rem; color: #2fd8a0;"></i>
                    <p style="margin: 0; font-size: 0.88rem;">Memuat catatan materi...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= SWAPBOT RATING MODAL ================= -->
    <div id="swapBotRatingModal" class="swapbot-drawer-overlay" style="display: none;" onclick="if(event.target === this) closeSwapBotRatingModal();">
        <div class="swapbot-rating-card">
            <div style="text-align: center; margin-bottom: 1.25rem;">
                <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(245, 158, 11, 0.2); color: #fbbf24; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 0.75rem;">
                    <i class="fas fa-star"></i>
                </div>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #fff;">Selesaikan &amp; Beri Rating Swap</h3>
                <p style="margin: 4px 0 0 0; font-size: 0.82rem; color: #cbd5e1;">Bagikan ulasan pengalaman barter keahlian untuk klaim +150 XP bonus!</p>
            </div>
            <div style="display: flex; justify-content: center; gap: 0.5rem; margin-bottom: 1.25rem;" id="ratingStarPicker">
                <button type="button" class="btn-star-pick active" data-rating="5" onclick="selectSwapRating(5)"><i class="fas fa-star"></i></button>
                <button type="button" class="btn-star-pick active" data-rating="4" onclick="selectSwapRating(4)"><i class="fas fa-star"></i></button>
                <button type="button" class="btn-star-pick active" data-rating="3" onclick="selectSwapRating(3)"><i class="fas fa-star"></i></button>
                <button type="button" class="btn-star-pick active" data-rating="2" onclick="selectSwapRating(2)"><i class="fas fa-star"></i></button>
                <button type="button" class="btn-star-pick active" data-rating="1" onclick="selectSwapRating(1)"><i class="fas fa-star"></i></button>
            </div>
            <textarea id="swapRatingFeedback" class="swap-rating-textarea" placeholder="Tuliskan kesan atau apresiasi untuk rekan belajarmu (opsional)..." rows="3"></textarea>
            <div style="display: flex; gap: 0.65rem; margin-top: 1rem;">
                <button type="button" class="btn-rating-cancel" onclick="closeSwapBotRatingModal()">Batal</button>
                <button type="button" class="btn-rating-submit" id="btnSubmitSwapRating" onclick="submitSwapBotRating()">Kirim &amp; Selesaikan</button>
            </div>
        </div>
    </div>

    <!-- ================= 1V1 LIVE BATTLE ARENA MODAL ================= -->
    <div id="webBattleArenaModal" class="web-battle-arena-modal" style="display: none;">
        <div class="arena-box">
            <!-- Header bar -->
            <div style="padding: 16px 20px; background: rgba(0,0,0,0.3); border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(236, 72, 153, 0.2); display: flex; align-items: center; justify-content: center; color: #ec4899; font-weight: 800;">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <div id="arenaRoundTitle" style="font-size: 0.92rem; font-weight: 800; color: #fff;">Ronde 1 dari 4</div>
                        <div id="arenaCategoryPill" style="font-size: 0.72rem; color: #2fd8a0; font-weight: 600;">Kategori Soal</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="text-align: right;">
                        <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">SKOR KAMU</div>
                        <div id="arenaMyScore" style="font-size: 1rem; font-weight: 900; color: #fbbf24;">0 XP</div>
                    </div>
                    <button type="button" onclick="closeWebBattleArena()" style="background: rgba(255,255,255,0.06); border: none; width: 32px; height: 32px; border-radius: 50%; color: #94a3b8; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- Live 60-second countdown track -->
            <div class="arena-timer-track">
                <div id="arenaTimerBar" class="arena-timer-fill"></div>
            </div>

            <!-- Question Screen -->
            <div id="arenaQuestionScreen" style="padding: 24px 20px; display: flex; flex-direction: column;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <span id="arenaTimerText" style="font-size: 0.82rem; font-weight: 800; color: #2fd8a0; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="fas fa-stopwatch"></i> 60.0 detik tersisa
                    </span>
                    <span style="font-size: 0.72rem; color: #94a3b8;">Jawab lebih cepat = Bonus XP lebih tinggi!</span>
                </div>

                <div id="arenaQuestionText" style="font-size: 1.05rem; font-weight: 700; color: #ffffff; line-height: 1.5; margin-bottom: 20px; min-height: 55px;">
                    Pertanyaan sedang dimuat...
                </div>

                <div id="arenaOptionsList" style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Options injected dynamically -->
                </div>

                <!-- Explanation / Feedback Banner (shown after selecting option) -->
                <div id="arenaFeedbackBanner" style="display: none; margin-top: 14px; padding: 12px 14px; border-radius: 12px; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.08);">
                    <div id="arenaFeedbackTitle" style="font-weight: 800; font-size: 0.88rem; margin-bottom: 4px;"></div>
                    <div id="arenaFeedbackText" style="font-size: 0.8rem; color: #cbd5e1; line-height: 1.4;"></div>
                </div>
            </div>

            <!-- Outcome / Victory Screen -->
            <div id="arenaOutcomeScreen" style="display: none; padding: 30px 20px; text-align: center; flex-direction: column; align-items: center;">
                <div id="arenaTrophyCircle" style="width: 70px; height: 70px; border-radius: 50%; background: rgba(245, 158, 11, 0.2); color: #fbbf24; font-size: 2rem; display: flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                    <i class="fas fa-trophy"></i>
                </div>
                <h2 id="arenaOutcomeTitle" style="font-size: 1.4rem; font-weight: 900; color: #fff; margin: 0 0 6px 0;">KAMU MENANG! 🎉</h2>
                <p id="arenaOutcomeSubtitle" style="font-size: 0.88rem; color: #cbd5e1; margin: 0 0 20px 0;">Berdasarkan total skor XP terbanyak &amp; waktu respon tercepat.</p>

                <div style="display: flex; gap: 12px; width: 100%; max-width: 420px; margin-bottom: 24px;">
                    <div style="flex: 1; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 12px;">
                        <div style="font-size: 0.72rem; color: #94a3b8; font-weight: 700;">TOTAL SKOR XP</div>
                        <div id="arenaFinalMyScore" style="font-size: 1.3rem; font-weight: 900; color: #2fd8a0; margin-top: 2px;">0 XP</div>
                    </div>
                    <div style="flex: 1; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 12px;">
                        <div style="font-size: 0.72rem; color: #94a3b8; font-weight: 700;">BONUS JUARA</div>
                        <div id="arenaFinalBonusXp" style="font-size: 1.3rem; font-weight: 900; color: #fbbf24; margin-top: 2px;">+150 XP</div>
                    </div>
                </div>

                <button type="button" class="btn-swapbot-card btn-swapbot-primary" style="padding: 10px 28px; font-size: 0.92rem; font-weight: 800; border-radius: 12px;" onclick="closeWebBattleArena()">
                    <i class="fas fa-check mr-2"></i> Kembali ke Chat
                </button>
            </div>
        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
        const activeUserId = {{ $user ? $user->id : 0 }};
        const activeConversationId = {{ $selectedConversation ? $selectedConversation->id : 'null' }};
        const DEFAULT_AVATAR_URI = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='32' fill='%232e2466'/%3E%3Ccircle cx='32' cy='24' r='11' fill='%23a78bfa'/%3E%3Cpath d='M14 54c0-10 8-16 18-16s18 6 18 16' fill='%23a78bfa'/%3E%3C/svg%3E";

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

        // ================= FILE ATTACHMENT HANDLER =================
        function handleFileSelected(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];

            if (file.size > 100 * 1024 * 1024) {
                alert('Ukuran berkas maksimal 100 MB.');
                input.value = '';
                return;
            }

            const previewBar = document.getElementById('attachmentPreviewBar');
            const fileNameEl = document.getElementById('attFileName');
            const fileSizeEl = document.getElementById('attFileSize');
            const thumbImg = document.getElementById('attImageThumb');
            const iconBox = document.getElementById('attIconBox');

            fileNameEl.textContent = file.name;
            fileSizeEl.textContent = (file.size / 1024 > 1024) 
                ? (file.size / (1024 * 1024)).toFixed(1) + ' MB' 
                : Math.round(file.size / 1024) + ' KB';

            if (file.type && file.type.startsWith('image/')) {
                thumbImg.src = URL.createObjectURL(file);
                thumbImg.style.display = 'block';
                iconBox.style.display = 'none';
            } else {
                thumbImg.style.display = 'none';
                iconBox.style.display = 'flex';
            }

            previewBar.style.display = 'flex';
            document.getElementById('chatBodyInput').placeholder = 'Tambahkan keterangan (opsional)...';
            document.getElementById('chatBodyInput').focus();
        }

        function clearAttachment() {
            const fileInput = document.getElementById('chatFileInput');
            if (fileInput) fileInput.value = '';
            const previewBar = document.getElementById('attachmentPreviewBar');
            if (previewBar) previewBar.style.display = 'none';
            document.getElementById('chatBodyInput').placeholder = 'Ketik pesan...';
        }

        // ================= VOICE NOTE RECORDING HANDLER =================
        let mediaRecorder = null;
        let activeVoiceStream = null;
        let audioChunks = [];
        let recInterval = null;
        let recSeconds = 0;
        let selectedAudioMime = 'audio/webm';

        function pickSupportedAudioMime() {
            if (typeof MediaRecorder === 'undefined' || typeof MediaRecorder.isTypeSupported !== 'function') {
                return '';
            }
            const candidates = [
                'audio/webm;codecs=opus',
                'audio/webm',
                'audio/mp4',
                'audio/ogg;codecs=opus',
                'audio/ogg',
            ];
            return candidates.find(t => MediaRecorder.isTypeSupported(t)) || '';
        }

        function releaseVoiceStream() {
            if (activeVoiceStream) {
                try {
                    activeVoiceStream.getTracks().forEach(track => track.stop());
                } catch (e) {}
                activeVoiceStream = null;
            }
        }

        async function toggleVoiceRecording() {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                return;
            }
            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                alert('Perekaman mikrofon membutuhkan koneksi HTTPS atau localhost.');
                return;
            }
            if (typeof MediaRecorder === 'undefined') {
                alert('Browser Anda tidak mendukung perekaman audio MediaRecorder.');
                return;
            }

            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }
                });
                activeVoiceStream = stream;
                selectedAudioMime = pickSupportedAudioMime();
                mediaRecorder = selectedAudioMime
                    ? new MediaRecorder(stream, { mimeType: selectedAudioMime })
                    : new MediaRecorder(stream);
                if (!selectedAudioMime && mediaRecorder.mimeType) {
                    selectedAudioMime = mediaRecorder.mimeType;
                }
                audioChunks = [];

                mediaRecorder.ondataavailable = e => {
                    if (e.data && e.data.size > 0) {
                        audioChunks.push(e.data);
                    }
                };

                mediaRecorder.onstop = () => {
                    releaseVoiceStream();
                };

                mediaRecorder.start(250);
                recSeconds = 0;
                const timerEl = document.getElementById('recTimerText');
                if (timerEl) timerEl.textContent = '00:00';
                recInterval = setInterval(updateRecTimer, 1000);

                document.getElementById('chatBodyInput').style.display = 'none';
                document.getElementById('btnSendText').style.display = 'none';
                document.getElementById('voiceRecordingBar').style.display = 'flex';
                document.getElementById('voiceToggleBtn').style.color = '#ff5c7a';
            } catch (err) {
                console.error(err);
                releaseVoiceStream();
                alert('Tidak dapat mengakses mikrofon. Pastikan Anda memberikan izin mikrofon di browser.');
            }
        }

        function updateRecTimer() {
            recSeconds++;
            const m = String(Math.floor(recSeconds / 60)).padStart(2, '0');
            const s = String(recSeconds % 60).padStart(2, '0');
            const timerEl = document.getElementById('recTimerText');
            if (timerEl) timerEl.textContent = `${m}:${s}`;
        }

        function cancelVoiceRecording() {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.onstop = () => releaseVoiceStream();
                mediaRecorder.stop();
            } else {
                releaseVoiceStream();
            }
            clearInterval(recInterval);
            resetVoiceUI();
        }

        function resetVoiceUI() {
            clearInterval(recInterval);
            recSeconds = 0;
            const bar = document.getElementById('voiceRecordingBar');
            if (bar) bar.style.display = 'none';
            const bodyInput = document.getElementById('chatBodyInput');
            if (bodyInput) bodyInput.style.display = 'block';
            const sendBtn = document.getElementById('btnSendText');
            if (sendBtn) sendBtn.style.display = 'flex';
            const voiceBtn = document.getElementById('voiceToggleBtn');
            if (voiceBtn) voiceBtn.style.color = 'var(--text-sub)';
        }

        async function sendVoiceRecording() {
            if (!mediaRecorder || mediaRecorder.state !== 'recording') return;

            const capturedDuration = Math.max(1, recSeconds);
            mediaRecorder.onstop = async () => {
                releaseVoiceStream();
                resetVoiceUI();

                const mime = selectedAudioMime || audioChunks[0]?.type || 'audio/webm';
                const ext = mime.includes('mp4') || mime.includes('m4a')
                    ? 'm4a'
                    : (mime.includes('ogg') ? 'ogg' : 'webm');
                const audioBlob = new Blob(audioChunks, { type: mime });
                audioChunks = [];

                if (!audioBlob || audioBlob.size <= 0) {
                    alert('Rekaman suara kosong. Silakan rekam minimal 1 detik dengan mikrofon aktif.');
                    return;
                }

                const convId = document.getElementById('chatConvId')?.value;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                const formData = new FormData();
                formData.append('conversation_id', convId);
                formData.append('audio', audioBlob, `voicenote.${ext}`);
                formData.append('duration', String(capturedDuration));
                formData.append('type', 'audio');

                const ctrl = new AbortController();
                const timer = setTimeout(() => ctrl.abort(), 45000);
                try {
                    const res = await fetch('{{ route('user.chat.send', [], false) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                        signal: ctrl.signal,
                    });

                    if (res.ok) {
                        await fetchNewMessages(convId);
                        syncChatSidebar();
                    } else {
                        const errData = await res.json().catch(() => ({}));
                        alert(errData.error || errData.message || 'Gagal mengirim voice note.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Terjadi kesalahan jaringan saat mengirim voice note.');
                } finally {
                    clearTimeout(timer);
                }
            };

            mediaRecorder.stop();
        }

        // ================= VOICE NOTE PLAYBACK HANDLER (PERSISTENT ACROSS POLLING) =================
        let chatAudioPlayer = null;
        let currentPlayingVoiceUrl = null;

        function syncVoicePlayerButtons() {
            const players = document.querySelectorAll('.voice-note-player');
            players.forEach(box => {
                const url = box.getAttribute('data-audio-url');
                const btn = box.querySelector('.vn-play-btn');
                const fill = box.querySelector('.vn-progress-fill');
                const durationEl = box.querySelector('.vn-duration');
                const baseSec = parseInt(box.getAttribute('data-duration-sec') || '0', 10) || 0;

                if (chatAudioPlayer && currentPlayingVoiceUrl && url === currentPlayingVoiceUrl && !chatAudioPlayer.paused) {
                    if (btn) btn.innerHTML = '<i class="fas fa-pause"></i>';
                } else {
                    if (btn) btn.innerHTML = '<i class="fas fa-play"></i>';
                    if (fill && (!chatAudioPlayer || currentPlayingVoiceUrl !== url)) {
                        fill.style.width = '0%';
                    }
                    if (durationEl && (!chatAudioPlayer || currentPlayingVoiceUrl !== url) && baseSec > 0) {
                        const m = String(Math.floor(baseSec / 60)).padStart(2, '0');
                        const s = String(baseSec % 60).padStart(2, '0');
                        durationEl.textContent = `${m}:${s}`;
                    }
                }
            });
        }

        function togglePlayVoiceNote(btn) {
            const playerBox = btn.closest('.voice-note-player');
            if (!playerBox) return;
            const audioUrl = playerBox.getAttribute('data-audio-url') || '';
            const fallbackSec = parseInt(playerBox.getAttribute('data-duration-sec') || '0', 10) || 1;
            if (!audioUrl) {
                alert('Berkas audio voice note tidak ditemukan.');
                return;
            }

            if (!chatAudioPlayer) {
                chatAudioPlayer = new Audio();
            }

            // Toggle pause if already playing this voice note
            if (currentPlayingVoiceUrl === audioUrl && !chatAudioPlayer.paused) {
                chatAudioPlayer.pause();
                syncVoicePlayerButtons();
                return;
            }

            if (currentPlayingVoiceUrl !== audioUrl) {
                chatAudioPlayer.pause();
                chatAudioPlayer.src = audioUrl;
                chatAudioPlayer.load();
                currentPlayingVoiceUrl = audioUrl;
            }

            chatAudioPlayer.ontimeupdate = () => {
                const activeBox = document.querySelector(`.voice-note-player[data-audio-url="${CSS.escape(currentPlayingVoiceUrl || '')}"]`);
                if (!activeBox) return;
                const fill = activeBox.querySelector('.vn-progress-fill');
                const durationEl = activeBox.querySelector('.vn-duration');
                const dur = Number.isFinite(chatAudioPlayer.duration) && chatAudioPlayer.duration > 0
                    ? chatAudioPlayer.duration
                    : fallbackSec;
                const pct = Math.min(100, Math.max(0, (chatAudioPlayer.currentTime / dur) * 100));
                if (fill) fill.style.width = `${pct}%`;
                if (durationEl) {
                    const secNow = Math.floor(chatAudioPlayer.currentTime);
                    const m = String(Math.floor(secNow / 60)).padStart(2, '0');
                    const s = String(secNow % 60).padStart(2, '0');
                    durationEl.textContent = `${m}:${s}`;
                }
            };

            chatAudioPlayer.onended = () => {
                currentPlayingVoiceUrl = null;
                syncVoicePlayerButtons();
            };

            chatAudioPlayer.onerror = () => {
                currentPlayingVoiceUrl = null;
                syncVoicePlayerButtons();
                alert('Gagal memutar voice note. Format audio tidak didukung atau berkas tidak tersedia.');
            };

            chatAudioPlayer.play().then(() => {
                syncVoicePlayerButtons();
            }).catch((err) => {
                console.warn('Voice note play failed:', err);
                currentPlayingVoiceUrl = null;
                syncVoicePlayerButtons();
                alert('Audio voice note tidak dapat diputar oleh browser.');
            });
        }

        // ================= VIDEO CALL REAL-TIME SIGNALING & WEBRTC HANDLER =================
        let rtcConfig = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' }
            ]
        };

        let peerConnection = null;
        let remoteMediaStream = null;
        let processedIceCandidateCount = 0;
        let pendingLocalIceCandidates = [];
        let callTimerInterval = null;
        let callDurationSeconds = 0;
        let localMediaStream = null;
        let isMicMuted = false;
        let isCamOff = false;

        let activeCallSessionId = null;
        let activeCallRole = 'caller';
        let lastAppliedOfferSdp = null;
        let lastAppliedAnswerSdp = null;
        let iceRestartAttempted = false;

        function parseWebSdpEnvelope(raw) {
            if (!raw) return null;
            try {
                const obj = typeof raw === 'string' ? JSON.parse(raw) : raw;
                if (!obj || !obj.sdp || !obj.type) return null;
                return {
                    desc: { type: obj.type, sdp: obj.sdp },
                    senderId: obj.sender_id !== undefined ? Number(obj.sender_id) : null,
                };
            } catch (e) {
                return null;
            }
        }

        function encodeWebSdpEnvelope(desc) {
            return JSON.stringify({
                type: desc.type,
                sdp: desc.sdp,
                sender_id: currentAuthUserId,
            });
        }
        let callerPollInterval = null;
        let incomingPollInterval = null;
        let activeCallWatcherInterval = null;
        let webStatsInterval = null;
        let webIceCheckingStartedAt = 0;
        let pendingIncomingCall = null;
        let callTimeoutTimer = null;

        function webHasTurnServer() {
            const srvs = rtcConfig && Array.isArray(rtcConfig.iceServers) ? rtcConfig.iceServers : [];
            return srvs.some((srv) => {
                const urls = Array.isArray(srv?.urls) ? srv.urls : [srv?.urls];
                return urls.some((u) => typeof u === 'string' && (u.startsWith('turn:') || u.startsWith('turns:')));
            });
        }

        function syncWebMediaControlButtons() {
            const audioTracks = localMediaStream ? localMediaStream.getAudioTracks() : [];
            const videoTracks = localMediaStream ? localMediaStream.getVideoTracks() : [];
            const hasEnabledAudio = audioTracks.some((t) => t.readyState === 'live' && t.enabled);
            const hasEnabledVideo = videoTracks.some((t) => t.readyState === 'live' && t.enabled);

            isMicMuted = !hasEnabledAudio;
            isCamOff = !hasEnabledVideo;

            const btnMic = document.getElementById('btnToggleMic');
            const iconMic = document.getElementById('iconMic');
            if (btnMic && iconMic) {
                btnMic.classList.toggle('is-muted', isMicMuted);
                iconMic.className = isMicMuted ? 'fas fa-microphone-slash' : 'fas fa-microphone';
            }

            const btnCam = document.getElementById('btnToggleCam');
            const iconCam = document.getElementById('iconCam');
            if (btnCam && iconCam) {
                btnCam.classList.toggle('is-muted', isCamOff);
                iconCam.className = isCamOff ? 'fas fa-video-slash' : 'fas fa-video';
            }
        }

        function updateWebRemoteVideoView() {
            const remoteVideo = document.getElementById('remoteVideoElement');
            const remoteSim = document.getElementById('remotePartnerSimulation');
            if (!remoteVideo) return;

            const videoTracks = remoteMediaStream ? remoteMediaStream.getVideoTracks() : [];
            const hasActiveVideoTrack = videoTracks.some((t) => t.readyState === 'live' && !t.muted);
            const hasDecodedFrames = remoteVideo.videoWidth > 0 && remoteVideo.videoHeight > 0 && remoteVideo.readyState >= 2;
            const iceOk = peerConnection && (peerConnection.iceConnectionState === 'connected' || peerConnection.iceConnectionState === 'completed');

            if (hasDecodedFrames || (iceOk && hasActiveVideoTrack)) {
                remoteVideo.style.display = 'block';
                remoteVideo.style.opacity = '1';
                remoteVideo.style.pointerEvents = 'auto';
                if (remoteSim) remoteSim.style.display = 'none';
            } else {
                remoteVideo.style.display = 'none';
                remoteVideo.style.opacity = '0';
                remoteVideo.style.pointerEvents = 'none';
                if (remoteSim) remoteSim.style.display = 'flex';
            }
        }

        async function playWebRemoteSafely() {
            const remoteVideo = document.getElementById('remoteVideoElement');
            const unmuteBtn = document.getElementById('webUnmutePromptBtn');
            if (!remoteVideo) return;

            remoteVideo.muted = false;
            try {
                await remoteVideo.play();
                if (unmuteBtn) unmuteBtn.style.display = 'none';
            } catch (e) {
                remoteVideo.muted = true;
                try {
                    await remoteVideo.play();
                } catch (e2) {}
                if (unmuteBtn) unmuteBtn.style.display = 'block';
            }
        }

        async function unmuteWebRemoteFromGesture() {
            const remoteVideo = document.getElementById('remoteVideoElement');
            const unmuteBtn = document.getElementById('webUnmutePromptBtn');
            if (remoteVideo) {
                remoteVideo.muted = false;
                try {
                    await remoteVideo.play();
                } catch (e) {}
            }
            if (unmuteBtn) unmuteBtn.style.display = 'none';
        }

        async function updateWebRtcDiagnostics() {
            if (!peerConnection) return;
            let rxA = 0;
            let rxV = 0;
            let txA = 0;
            let txV = 0;
            try {
                const stats = await peerConnection.getStats();
                stats.forEach((r) => {
                    if (r.type === 'inbound-rtp') {
                        if (r.kind === 'audio') rxA += Number(r.packetsReceived || 0);
                        if (r.kind === 'video') rxV += Number(r.packetsReceived || 0);
                    } else if (r.type === 'outbound-rtp') {
                        if (r.kind === 'audio') txA += Number(r.packetsSent || 0);
                        if (r.kind === 'video') txV += Number(r.packetsSent || 0);
                    }
                });
            } catch (e) {}

            const micOn = localMediaStream && localMediaStream.getAudioTracks().some((t) => t.readyState === 'live' && t.enabled);
            const iceState = peerConnection.iceConnectionState || 'new';
            const badge = document.getElementById('callSignalBadge');
            if (badge) {
                const color = (iceState === 'connected' || iceState === 'completed')
                    ? '#2fd8a0'
                    : (iceState === 'failed' ? '#ef4444' : '#fbbf24');
                badge.innerHTML = `<i class="fas fa-signal" style="color: ${color}; margin-right: 4px;"></i> ICE:${iceState} &bull; Mic:${micOn ? 'Aktif' : 'Mati'} &bull; TX ${txA}/${txV} &bull; RX ${rxA}/${rxV}`;
            }

            updateWebRemoteVideoView();

            if (rxA === 0 && rxV === 0 && iceState === 'checking' && webIceCheckingStartedAt && (Date.now() - webIceCheckingStartedAt > 8000)) {
                const subtitleEl = document.getElementById('callPartnerStatusSubtitle');
                const hint = webHasTurnServer()
                    ? 'Menunggu jalur media P2P/TURN...'
                    : 'ICE P2P tertahan Firewall Wi-Fi Public / belum ada TURN server (WEBRTC_TURN_URLS).';
                if (subtitleEl) {
                    subtitleEl.innerHTML = `<i class="fas fa-exclamation-triangle" style="color: #fbbf24; margin-right: 4px;"></i> ${hint}`;
                }
            }
        }

        async function loadIceServers() {
            try {
                const res = await fetch('{{ route('user.chat.videoCallIceServers', [], false) }}', {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data && Array.isArray(data.ice_servers) && data.ice_servers.length > 0) {
                    rtcConfig = { iceServers: data.ice_servers };
                }
            } catch (e) {
                console.warn('ICE servers fetch fallback to default STUN:', e);
            }
        }

        function showCallSecurityBanner(message, allowLocalhostBtn = false) {
            const banner = document.getElementById('callMediaSecurityBanner');
            const textEl = document.getElementById('callMediaSecurityText');
            const switchBtn = document.getElementById('btnSwitchLocalhost');
            if (!banner || !textEl) return;
            textEl.innerHTML = `<i class="fas fa-exclamation-triangle" style="margin-right: 6px;"></i> ${message}`;
            banner.style.display = 'flex';
            if (switchBtn) {
                const isLanHost = window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1';
                switchBtn.style.display = (allowLocalhostBtn && isLanHost) ? 'inline-block' : 'none';
            }
        }

        function hideCallSecurityBanner() {
            const banner = document.getElementById('callMediaSecurityBanner');
            if (banner) banner.style.display = 'none';
        }

        // Audio Ringtone Synthesis via Web Audio API
        let ringtoneAudioCtx = null;
        let ringtoneInterval = null;

        function playOutgoingRingtone() {
            stopRingtone();
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                ringtoneAudioCtx = new AudioCtx();

                const tonePulse = () => {
                    if (!ringtoneAudioCtx || ringtoneAudioCtx.state === 'closed') return;
                    const now = ringtoneAudioCtx.currentTime;
                    const osc1 = ringtoneAudioCtx.createOscillator();
                    const osc2 = ringtoneAudioCtx.createOscillator();
                    const gain = ringtoneAudioCtx.createGain();

                    osc1.type = 'sine';
                    osc1.frequency.setValueAtTime(440, now);
                    osc2.type = 'sine';
                    osc2.frequency.setValueAtTime(480, now);

                    gain.gain.setValueAtTime(0.06, now);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 1.2);

                    osc1.connect(gain);
                    osc2.connect(gain);
                    gain.connect(ringtoneAudioCtx.destination);

                    osc1.start(now);
                    osc2.start(now);
                    osc1.stop(now + 1.2);
                    osc2.stop(now + 1.2);
                };

                tonePulse();
                ringtoneInterval = setInterval(tonePulse, 3000);
            } catch (e) {
                console.warn('Outgoing ringtone WebAudio error:', e);
            }
        }

        function playIncomingRingtone() {
            stopRingtone();
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                ringtoneAudioCtx = new AudioCtx();

                const chime = () => {
                    if (!ringtoneAudioCtx || ringtoneAudioCtx.state === 'closed') return;
                    const notes = [587.33, 739.99, 880.00, 1174.66]; // D5, F#5, A5, D6
                    notes.forEach((freq, idx) => {
                        const now = ringtoneAudioCtx.currentTime + (idx * 0.12);
                        const osc = ringtoneAudioCtx.createOscillator();
                        const gain = ringtoneAudioCtx.createGain();

                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now);

                        gain.gain.setValueAtTime(0.12, now);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);

                        osc.connect(gain);
                        gain.connect(ringtoneAudioCtx.destination);

                        osc.start(now);
                        osc.stop(now + 0.36);
                    });
                };

                chime();
                ringtoneInterval = setInterval(chime, 2200);
            } catch (e) {
                console.warn('Incoming ringtone WebAudio error:', e);
            }
        }

        function stopRingtone() {
            if (ringtoneInterval) {
                clearInterval(ringtoneInterval);
                ringtoneInterval = null;
            }
            if (ringtoneAudioCtx) {
                try {
                    ringtoneAudioCtx.close();
                } catch (e) {}
                ringtoneAudioCtx = null;
            }
        }

        function switchUrlToLocalhost() {
            const currentPort = window.location.port ? ':' + window.location.port : '';
            window.location.href = window.location.protocol + '//localhost' + currentPort + window.location.pathname + window.location.search;
        }

        // Initialize Local Media (Camera & Mic with Explicit Diagnostics)
        async function initLocalMedia() {
            if (localMediaStream) {
                return localMediaStream;
            }

            const localVideo = document.getElementById('localVideoElement');
            const localPlaceholder = document.getElementById('localCameraOffPlaceholder');
            const localStatusBadge = document.getElementById('localCameraStatusBadge');
            hideCallSecurityBanner();

            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                showCallSecurityBanner('Kamera &amp; mikrofon diblokir pada HTTP non-localhost. Buka website via HTTPS atau localhost.', true);
                if (localVideo) localVideo.style.display = 'none';
                if (localPlaceholder) localPlaceholder.style.display = 'flex';
                if (localStatusBadge) localStatusBadge.innerHTML = '<i class="fas fa-lock" style="color: #ef4444;"></i> Butuh HTTPS/Localhost';
                return null;
            }

            try {
                localMediaStream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: 'user' },
                    audio: { echoCancellation: true, noiseSuppression: true }
                });
            } catch (err1) {
                try {
                    localMediaStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                } catch (err2) {
                    try {
                        localMediaStream = await navigator.mediaDevices.getUserMedia({ video: false, audio: true });
                        showCallSecurityBanner('Kamera tidak tersedia atau ditolak; panggilan berjalan dengan audio saja.', false);
                    } catch (err3) {
                        localMediaStream = null;
                        showCallSecurityBanner('Izin kamera dan mikrofon ditolak. Aktifkan izin di browser agar audio &amp; video terkirim.', false);
                    }
                }
            }

            if (localMediaStream) {
                const videoTracks = localMediaStream.getVideoTracks();
                if (videoTracks.length > 0 && localVideo) {
                    localVideo.style.display = 'block';
                    localVideo.srcObject = localMediaStream;
                    localVideo.play().catch(() => {});
                    if (localPlaceholder) localPlaceholder.style.display = 'none';
                    if (localStatusBadge) localStatusBadge.innerHTML = '<i class="fas fa-check-circle" style="color: #2fd8a0;"></i> Kamera Aktif';
                } else {
                    if (localVideo) localVideo.style.display = 'none';
                    if (localPlaceholder) localPlaceholder.style.display = 'flex';
                    if (localStatusBadge) localStatusBadge.innerHTML = '<i class="fas fa-microphone" style="color: #2fd8a0;"></i> Audio Aktif';
                }
            } else {
                if (localVideo) localVideo.style.display = 'none';
                if (localPlaceholder) localPlaceholder.style.display = 'flex';
                if (localStatusBadge) localStatusBadge.innerHTML = '<i class="fas fa-microphone-slash" style="color: #ef4444;"></i> Tanpa Media';
            }

            syncWebMediaControlButtons();
            return localMediaStream;
        }

        // Setup RTCPeerConnection with local tracks and event listeners
        function setupPeerConnection(callId) {
            if (peerConnection) {
                try {
                    peerConnection.ontrack = null;
                    peerConnection.onicecandidate = null;
                    peerConnection.oniceconnectionstatechange = null;
                    peerConnection.onconnectionstatechange = null;
                    peerConnection.close();
                } catch (e) {}
                peerConnection = null;
            }
            processedIceCandidateCount = 0;
            iceRestartAttempted = false;
            remoteMediaStream = new MediaStream();

            try {
                peerConnection = new RTCPeerConnection(rtcConfig);
            } catch (err) {
                console.error('Failed to construct RTCPeerConnection:', err);
                return null;
            }

            // Attach local audio/video tracks to peer connection
            if (localMediaStream) {
                localMediaStream.getTracks().forEach(track => {
                    peerConnection.addTrack(track, localMediaStream);
                });
            }

            // Listen for remote tracks (video & audio from partner)
            peerConnection.ontrack = (event) => {
                const remoteVideo = document.getElementById('remoteVideoElement');

                if (event.track && !remoteMediaStream.getTracks().some(t => t.id === event.track.id)) {
                    remoteMediaStream.addTrack(event.track);
                }
                if (event.streams && event.streams[0]) {
                    event.streams[0].getTracks().forEach(t => {
                        if (!remoteMediaStream.getTracks().some(ex => ex.id === t.id)) {
                            remoteMediaStream.addTrack(t);
                        }
                    });
                }

                if (remoteVideo) {
                    if (remoteVideo.srcObject !== remoteMediaStream) {
                        remoteVideo.srcObject = remoteMediaStream;
                        remoteVideo.onloadeddata = updateWebRemoteVideoView;
                        remoteVideo.onplaying = updateWebRemoteVideoView;
                        remoteVideo.onresize = updateWebRemoteVideoView;
                    }
                    if (event.track) {
                        event.track.onunmute = updateWebRemoteVideoView;
                        event.track.onmute = updateWebRemoteVideoView;
                    }
                    updateWebRemoteVideoView();
                    playWebRemoteSafely();
                }
            };

            // Capture and transmit local ICE candidates to backend signaling store
            peerConnection.onicecandidate = (event) => {
                const activeId = callId || activeCallSessionId;
                if (event.candidate) {
                    if (activeId) {
                        sendLocalIceCandidate(activeId, event.candidate);
                    } else {
                        pendingLocalIceCandidates.push(event.candidate);
                    }
                }
            };

            webIceCheckingStartedAt = 0;
            if (webStatsInterval) clearInterval(webStatsInterval);
            webStatsInterval = setInterval(updateWebRtcDiagnostics, 2000);

            const handleStateUpdate = async () => {
                if (!peerConnection) return;
                const connState = peerConnection.iceConnectionState || peerConnection.connectionState;
                const subtitleEl = document.getElementById('callPartnerStatusSubtitle');

                if (connState === 'checking') {
                    if (!webIceCheckingStartedAt) webIceCheckingStartedAt = Date.now();
                    if (subtitleEl) {
                        subtitleEl.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: #fbbf24; margin-right: 4px;"></i> Menyambungkan jalur P2P Audio &amp; Video...';
                    }
                    updateWebRemoteVideoView();
                } else if (connState === 'connected' || connState === 'completed') {
                    iceRestartAttempted = false;
                    webIceCheckingStartedAt = 0;
                    hideCallSecurityBanner();
                    if (subtitleEl) {
                        subtitleEl.innerHTML = '<i class="fas fa-check-circle" style="color: #2fd8a0; margin-right: 4px;"></i> Terhubung Langsung (P2P HD)';
                    }
                    updateWebRemoteVideoView();
                    playWebRemoteSafely();
                } else if (connState === 'disconnected' || connState === 'failed') {
                    const turnHint = webHasTurnServer()
                        ? 'Jaringan kedua perangkat menolak koneksi P2P/TURN.'
                        : 'Koneksi P2P diblokir Firewall Wi-Fi Public PC atau butuh TURN server (WEBRTC_TURN_URLS) di backend/.env.';
                    if (subtitleEl) {
                        subtitleEl.innerHTML = `<i class="fas fa-exclamation-circle" style="color: #ef4444; margin-right: 4px;"></i> ${connState === 'failed' ? turnHint : 'Koneksi terganggu, menyambungkan ulang...'}`;
                    }
                    if (connState === 'failed') {
                        showCallSecurityBanner(turnHint, false);
                    }
                    updateWebRemoteVideoView();
                    const offEnv = parseWebSdpEnvelope(lastAppliedOfferSdp);
                    const iAmOfferer = offEnv && offEnv.senderId !== null
                        ? offEnv.senderId === currentAuthUserId
                        : activeCallRole === 'caller';
                    if (connState === 'failed' && iAmOfferer && !iceRestartAttempted && activeCallSessionId && peerConnection.signalingState === 'stable') {
                        iceRestartAttempted = true;
                        try {
                            const offer = await peerConnection.createOffer({ iceRestart: true });
                            await peerConnection.setLocalDescription(offer);
                            const offerStr = encodeWebSdpEnvelope(offer);
                            lastAppliedOfferSdp = offerStr;
                            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                            await fetch(`/chat/video-call/${activeCallSessionId}/offer`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': token,
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({ offer_sdp: offerStr })
                            });
                        } catch (e) {
                            console.warn('ICE restart offer failed:', e);
                        }
                    }
                }
            };

            peerConnection.onconnectionstatechange = handleStateUpdate;
            peerConnection.oniceconnectionstatechange = handleStateUpdate;

            return peerConnection;
        }

        async function sendLocalIceCandidate(callId, candidate) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                await fetch(`/chat/video-call/${callId}/ice-candidate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ candidate: JSON.stringify(candidate) })
                });
            } catch (e) {
                console.warn('Error saving local ICE candidate:', e);
            }
        }

        async function drainRemoteIceCandidates(candidates) {
            if (!peerConnection || !peerConnection.remoteDescription || !candidates || !Array.isArray(candidates)) return;
            for (let i = processedIceCandidateCount; i < candidates.length; i++) {
                const item = candidates[i];
                if (item && Number(item.sender_id) !== currentAuthUserId && item.candidate) {
                    try {
                        const parsed = typeof item.candidate === 'string' ? JSON.parse(item.candidate) : item.candidate;
                        await peerConnection.addIceCandidate(new RTCIceCandidate(parsed));
                    } catch (err) {
                        console.warn('Error adding remote ICE candidate:', err);
                    }
                }
                processedIceCandidateCount = i + 1;
            }
        }

        // Caller: Click "Video Call" button
        async function openVideoCallModal() {
            const modal = document.getElementById('videoCallModal');
            const convId = document.getElementById('chatConvId')?.value;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!modal || !convId) return;

            activeCallRole = 'caller';
            lastAppliedOfferSdp = null;
            lastAppliedAnswerSdp = null;
            pendingLocalIceCandidates = [];

            // Reset remote display
            const remoteVideo = document.getElementById('remoteVideoElement');
            const remoteSim = document.getElementById('remotePartnerSimulation');
            if (remoteVideo) {
                remoteVideo.srcObject = null;
                remoteVideo.style.display = 'none';
                remoteVideo.style.opacity = '1';
                remoteVideo.style.pointerEvents = 'auto';
            }
            if (remoteSim) {
                remoteSim.style.display = 'flex';
            }

            // Setup UI into Calling state
            const badgeBox = document.getElementById('callLiveIndicatorBox');
            const badgeTxt = document.getElementById('callStatusBadgeText');
            const timerEl = document.getElementById('callDurationTimer');
            const remainingTimerEl = document.getElementById('callRemainingTimer');
            const subtitleEl = document.getElementById('callPartnerStatusSubtitle');

            if (badgeBox) badgeBox.classList.add('is-calling');
            if (badgeTxt) badgeTxt.textContent = 'MEMANGGIL...';
            if (timerEl) timerEl.textContent = '--:-- / 30:00';
            if (remainingTimerEl) remainingTimerEl.textContent = '30:00';
            if (subtitleEl) {
                subtitleEl.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: #f59e0b; margin-right: 4px;"></i> Memanggil mitra...';
            }

            modal.style.display = 'flex';
            playOutgoingRingtone();
            await loadIceServers();
            await initLocalMedia();

            // Prepare WebRTC Peer Connection and generate Offer SDP
            const pc = setupPeerConnection();
            let offerSdp = null;
            if (pc) {
                try {
                    const offer = await pc.createOffer({ offerToReceiveAudio: true, offerToReceiveVideo: true });
                    await pc.setLocalDescription(offer);
                    offerSdp = encodeWebSdpEnvelope(offer);
                    lastAppliedOfferSdp = offerSdp;
                } catch (e) {
                    console.error('Error creating WebRTC offer:', e);
                }
            }

            // Timeout after 45 seconds if no answer (also notify server so receiver stops ringing)
            if (callTimeoutTimer) clearTimeout(callTimeoutTimer);
            callTimeoutTimer = setTimeout(() => {
                if (activeCallSessionId && badgeBox && badgeBox.classList.contains('is-calling')) {
                    alert('Mitra tidak menjawab panggilan.');
                    endVideoCall();
                }
            }, 45000);

            // Initiate call to backend with offer_sdp (relative path for HTTPS/tunnel safety)
            try {
                const res = await fetch('{{ route('user.chat.videoCallInitiate', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        conversation_id: convId,
                        offer_sdp: offerSdp
                    })
                });

                const data = await res.json();
                if (res.status === 422 || !res.ok) {
                    if (res.status === 419) {
                        window.location.reload();
                        return;
                    }
                    alert(data.message || data.error || 'Gagal memulai panggilan.');
                    endVideoCallCleanly();
                    return;
                }

                if (data.status === 'success' && data.call) {
                    activeCallSessionId = data.call.id;
                    while (pendingLocalIceCandidates.length > 0) {
                        const queued = pendingLocalIceCandidates.shift();
                        sendLocalIceCandidate(activeCallSessionId, queued);
                    }
                    startCallerPolling(activeCallSessionId);
                } else {
                    alert(data.message || data.error || 'Gagal memulai panggilan.');
                    endVideoCallCleanly();
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan jaringan saat memulai panggilan.');
                endVideoCallCleanly();
            }
        }

        // Caller: Poll call session status until answered or rejected
        function startCallerPolling(callId) {
            if (callerPollInterval) clearInterval(callerPollInterval);

            callerPollInterval = setInterval(async () => {
                try {
                    const res = await fetch(`/chat/video-call/${callId}/status`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (data.status === 'success') {
                        if (data.call_status === 'accepted') {
                            clearInterval(callerPollInterval);
                            callerPollInterval = null;
                            if (callTimeoutTimer) clearTimeout(callTimeoutTimer);
                            stopRingtone();

                            const badgeBox = document.getElementById('callLiveIndicatorBox');
                            const badgeTxt = document.getElementById('callStatusBadgeText');
                            const timerEl = document.getElementById('callDurationTimer');
                            const subtitleEl = document.getElementById('callPartnerStatusSubtitle');

                            if (badgeBox) badgeBox.classList.remove('is-calling');
                            if (badgeTxt) badgeTxt.textContent = 'LIVE';
                            const alreadyIceConnected = peerConnection && (peerConnection.iceConnectionState === 'connected' || peerConnection.iceConnectionState === 'completed');
                            if (subtitleEl) {
                                subtitleEl.innerHTML = alreadyIceConnected
                                    ? '<i class="fas fa-check-circle" style="color: #2fd8a0; margin-right: 4px;"></i> Terhubung Langsung (P2P HD)'
                                    : '<i class="fas fa-check-circle" style="color: #2fd8a0; margin-right: 4px;"></i> Menyambungkan Audio &amp; Video...';
                            }

                            if (peerConnection && data.answer_sdp && data.answer_sdp !== lastAppliedAnswerSdp) {
                                const ansEnv = parseWebSdpEnvelope(data.answer_sdp);
                                if (ansEnv && (ansEnv.senderId === null || ansEnv.senderId !== currentAuthUserId)) {
                                    try {
                                        await peerConnection.setRemoteDescription(new RTCSessionDescription(ansEnv.desc));
                                        lastAppliedAnswerSdp = data.answer_sdp;
                                    } catch (e) {
                                        console.error('Error setting remote description from answer:', e);
                                    }
                                }
                            }

                            if (data.candidates) {
                                await drainRemoteIceCandidates(data.candidates);
                            }

                            callDurationSeconds = Number(data.elapsed_seconds || 0);
                            if (timerEl) timerEl.textContent = '00:00 / 30:00';
                            if (callTimerInterval) clearInterval(callTimerInterval);
                            callTimerInterval = setInterval(updateCallTimer, 1000);

                            startActiveCallWatcher(callId);
                        } else if (data.call_status === 'rejected') {
                            clearInterval(callerPollInterval);
                            callerPollInterval = null;
                            if (callTimeoutTimer) clearTimeout(callTimeoutTimer);
                            stopRingtone();
                            alert('Panggilan ditolak oleh mitra.');
                            endVideoCallCleanly();
                        } else if (data.call_status === 'ended' || data.call_status === 'missed') {
                            clearInterval(callerPollInterval);
                            callerPollInterval = null;
                            if (callTimeoutTimer) clearTimeout(callTimeoutTimer);
                            stopRingtone();
                            endVideoCallCleanly();
                        }
                    }
                } catch (e) {
                    console.error('Error polling call status:', e);
                }
            }, 1200);
        }

        // Receiver: Background polling for incoming call notifications
        let isPollingIncomingCall = false;
        function startIncomingCallPolling() {
            if (incomingPollInterval) clearInterval(incomingPollInterval);

            incomingPollInterval = setInterval(async () => {
                if (isPollingIncomingCall) return;
                // If user is already on a call, don't poll for incoming
                const videoModal = document.getElementById('videoCallModal');
                const incomingModal = document.getElementById('incomingCallModal');
                if (videoModal && videoModal.style.display === 'flex') return;
                if (incomingModal && incomingModal.style.display === 'flex') return;

                isPollingIncomingCall = true;
                const ctrl = new AbortController();
                const tId = setTimeout(() => ctrl.abort(), 5000);
                try {
                    const res = await fetch('{{ route('user.chat.videoCallIncoming', [], false) }}', {
                        headers: { 'Accept': 'application/json' },
                        signal: ctrl.signal
                    });
                    const data = await res.json();

                    if (data.incoming && data.call) {
                        pendingIncomingCall = data.call;
                        const avatarEl = document.getElementById('incomingCallerAvatar');
                        const nameEl = document.getElementById('incomingCallerName');

                        if (avatarEl && data.call.caller && data.call.caller.avatar) {
                            avatarEl.src = data.call.caller.avatar;
                        }
                        if (nameEl && data.call.caller && data.call.caller.name) {
                            nameEl.textContent = data.call.caller.name;
                        }

                        if (incomingModal) {
                            incomingModal.style.display = 'flex';
                            playIncomingRingtone();
                        }
                    }
                } catch (e) {
                    // silent background fail
                } finally {
                    clearTimeout(tId);
                    isPollingIncomingCall = false;
                }
            }, 3000);
        }

        // Receiver: Handle Accept or Reject
        async function respondIncomingCall(action) {
            stopRingtone();
            const incomingModal = document.getElementById('incomingCallModal');
            if (incomingModal) incomingModal.style.display = 'none';

            if (!pendingIncomingCall) return;
            const callId = pendingIncomingCall.id;
            const convId = pendingIncomingCall.conversation_id;
            const currentConvId = document.getElementById('chatConvId')?.value;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                let answerSdp = null;

                if (action === 'accept') {
                    activeCallRole = 'receiver';
                    lastAppliedOfferSdp = null;
                    lastAppliedAnswerSdp = null;

                    await loadIceServers();
                    await initLocalMedia();
                    const pc = setupPeerConnection(callId);

                    let offerSdp = pendingIncomingCall.offer_sdp;
                    if (!offerSdp) {
                        try {
                            const stRes = await fetch(`/chat/video-call/${callId}/status`, {
                                headers: { 'Accept': 'application/json' }
                            });
                            const stData = await stRes.json();
                            offerSdp = stData.offer_sdp;
                        } catch (e) {}
                    }

                    if (pc && offerSdp) {
                        const offEnv = parseWebSdpEnvelope(offerSdp);
                        if (offEnv && (offEnv.senderId === null || offEnv.senderId !== currentAuthUserId)) {
                            try {
                                await pc.setRemoteDescription(new RTCSessionDescription(offEnv.desc));
                                lastAppliedOfferSdp = offerSdp;
                                const answer = await pc.createAnswer();
                                await pc.setLocalDescription(answer);
                                answerSdp = encodeWebSdpEnvelope(answer);
                                lastAppliedAnswerSdp = answerSdp;
                            } catch (e) {
                                console.error('Error creating WebRTC answer:', e);
                            }
                        }
                    }
                }

                const resp = await fetch(`/chat/video-call/${callId}/respond`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        action: action,
                        answer_sdp: answerSdp
                    })
                });

                if (action === 'accept') {
                    if (resp.status === 409) {
                        endVideoCallCleanly();
                        alert('Panggilan sudah dibatalkan atau berakhir.');
                        return;
                    }
                    if (currentConvId && String(currentConvId) === String(convId)) {
                        joinAcceptedVideoCall(callId);
                    } else {
                        window.location.href = `/chat?conversation_id=${convId}&auto_join_call=${callId}`;
                    }
                }
            } catch (err) {
                console.error(err);
            } finally {
                if (action === 'reject') {
                    pendingIncomingCall = null;
                }
            }
        }

        // Receiver: Join already accepted video call session
        async function joinAcceptedVideoCall(callId) {
            const modal = document.getElementById('videoCallModal');
            if (!modal) return;

            activeCallSessionId = callId;
            activeCallRole = 'receiver';

            const badgeBox = document.getElementById('callLiveIndicatorBox');
            const badgeTxt = document.getElementById('callStatusBadgeText');
            const timerEl = document.getElementById('callDurationTimer');
            const subtitleEl = document.getElementById('callPartnerStatusSubtitle');

            if (badgeBox) badgeBox.classList.remove('is-calling');
            if (badgeTxt) badgeTxt.textContent = 'LIVE';
            const alreadyIceConnected = peerConnection && (peerConnection.iceConnectionState === 'connected' || peerConnection.iceConnectionState === 'completed');
            if (subtitleEl) {
                subtitleEl.innerHTML = alreadyIceConnected
                    ? '<i class="fas fa-check-circle" style="color: #2fd8a0; margin-right: 4px;"></i> Terhubung Langsung (P2P HD)'
                    : '<i class="fas fa-spinner fa-spin" style="color: #fbbf24; margin-right: 4px;"></i> Menyambungkan Audio &amp; Video...';
            }

            modal.style.display = 'flex';
            await loadIceServers();
            await initLocalMedia();

            const pc = peerConnection || setupPeerConnection(callId);
            try {
                const stRes = await fetch(`/chat/video-call/${callId}/status`, {
                    headers: { 'Accept': 'application/json' }
                });
                const stData = await stRes.json();
                if (pc && stData.offer_sdp && stData.offer_sdp !== lastAppliedOfferSdp) {
                    const offEnv = parseWebSdpEnvelope(stData.offer_sdp);
                    if (offEnv && (offEnv.senderId === null || offEnv.senderId !== currentAuthUserId)) {
                        await pc.setRemoteDescription(new RTCSessionDescription(offEnv.desc));
                        lastAppliedOfferSdp = stData.offer_sdp;
                        const answer = await pc.createAnswer();
                        await pc.setLocalDescription(answer);
                        const answerStr = encodeWebSdpEnvelope(answer);
                        lastAppliedAnswerSdp = answerStr;

                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        await fetch(`/chat/video-call/${callId}/respond`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ action: 'accept', answer_sdp: answerStr })
                        });
                    }
                }
                if (stData.candidates) {
                    await drainRemoteIceCandidates(stData.candidates);
                }
                callDurationSeconds = Number(stData.elapsed_seconds || 0);
            } catch (e) {
                console.error('Error auto-joining WebRTC call:', e);
                callDurationSeconds = 0;
            }

            if (timerEl) timerEl.textContent = '00:00 / 30:00';
            const remainingTimerEl = document.getElementById('callRemainingTimer');
            if (remainingTimerEl) remainingTimerEl.textContent = '30:00';
            const warningBanner = document.getElementById('callTimeWarningBanner');
            if (warningBanner) warningBanner.style.display = 'none';

            if (callTimerInterval) clearInterval(callTimerInterval);
            callTimerInterval = setInterval(updateCallTimer, 1000);

            startActiveCallWatcher(callId);
        }

        // Active Call Watcher: detects hangup, delayed SDP / ICE restart, and drains ICE candidates
        function startActiveCallWatcher(callId) {
            if (activeCallWatcherInterval) clearInterval(activeCallWatcherInterval);

            activeCallWatcherInterval = setInterval(async () => {
                try {
                    const res = await fetch(`/chat/video-call/${callId}/status`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (data.status === 'success') {
                        if (data.call_status === 'ended' || data.call_status === 'missed' || data.call_status === 'rejected') {
                            clearInterval(activeCallWatcherInterval);
                            activeCallWatcherInterval = null;
                            activeCallSessionId = null;
                            endVideoCallCleanly();
                            alert('Panggilan video telah diakhiri oleh mitra.');
                            return;
                        }

                        if (peerConnection && data.answer_sdp && data.answer_sdp !== lastAppliedAnswerSdp) {
                            const ansEnv = parseWebSdpEnvelope(data.answer_sdp);
                            if (ansEnv && (ansEnv.senderId === null || ansEnv.senderId !== currentAuthUserId)) {
                                try {
                                    await peerConnection.setRemoteDescription(new RTCSessionDescription(ansEnv.desc));
                                    lastAppliedAnswerSdp = data.answer_sdp;
                                } catch (e) {
                                    console.warn('Watcher applying answer_sdp failed:', e);
                                }
                            }
                        }

                        if (peerConnection && data.offer_sdp && data.offer_sdp !== lastAppliedOfferSdp) {
                            const offEnv = parseWebSdpEnvelope(data.offer_sdp);
                            if (offEnv && (offEnv.senderId === null || offEnv.senderId !== currentAuthUserId)) {
                                try {
                                    await peerConnection.setRemoteDescription(new RTCSessionDescription(offEnv.desc));
                                    lastAppliedOfferSdp = data.offer_sdp;
                                    const answer = await peerConnection.createAnswer();
                                    await peerConnection.setLocalDescription(answer);
                                    const answerStr = encodeWebSdpEnvelope(answer);
                                    lastAppliedAnswerSdp = answerStr;
                                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                                    await fetch(`/chat/video-call/${callId}/respond`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': token,
                                            'Accept': 'application/json',
                                        },
                                        body: JSON.stringify({ action: 'accept', answer_sdp: answerStr })
                                    });
                                } catch (e) {
                                    console.warn('Watcher applying offer_sdp failed:', e);
                                }
                            }
                        }

                        if (data.candidates) {
                            await drainRemoteIceCandidates(data.candidates);
                        }
                    }
                } catch (e) {
                    console.error('Error watching active call:', e);
                }
            }, 1500);
        }

        const MAX_CALL_DURATION_SECONDS = 1800; // 30 Menit limit per panggilan

        function updateCallTimer() {
            callDurationSeconds++;
            const m = String(Math.floor(callDurationSeconds / 60)).padStart(2, '0');
            const s = String(callDurationSeconds % 60).padStart(2, '0');
            const timerEl = document.getElementById('callDurationTimer');
            if (timerEl) timerEl.textContent = `${m}:${s} / 30:00`;

            const remainingSec = Math.max(0, MAX_CALL_DURATION_SECONDS - callDurationSeconds);
            const remM = String(Math.floor(remainingSec / 60)).padStart(2, '0');
            const remS = String(remainingSec % 60).padStart(2, '0');
            const remainingEl = document.getElementById('callRemainingTimer');
            if (remainingEl) remainingEl.textContent = `${remM}:${remS}`;

            // Peringatan sisa waktu (5 menit dan 1 menit)
            const warningBanner = document.getElementById('callTimeWarningBanner');
            const warningText = document.getElementById('callTimeWarningText');

            if (remainingSec <= 300 && remainingSec > 60) {
                if (warningBanner && warningText) {
                    warningBanner.style.display = 'flex';
                    warningBanner.style.background = 'rgba(245, 158, 11, 0.95)';
                    warningBanner.style.color = '#1e1138';
                    warningText.textContent = `Tersisa ${Math.ceil(remainingSec / 60)} menit lagi sebelum batas 30 menit berakhir!`;
                }
            } else if (remainingSec <= 60 && remainingSec > 0) {
                if (warningBanner && warningText) {
                    warningBanner.style.display = 'flex';
                    warningBanner.style.background = 'rgba(239, 68, 68, 0.95)';
                    warningBanner.style.color = '#fff';
                    warningText.textContent = `Perhatian: Tersisa ${remainingSec} detik sebelum panggilan berakhir otomatis!`;
                }
            } else if (remainingSec > 300) {
                if (warningBanner) warningBanner.style.display = 'none';
            }

            // Cap saat mencapai 30 menit (1800 detik)
            if (callDurationSeconds >= MAX_CALL_DURATION_SECONDS) {
                alert('Batas waktu panggilan video (30 menit) telah tercapai. Panggilan diakhiri otomatis.');
                endVideoCall();
            }
        }

        function toggleCallMicrophone() {
            const btn = document.getElementById('btnToggleMic');
            const icon = document.getElementById('iconMic');
            isMicMuted = !isMicMuted;

            if (localMediaStream) {
                localMediaStream.getAudioTracks().forEach(track => {
                    track.enabled = !isMicMuted;
                });
            }

            if (isMicMuted) {
                btn.classList.add('is-muted');
                icon.className = 'fas fa-microphone-slash';
            } else {
                btn.classList.remove('is-muted');
                icon.className = 'fas fa-microphone';
            }
        }

        function toggleCallCamera() {
            const btn = document.getElementById('btnToggleCam');
            const icon = document.getElementById('iconCam');
            const localVideo = document.getElementById('localVideoElement');
            const localPlaceholder = document.getElementById('localCameraOffPlaceholder');
            isCamOff = !isCamOff;

            if (localMediaStream) {
                localMediaStream.getVideoTracks().forEach(track => {
                    track.enabled = !isCamOff;
                });
            }

            if (isCamOff) {
                btn.classList.add('is-muted');
                icon.className = 'fas fa-video-slash';
                if (localVideo) localVideo.style.display = 'none';
                if (localPlaceholder) localPlaceholder.style.display = 'flex';
            } else {
                btn.classList.remove('is-muted');
                icon.className = 'fas fa-video';
                if (localVideo) localVideo.style.display = 'block';
                if (localPlaceholder) localPlaceholder.style.display = 'none';
            }
        }

        let screenMediaStream = null;

        async function toggleScreenShare() {
            if (screenMediaStream) {
                stopScreenShare();
                return;
            }

            try {
                screenMediaStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
                const mainVideo = document.getElementById('mainSharedScreenVideo');
                const screenStage = document.getElementById('screenPresentationStage');
                const remotePartnerSim = document.getElementById('remotePartnerSimulation');
                const btnShare = document.getElementById('btnShareScreen');

                if (mainVideo && screenStage) {
                    mainVideo.srcObject = screenMediaStream;
                    mainVideo.play();
                    screenStage.style.display = 'flex';
                    if (remotePartnerSim) remotePartnerSim.style.display = 'none';
                }

                if (btnShare) {
                    btnShare.classList.add('is-sharing');
                    btnShare.style.background = '#2563eb';
                    btnShare.style.borderColor = '#60a5fa';
                }

                if (peerConnection) {
                    const screenTrack = screenMediaStream.getVideoTracks()[0];
                    const senders = peerConnection.getSenders();
                    const videoSender = senders.find(s => s.track && s.track.kind === 'video');
                    if (videoSender && screenTrack) {
                        videoSender.replaceTrack(screenTrack).catch(e => console.warn('replaceTrack screen share:', e));
                    }
                }

                screenMediaStream.getVideoTracks()[0].onended = () => {
                    stopScreenShare();
                };
            } catch (err) {
                console.log('Screen sharing cancelled or not supported:', err);
            }
        }

        function stopScreenShare() {
            if (peerConnection && localMediaStream) {
                const localVideoTrack = localMediaStream.getVideoTracks()[0];
                const senders = peerConnection.getSenders();
                const videoSender = senders.find(s => s.track && s.track.kind === 'video');
                if (videoSender && localVideoTrack) {
                    videoSender.replaceTrack(localVideoTrack).catch(e => console.warn('replaceTrack local camera:', e));
                }
            }

            if (screenMediaStream) {
                screenMediaStream.getTracks().forEach(track => track.stop());
                screenMediaStream = null;
            }

            const mainVideo = document.getElementById('mainSharedScreenVideo');
            const screenStage = document.getElementById('screenPresentationStage');
            const remotePartnerSim = document.getElementById('remotePartnerSimulation');
            const btnShare = document.getElementById('btnShareScreen');

            if (mainVideo) {
                mainVideo.srcObject = null;
            }
            if (screenStage) {
                screenStage.style.display = 'none';
            }
            if (remotePartnerSim) {
                remotePartnerSim.style.display = 'flex';
            }
            if (btnShare) {
                btnShare.classList.remove('is-sharing');
                btnShare.style.background = '';
                btnShare.style.borderColor = '';
            }
        }

        function endVideoCallCleanly() {
            stopScreenShare();

            const modal = document.getElementById('videoCallModal');
            if (modal) modal.style.display = 'none';

            const warningBanner = document.getElementById('callTimeWarningBanner');
            if (warningBanner) warningBanner.style.display = 'none';

            stopRingtone();
            if (callTimerInterval) { clearInterval(callTimerInterval); callTimerInterval = null; }
            if (callerPollInterval) { clearInterval(callerPollInterval); callerPollInterval = null; }
            if (activeCallWatcherInterval) { clearInterval(activeCallWatcherInterval); activeCallWatcherInterval = null; }
            if (webStatsInterval) { clearInterval(webStatsInterval); webStatsInterval = null; }
            if (callTimeoutTimer) { clearTimeout(callTimeoutTimer); callTimeoutTimer = null; }
            webIceCheckingStartedAt = 0;
            const unmuteBtn = document.getElementById('webUnmutePromptBtn');
            if (unmuteBtn) unmuteBtn.style.display = 'none';

            if (peerConnection) {
                try {
                    peerConnection.ontrack = null;
                    peerConnection.onicecandidate = null;
                    peerConnection.oniceconnectionstatechange = null;
                    peerConnection.onconnectionstatechange = null;
                    peerConnection.close();
                } catch (e) {}
                peerConnection = null;
            }
            processedIceCandidateCount = 0;
            pendingLocalIceCandidates = [];
            remoteMediaStream = null;
            lastAppliedOfferSdp = null;
            lastAppliedAnswerSdp = null;
            iceRestartAttempted = false;
            pendingIncomingCall = null;
            hideCallSecurityBanner();

            const remoteVideo = document.getElementById('remoteVideoElement');
            if (remoteVideo) {
                remoteVideo.srcObject = null;
                remoteVideo.style.display = 'none';
                remoteVideo.style.opacity = '1';
                remoteVideo.style.pointerEvents = 'auto';
            }
            const remotePartnerSim = document.getElementById('remotePartnerSimulation');
            if (remotePartnerSim) {
                remotePartnerSim.style.display = 'flex';
            }

            if (localMediaStream) {
                localMediaStream.getTracks().forEach(track => track.stop());
                localMediaStream = null;
            }
        }

        // End Call button pressed by either party
        async function endVideoCall() {
            const callId = activeCallSessionId;
            const duration = callDurationSeconds;
            activeCallSessionId = null;
            endVideoCallCleanly();

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (callId) {
                try {
                    await fetch(`/chat/video-call/${callId}/respond`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'end',
                            duration_seconds: duration
                        })
                    });
                } catch (err) {
                    console.error('Error ending call:', err);
                }
            }
        }

        // Auto join & background polling bootstrapper
        document.addEventListener('DOMContentLoaded', function() {
            startIncomingCallPolling();
            startSidebarSyncPolling();

            // Start real-time message polling if a conversation is open
            const activeConvId = '{{ $selectedConversation ? $selectedConversation->id : '' }}';
            if (activeConvId) {
                startChatMessagePolling(activeConvId);
            }

            const urlParams = new URLSearchParams(window.location.search);
            const autoJoinId = urlParams.get('auto_join_call');
            if (autoJoinId) {
                const cleanUrl = window.location.pathname + '?conversation_id=' + (urlParams.get('conversation_id') || '');
                window.history.replaceState({}, document.title, cleanUrl);
                joinAcceptedVideoCall(autoJoinId);
            }
        });

        // ================= REAL-TIME MESSAGE POLLING (WEB <-> MOBILE SYNC) =================
        let chatMessagePollInterval = null;
        const currentAuthUserId = {{ $user ? $user->id : 0 }};
        let lastMessageCount = document.querySelectorAll('#chatFeed .chat-bubble, #chatFeed .chat-system-call-card').length;
        let lastMessageId = null;

        function formatChatTimestamp(dateStr) {
            if (!dateStr) return '';
            let d;
            if (typeof dateStr === 'string') {
                if (!dateStr.endsWith('Z') && !dateStr.includes('+')) {
                    d = new Date(dateStr.replace(' ', 'T') + 'Z');
                } else {
                    d = new Date(dateStr);
                }
            } else {
                d = new Date(dateStr);
            }
            if (isNaN(d.getTime())) return '';
            const now = new Date();
            const hh = String(d.getHours()).padStart(2, '0');
            const mm = String(d.getMinutes()).padStart(2, '0');
            const timeStr = `${hh}.${mm}`;
            const isToday = d.toDateString() === now.toDateString();
            if (isToday) return timeStr;
            const yesterday = new Date(now);
            yesterday.setDate(now.getDate() - 1);
            if (d.toDateString() === yesterday.toDateString()) {
                return `Kemarin ${timeStr}`;
            }
            return `${d.getDate()}/${d.getMonth() + 1} ${timeStr}`;
        }

        function updatePartnerPresenceUI(partner) {
            if (!partner) return;
            const dot = document.getElementById('partnerPresenceDot');
            const text = document.getElementById('partnerPresenceText');
            const avatarDot = document.getElementById('activePartnerAvatarDot');

            if (dot && text) {
                if (partner.is_online) {
                    dot.style.backgroundColor = '#10b981';
                    dot.style.animation = '';
                    dot.classList.add('status-dot-pulse');
                    text.style.color = '#2fd8a0';
                    text.textContent = 'Online';
                    if (avatarDot) avatarDot.style.display = 'block';
                } else {
                    dot.style.backgroundColor = '#94a3b8';
                    dot.style.animation = 'none';
                    dot.classList.remove('status-dot-pulse');
                    text.style.color = 'var(--text-muted)';
                    text.textContent = partner.last_seen_formatted || 'Offline';
                    if (avatarDot) avatarDot.style.display = 'none';
                }
            }
        }

        function playNotificationTone() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.12);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.35);
            } catch (e) {}
        }

        function getMessagePreviewText(msg) {
            if (!msg) return 'Pesan baru diterima';
            if (msg.snippet) return msg.snippet;
            if (msg.type === 'image') return '📷 Foto';
            if (msg.type === 'audio' || msg.type === 'voice') return '🎤 Pesan Suara';
            if (msg.type === 'document' || msg.type === 'file') return '📄 Dokumen';
            if (msg.type === 'video_call') {
                return (msg.attachment?.call_status === 'missed') ? '📞 Panggilan tak terjawab' : '📹 Panggilan Video';
            }

            let text = msg.display_body || msg.body || '';
            if (typeof text === 'string' && text.trim().startsWith('{')) {
                try {
                    const dec = JSON.parse(text);
                    if (dec.action_triggered === 'AI_BATTLE_CHALLENGE') return '⚔️ Tantangan Battle 1v1';
                    if (dec.action_triggered === 'SESSION_COMPLETION' || dec.action_triggered === 'AI_SUMMARY_NOTE') return '📝 Rangkuman Materi Sesi';
                    if (dec.action_triggered === 'SMART_SCHEDULING') return '📅 Jadwal Sesi Belajar';
                    if (dec.call_status === 'missed') return '📞 Panggilan tak terjawab';
                    if (dec.message) return dec.message;
                    if (dec.chat_message) return dec.chat_message;
                    return '🤖 Rekomendasi dari Swappin AI';
                } catch (e) {
                    return '🤖 Rekomendasi dari Swappin AI';
                }
            }
            return text;
        }

        function showChatToastNotification(senderName, messageText, isBot = false) {
            let toast = document.getElementById('incomingChatToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'incomingChatToast';
                toast.style.cssText = 'position: fixed; top: 24px; right: 24px; z-index: 99999; background: #1a1638; border: 1px solid rgba(124, 92, 255, 0.5); box-shadow: 0 12px 32px rgba(0,0,0,0.55); padding: 12px 18px; border-radius: 12px; display: flex; align-items: center; gap: 12px; max-width: 380px; transition: all 0.3s ease; transform: translateY(-20px); opacity: 0;';
                document.body.appendChild(toast);
            }

            const iconHtml = isBot
                ? `<div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(47, 216, 160, 0.2); display: flex; align-items: center; justify-content: center; color: #2fd8a0; font-size: 16px; flex-shrink: 0;"><i class="fas fa-robot"></i></div>`
                : `<div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(124, 92, 255, 0.25); display: flex; align-items: center; justify-content: center; color: #7c5cff; font-size: 16px; flex-shrink: 0;"><i class="fas fa-comment-dots"></i></div>`;

            toast.innerHTML = `
                ${iconHtml}
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 700; font-size: 0.85rem; color: #ffffff;">${escapeHtml(senderName)}</div>
                    <div style="font-size: 0.78rem; color: #a19ec7; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${escapeHtml(messageText)}</div>
                </div>
            `;
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
            clearTimeout(toast._timer);
            toast._timer = setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-20px)';
            }, 4000);
        }

        let titleFlashingInterval = null;
        function flashDocumentTitle(text) {
            if (document.hidden) {
                const origTitle = document.title;
                let count = 0;
                if (titleFlashingInterval) clearInterval(titleFlashingInterval);
                titleFlashingInterval = setInterval(() => {
                    document.title = (count % 2 === 0) ? `(1) ${text}` : origTitle;
                    count++;
                    if (count > 6) {
                        clearInterval(titleFlashingInterval);
                        document.title = origTitle;
                    }
                }, 1000);
            }
        }

        // Heartbeat periodic trigger every 20s
        setInterval(() => {
            fetch('/chat/heartbeat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            }).catch(() => {});
        }, 20000);

        window.addEventListener('beforeunload', () => {
            navigator.sendBeacon('/chat/offline');
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                fetch('/chat/heartbeat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                }).catch(() => {});
            }
        });

        let isPollingChatMessages = false;
        let lastMessagesSignature = '';
        async function fetchNewMessages(convId = activeConversationId) {
            const targetConvId = convId || document.getElementById('chatConvId')?.value;
            if (!targetConvId || isPollingChatMessages) return;
            isPollingChatMessages = true;
            const ctrl = new AbortController();
            const tId = setTimeout(() => ctrl.abort(), 5000);
            try {
                const res = await fetch(`/chat/messages/${targetConvId}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: ctrl.signal
                });
                const result = await res.json();
                if (result.status === 'success') {
                    if (result.partner) {
                        updatePartnerPresenceUI(result.partner);
                        const activeAv = document.querySelector('.active-user-avatar');
                        if (activeAv && result.partner.avatar && activeAv.getAttribute('src') !== result.partner.avatar) {
                            activeAv.setAttribute('src', result.partner.avatar);
                        }
                    }

                    if (Array.isArray(result.data)) {
                        const messages = result.data;
                        const lastMsg = messages.length > 0 ? messages[messages.length - 1] : null;
                        const msgSignature = messages.map(m => {
                            const p = m.attachment?.ui_component?.payload || {};
                            return `${m.id}:${m.read_at ? 1 : 0}:${p.status || ''}:${p.player1_agreed ? 1 : 0}:${p.player2_agreed ? 1 : 0}`;
                        }).join('|');
                        const hasNewMessage = messages.length !== lastMessageCount || (lastMsg && lastMsg.id !== lastMessageId);
                        const hasChanges = hasNewMessage || (msgSignature !== lastMessagesSignature);
                        if (hasChanges) {
                            if (hasNewMessage && lastMsg && lastMsg.sender_id !== currentAuthUserId && lastMessageCount > 0) {
                                playNotificationTone();
                                const isBot = lastMsg.type === 'swapbot' || (typeof lastMsg.body === 'string' && (lastMsg.body.includes('"action_triggered"') || lastMsg.body.includes('"phase"')));
                                const sender = isBot ? 'Swappin AI' : (result.partner?.name || 'Partner');
                                const preview = getMessagePreviewText(lastMsg);
                                showChatToastNotification(sender, preview, isBot);
                                flashDocumentTitle(sender);
                            }
                            renderAllMessages(messages);
                            lastMessageCount = messages.length;
                            lastMessageId = lastMsg ? lastMsg.id : null;
                            lastMessagesSignature = msgSignature;
                        }
                    }
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    console.warn('Chat poll error:', e);
                }
            } finally {
                clearTimeout(tId);
                isPollingChatMessages = false;
            }
        }

        let sidebarSyncInterval = null;
        let isSyncingSidebar = false;
        const lastSidebarMsgIdByConv = {};

        async function syncChatSidebar() {
            if (isSyncingSidebar) return;
            isSyncingSidebar = true;
            const ctrl = new AbortController();
            const tId = setTimeout(() => ctrl.abort(), 5000);
            try {
                const res = await fetch('/chat/sidebar-sync', {
                    headers: { 'Accept': 'application/json' },
                    signal: ctrl.signal
                });
                const data = await res.json();
                if (data.status !== 'success') return;

                // 1. Update Chat Nav Unread Badge
                const navBadge = document.getElementById('navChatUnreadBadge');
                if (navBadge) {
                    const total = parseInt(data.total_unread || 0, 10);
                    if (total > 0) {
                        navBadge.textContent = total > 99 ? '99+' : String(total);
                        navBadge.style.display = 'inline-block';
                    } else {
                        navBadge.style.display = 'none';
                    }
                }

                // 2. Update Active Connections green online dots strictly by real-time online status
                if (Array.isArray(data.active_connections)) {
                    data.active_connections.forEach(conn => {
                        const item = document.querySelector(`.connection-avatar-item[data-conn-user-id="${conn.id}"]`);
                        if (item) {
                            const dot = item.querySelector('.conn-online-dot');
                            if (dot) {
                                dot.style.display = conn.is_online ? 'block' : 'none';
                            }
                            const av = item.querySelector('.conn-avatar');
                            if (av && conn.avatar && av.getAttribute('src') !== conn.avatar) {
                                av.setAttribute('src', conn.avatar);
                            }
                        }
                    });
                }

                // 3. Update All Discussions (online dots, snippets, timestamps, unread badges & incoming alert)
                if (Array.isArray(data.conversations)) {
                    const container = document.getElementById('conversationsContainer');
                    data.conversations.forEach(conv => {
                        const prevMsgId = lastSidebarMsgIdByConv[conv.id];
                        const isNewIncoming = (
                            prevMsgId !== undefined &&
                            conv.last_message_id &&
                            conv.last_message_id !== prevMsgId &&
                            conv.last_sender_id !== currentAuthUserId &&
                            Number(conv.id) !== Number(activeConversationId) &&
                            conv.unread_count > 0
                        );
                        lastSidebarMsgIdByConv[conv.id] = conv.last_message_id;

                        if (isNewIncoming) {
                            playNotificationTone();
                            showChatToastNotification(conv.partner?.name || 'Partner', conv.snippet || 'Pesan baru masuk', false);
                            flashDocumentTitle('Chat Baru Masuk');
                        }

                        if (!container) return;
                        const row = container.querySelector(`.conv-item[data-conv-id="${conv.id}"]`);
                        if (!row) return;

                        const dot = row.querySelector('.conn-online-dot');
                        if (dot) {
                            dot.style.display = conv.partner?.is_online ? 'block' : 'none';
                        }
                        const rowAvatar = row.querySelector('.conv-avatar');
                        if (rowAvatar && conv.partner?.avatar && rowAvatar.getAttribute('src') !== conv.partner.avatar) {
                            rowAvatar.setAttribute('src', conv.partner.avatar);
                        }

                        const snippetEl = row.querySelector('.conv-snippet');
                        if (snippetEl) snippetEl.textContent = conv.snippet || '';

                        const timeEl = row.querySelector('.conv-time');
                        if (timeEl) timeEl.textContent = conv.time_formatted || '';

                        const unreadPill = row.querySelector('.conv-unread-pill');
                        const newTag = row.querySelector('.conv-new-tag');
                        if (conv.unread_count > 0) {
                            row.classList.add('has-unread');
                            if (unreadPill) {
                                unreadPill.textContent = conv.unread_count > 99 ? '99+' : String(conv.unread_count);
                                unreadPill.style.display = 'inline-block';
                            }
                            if (newTag) newTag.style.display = 'inline-block';
                        } else {
                            row.classList.remove('has-unread');
                            if (unreadPill) unreadPill.style.display = 'none';
                            if (newTag) newTag.style.display = 'none';
                        }
                    });
                }
            } catch (e) {
                // silent
            } finally {
                clearTimeout(tId);
                isSyncingSidebar = false;
            }
        }

        function startSidebarSyncPolling() {
            if (sidebarSyncInterval) clearInterval(sidebarSyncInterval);
            syncChatSidebar();
            sidebarSyncInterval = setInterval(syncChatSidebar, 2500);
        }

        function startChatMessagePolling(convId) {
            if (!convId) return;
            if (chatMessagePollInterval) clearInterval(chatMessagePollInterval);

            chatMessagePollInterval = setInterval(() => {
                fetchNewMessages(convId);
            }, 1500);
        }

        function renderAllMessages(messages) {
            const chatFeed = document.getElementById('chatFeed');
            if (!chatFeed) return;

            let html = '';
            messages.forEach(msg => {
                html += buildMessageHtml(msg);
            });

            chatFeed.innerHTML = html;
            chatFeed.scrollTop = chatFeed.scrollHeight;
            syncVoicePlayerButtons();
        }

        function buildMessageHtml(msg) {
            const isMe = (currentAuthUserId && msg.sender_id === currentAuthUserId);
            const bubbleClass = isMe ? 'sent' : 'received';
            const isRead = !!msg.read_at;
            const checkmarkHtml = isMe
                ? `<i class="fas fa-check-double" style="font-size: 0.72rem; margin-left: 4px; color: ${isRead ? '#38bdf8' : '#94a3b8'};" title="${isRead ? 'Dibaca' : 'Terkirim'}"></i>`
                : '';
            let att = msg.attachment;
            if (!att && typeof msg.body === 'string' && msg.body.trim().startsWith('{')) {
                try { att = JSON.parse(msg.body); } catch(e) { att = null; }
            }
            
            const timeStr = formatChatTimestamp(msg.created_at);

            const isSwapBot = msg.type === 'swapbot' || msg.is_swapbot ||
                (typeof msg.body === 'string' && (msg.body.includes('"action_triggered"') || msg.body.includes('"phase":'))) ||
                !!(att && (att.action_triggered || att.phase || att.ui_component));

            if (isSwapBot) {
                return buildSwapBotMessageHtml(msg, att, timeStr);
            }

            if (msg.type === 'video_call') {
                const cStatus = att?.call_status || 'completed';
                const durText = att?.duration_formatted || '00:00';
                return `
                    <div class="chat-system-call-card">
                        <div class="call-card-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <div class="call-card-text">
                            <strong>Panggilan Video Selesai</strong>
                            <span>Durasi: ${escapeHtml(durText)} &bull; ${escapeHtml(timeStr)}</span>
                        </div>
                    </div>`;
            }

            if (msg.type === 'image' && att && att.url) {
                return `
                    <div class="chat-bubble ${bubbleClass}">
                        <a href="${escapeHtml(att.url)}" target="_blank" title="Klik untuk memperbesar">
                            <img src="${escapeHtml(att.url)}" alt="${escapeHtml(att.name || 'Foto')}" class="chat-image-attachment">
                        </a>
                        ${att.caption ? `<div class="media-caption">${escapeHtml(att.caption)}</div>` : ''}
                        <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;"><span>${escapeHtml(timeStr)}</span>${checkmarkHtml}</div>
                    </div>`;
            }

            if (msg.type === 'audio' || msg.type === 'voice') {
                const durSec = Math.max(1, parseInt(att?.duration || '0', 10) || 0);
                const durFormatted = String(Math.floor(durSec/60)).padStart(2, '0') + ':' + String(durSec%60).padStart(2, '0');
                const audioUrl = att?.url || '';
                return `
                    <div class="chat-bubble ${bubbleClass}">
                        <div class="voice-note-player" data-audio-url="${escapeHtml(audioUrl)}" data-duration-sec="${durSec}">
                            <button type="button" class="vn-play-btn" onclick="togglePlayVoiceNote(this)">
                                <i class="fas fa-play"></i>
                            </button>
                            <div class="vn-waveform-wrap">
                                <div class="vn-bars">
                                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                </div>
                                <div class="vn-progress-track">
                                    <div class="vn-progress-fill"></div>
                                </div>
                            </div>
                            <span class="vn-duration">${escapeHtml(durFormatted)}</span>
                        </div>
                        <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;"><span>${escapeHtml(timeStr)}</span>${checkmarkHtml}</div>
                    </div>`;
            }

            if ((msg.type === 'document' || msg.type === 'file') && att && att.url) {
                const ext = (att.extension || 'file').toLowerCase();
                let iconClass = 'fa-file-alt';
                let iconColor = '#a78bfa';
                if (ext === 'pdf') { iconClass = 'fa-file-pdf'; iconColor = '#ff5c7a'; }
                else if (['doc', 'docx'].includes(ext)) { iconClass = 'fa-file-word'; iconColor = '#60a5fa'; }
                else if (['xls', 'xlsx'].includes(ext)) { iconClass = 'fa-file-excel'; iconColor = '#2fd8a0'; }

                return `
                    <div class="chat-bubble ${bubbleClass}">
                        <div class="chat-doc-card">
                            <div class="chat-doc-icon">
                                <i class="fas ${iconClass}" style="color: ${iconColor};"></i>
                            </div>
                            <div class="chat-doc-info">
                                <div class="chat-doc-name" title="${escapeHtml(att.name || 'Dokumen')}">${escapeHtml(att.name || 'Dokumen')}</div>
                                <div class="chat-doc-meta">${escapeHtml(ext.toUpperCase())}</div>
                            </div>
                            <a href="${escapeHtml(att.url)}" target="_blank" rel="noopener" download="${escapeHtml(att.name || 'file')}" class="btn-download-doc" title="Unduh / Buka File">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                        <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;"><span>${escapeHtml(timeStr)}</span>${checkmarkHtml}</div>
                    </div>`;
            }

            // Standard Text Message
            return `
                <div class="chat-bubble ${bubbleClass}">
                    <div>${escapeHtml(msg.body || '')}</div>
                    <div class="bubble-time" style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;"><span>${escapeHtml(timeStr)}</span>${checkmarkHtml}</div>
                </div>`;
        }

        // ================= SWAPBOT AI MESSAGE & ACTION HELPERS =================
        function buildSwapBotMessageHtml(msg, att, timeStr) {
            let parsed = att;
            if (!parsed || typeof parsed !== 'object') {
                if (typeof msg.body === 'string' && msg.body.trim().startsWith('{')) {
                    try { parsed = JSON.parse(msg.body); } catch(e) { parsed = null; }
                }
            }

            let bodyText = parsed?.message_to_users || parsed?.message || parsed?.chat_message || parsed?.text || '';
            if (!bodyText) {
                let cur = msg.body;
                for (let i = 0; i < 3; i++) {
                    if (typeof cur === 'string' && cur.trim().startsWith('{')) {
                        try {
                            const dec = JSON.parse(cur);
                            if (dec && typeof dec === 'object') {
                                bodyText = dec.message_to_users || dec.message || dec.chat_message || dec.text || '';
                                if (bodyText) break;
                                cur = dec;
                            } else if (typeof dec === 'string') {
                                cur = dec;
                            } else {
                                break;
                            }
                        } catch(e) {
                            break;
                        }
                    } else {
                        break;
                    }
                }
            }
            if (!bodyText && typeof msg.body === 'string' && (msg.body.includes('"message_to_users"') || msg.body.includes('"message"') || msg.body.includes('"chat_message"'))) {
                const match = msg.body.match(/"(?:message_to_users|message|chat_message)"\s*:\s*"([^"\\]*(?:\\.[^"\\]*)*)"/);
                if (match && match[1]) {
                    try { bodyText = JSON.parse(`"${match[1]}"`); } catch(e) { bodyText = match[1]; }
                }
            }
            if (!bodyText && typeof msg.body === 'string' && msg.body.trim().startsWith('{')) {
                bodyText = 'Halo teman-teman! Obrolan swap skill ini seru banget! Biar seimbang, yuk kita lanjutkan!';
            }
            if (!bodyText) {
                bodyText = (typeof msg.body === 'string' && !msg.body.trim().startsWith('{')) ? msg.body : (msg.message || msg.text || 'Halo! Mari lanjutkan pertukaran skill kita.');
            }

            const uiComp = parsed?.ui_component || att?.ui_component || {};
            const uiType = uiComp.type || 'NONE';
            const payload = uiComp.payload || {};

            let cardHtml = '';
            if (uiType === 'CALENDAR_SYNC_CARD') {
                const dateStr = payload.scheduled_datetime_iso ? new Date(payload.scheduled_datetime_iso).toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'short' }) + ' WIB' : 'Waktu Belajar Disepakati';
                cardHtml = `
                    <div class="swapbot-card">
                        <div class="swapbot-card-title"><i class="fas fa-calendar-alt text-mint mr-2"></i> Smart Schedule &amp; Timezone Sync</div>
                        <div class="swapbot-date-badge"><i class="fas fa-clock mr-1"></i> ${escapeHtml(dateStr)}</div>
                        <p class="swapbot-card-sub">Pengingat otomatis ${payload.reminder_minutes_before || 15} menit sebelum sesi barter dimulai.</p>
                        <button type="button" class="btn-swapbot-card" onclick="syncSwapBotSchedule('${escapeHtml(payload.scheduled_datetime_iso || '')}', ${payload.reminder_minutes_before || 15}, this)">
                            <i class="fas fa-calendar-check mr-1"></i> Sinkronkan ke Kalender
                        </button>
                    </div>`;
            } else if (uiType === 'RESOURCE_SNIPPET_CARD') {
                cardHtml = `
                    <div class="swapbot-card">
                        <div class="swapbot-card-title"><i class="fas fa-lightbulb text-purple mr-2"></i> ${escapeHtml(payload.resource_title || 'Tips & Referensi Materi')}</div>
                        ${payload.resource_content ? `<pre class="swapbot-snippet-box">${escapeHtml(payload.resource_content)}</pre>` : ''}
                        <div class="swapbot-tag"><i class="fas fa-magic mr-1"></i> Rangkuman Instan SwapBot</div>
                    </div>`;
            } else if (uiType === 'SUMMARY_AND_COMPLETE_CARD') {
                const takeaways = (payload.final_key_takeaways || [])
                    .filter(p => typeof p === 'string' && !p.includes('{"') && !p.includes('action_triggered'))
                    .map(p => `<li><i class="fas fa-check-circle text-mint mr-2"></i> <span>${escapeHtml(p.replace(/^[•\s]+/, ''))}</span></li>`)
                    .join('');
                cardHtml = `
                    <div class="swapbot-card">
                        <div class="swapbot-card-title"><i class="fas fa-award text-pink mr-2"></i> Rangkuman Materi &amp; Selesaikan Sesi</div>
                        <div class="swapbot-section-title">POIN ILMU YANG SUDAH DIBAHAS:</div>
                        <ul class="swapbot-takeaways-list">${takeaways}</ul>
                        <button type="button" class="btn-swapbot-card btn-swapbot-primary" onclick="openSwapBotRatingModal()">
                            <i class="fas fa-star mr-1"></i> Selesaikan Sesi &amp; Beri Rating
                        </button>
                    </div>`;
            } else if (uiType === 'GAMIFICATION_AND_BATTLE_CARD') {
                const badges = (payload.awarded_badges || []).map(b => `<span class="swapbot-badge-pill"><i class="fas fa-medal mr-1"></i> ${escapeHtml(b.user)}: <strong>${escapeHtml(b.badge_name)}</strong></span>`).join('');
                cardHtml = `
                    <div class="swapbot-card">
                        <div class="swapbot-card-title"><i class="fas fa-trophy text-yellow mr-2"></i> Sesi Swap Berhasil Diselesaikan! 🎉</div>
                        <div class="swapbot-reward-banner">
                            <div class="swapbot-xp-ring">+${payload.xp_awarded || 150} XP</div>
                            <div>
                                <div style="font-weight: 800; font-size: 0.92rem; color: #fff;">Bonus Barter Keahlian</div>
                                <div style="font-size: 0.78rem; color: #cbd5e1;">XP telah ditambahkan ke profil kedua pengguna!</div>
                            </div>
                        </div>
                        ${badges ? `<div class="swapbot-section-title" style="margin-top: 8px;">BADGE APRESIASI:</div><div class="swapbot-badges-flex">${badges}</div>` : ''}
                        <a href="/battle?skill=${encodeURIComponent(payload.cta_battle_topic || 'General')}" class="btn-swapbot-card btn-swapbot-pink" style="display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-top: 10px;">
                            <i class="fas fa-bolt mr-1"></i> Uji di Skill Battle 1v1 (${escapeHtml(payload.cta_battle_topic || 'Keahlian')})
                        </a>
                    </div>`;
            } else if (uiType === 'BATTLE_CHALLENGE_INVITATION_CARD') {
                const bStatus = payload.status || 'pending';
                const bId = payload.battle_id || 0;
                const isChallenger = (payload.challenger_id == activeUserId);
                const p1Agreed = Boolean(payload.player1_agreed ?? (bStatus === 'active' || bStatus === 'finished'));
                const p2Agreed = Boolean(payload.player2_agreed ?? (bStatus === 'active' || bStatus === 'finished'));
                const iAgreed = isChallenger ? p1Agreed : p2Agreed;
                const timeLimitRound = payload.time_limit_per_round || 60;
                let badgeClass = bStatus;
                let badgeLabel = bStatus === 'pending' ? '<i class="fas fa-clock mr-1"></i> Menunggu Persetujuan'
                    : (bStatus === 'active' ? '<i class="fas fa-fire mr-1"></i> Battle Aktif'
                    : (bStatus === 'cancelled' ? '<i class="fas fa-times-circle mr-1"></i> Dibatalkan' : '<i class="fas fa-trophy mr-1"></i> Selesai'));

                let actionHtml = '';
                if (bStatus === 'pending') {
                    if (!iAgreed) {
                        actionHtml = `
                            <div style="display: flex; gap: 8px; width: 100%;">
                                <button type="button" class="btn-swapbot-card btn-swapbot-primary" style="flex: 1; background: linear-gradient(135deg, #10b981, #059669);" onclick="respondToBattleChallenge(${activeConversationId}, ${bId}, 'accept')">
                                    <i class="fas fa-check mr-1"></i> Setuju Battle
                                </button>
                                <button type="button" class="btn-swapbot-card btn-swapbot-danger" style="flex: 1; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171;" onclick="respondToBattleChallenge(${activeConversationId}, ${bId}, 'reject')">
                                    <i class="fas fa-times mr-1"></i> Tolak
                                </button>
                            </div>`;
                    } else {
                        actionHtml = `
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 10px;">
                                <span style="font-size: 0.78rem; color: #2fd8a0; font-weight: 600;">✓ Kamu sudah setuju! Menunggu persetujuan partner...</span>
                                <button type="button" class="btn-swapbot-card btn-swapbot-danger" style="padding: 6px 14px; font-size: 0.76rem; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171;" onclick="respondToBattleChallenge(${activeConversationId}, ${bId}, 'reject')">
                                    <i class="fas fa-ban mr-1"></i> Batal
                                </button>
                            </div>`;
                    }
                } else if (bStatus === 'active') {
                    const roundsJsonStr = JSON.stringify(payload.rounds || []).replace(/"/g, '&quot;');
                    actionHtml = `
                        <button type="button" class="btn-swapbot-card btn-swapbot-primary" style="width: 100%; background: linear-gradient(135deg, #7c5cff, #ec4899); font-weight: 800;" onclick="launchWebBattleArena(${bId}, ${roundsJsonStr})">
                            <i class="fas fa-gamepad mr-1"></i> KEDUANYA SETUJU • MULAI BATTLE 1V1 ⚔️
                        </button>`;
                } else if (bStatus === 'finished') {
                    actionHtml = `
                        <div style="font-size: 0.82rem; color: #2fd8a0; text-align: center; width: 100%; padding: 8px; background: rgba(47, 216, 160, 0.12); border: 1px solid rgba(47, 216, 160, 0.35); border-radius: 8px; font-weight: 700;">
                            🏆 Pemenang: ${escapeHtml(payload.winner_name || 'Selesai')} (${payload.player1_score || 0} XP vs ${payload.player2_score || 0} XP)
                        </div>`;
                } else if (bStatus === 'cancelled') {
                    actionHtml = `
                        <div style="font-size: 0.8rem; color: #f87171; text-align: center; width: 100%; padding: 6px; background: rgba(239, 68, 68, 0.1); border-radius: 8px;">
                            <i class="fas fa-times-circle mr-1"></i> Tantangan dibatalkan (salah satu pengguna menolak duel).
                        </div>`;
                }

                cardHtml = `
                    <div class="swapbot-card swapbot-battle-card" id="battleCard_${bId}">
                        <div class="swapbot-card-title" style="display: flex; align-items: center; justify-content: space-between;">
                            <span><i class="fas fa-bolt text-yellow mr-2"></i> Arena Duel 1v1 Tantangan AI</span>
                            <span class="battle-status-badge ${badgeClass}" id="battleStatusBadge_${bId}">${badgeLabel}</span>
                        </div>
                        <div class="battle-vs-banner">
                            <div class="battle-fighter">
                                <img src="${escapeHtml(payload.challenger_avatar || DEFAULT_AVATAR_URI)}" class="fighter-avatar" onerror="this.onerror=null;this.src=DEFAULT_AVATAR_URI">
                                <div class="fighter-name">${escapeHtml(payload.challenger_name || 'Pemain 1')}</div>
                                <div class="fighter-skill">${escapeHtml(payload.challenger_skill || 'Skill A')}</div>
                                <div style="margin-top: 4px; font-size: 0.68rem; font-weight: 700; color: ${p1Agreed ? '#2fd8a0' : '#fbbf24'};">
                                    ${p1Agreed ? '✓ Setuju' : '⏳ Belum Setuju'}
                                </div>
                            </div>
                            <div class="battle-vs-badge">VS</div>
                            <div class="battle-fighter">
                                <img src="${escapeHtml(payload.opponent_avatar || DEFAULT_AVATAR_URI)}" class="fighter-avatar" onerror="this.onerror=null;this.src=DEFAULT_AVATAR_URI">
                                <div class="fighter-name">${escapeHtml(payload.opponent_name || 'Pemain 2')}</div>
                                <div class="fighter-skill">${escapeHtml(payload.opponent_skill || 'Skill B')}</div>
                                <div style="margin-top: 4px; font-size: 0.68rem; font-weight: 700; color: ${p2Agreed ? '#2fd8a0' : '#fbbf24'};">
                                    ${p2Agreed ? '✓ Setuju' : '⏳ Belum Setuju'}
                                </div>
                            </div>
                        </div>
                        <div class="battle-meta-info">
                            <div class="battle-meta-item">
                                <i class="fas fa-layer-group text-purple mr-1"></i>
                                <span><strong>Soal AI Campuran:</strong> ${escapeHtml((payload.mixed_categories || []).join(' + '))}</span>
                            </div>
                            <div class="battle-meta-item" style="margin-top: 4px;">
                                <i class="fas fa-stopwatch text-mint mr-1"></i>
                                <span><strong>Aturan:</strong> ${timeLimitRound} Detik / Soal • Penilaian: XP Terbanyak &amp; Waktu Tercepat</span>
                            </div>
                        </div>
                        <div class="battle-actions-row" id="battleActionsRow_${bId}" style="margin-top: 12px;">
                            ${actionHtml}
                        </div>
                    </div>`;
            }

            return `
                <div class="chat-swapbot-wrap">
                    <div class="swapbot-header-pill">
                        <div class="swapbot-avatar-circle"><i class="fas fa-sparkles"></i></div>
                        <span class="swapbot-name">SwapBot</span>
                        <span class="swapbot-badge">AI FACILITATOR</span>
                        <span class="swapbot-time">${escapeHtml(timeStr)}</span>
                    </div>
                    <div class="swapbot-bubble">
                        <div class="swapbot-text">${escapeHtml(bodyText)}</div>
                        ${cardHtml}
                    </div>
                </div>`;
        }

        async function syncSwapBotSchedule(datetimeIso, reminderMin, btn) {
            if (!activeConversationId) return;
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
            }
            try {
                const res = await fetch(`/chat/${activeConversationId}/swapbot/sync-schedule`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        scheduled_datetime_iso: datetimeIso,
                        reminder_minutes: reminderMin
                    })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    if (btn) {
                        btn.style.background = 'rgba(47, 216, 160, 0.2)';
                        btn.style.color = '#2fd8a0';
                        btn.style.border = '1px solid #2fd8a0';
                        btn.innerHTML = '<i class="fas fa-check mr-1"></i> Jadwal Tersinkronkan';
                    }
                    alert('Jadwal berhasil disinkronkan ke kalender dengan pengingat ' + reminderMin + ' menit!');
                }
            } catch (e) {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-calendar-check mr-1"></i> Coba Sinkronkan Lagi';
                }
            }
        }

        let selectedSwapRatingValue = 5;
        function selectSwapRating(val) {
            selectedSwapRatingValue = val;
            const btns = document.querySelectorAll('#ratingStarPicker .btn-star-pick');
            btns.forEach(b => {
                const r = parseInt(b.dataset.rating);
                if (r <= val) {
                    b.classList.add('active');
                } else {
                    b.classList.remove('active');
                }
            });
        }

        function openSwapBotRatingModal() {
            document.getElementById('swapBotRatingModal').style.display = 'flex';
        }
        function closeSwapBotRatingModal() {
            document.getElementById('swapBotRatingModal').style.display = 'none';
        }

        async function submitSwapBotRating() {
            if (!activeConversationId) return;
            const btn = document.getElementById('btnSubmitSwapRating');
            const feedback = document.getElementById('swapRatingFeedback').value.trim();
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';
            try {
                const res = await fetch(`/chat/${activeConversationId}/swapbot/complete-and-rate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        rating: selectedSwapRatingValue,
                        feedback: feedback
                    })
                });
                const data = await res.json();
                closeSwapBotRatingModal();
                if (data.status === 'success') {
                    alert('Selamat! ' + data.message);
                    fetchNewMessages();
                }
            } catch (e) {
                alert('Terjadi kendala saat menyimpan rating.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Kirim & Selesaikan';
            }
        }

        // ================= 1V1 BATTLE CHALLENGE & ARENA HANDLERS =================
        let currentBattleId = null;
        let currentBattleRounds = [];
        let currentRoundIndex = 0;
        let currentRoundTimeLeft = 60.0;
        let arenaTimerInterval = null;
        let arenaOutcomePollInterval = null;
        let arenaSelectedOption = null;
        let arenaMyTotalScore = 0;
        let arenaStartTime = 0;
        let arenaTotalDurationMs = 0;
        let arenaCorrectCount = 0;

        async function respondToBattleChallenge(convId, battleId, action) {
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (typeof csrfToken !== 'undefined' ? csrfToken : '');
                const res = await fetch(`/chat/${convId}/swapbot/battle/${battleId}/respond`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ action: action })
                });
                const data = await res.json().catch(() => ({}));
                if (data.status === 'success') {
                    if (action === 'accept') {
                        if (data.both_agreed && data.battle_status === 'active') {
                            const rounds = data.rounds || [];
                            launchWebBattleArena(battleId, rounds);
                        } else {
                            // Only one player agreed so far - refresh card & show waiting state
                            if (typeof showChatToastNotification === 'function') {
                                showChatToastNotification('Arena Duel 1v1', data.message || 'Menunggu persetujuan partner agar battle dimulai.', true);
                            }
                        }
                    } else {
                        const badge = document.getElementById(`battleStatusBadge_${battleId}`);
                        if (badge) {
                            badge.className = 'battle-status-badge cancelled';
                            badge.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Dibatalkan';
                        }
                        const actionsRow = document.getElementById(`battleActionsRow_${battleId}`);
                        if (actionsRow) {
                            actionsRow.innerHTML = '<div style="font-size: 0.8rem; color: #f87171; text-align: center; width: 100%; padding: 6px; background: rgba(239, 68, 68, 0.1); border-radius: 8px;"><i class="fas fa-times-circle mr-1"></i> Tantangan dibatalkan (salah satu pengguna menolak duel).</div>';
                        }
                    }
                    if (typeof fetchNewMessages === 'function') fetchNewMessages();
                } else {
                    alert(data.message || 'Gagal memproses tantangan.');
                }
            } catch (e) {
                console.error('Error responding to battle challenge:', e);
                alert('Terjadi kesalahan saat memproses tantangan: ' + (e.message || e));
            }
        }

        function launchWebBattleArena(battleId, rounds) {
            if (arenaOutcomePollInterval) clearInterval(arenaOutcomePollInterval);
            currentBattleId = battleId;
            currentBattleRounds = rounds || [];
            currentRoundIndex = 0;
            arenaMyTotalScore = 0;
            arenaCorrectCount = 0;
            arenaStartTime = Date.now();

            const modal = document.getElementById('webBattleArenaModal');
            if (!modal) return;
            modal.style.display = 'flex';

            document.getElementById('arenaQuestionScreen').style.display = 'flex';
            document.getElementById('arenaOutcomeScreen').style.display = 'none';
            document.getElementById('arenaMyScore').innerText = '0 XP';

            loadArenaRound(0);
        }

        function closeWebBattleArena() {
            if (arenaTimerInterval) clearInterval(arenaTimerInterval);
            if (arenaOutcomePollInterval) clearInterval(arenaOutcomePollInterval);
            const modal = document.getElementById('webBattleArenaModal');
            if (modal) modal.style.display = 'none';
            fetchNewMessages();
        }

        function loadArenaRound(idx) {
            if (!currentBattleRounds || idx >= currentBattleRounds.length) {
                finishWebBattle();
                return;
            }

            currentRoundIndex = idx;
            arenaSelectedOption = null;
            const round = currentBattleRounds[idx];
            const limitSec = Number(round.time_limit_seconds || 60);
            currentRoundTimeLeft = limitSec;

            document.getElementById('arenaRoundTitle').innerText = `Ronde ${idx + 1} dari ${currentBattleRounds.length}`;
            document.getElementById('arenaCategoryPill').innerText = round.category || 'Kuis 1v1';
            document.getElementById('arenaQuestionText').innerText = round.question || '';
            document.getElementById('arenaFeedbackBanner').style.display = 'none';

            // Options list
            const optionsList = document.getElementById('arenaOptionsList');
            const opts = round.options || [];
            optionsList.innerHTML = opts.map((opt, oIdx) => `
                <button type="button" class="arena-opt-btn" id="arenaOptBtn_${oIdx}" onclick="selectArenaOption(${oIdx})">
                    <span>${escapeHtml(opt)}</span>
                    <i class="far fa-circle" id="arenaOptIcon_${oIdx}"></i>
                </button>
            `).join('');

            // Start 60-second timer (100ms interval)
            const timerFill = document.getElementById('arenaTimerBar');
            const timerText = document.getElementById('arenaTimerText');
            timerFill.style.width = '100%';
            timerFill.style.backgroundColor = '#2fd8a0';
            timerText.innerHTML = `<i class="fas fa-stopwatch"></i> ${limitSec.toFixed(1)} detik tersisa`;

            if (arenaTimerInterval) clearInterval(arenaTimerInterval);
            arenaTimerInterval = setInterval(() => {
                currentRoundTimeLeft -= 0.1;
                if (currentRoundTimeLeft <= 0.05) {
                    clearInterval(arenaTimerInterval);
                    handleArenaTimeout();
                } else {
                    const ratio = Math.max(0, currentRoundTimeLeft / limitSec);
                    timerFill.style.width = `${ratio * 100}%`;
                    if (ratio < 0.25) {
                        timerFill.style.backgroundColor = '#ef4444';
                    } else if (ratio < 0.55) {
                        timerFill.style.backgroundColor = '#f59e0b';
                    }
                    timerText.innerHTML = `<i class="fas fa-stopwatch"></i> ${currentRoundTimeLeft.toFixed(1)} detik tersisa`;
                }
            }, 100);
        }

        function selectArenaOption(chosenIdx) {
            if (arenaSelectedOption !== null) return;
            if (arenaTimerInterval) clearInterval(arenaTimerInterval);

            arenaSelectedOption = chosenIdx;
            const round = currentBattleRounds[currentRoundIndex];
            const limitSec = Number(round.time_limit_seconds || 60);
            const isCorrect = (chosenIdx === round.correct_option);

            // Scoring formula: highest XP + fastest speed
            let earnedXp = 0;
            if (isCorrect) {
                const speedBonusRatio = Math.max(0, currentRoundTimeLeft / limitSec);
                earnedXp = 100 + Math.round(100 * speedBonusRatio); // Range 100..200 XP
                arenaMyTotalScore += earnedXp;
                arenaCorrectCount++;
            }

            document.getElementById('arenaMyScore').innerText = `${arenaMyTotalScore} XP`;

            // Highlight chosen & correct options
            const chosenBtn = document.getElementById(`arenaOptBtn_${chosenIdx}`);
            const chosenIcon = document.getElementById(`arenaOptIcon_${chosenIdx}`);
            if (isCorrect) {
                if (chosenBtn) chosenBtn.className = 'arena-opt-btn correct';
                if (chosenIcon) chosenIcon.className = 'fas fa-check-circle text-mint';
            } else {
                if (chosenBtn) chosenBtn.className = 'arena-opt-btn wrong';
                if (chosenIcon) chosenIcon.className = 'fas fa-times-circle text-danger';
                const correctBtn = document.getElementById(`arenaOptBtn_${round.correct_option}`);
                const correctIcon = document.getElementById(`arenaOptIcon_${round.correct_option}`);
                if (correctBtn) correctBtn.className = 'arena-opt-btn correct';
                if (correctIcon) correctIcon.className = 'fas fa-check-circle text-mint';
            }

            // Disable all option buttons
            const allBtns = document.querySelectorAll('.arena-opt-btn');
            allBtns.forEach(b => b.disabled = true);

            // Show explanation feedback
            const banner = document.getElementById('arenaFeedbackBanner');
            const title = document.getElementById('arenaFeedbackTitle');
            const text = document.getElementById('arenaFeedbackText');
            banner.style.display = 'block';
            if (isCorrect) {
                banner.style.borderColor = 'rgba(16, 185, 129, 0.4)';
                title.style.color = '#34d399';
                title.innerHTML = `✓ BENAR! (+${earnedXp} XP • Kecepatan: ${(limitSec - currentRoundTimeLeft).toFixed(1)}s)`;
            } else {
                banner.style.borderColor = 'rgba(239, 68, 68, 0.4)';
                title.style.color = '#f87171';
                title.innerHTML = `✕ KURANG TEPAT (+0 XP)`;
            }
            text.innerText = round.explanation || '';

            setTimeout(() => {
                loadArenaRound(currentRoundIndex + 1);
            }, 1800);
        }

        function handleArenaTimeout() {
            if (arenaSelectedOption !== null) return;
            arenaSelectedOption = -1;

            const round = currentBattleRounds[currentRoundIndex];
            const correctBtn = document.getElementById(`arenaOptBtn_${round.correct_option}`);
            const correctIcon = document.getElementById(`arenaOptIcon_${round.correct_option}`);
            if (correctBtn) correctBtn.className = 'arena-opt-btn correct';
            if (correctIcon) correctIcon.className = 'fas fa-check-circle text-mint';

            const allBtns = document.querySelectorAll('.arena-opt-btn');
            allBtns.forEach(b => b.disabled = true);

            const banner = document.getElementById('arenaFeedbackBanner');
            const title = document.getElementById('arenaFeedbackTitle');
            const text = document.getElementById('arenaFeedbackText');
            banner.style.display = 'block';
            banner.style.borderColor = 'rgba(239, 68, 68, 0.4)';
            title.style.color = '#f87171';
            title.innerHTML = `⏱️ WAKTU 60 DETIK HABIS! (+0 XP)`;
            text.innerText = round.explanation || '';

            setTimeout(() => {
                loadArenaRound(currentRoundIndex + 1);
            }, 1800);
        }

        function applyWebBattleOutcomeUI(data) {
            if (data.waiting_opponent) {
                document.getElementById('arenaOutcomeTitle').innerText = 'MENUNGGU PARTNER... ⏳';
                document.getElementById('arenaOutcomeSubtitle').innerText = `Skor kamu (${arenaMyTotalScore} XP) tersimpan! Menunggu partner menyelesaikan soal...`;
                document.getElementById('arenaFinalBonusXp').innerText = 'Menunggu';
                return false;
            }
            if (data.is_winner) {
                document.getElementById('arenaOutcomeTitle').innerText = 'KAMU MENANG! 🎉';
                document.getElementById('arenaOutcomeSubtitle').innerText = `Skor kamu: ${data.my_score} XP vs Lawan: ${data.opponent_score} XP (Waktu & XP Unggul!).`;
                document.getElementById('arenaFinalBonusXp').innerText = `+${data.xp_earned || 150} XP`;
            } else {
                document.getElementById('arenaOutcomeTitle').innerText = 'PERTANDINGAN SELESAI! ⚡';
                document.getElementById('arenaOutcomeSubtitle').innerText = `Skor kamu: ${data.my_score} XP vs Lawan: ${data.opponent_score} XP. Pemenang: ${data.winner_name || 'Partner'}.`;
                document.getElementById('arenaFinalBonusXp').innerText = `+${data.xp_earned || 50} XP`;
            }
            return true;
        }

        async function finishWebBattle() {
            arenaTotalDurationMs = Date.now() - arenaStartTime;

            document.getElementById('arenaQuestionScreen').style.display = 'none';
            document.getElementById('arenaOutcomeScreen').style.display = 'flex';
            document.getElementById('arenaFinalMyScore').innerText = `${arenaMyTotalScore} XP`;
            document.getElementById('arenaOutcomeTitle').innerText = 'MENGHITUNG HASIL... ⏳';
            document.getElementById('arenaOutcomeSubtitle').innerText = 'Mengirim skor & memverifikasi jawaban...';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || (typeof csrfToken !== 'undefined' ? csrfToken : '');
                const res = await fetch(`/chat/${activeConversationId}/swapbot/battle/${currentBattleId}/submit`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        score: arenaMyTotalScore,
                        time_taken_ms: arenaTotalDurationMs,
                        correct_count: arenaCorrectCount,
                        total_rounds: currentBattleRounds.length
                    })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    const resolved = applyWebBattleOutcomeUI(data);
                    if (!resolved) {
                        if (arenaOutcomePollInterval) clearInterval(arenaOutcomePollInterval);
                        arenaOutcomePollInterval = setInterval(async () => {
                            try {
                                const stRes = await fetch(`/chat/${activeConversationId}/swapbot/battle/${currentBattleId}/status`, {
                                    headers: { 'Accept': 'application/json' }
                                });
                                const stData = await stRes.json();
                                if (stData.status === 'success' && stData.battle_status === 'finished') {
                                    clearInterval(arenaOutcomePollInterval);
                                    applyWebBattleOutcomeUI({ ...stData, waiting_opponent: false });
                                }
                            } catch (err) {}
                        }, 2000);
                    }
                }
            } catch (e) {
                console.error('Error submitting battle score:', e);
            }
        }

        function toggleAiFilterMenu(e) {
            if (e) e.stopPropagation();
            const dd = document.getElementById('aiFilterDropdown');
            if (!dd) return;
            const isVisible = dd.style.display === 'block';
            dd.style.display = isVisible ? 'none' : 'block';
        }

        document.addEventListener('click', function(e) {
            const dd = document.getElementById('aiFilterDropdown');
            const btn = document.getElementById('btnAiFilterMenu');
            if (dd && dd.style.display === 'block') {
                if (!dd.contains(e.target) && !btn.contains(e.target)) {
                    dd.style.display = 'none';
                }
            }
        });

        function triggerWebAiAction(action) {
            const input = document.getElementById('chatBodyInput');
            const form = document.getElementById('chatSendForm');
            const dd = document.getElementById('aiFilterDropdown');
            if (dd) dd.style.display = 'none';
            if (!input) return;

            if (action === 'ask') {
                input.value = '@ai ';
                input.focus();
            } else if (action === 'schedule') {
                input.value = '@ai tolong buatkan jadwal sesi swap belajar';
                if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
            } else if (action === 'summary') {
                input.value = '@ai tolong rangkum poin materi yang telah kita pelajari';
                if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
            } else if (action === 'quiz') {
                input.value = '@ai berikan kuis tantangan latihan untuk materi ini';
                if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
            } else if (action === 'tips') {
                input.value = '@ai berikan tips dan rumus penting seputar keahlian ini';
                if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
            }
        }

        async function openSwapBotNotesDrawer() {
            if (!activeConversationId) return;
            const drawer = document.getElementById('swapBotNotesDrawer');
            const container = document.getElementById('swapBotNotesList');
            drawer.style.display = 'flex';
            container.innerHTML = `
                <div style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 0.75rem; color: #2fd8a0;"></i>
                    <p style="margin: 0; font-size: 0.88rem;">Memuat catatan materi...</p>
                </div>`;
            try {
                const res = await fetch(`/chat/${activeConversationId}/swapbot/notes`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                const notes = data.notes || [];
                if (notes.length > 0) {
                    container.innerHTML = notes.map((n, i) => `
                        <div class="swapbot-note-item">
                            <div class="swapbot-note-num">${i + 1}</div>
                            <div style="color: #e2e8f0; font-size: 0.86rem; line-height: 1.5; flex: 1;">${escapeHtml(n)}</div>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = `
                        <div style="text-align: center; color: #94a3b8; padding: 3rem 1rem;">
                            <i class="fas fa-sparkles" style="font-size: 2rem; margin-bottom: 0.75rem; color: #7c5cff;"></i>
                            <h4 style="margin: 0 0 4px 0; color: #fff; font-size: 0.95rem;">Belum ada catatan materi</h4>
                            <p style="margin: 0; font-size: 0.8rem;">Swappin akan mencatat poin ilmu dan rumus penting seiring obrolan berlangsung.</p>
                        </div>`;
                }
            } catch (e) {
                container.innerHTML = '<div style="color: #ef4444; text-align: center; padding: 2rem;">Gagal memuat catatan materi.</div>';
            }
        }

        function closeSwapBotNotesDrawer() {
            document.getElementById('swapBotNotesDrawer').style.display = 'none';
        }

        // ================= FORM SUBMISSION (AJAX REAL-TIME) =================
        const chatSendForm = document.getElementById('chatSendForm');
        let isSendingChat = false;
        if (chatSendForm) {
            chatSendForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (isSendingChat) return;

                const fileInput = document.getElementById('chatFileInput');
                const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                const textInput = document.getElementById('chatBodyInput');
                const text = textInput ? textInput.value.trim() : '';

                if (!hasFile && !text) {
                    return;
                }

                isSendingChat = true;
                const sendBtn = document.getElementById('btnSendText');
                if (sendBtn) {
                    sendBtn.disabled = true;
                    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                }

                const formData = new FormData();
                const csrfToken = chatSendForm.querySelector('input[name="_token"]')?.value
                    || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || '';
                const convIdField = document.getElementById('chatConvId')?.value || '';
                formData.append('_token', csrfToken);
                formData.append('conversation_id', convIdField);
                formData.append('type', 'text');
                if (text) {
                    formData.append('body', text);
                }
                if (hasFile) {
                    formData.append('file', fileInput.files[0]);
                }

                const sendCtrl = new AbortController();
                const sendTimer = setTimeout(() => sendCtrl.abort(), 120000);

                try {
                    const res = await fetch(chatSendForm.getAttribute('action') || '/chat/send', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        signal: sendCtrl.signal
                    });
                    clearTimeout(sendTimer);

                    if (!res.ok) {
                        const errData = await res.json().catch(() => ({}));
                        alert(errData.message || errData.error || 'Gagal mengirim pesan. Silakan coba lagi.');
                        return;
                    }

                    if (textInput) textInput.value = '';
                    if (fileInput) fileInput.value = '';
                    const preview = document.getElementById('attachmentPreviewBar');
                    if (preview) preview.style.display = 'none';

                    // Re-poll immediately (with short timeout) to render the sent message & any AI reply
                    const convId = document.getElementById('chatConvId')?.value;
                    if (convId) {
                        const msgCtrl = new AbortController();
                        const msgTimer = setTimeout(() => msgCtrl.abort(), 5000);
                        try {
                            const refreshRes = await fetch(`/chat/messages/${convId}`, {
                                headers: { 'Accept': 'application/json' },
                                signal: msgCtrl.signal
                            });
                            const refreshData = await refreshRes.json();
                            if (refreshData.status === 'success' && Array.isArray(refreshData.data)) {
                                renderAllMessages(refreshData.data);
                                lastMessageCount = refreshData.data.length;
                                const lastMsg = refreshData.data.length > 0 ? refreshData.data[refreshData.data.length - 1] : null;
                                lastMessageId = lastMsg ? lastMsg.id : null;
                            }
                        } finally {
                            clearTimeout(msgTimer);
                        }
                    }
                } catch (err) {
                    console.error('Error sending message:', err);
                    if (err.name === 'AbortError') {
                        alert('Koneksi ke server terlalu lambat. Silakan cek jaringan dan coba lagi.');
                    }
                } finally {
                    clearTimeout(sendTimer);
                    isSendingChat = false;
                    if (sendBtn) {
                        sendBtn.disabled = false;
                        sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                    }
                }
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

