<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SkillSwap Video Call</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        html, body {
            width: 100%;
            height: 100%;
            background: #080414;
            color: #ffffff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow: hidden;
        }
        .call-root {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            background: radial-gradient(circle at top, #1b123a 0%, #080414 70%);
        }
        .call-topbar {
            position: relative;
            z-index: 25;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: calc(10px + env(safe-area-inset-top, 0px)) 14px 10px;
            background: rgba(12, 8, 34, 0.86);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .topbar-right-group {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        .signal-indicator-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.05);
            color: #94a3b8;
            cursor: pointer;
            flex-shrink: 0;
        }
        .signal-indicator-btn.sig-good { color: #2fd8a0; border-color: rgba(47, 216, 160, 0.4); background: rgba(47, 216, 160, 0.12); }
        .signal-indicator-btn.sig-warn { color: #fbbf24; border-color: rgba(245, 158, 11, 0.4); background: rgba(245, 158, 11, 0.12); }
        .signal-indicator-btn.sig-bad { color: #f87171; border-color: rgba(239, 68, 68, 0.45); background: rgba(239, 68, 68, 0.14); }
        .diag-popover {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 12px;
            z-index: 60;
            padding: 8px 12px;
            border-radius: 10px;
            background: rgba(15, 10, 38, 0.96);
            border: 1px solid rgba(124, 92, 255, 0.45);
            color: #e2e8f0;
            font-size: 11px;
            font-weight: 600;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.55);
            white-space: nowrap;
        }
        .diag-popover.show { display: block; }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(245, 158, 11, 0.5);
            color: #fbbf24;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.4px;
        }
        .status-pill.is-live {
            background: rgba(47, 216, 160, 0.16);
            border-color: rgba(47, 216, 160, 0.55);
            color: #2fd8a0;
        }
        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }
        .timer-text {
            font-size: 13px;
            font-weight: 700;
            color: #e2e8f0;
            font-variant-numeric: tabular-nums;
        }
        .partner-name-top {
            font-size: 13px;
            font-weight: 700;
            color: #cbd5e1;
            max-width: 140px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .warning-banner {
            display: none;
            z-index: 20;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            background: rgba(245, 158, 11, 0.95);
            color: #1e1138;
        }
        .stage {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            touch-action: none;
            background: #060311;
        }
        #remoteZoomLayer {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            transform-origin: center center;
            will-change: transform;
        }
        #remoteVideo {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: none;
            background: #000;
            pointer-events: none;
        }
        .zoom-reset-pill {
            display: none;
            position: absolute;
            top: 12px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 24;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid rgba(124, 92, 255, 0.5);
            background: rgba(12, 8, 34, 0.85);
            color: #e2dcf7;
            font-size: 11px;
            font-weight: 700;
            backdrop-filter: blur(8px);
            cursor: pointer;
        }
        .toast-pill {
            position: fixed;
            top: calc(64px + env(safe-area-inset-top, 0px));
            left: 50%;
            transform: translateX(-50%) translateY(-10px);
            z-index: 80;
            max-width: calc(100% - 32px);
            padding: 9px 14px;
            border-radius: 12px;
            background: rgba(18, 13, 46, 0.95);
            border: 1px solid rgba(124, 92, 255, 0.55);
            color: #f8fafc;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.5);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .toast-pill.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
        .toast-pill.is-error {
            border-color: rgba(239, 68, 68, 0.65);
            color: #fecaca;
        }
        .toast-pill.is-success {
            border-color: rgba(47, 216, 160, 0.65);
            color: #a7f3d0;
        }
        .remote-placeholder {
            position: relative;
            z-index: 5;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 24px;
        }
        .avatar-ring {
            width: 112px;
            height: 112px;
            border-radius: 56px;
            padding: 4px;
            border: 2px solid rgba(124, 92, 255, 0.7);
            box-shadow: 0 0 32px rgba(124, 92, 255, 0.35);
            margin-bottom: 14px;
            overflow: hidden;
            background: #1a143f;
        }
        .avatar-ring img {
            width: 100%;
            height: 100%;
            border-radius: 52px;
            object-fit: cover;
        }
        .partner-title {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 6px;
        }
        .connection-sub {
            font-size: 13px;
            color: #94a3b8;
            font-weight: 600;
        }
        .security-alert {
            display: none;
            position: absolute;
            top: 10px;
            left: 12px;
            right: 12px;
            z-index: 30;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(15, 10, 38, 0.92);
            border: 1px solid rgba(239, 68, 68, 0.65);
            color: #fecaca;
            font-size: 11.5px;
            line-height: 1.45;
            backdrop-filter: blur(8px);
        }
        .alert-actions {
            display: flex;
            gap: 8px;
            margin-top: 8px;
            flex-wrap: wrap;
        }
        .alert-btn {
            border: none;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }
        .alert-btn-retry {
            background: #10b981;
            color: #062016;
        }
        .alert-btn-browser {
            background: #7c5cff;
            color: #ffffff;
        }
        .local-pip {
            position: absolute;
            right: 12px;
            bottom: 14px;
            width: 102px;
            height: 144px;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid rgba(167, 139, 250, 0.78);
            background: #151030;
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.6);
            z-index: 22;
            display: flex;
            align-items: center;
            justify-content: center;
            touch-action: none;
            user-select: none;
            transition: left 0.2s ease, top 0.2s ease, right 0.2s ease, bottom 0.2s ease;
        }
        .local-pip.is-dragging {
            transition: none;
            opacity: 0.92;
        }
        .pip-min-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            z-index: 5;
            width: 22px;
            height: 22px;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(8, 4, 20, 0.72);
            color: #e2e8f0;
            font-size: 13px;
            font-weight: 800;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .pip-restore-pill {
            display: none;
            position: absolute;
            right: 12px;
            bottom: 14px;
            z-index: 22;
            padding: 6px 11px;
            border-radius: 999px;
            border: 1px solid rgba(167, 139, 250, 0.6);
            background: rgba(21, 16, 48, 0.9);
            color: #e2dcf7;
            font-size: 11px;
            font-weight: 700;
            align-items: center;
            gap: 5px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45);
            cursor: pointer;
        }
        #localVideo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scaleX(-1);
            display: none;
        }
        .local-cam-off {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            color: #94a3b8;
            font-size: 11px;
            font-weight: 700;
            padding: 8px;
            text-align: center;
        }
        .unmute-prompt-btn {
            display: none;
            position: absolute;
            left: 50%;
            bottom: 20px;
            transform: translateX(-50%);
            z-index: 35;
            border: none;
            border-radius: 999px;
            padding: 10px 18px;
            background: #10b981;
            color: #062016;
            font-size: 12.5px;
            font-weight: 800;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.45);
            cursor: pointer;
        }
        .controls-bar {
            position: relative;
            z-index: 25;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 12px 14px calc(14px + env(safe-area-inset-bottom, 0px));
            background: rgba(12, 8, 34, 0.92);
            backdrop-filter: blur(12px);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        .ctrl-btn {
            width: 48px;
            height: 48px;
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(30, 24, 64, 0.92);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            flex-shrink: 0;
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .ctrl-btn:active {
            transform: scale(0.94);
        }
        .ctrl-btn.is-sharing {
            background: rgba(47, 216, 160, 0.22);
            border-color: rgba(47, 216, 160, 0.75);
            color: #2fd8a0;
        }
        .ctrl-btn.is-muted {
            background: rgba(239, 68, 68, 0.25);
            border-color: rgba(239, 68, 68, 0.65);
            color: #fca5a5;
        }
        .ctrl-btn.is-hangup {
            width: 60px;
            height: 52px;
            background: #ef4444;
            border-color: #f87171;
            color: #ffffff;
        }
        .ctrl-btn svg {
            width: 22px;
            height: 22px;
            fill: currentColor;
        }
    </style>
</head>
<body>
<div class="call-root">
    <div class="call-topbar">
        <div class="status-pill" id="statusPill">
            <span class="dot"></span>
            <span id="statusText">{{ $role === 'caller' ? 'MEMANGGIL...' : 'MENGHUBUNGKAN...' }}</span>
        </div>
        <div class="timer-text" id="timerText">00:00 / 30:00</div>
        <div class="topbar-right-group">
            <div class="partner-name-top">{{ $partner?->name ?? 'Mitra' }}</div>
            <button type="button" class="signal-indicator-btn" id="signalIndicatorBtn" onclick="toggleDiagPopover(event)" title="Status Sinyal WebRTC">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                    <rect x="3" y="15" width="3.2" height="5" rx="1"/>
                    <rect x="8.2" y="11" width="3.2" height="9" rx="1"/>
                    <rect x="13.4" y="7" width="3.2" height="13" rx="1"/>
                    <rect x="18.6" y="3" width="3.2" height="17" rx="1"/>
                </svg>
            </button>
        </div>
        <div class="diag-popover" id="diagPopover">ICE: init • Mic: cek...</div>
    </div>

    <div class="toast-pill" id="toastPill"></div>
    <div class="warning-banner" id="warningBanner"></div>

    <div class="stage" id="callStage">
        <div id="remoteZoomLayer">
            <video id="remoteVideo" autoplay playsinline></video>
        </div>
        <button type="button" class="zoom-reset-pill" id="zoomResetPill" onclick="resetRemoteZoom()">
            🔍 <span id="zoomScaleLabel">1.0x</span> • Ketuk untuk Reset
        </button>

        <div class="security-alert" id="securityAlert">
            <div id="securityAlertText"></div>
            <div class="alert-actions" id="securityAlertActions" style="display: none;">
                <button type="button" class="alert-btn alert-btn-retry" onclick="retryMediaFromGesture()">Aktifkan Kamera &amp; Mic</button>
                <button type="button" class="alert-btn alert-btn-browser" onclick="postBridge('open_external_browser')">Buka di Chrome HP</button>
            </div>
        </div>

        <div class="remote-placeholder" id="remotePlaceholder">
            <div class="avatar-ring">
                <img src="{{ $partner?->avatar ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}" alt="Partner">
            </div>
            <div class="partner-title">{{ $partner?->name ?? 'Mitra Belajar' }}</div>
            <div class="connection-sub" id="connectionSub">
                {{ $role === 'caller' ? 'Menunggu mitra mengangkat panggilan...' : 'Menyiapkan kamera & koneksi WebRTC...' }}
            </div>
        </div>

        <div class="local-pip" id="localPip">
            <button type="button" class="pip-min-btn" onclick="minimizePip(event)" title="Sembunyikan Kamera">−</button>
            <video id="localVideo" autoplay playsinline muted></video>
            <div class="local-cam-off" id="localCamOff">
                <span>Kamera Mati</span>
            </div>
        </div>

        <button type="button" class="pip-restore-pill" id="pipRestorePill" onclick="restorePip()">
            📷 Tampilkan Kamera
        </button>

        <button type="button" class="unmute-prompt-btn" id="unmutePromptBtn" onclick="unmuteRemoteFromGesture()">
            🔊 Ketuk untuk Nyalakan Suara Partner
        </button>
    </div>

    <div class="controls-bar">
        <button type="button" class="ctrl-btn" id="btnMic" onclick="toggleMic()" title="Mic">
            <svg viewBox="0 0 24 24"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3zm5-3a1 1 0 1 0-2 0 3 3 0 0 1-6 0 1 1 0 1 0-2 0 5 5 0 0 0 4 4.9V19H9a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2h-2v-3.1A5 5 0 0 0 17 11z"/></svg>
        </button>

        <button type="button" class="ctrl-btn" id="btnCam" onclick="toggleCam()" title="Kamera">
            <svg viewBox="0 0 24 24"><path d="M17 10.5V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3.5l4 4v-11l-4 4z"/></svg>
        </button>

        <button type="button" class="ctrl-btn" id="btnShareScreen" onclick="toggleScreenShare()" title="Bagikan Layar">
            <svg viewBox="0 0 24 24"><path d="M20 3H4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h6v2H7v2h10v-2h-3v-2h6a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm0 13H4V5h16v11zm-8-9-4 4h2.5v3h3v-3H16l-4-4z"/></svg>
        </button>

        <button type="button" class="ctrl-btn" id="btnFlip" onclick="switchCamera()" title="Ganti Kamera">
            <svg viewBox="0 0 24 24"><path d="M20 5h-3.17L15 3H9L7.17 5H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm-5 10.5V14H9v-2h6v-1.5l3 2.5-3 2.5z"/></svg>
        </button>

        <button type="button" class="ctrl-btn is-hangup" onclick="hangupCall(true)" title="Akhiri">
            <svg viewBox="0 0 24 24"><path d="M12 9c-1.6 0-3.15.25-4.6.72v3.1c0 .39-.23.74-.56.9-.98.49-1.87 1.12-2.66 1.85-.18.18-.43.28-.7.28-.28 0-.53-.11-.71-.29L.29 13.08a.996.996 0 0 1 0-1.41C3.31 8.66 7.44 7 12 7s8.69 1.66 11.71 4.67c.39.39.39 1.02 0 1.41l-2.48 2.48c-.18.18-.43.29-.71.29-.27 0-.52-.11-.7-.28a11.27 11.27 0 0 0-2.67-1.85.996.996 0 0 1-.56-.9v-3.1C15.15 9.25 13.6 9 12 9z"/></svg>
        </button>
    </div>
</div>

<script>
    const CALL_ID = {{ (int) $call->id }};
    const CURRENT_USER_ID = {{ (int) $user->id }};
    const ROLE = @json($role);
    const INITIAL_OFFER_SDP = @json($call->offer_sdp);
    const INITIAL_ANSWER_SDP = @json($call->answer_sdp);
    const ICE_SERVERS = @json($iceServers);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const MAX_SECONDS = 1800;

    let localStream = null;
    let screenStream = null;
    let isScreenSharing = false;
    let remoteStream = null;
    let toastTimer = null;
    let pc = null;
    let facingMode = 'user';
    let isMicMuted = false;
    let isCamOff = false;
    let processedCandidateCount = 0;
    let lastAppliedOffer = null;
    let lastAppliedAnswer = null;
    let callSeconds = 0;
    let isLive = false;
    let isFinished = false;
    let statusTimer = null;
    let clockTimer = null;
    let unansweredTimer = null;
    let statsTimer = null;
    let iceRestartAttempted = false;
    let iceCheckingStartedAt = 0;

    function hasTurnServer() {
        return Array.isArray(ICE_SERVERS) && ICE_SERVERS.some((srv) => {
            const urls = Array.isArray(srv?.urls) ? srv.urls : [srv?.urls];
            return urls.some((u) => typeof u === 'string' && (u.startsWith('turn:') || u.startsWith('turns:')));
        });
    }

    function showToast(msg, type = 'info') {
        const el = document.getElementById('toastPill');
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('is-error', 'is-success');
        if (type === 'error') el.classList.add('is-error');
        if (type === 'success') el.classList.add('is-success');
        el.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            el.classList.remove('show');
        }, 3400);
    }

    function toggleDiagPopover(e) {
        if (e) e.stopPropagation();
        const pop = document.getElementById('diagPopover');
        if (pop) pop.classList.toggle('show');
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#signalIndicatorBtn') && !e.target.closest('#diagPopover')) {
            const pop = document.getElementById('diagPopover');
            if (pop) pop.classList.remove('show');
        }
    });

    function setDiagText(text, iceState = 'new') {
        const pop = document.getElementById('diagPopover');
        if (pop) pop.textContent = text;
        const sigBtn = document.getElementById('signalIndicatorBtn');
        if (sigBtn) {
            sigBtn.classList.remove('sig-good', 'sig-warn', 'sig-bad');
            if (iceState === 'connected' || iceState === 'completed') {
                sigBtn.classList.add('sig-good');
            } else if (iceState === 'failed' || iceState === 'disconnected') {
                sigBtn.classList.add('sig-bad');
            } else {
                sigBtn.classList.add('sig-warn');
            }
        }
    }

    function syncMediaControlButtons() {
        const audioTracks = localStream ? localStream.getAudioTracks() : [];
        const videoTracks = localStream ? localStream.getVideoTracks() : [];
        const hasEnabledAudio = audioTracks.some((t) => t.readyState === 'live' && t.enabled);
        const hasEnabledVideo = videoTracks.some((t) => t.readyState === 'live' && t.enabled);

        isMicMuted = !hasEnabledAudio;
        isCamOff = !hasEnabledVideo;

        const btnMic = document.getElementById('btnMic');
        const btnCam = document.getElementById('btnCam');
        if (btnMic) btnMic.classList.toggle('is-muted', isMicMuted);
        if (btnCam) btnCam.classList.toggle('is-muted', isCamOff);
    }

    function updateRemoteVideoVisibility() {
        const remoteVideo = document.getElementById('remoteVideo');
        const placeholder = document.getElementById('remotePlaceholder');
        if (!remoteVideo) return;

        const videoTracks = remoteStream ? remoteStream.getVideoTracks() : [];
        const hasActiveVideoTrack = videoTracks.some((t) => t.readyState === 'live' && !t.muted);
        const hasDecodedFrames = remoteVideo.videoWidth > 0 && remoteVideo.videoHeight > 0 && remoteVideo.readyState >= 2;
        const iceOk = pc && (pc.iceConnectionState === 'connected' || pc.iceConnectionState === 'completed');

        if ((hasDecodedFrames || (iceOk && hasActiveVideoTrack))) {
            remoteVideo.style.display = 'block';
            if (placeholder) placeholder.style.display = 'none';
        } else {
            remoteVideo.style.display = 'none';
            if (placeholder) placeholder.style.display = 'flex';
        }
    }

    async function playRemoteMediaSafely() {
        const remoteVideo = document.getElementById('remoteVideo');
        const unmuteBtn = document.getElementById('unmutePromptBtn');
        if (!remoteVideo) return;

        remoteVideo.muted = false;
        try {
            await remoteVideo.play();
            if (unmuteBtn) unmuteBtn.style.display = 'none';
        } catch (err) {
            // Mobile browsers (Samsung Internet / Android Chrome) reject unmuted autoplay without user tap
            remoteVideo.muted = true;
            try {
                await remoteVideo.play();
            } catch (e2) {}
            if (unmuteBtn) unmuteBtn.style.display = 'block';
        }
    }

    async function unmuteRemoteFromGesture() {
        const remoteVideo = document.getElementById('remoteVideo');
        const unmuteBtn = document.getElementById('unmutePromptBtn');
        if (remoteVideo) {
            remoteVideo.muted = false;
            try {
                await remoteVideo.play();
            } catch (e) {}
        }
        if (unmuteBtn) unmuteBtn.style.display = 'none';
    }

    function parseSdpEnvelope(raw) {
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

    function encodeSdpEnvelope(desc) {
        return JSON.stringify({
            type: desc.type,
            sdp: desc.sdp,
            sender_id: CURRENT_USER_ID,
        });
    }

    function postBridge(type, payload = {}) {
        try {
            if (window.ReactNativeWebView && typeof window.ReactNativeWebView.postMessage === 'function') {
                window.ReactNativeWebView.postMessage(JSON.stringify({ type, call_id: CALL_ID, ...payload }));
            }
        } catch (e) {}
    }

    function setStatusUI(text, subtext, live = false) {
        const pill = document.getElementById('statusPill');
        const statusText = document.getElementById('statusText');
        const sub = document.getElementById('connectionSub');
        if (statusText) statusText.textContent = text;
        if (sub && subtext) sub.textContent = subtext;
        if (pill) {
            if (live) pill.classList.add('is-live');
            else pill.classList.remove('is-live');
        }
    }

    function showAlert(msg, showActions = true) {
        const box = document.getElementById('securityAlert');
        const txt = document.getElementById('securityAlertText');
        const actions = document.getElementById('securityAlertActions');
        if (box && txt) {
            box.style.display = 'block';
            txt.textContent = msg;
            if (actions) actions.style.display = showActions ? 'flex' : 'none';
        }
    }

    function hideAlert() {
        const box = document.getElementById('securityAlert');
        if (box) box.style.display = 'none';
    }

    async function apiJson(url, options = {}) {
        const res = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                ...(options.headers || {}),
            },
        });
        let data = null;
        try { data = await res.json(); } catch (e) {}
        return { ok: res.ok, status: res.status, data };
    }

    function withTimeout(promise, ms, label = 'timeout') {
        return Promise.race([
            promise,
            new Promise((_, reject) => setTimeout(() => reject(new Error(label)), ms)),
        ]);
    }

    async function initMedia() {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            showAlert('Browser/WebView memblokir kamera karena halaman tidak dibuka lewat HTTPS. Gunakan URL HTTPS (Laragon SSL atau tunnel) di pengaturan server.', false);
            postBridge('secure_context_required');
            return null;
        }

        const existingVideo = localStream ? localStream.getVideoTracks().find((t) => t.readyState === 'live') : null;
        const existingAudio = localStream ? localStream.getAudioTracks().find((t) => t.readyState === 'live') : null;

        if (existingVideo && existingAudio) {
            hideAlert();
            renderLocalPreview();
            syncMediaControlButtons();
            return localStream;
        }

        let lastErr = null;
        if (existingVideo && !existingAudio) {
            try {
                const audioOnly = await withTimeout(
                    navigator.mediaDevices.getUserMedia({ video: false, audio: { echoCancellation: true, noiseSuppression: true } }),
                    4000,
                    'MediaPermissionTimeout'
                );
                audioOnly.getAudioTracks().forEach((t) => localStream.addTrack(t));
                hideAlert();
            } catch (err) {
                lastErr = err;
            }
        } else if (existingAudio && !existingVideo) {
            try {
                const videoOnly = await withTimeout(
                    navigator.mediaDevices.getUserMedia({ video: { facingMode }, audio: false }),
                    4000,
                    'MediaPermissionTimeout'
                );
                videoOnly.getVideoTracks().forEach((t) => localStream.addTrack(t));
                hideAlert();
            } catch (err) {
                lastErr = err;
            }
        } else {
            const attempts = [
                { video: { facingMode }, audio: { echoCancellation: true, noiseSuppression: true } },
                { video: true, audio: true },
                { video: false, audio: true },
                { video: true, audio: false },
            ];

            for (let i = 0; i < attempts.length; i++) {
                try {
                    localStream = await withTimeout(
                        navigator.mediaDevices.getUserMedia(attempts[i]),
                        4000,
                        'MediaPermissionTimeout'
                    );
                    if (localStream) {
                        if (i === 2) {
                            showAlert('Kamera belum tersedia; panggilan berjalan dengan audio saja.', true);
                        } else if (i === 3) {
                            showAlert('Mikrofon belum tersedia; kamera aktif tanpa suara.', true);
                        } else {
                            hideAlert();
                        }
                        break;
                    }
                } catch (err) {
                    lastErr = err;
                    localStream = null;
                }
            }
        }

        if (!localStream && lastErr) {
            let devInfo = '';
            try {
                const devs = await navigator.mediaDevices.enumerateDevices();
                const cams = devs.filter((d) => d.kind === 'videoinput').length;
                const mics = devs.filter((d) => d.kind === 'audioinput').length;
                devInfo = ` [Cam:${cams}, Mic:${mics}]`;
            } catch (e) {}

            const errName = lastErr.name || lastErr.message || 'UnknownError';
            if (String(errName).includes('Timeout')) {
                showAlert('WebView Expo Go belum memberi izin kamera/mic secara otomatis' + devInfo + '. Tekan "Aktifkan Kamera & Mic" atau "Buka di Chrome HP".', true);
            } else {
                showAlert(`Kamera & mikrofon belum aktif (${errName})${devInfo}. Tekan "Aktifkan Kamera & Mic" atau "Buka di Chrome HP".`, true);
            }
        }

        renderLocalPreview();
        syncMediaControlButtons();
        return localStream;
    }

    async function retryMediaFromGesture() {
        await initMedia();
        if (!localStream || !pc) return;

        let changed = false;
        for (const track of localStream.getTracks()) {
            const existingSender = pc.getSenders().find((s) => s.track && s.track.kind === track.kind);
            if (existingSender) {
                await existingSender.replaceTrack(track);
            } else {
                const emptySender = pc.getSenders().find((s) => !s.track);
                const trans = pc.getTransceivers().find((t) => t.receiver?.track?.kind === track.kind);
                if (trans && trans.sender) {
                    trans.direction = 'sendrecv';
                    await trans.sender.replaceTrack(track);
                } else if (emptySender) {
                    await emptySender.replaceTrack(track);
                } else {
                    pc.addTrack(track, localStream);
                }
                changed = true;
            }
        }

        if (changed && pc.signalingState === 'stable') {
            try {
                const offer = await pc.createOffer();
                await pc.setLocalDescription(offer);
                const offerStr = encodeSdpEnvelope(offer);
                lastAppliedOffer = offerStr;
                await apiJson(`/chat/video-call/${CALL_ID}/offer`, {
                    method: 'POST',
                    body: JSON.stringify({ offer_sdp: offerStr }),
                });
            } catch (e) {}
        }
    }

    function renderLocalPreview() {
        const localVideo = document.getElementById('localVideo');
        const localOff = document.getElementById('localCamOff');
        if (isScreenSharing && screenStream && screenStream.getVideoTracks().length > 0) {
            if (localVideo) {
                localVideo.srcObject = screenStream;
                localVideo.style.display = 'block';
                localVideo.style.transform = 'none';
                localVideo.style.objectFit = 'contain';
                localVideo.play().catch(() => {});
            }
            if (localOff) localOff.style.display = 'none';
            return;
        }
        const hasVideo = localStream && localStream.getVideoTracks().length > 0 && !isCamOff;
        if (localVideo && hasVideo) {
            localVideo.srcObject = localStream;
            localVideo.style.display = 'block';
            localVideo.style.objectFit = 'cover';
            localVideo.style.transform = facingMode === 'user' ? 'scaleX(-1)' : 'none';
            localVideo.play().catch(() => {});
            if (localOff) localOff.style.display = 'none';
        } else {
            if (localVideo) localVideo.style.display = 'none';
            if (localOff) localOff.style.display = 'flex';
        }
    }

    function createPeerConnection() {
        if (pc) {
            try {
                pc.ontrack = null;
                pc.onicecandidate = null;
                pc.close();
            } catch (e) {}
        }
        processedCandidateCount = 0;
        remoteStream = new MediaStream();

        pc = new RTCPeerConnection({ iceServers: ICE_SERVERS });

        if (localStream) {
            localStream.getTracks().forEach((track) => {
                pc.addTrack(track, localStream);
            });
        }

        pc.ontrack = (event) => {
            const remoteVideo = document.getElementById('remoteVideo');
            if (event.track && !remoteStream.getTracks().some((t) => t.id === event.track.id)) {
                remoteStream.addTrack(event.track);
            }
            if (event.streams && event.streams[0]) {
                event.streams[0].getTracks().forEach((t) => {
                    if (!remoteStream.getTracks().some((ex) => ex.id === t.id)) {
                        remoteStream.addTrack(t);
                    }
                });
            }

            if (remoteVideo) {
                if (remoteVideo.srcObject !== remoteStream) {
                    remoteVideo.srcObject = remoteStream;
                    remoteVideo.onloadeddata = updateRemoteVideoVisibility;
                    remoteVideo.onplaying = updateRemoteVideoVisibility;
                    remoteVideo.onresize = updateRemoteVideoVisibility;
                }
                if (event.track) {
                    event.track.onunmute = updateRemoteVideoVisibility;
                    event.track.onmute = updateRemoteVideoVisibility;
                }
                updateRemoteVideoVisibility();
                playRemoteMediaSafely();
            }
        };

        pc.onicecandidate = (event) => {
            if (event.candidate) {
                apiJson(`/chat/video-call/${CALL_ID}/ice-candidate`, {
                    method: 'POST',
                    body: JSON.stringify({ candidate: JSON.stringify(event.candidate) }),
                }).catch(() => {});
            }
        };

        pc.oniceconnectionstatechange = async () => {
            if (!pc || isFinished) return;
            const state = pc.iceConnectionState;
            if (state === 'checking') {
                if (!iceCheckingStartedAt) iceCheckingStartedAt = Date.now();
                setStatusUI('MENYAMBUNGKAN P2P', 'Mencari jalur audio & video...', isLive);
                updateRemoteVideoVisibility();
            } else if (state === 'connected' || state === 'completed') {
                iceRestartAttempted = false;
                iceCheckingStartedAt = 0;
                hideAlert();
                setStatusUI('LIVE', 'Audio & Video Terhubung (P2P)', true);
                updateRemoteVideoVisibility();
                playRemoteMediaSafely();
            } else if (state === 'failed') {
                const turnHint = hasTurnServer()
                    ? 'Jaringan kedua perangkat menolak koneksi P2P/TURN.'
                    : 'Koneksi P2P diblokir Firewall/Wi-Fi Public atau belum ada TURN server (WEBRTC_TURN_URLS) di backend/.env.';
                setStatusUI('KONEKSI P2P GAGAL', turnHint, false);
                updateRemoteVideoVisibility();
                showAlert(turnHint, false);

                const offerEnv = parseSdpEnvelope(lastAppliedOffer);
                const iAmCurrentOfferer = offerEnv && offerEnv.senderId !== null
                    ? offerEnv.senderId === CURRENT_USER_ID
                    : ROLE === 'caller';
                if (iAmCurrentOfferer && !iceRestartAttempted && pc.signalingState === 'stable') {
                    iceRestartAttempted = true;
                    try {
                        const offer = await pc.createOffer({ iceRestart: true });
                        await pc.setLocalDescription(offer);
                        const offerStr = encodeSdpEnvelope(offer);
                        lastAppliedOffer = offerStr;
                        await apiJson(`/chat/video-call/${CALL_ID}/offer`, {
                            method: 'POST',
                            body: JSON.stringify({ offer_sdp: offerStr }),
                        });
                    } catch (e) {}
                }
            } else if (state === 'disconnected') {
                setStatusUI('MENGHUBUNGKAN...', 'Menstabilkan koneksi P2P...', false);
                updateRemoteVideoVisibility();
            }
        };

        return pc;
    }

    async function drainCandidates(candidates) {
        if (!pc || !Array.isArray(candidates) || !pc.remoteDescription) return;
        for (let i = processedCandidateCount; i < candidates.length; i++) {
            const item = candidates[i];
            if (item && Number(item.sender_id) !== CURRENT_USER_ID && item.candidate) {
                try {
                    const parsed = typeof item.candidate === 'string' ? JSON.parse(item.candidate) : item.candidate;
                    await pc.addIceCandidate(new RTCIceCandidate(parsed));
                } catch (e) {}
            }
            processedCandidateCount = i + 1;
        }
    }

    function startClock(initialElapsed = 0) {
        callSeconds = Math.max(callSeconds, initialElapsed);
        if (clockTimer) return;
        clockTimer = setInterval(() => {
            callSeconds++;
            const m = String(Math.floor(callSeconds / 60)).padStart(2, '0');
            const s = String(callSeconds % 60).padStart(2, '0');
            const el = document.getElementById('timerText');
            if (el) el.textContent = `${m}:${s} / 30:00`;

            const rem = Math.max(0, MAX_SECONDS - callSeconds);
            const warn = document.getElementById('warningBanner');
            if (warn) {
                if (rem <= 60 && rem > 0) {
                    warn.style.display = 'block';
                    warn.style.background = 'rgba(239, 68, 68, 0.95)';
                    warn.style.color = '#fff';
                    warn.textContent = `Tersisa ${rem} detik sebelum batas 30 menit!`;
                } else if (rem <= 300 && rem > 60) {
                    warn.style.display = 'block';
                    warn.textContent = `Tersisa ${Math.ceil(rem / 60)} menit sebelum panggilan berakhir otomatis.`;
                } else {
                    warn.style.display = 'none';
                }
            }
            if (callSeconds >= MAX_SECONDS) {
                hangupCall(true, 'limit');
            }
        }, 1000);
    }

    async function applyOfferAndAnswer(offerStr) {
        if (!pc || !offerStr || offerStr === lastAppliedOffer) return;
        const env = parseSdpEnvelope(offerStr);
        if (!env) return;
        if (env.senderId !== null && env.senderId === CURRENT_USER_ID) return;
        if (env.senderId === null && ROLE === 'caller') return;

        await pc.setRemoteDescription(new RTCSessionDescription(env.desc));
        lastAppliedOffer = offerStr;
        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        const answerStr = encodeSdpEnvelope(answer);
        lastAppliedAnswer = answerStr;
        await apiJson(`/chat/video-call/${CALL_ID}/respond`, {
            method: 'POST',
            body: JSON.stringify({
                action: 'accept',
                answer_sdp: answerStr,
            }),
        });
    }

    async function pollCallStatus() {
        if (isFinished) return;
        const res = await apiJson(`/chat/video-call/${CALL_ID}/status`);
        if (res.status === 401 || res.status === 419) {
            showAlert('Sesi login WebView tidak aktif (HTTP ' + res.status + '). Tutup panggilan lalu coba lagi.', false);
            return;
        }
        if (!res.ok || !res.data || res.data.status !== 'success') return;
        const data = res.data;

        if (data.call_status === 'rejected') {
            cleanupAndNotify('call_rejected', 'Panggilan ditolak oleh mitra.');
            return;
        }
        if (data.call_status === 'ended' || data.call_status === 'missed') {
            cleanupAndNotify('partner_ended', 'Panggilan berakhir.');
            return;
        }

        if (data.call_status === 'accepted') {
            if (!isLive) {
                isLive = true;
                if (unansweredTimer) clearTimeout(unansweredTimer);
                const iceConnected = pc && (pc.iceConnectionState === 'connected' || pc.iceConnectionState === 'completed');
                setStatusUI(
                    iceConnected ? 'LIVE' : 'MENYAMBUNGKAN P2P',
                    iceConnected ? 'Audio & Video Terhubung (P2P)' : 'Menyambungkan jalur Audio & Video...',
                    iceConnected
                );
                startClock(Number(data.elapsed_seconds || 0));
                postBridge('call_live');
            }
        }

        if (data.offer_sdp && data.offer_sdp !== lastAppliedOffer && pc) {
            try {
                await applyOfferAndAnswer(data.offer_sdp);
            } catch (e) {}
        }

        if (data.answer_sdp && data.answer_sdp !== lastAppliedAnswer && pc) {
            const ansEnv = parseSdpEnvelope(data.answer_sdp);
            if (ansEnv && (ansEnv.senderId !== null ? ansEnv.senderId !== CURRENT_USER_ID : ROLE === 'caller')) {
                try {
                    await pc.setRemoteDescription(new RTCSessionDescription(ansEnv.desc));
                    lastAppliedAnswer = data.answer_sdp;
                } catch (e) {}
            }
        }

        await drainCandidates(data.candidates);
    }

    async function toggleMic() {
        if (!localStream || localStream.getAudioTracks().length === 0) {
            isMicMuted = false;
            const btn = document.getElementById('btnMic');
            if (btn) btn.classList.remove('is-muted');
            await retryMediaFromGesture();
            return;
        }
        isMicMuted = !isMicMuted;
        localStream.getAudioTracks().forEach((t) => { t.enabled = !isMicMuted; });
        const btn = document.getElementById('btnMic');
        if (btn) btn.classList.toggle('is-muted', isMicMuted);
    }

    async function toggleCam() {
        if (!localStream || localStream.getVideoTracks().length === 0) {
            isCamOff = false;
            const btn = document.getElementById('btnCam');
            if (btn) btn.classList.remove('is-muted');
            await retryMediaFromGesture();
            return;
        }
        isCamOff = !isCamOff;
        localStream.getVideoTracks().forEach((t) => { t.enabled = !isCamOff; });
        const btn = document.getElementById('btnCam');
        if (btn) btn.classList.toggle('is-muted', isCamOff);
        renderLocalPreview();
    }

    async function switchCamera() {
        if (!navigator.mediaDevices || !localStream) return;
        facingMode = facingMode === 'user' ? 'environment' : 'user';
        try {
            const newStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode, width: { ideal: 720 }, height: { ideal: 1280 } },
                audio: false,
            });
            const newTrack = newStream.getVideoTracks()[0];
            if (!newTrack) return;

            localStream.getVideoTracks().forEach((t) => {
                t.stop();
                localStream.removeTrack(t);
            });
            newTrack.enabled = !isCamOff;
            localStream.addTrack(newTrack);

            if (pc) {
                const sender = pc.getSenders().find((s) => s.track && s.track.kind === 'video');
                if (sender) await sender.replaceTrack(newTrack);
            }
            renderLocalPreview();
        } catch (e) {
            facingMode = facingMode === 'user' ? 'environment' : 'user';
        }
    }

    async function replaceOrAddVideoTrack(newTrack, ownerStream) {
        if (!pc || !newTrack) return;
        let sender = pc.getSenders().find((s) => s.track && s.track.kind === 'video');
        if (!sender) {
            const trans = pc.getTransceivers().find((t) => t.receiver?.track?.kind === 'video' || t.sender?.track?.kind === 'video');
            if (trans && trans.sender) {
                trans.direction = 'sendrecv';
                sender = trans.sender;
            }
        }
        if (sender) {
            await sender.replaceTrack(newTrack);
        } else {
            pc.addTrack(newTrack, ownerStream);
            if (pc.signalingState === 'stable') {
                try {
                    const offer = await pc.createOffer();
                    await pc.setLocalDescription(offer);
                    const offerStr = encodeSdpEnvelope(offer);
                    lastAppliedOffer = offerStr;
                    await apiJson(`/chat/video-call/${CALL_ID}/offer`, {
                        method: 'POST',
                        body: JSON.stringify({ offer_sdp: offerStr }),
                    });
                } catch (e) {}
            }
        }
    }

    async function toggleScreenShare() {
        if (isScreenSharing) {
            await stopScreenShare(true);
            return;
        }

        const getDisplay = (navigator.mediaDevices && typeof navigator.mediaDevices.getDisplayMedia === 'function')
            ? navigator.mediaDevices.getDisplayMedia.bind(navigator.mediaDevices)
            : (typeof navigator.getDisplayMedia === 'function' ? navigator.getDisplayMedia.bind(navigator) : null);

        if (!getDisplay) {
            showToast('Berbagi layar belum didukung di browser Android (Chrome/Samsung Internet/WebView). Gunakan Desktop PC/Laptop atau iOS Safari terbaru untuk share screen.', 'error');
            return;
        }

        try {
            screenStream = await getDisplay({
                video: { cursor: 'always' },
                audio: false,
            });
        } catch (err) {
            const errName = err?.name || '';
            if (errName === 'NotAllowedError' || errName === 'AbortError') {
                showToast('Berbagi layar dibatalkan.', 'info');
            } else {
                showToast('Browser ini memblokir berbagi layar. Gunakan Chrome/Safari terbaru.', 'error');
            }
            screenStream = null;
            return;
        }

        const screenTrack = screenStream && screenStream.getVideoTracks()[0];
        if (!screenTrack) {
            showToast('Gagal mengambil stream layar perangkat.', 'error');
            return;
        }

        isScreenSharing = true;
        const btnShare = document.getElementById('btnShareScreen');
        if (btnShare) btnShare.classList.add('is-sharing');

        screenTrack.onended = () => {
            stopScreenShare(false);
        };

        try {
            await replaceOrAddVideoTrack(screenTrack, screenStream);
        } catch (e) {
            showToast('Gagal mengirim tampilan layar ke partner.', 'error');
        }

        renderLocalPreview();
        showToast('Berbagi layar aktif', 'success');
    }

    async function stopScreenShare(stopTracks = true) {
        if (!isScreenSharing && !screenStream) return;
        isScreenSharing = false;
        const btnShare = document.getElementById('btnShareScreen');
        if (btnShare) btnShare.classList.remove('is-sharing');

        if (screenStream) {
            if (stopTracks) {
                screenStream.getTracks().forEach((t) => {
                    t.onended = null;
                    t.stop();
                });
            }
            screenStream = null;
        }

        let camTrack = localStream ? localStream.getVideoTracks().find((t) => t.readyState === 'live') : null;
        if (!camTrack && !isCamOff && navigator.mediaDevices?.getUserMedia) {
            try {
                const camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode }, audio: false });
                camTrack = camStream.getVideoTracks()[0] || null;
                if (camTrack && localStream) localStream.addTrack(camTrack);
            } catch (e) {}
        }

        if (camTrack && pc) {
            try {
                await replaceOrAddVideoTrack(camTrack, localStream);
            } catch (e) {}
        }

        renderLocalPreview();
        showToast('Berbagi layar dihentikan, kembali ke kamera.', 'info');
    }

    function stopMediaAndTimers() {
        isFinished = true;
        if (statusTimer) clearInterval(statusTimer);
        if (clockTimer) clearInterval(clockTimer);
        if (unansweredTimer) clearTimeout(unansweredTimer);
        if (statsTimer) clearInterval(statsTimer);
        if (screenStream) {
            screenStream.getTracks().forEach((t) => {
                t.onended = null;
                t.stop();
            });
            screenStream = null;
        }
        isScreenSharing = false;
        if (pc) {
            try { pc.close(); } catch (e) {}
            pc = null;
        }
        if (localStream) {
            localStream.getTracks().forEach((t) => t.stop());
            localStream = null;
        }
    }

    function cleanupAndNotify(eventType, message) {
        const finalSec = callSeconds;
        stopMediaAndTimers();
        setStatusUI('BERAKHIR', message, false);
        postBridge(eventType, { duration_seconds: finalSec, message });
    }

    async function hangupCall(notifyServer = true, reason = 'hangup') {
        if (isFinished) return;
        const finalSec = callSeconds;
        stopMediaAndTimers();
        if (notifyServer) {
            try {
                await apiJson(`/chat/video-call/${CALL_ID}/respond`, {
                    method: 'POST',
                    body: JSON.stringify({ action: 'end', duration_seconds: finalSec }),
                });
            } catch (e) {}
        }
        postBridge('call_ended', { reason, duration_seconds: finalSec });
    }

    async function bootstrap() {
        await initMedia();
        createPeerConnection();

        if (ROLE === 'caller') {
            if (INITIAL_ANSWER_SDP) {
                lastAppliedAnswer = INITIAL_ANSWER_SDP;
            }
            try {
                const offer = await pc.createOffer({ offerToReceiveAudio: true, offerToReceiveVideo: true });
                await pc.setLocalDescription(offer);
                lastAppliedOffer = encodeSdpEnvelope(offer);
                await apiJson(`/chat/video-call/${CALL_ID}/offer`, {
                    method: 'POST',
                    body: JSON.stringify({ offer_sdp: lastAppliedOffer }),
                });
            } catch (e) {
                showAlert('Gagal membuat sesi WebRTC offer.');
            }

            unansweredTimer = setTimeout(() => {
                if (!isLive && !isFinished) {
                    hangupCall(true, 'timeout');
                }
            }, 45000);
        } else {
            if (INITIAL_ANSWER_SDP) {
                // Reconnected / switched to browser after an earlier answer: initiate clean renegotiation offer
                try {
                    const offer = await pc.createOffer({ offerToReceiveAudio: true, offerToReceiveVideo: true });
                    await pc.setLocalDescription(offer);
                    lastAppliedOffer = encodeSdpEnvelope(offer);
                    await apiJson(`/chat/video-call/${CALL_ID}/offer`, {
                        method: 'POST',
                        body: JSON.stringify({ offer_sdp: lastAppliedOffer }),
                    });
                } catch (e) {}
            } else if (INITIAL_OFFER_SDP) {
                try {
                    await applyOfferAndAnswer(INITIAL_OFFER_SDP);
                } catch (e) {}
            } else {
                await apiJson(`/chat/video-call/${CALL_ID}/respond`, {
                    method: 'POST',
                    body: JSON.stringify({ action: 'accept' }),
                });
            }
        }

        await pollCallStatus();
        statusTimer = setInterval(pollCallStatus, 1200);
        statsTimer = setInterval(updateRtcDiagnostics, 2000);
    }

    async function updateRtcDiagnostics() {
        if (!pc || isFinished) return;
        let rxA = 0;
        let rxV = 0;
        let txA = 0;
        let txV = 0;
        try {
            const stats = await pc.getStats();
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

        const micOn = localStream && localStream.getAudioTracks().some((t) => t.readyState === 'live' && t.enabled);
        const iceState = pc.iceConnectionState || 'new';
        setDiagText(`ICE:${iceState} • Mic:${micOn ? 'Aktif' : 'Mati'} • TX ${txA}/${txV} • RX ${rxA}/${rxV}`, iceState);
        updateRemoteVideoVisibility();

        if (isLive && rxA === 0 && rxV === 0 && iceState === 'checking' && iceCheckingStartedAt && (Date.now() - iceCheckingStartedAt > 8000)) {
            const hint = hasTurnServer()
                ? 'Menunggu jalur media P2P/TURN...'
                : 'ICE tertahan: matikan Wi-Fi Public Firewall PC atau aktifkan TURN server (WEBRTC_TURN_URLS).';
            setStatusUI('MENYAMBUNGKAN P2P', hint, false);
        }
    }

    // ================= PINCH-TO-ZOOM & PAN FOR MAIN STAGE =================
    let zoomScale = 1;
    let panX = 0;
    let panY = 0;
    let pinchStartDist = 0;
    let pinchStartScale = 1;
    let panStartX = 0;
    let panStartY = 0;
    let lastPanX = 0;
    let lastPanY = 0;
    let lastTapTime = 0;

    function applyRemoteZoom() {
        const layer = document.getElementById('remoteZoomLayer');
        const pill = document.getElementById('zoomResetPill');
        const label = document.getElementById('zoomScaleLabel');
        if (layer) {
            layer.style.transform = `translate3d(${panX}px, ${panY}px, 0) scale(${zoomScale})`;
        }
        if (pill) {
            pill.style.display = zoomScale > 1.05 ? 'block' : 'none';
        }
        if (label) {
            label.textContent = `${zoomScale.toFixed(1)}x`;
        }
    }

    function resetRemoteZoom() {
        zoomScale = 1;
        panX = 0;
        panY = 0;
        applyRemoteZoom();
    }

    (function initStageGestures() {
        const stage = document.getElementById('callStage');
        if (!stage) return;

        function getDist(t1, t2) {
            return Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);
        }

        stage.addEventListener('touchstart', (e) => {
            if (e.target.closest('#localPip') || e.target.closest('button')) return;
            if (e.touches.length === 2) {
                pinchStartDist = getDist(e.touches[0], e.touches[1]);
                pinchStartScale = zoomScale;
            } else if (e.touches.length === 1) {
                const now = Date.now();
                if (now - lastTapTime < 280) {
                    if (zoomScale > 1.1) {
                        resetRemoteZoom();
                    } else {
                        zoomScale = 2;
                        panX = 0;
                        panY = 0;
                        applyRemoteZoom();
                    }
                    lastTapTime = 0;
                    return;
                }
                lastTapTime = now;
                if (zoomScale > 1.05) {
                    panStartX = e.touches[0].clientX;
                    panStartY = e.touches[0].clientY;
                    lastPanX = panX;
                    lastPanY = panY;
                }
            }
        }, { passive: true });

        stage.addEventListener('touchmove', (e) => {
            if (e.target.closest('#localPip') || e.target.closest('button')) return;
            if (e.touches.length === 2 && pinchStartDist > 0) {
                const dist = getDist(e.touches[0], e.touches[1]);
                zoomScale = Math.min(4, Math.max(1, pinchStartScale * (dist / pinchStartDist)));
                if (zoomScale <= 1.02) {
                    zoomScale = 1;
                    panX = 0;
                    panY = 0;
                }
                applyRemoteZoom();
            } else if (e.touches.length === 1 && zoomScale > 1.05) {
                const maxPanX = (stage.clientWidth * (zoomScale - 1)) / 2;
                const maxPanY = (stage.clientHeight * (zoomScale - 1)) / 2;
                panX = Math.max(-maxPanX, Math.min(maxPanX, lastPanX + (e.touches[0].clientX - panStartX)));
                panY = Math.max(-maxPanY, Math.min(maxPanY, lastPanY + (e.touches[0].clientY - panStartY)));
                applyRemoteZoom();
            }
        }, { passive: true });
    })();

    // ================= DRAGGABLE & MINIMIZABLE FLOATING PIP =================
    function minimizePip(e) {
        if (e) e.stopPropagation();
        const pip = document.getElementById('localPip');
        const pill = document.getElementById('pipRestorePill');
        if (pip) pip.style.display = 'none';
        if (pill) pill.style.display = 'inline-flex';
    }

    function restorePip() {
        const pip = document.getElementById('localPip');
        const pill = document.getElementById('pipRestorePill');
        if (pip) pip.style.display = 'flex';
        if (pill) pill.style.display = 'none';
    }

    (function initDraggablePip() {
        const pip = document.getElementById('localPip');
        const stage = document.getElementById('callStage');
        if (!pip || !stage) return;

        let dragging = false;
        let offsetX = 0;
        let offsetY = 0;

        function snapToCorner(left, top) {
            const stageW = stage.clientWidth;
            const stageH = stage.clientHeight;
            const pipW = pip.offsetWidth;
            const pipH = pip.offsetHeight;
            const pad = 12;

            const isRight = (left + pipW / 2) >= (stageW / 2);
            const isBottom = (top + pipH / 2) >= (stageH / 2);

            pip.style.left = isRight ? 'auto' : `${pad}px`;
            pip.style.right = isRight ? `${pad}px` : 'auto';
            pip.style.top = isBottom ? 'auto' : `${pad}px`;
            pip.style.bottom = isBottom ? `${pad + 2}px` : 'auto';
        }

        pip.addEventListener('pointerdown', (e) => {
            if (e.target.closest('.pip-min-btn')) return;
            dragging = true;
            pip.classList.add('is-dragging');
            const rect = pip.getBoundingClientRect();
            const stageRect = stage.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;
            pip.style.left = `${rect.left - stageRect.left}px`;
            pip.style.top = `${rect.top - stageRect.top}px`;
            pip.style.right = 'auto';
            pip.style.bottom = 'auto';
            try { pip.setPointerCapture(e.pointerId); } catch (err) {}
        });

        pip.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const stageRect = stage.getBoundingClientRect();
            const x = Math.max(8, Math.min(stageRect.width - pip.offsetWidth - 8, e.clientX - stageRect.left - offsetX));
            const y = Math.max(8, Math.min(stageRect.height - pip.offsetHeight - 8, e.clientY - stageRect.top - offsetY));
            pip.style.left = `${x}px`;
            pip.style.top = `${y}px`;
        });

        function finishDrag(e) {
            if (!dragging) return;
            dragging = false;
            pip.classList.remove('is-dragging');
            const stageRect = stage.getBoundingClientRect();
            const rect = pip.getBoundingClientRect();
            snapToCorner(rect.left - stageRect.left, rect.top - stageRect.top);
            try { pip.releasePointerCapture(e.pointerId); } catch (err) {}
        }

        pip.addEventListener('pointerup', finishDrag);
        pip.addEventListener('pointercancel', finishDrag);
    })();

    bootstrap();
</script>
</body>
</html>
