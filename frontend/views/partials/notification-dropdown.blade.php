<!-- ================= NOTIFICATION DROPDOWN COMPONENT ================= -->
<div class="notification-wrapper" id="notifWrapper" style="position: relative;">
    <button type="button" class="icon-btn notif-toggle-btn" id="notifToggleBtn" title="Notifikasi" onclick="toggleNotifDropdown(event)" style="position: relative; background: rgba(255,255,255,0.06); border: 1px solid var(--border-card); color: #fff; width: 38px; height: 38px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
        <i class="fas fa-bell"></i>
        @if(isset($unreadNotifsCount) && $unreadNotifsCount > 0)
            <span class="notif-badge-pill" id="notifBadgePill">
                {{ $unreadNotifsCount > 9 ? '9+' : $unreadNotifsCount }}
            </span>
        @endif
    </button>

    <!-- Dropdown Menu Box -->
    <div class="notif-dropdown-menu" id="notifDropdownMenu">
        <!-- Header -->
        <div class="notif-menu-header">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-bell text-primary" style="color: var(--primary);"></i>
                <span style="font-weight: 800; font-size: 0.95rem; letter-spacing: 0.02em;">Notifikasi &amp; Ajakan Swap</span>
            </div>
            @if(isset($unreadNotifsCount) && $unreadNotifsCount > 0)
                <button type="button" class="btn-mark-read" onclick="markAllNotifsRead(event)">
                    Tandai Dibaca
                </button>
            @endif
        </div>

        <!-- Scrollable Body -->
        <div class="notif-menu-body" id="notifMenuBody">
            <!-- 0. TANTANGAN BATTLE 1V1 MENUNGGU KONFIRMASI -->
            @if(isset($pendingBattleChallenges) && $pendingBattleChallenges->isNotEmpty())
                <div class="notif-section-title">
                    <i class="fas fa-bolt" style="color: var(--warning);"></i>
                    <span>Tantangan Duel 1v1 ({{ $pendingBattleChallenges->count() }})</span>
                </div>

                @foreach($pendingBattleChallenges as $ch)
                    <div class="notif-swap-card" id="battleChalCard-{{ $ch->id }}">
                        <div class="notif-swap-user">
                            <img src="{{ $ch->challenger->avatar ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&auto=format&fit=crop&q=80' }}" class="notif-avatar" alt="Avatar">
                            <div style="flex-grow: 1; min-width: 0;">
                                <div class="notif-user-name">{{ $ch->challenger->name ?? 'Penantang' }}</div>
                                <div class="notif-time">{{ $ch->created_at?->diffForHumans() }} • 60s/soal</div>
                            </div>
                        </div>

                        <div class="notif-swap-details">
                            <div class="notif-skill-line">
                                <span class="skill-label">Skill Duel:</span>
                                <span class="skill-val text-accent">{{ $ch->skill->name ?? 'SkillSwap' }} ({{ strtoupper($ch->skill_level ?? 'BEGINNER') }})</span>
                            </div>
                            <div class="notif-skill-line">
                                <span class="skill-label">Hadiah:</span>
                                <span class="skill-val text-primary">+65 XP Pemenang</span>
                            </div>
                        </div>

                        <div class="notif-action-row" id="battleChalActionRow-{{ $ch->id }}">
                            <button type="button" class="btn-swap-approve" onclick="respondBattleChallengeNotif({{ $ch->id }}, 'accept', this)">
                                <i class="fas fa-bolt"></i> Terima Duel
                            </button>
                            <button type="button" class="btn-swap-decline" onclick="respondBattleChallengeNotif({{ $ch->id }}, 'decline', this)">
                                <i class="fas fa-times"></i> Tolak
                            </button>
                        </div>
                    </div>
                @endforeach
            @endif

            <!-- 1. AJAKAN SWAP MENUNGGU PERSETUJUAN -->
            @if(isset($pendingSwapRequests) && $pendingSwapRequests->isNotEmpty())
                <div class="notif-section-title">
                    <i class="fas fa-handshake" style="color: var(--accent);"></i>
                    <span>Ajakan Swap Menunggu Persetujuan ({{ $pendingSwapRequests->count() }})</span>
                </div>

                @foreach($pendingSwapRequests as $req)
                    <div class="notif-swap-card" id="swapReqCard-{{ $req->id }}">
                        <div class="notif-swap-user">
                            <img src="{{ $req->requester->avatar ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&auto=format&fit=crop&q=80' }}" class="notif-avatar" alt="Avatar">
                            <div style="flex-grow: 1; min-width: 0;">
                                <div class="notif-user-name">{{ $req->requester->name }}</div>
                                <div class="notif-time">{{ $req->created_at->diffForHumans() }}</div>
                            </div>
                        </div>

                        <div class="notif-swap-details">
                            <div class="notif-skill-line">
                                <span class="skill-label">Ingin belajar:</span>
                                <span class="skill-val text-accent">{{ $req->partnerSkill->name ?? 'Skill Anda' }}</span>
                            </div>
                            <div class="notif-skill-line">
                                <span class="skill-label">Menawarkan:</span>
                                <span class="skill-val text-primary">{{ $req->requesterSkill->name ?? 'Keahlian Mitra' }}</span>
                            </div>
                            @if($req->message)
                                <div class="notif-swap-msg">
                                    &ldquo;{{ $req->message }}&rdquo;
                                </div>
                            @endif
                        </div>

                        <!-- Action Buttons -->
                        <div class="notif-action-row" id="swapActionRow-{{ $req->id }}">
                            <button type="button" class="btn-swap-approve" onclick="respondSwap({{ $req->id }}, 'accept', this)">
                                <i class="fas fa-check"></i> Setujui Swap
                            </button>
                            <button type="button" class="btn-swap-decline" onclick="respondSwap({{ $req->id }}, 'reject', this)">
                                <i class="fas fa-times"></i> Tolak
                            </button>
                        </div>
                    </div>
                @endforeach
            @endif

            <!-- 2. NOTIFIKASI AKTIVITAS LAINNYA -->
            @if(isset($userNotifications) && $userNotifications->isNotEmpty())
                <div class="notif-section-title" style="margin-top: 0.75rem;">
                    <i class="fas fa-clock" style="color: var(--text-muted);"></i>
                    <span>Riwayat Pemberitahuan</span>
                </div>

                @foreach($userNotifications as $notif)
                    <div class="notif-general-item {{ $notif->is_read ? 'is-read' : 'is-unread' }}">
                        <div class="notif-general-icon">
                            @if(str_contains($notif->title, 'Disetujui'))
                                <i class="fas fa-check-circle" style="color: var(--accent);"></i>
                            @elseif(str_contains($notif->title, 'Ditolak'))
                                <i class="fas fa-times-circle" style="color: var(--danger);"></i>
                            @else
                                <i class="fas fa-bell" style="color: var(--primary);"></i>
                            @endif
                        </div>
                        <div style="flex-grow: 1; min-width: 0;">
                            <div class="notif-item-title">{{ $notif->title }}</div>
                            <div class="notif-item-body">{{ $notif->body }}</div>
                            <div class="notif-time">{{ $notif->created_at->diffForHumans() }}</div>
                        </div>
                        @if(! $notif->is_read)
                            <span class="unread-dot"></span>
                        @endif
                    </div>
                @endforeach
            @endif

            <!-- Empty State -->
            @if((!isset($pendingBattleChallenges) || $pendingBattleChallenges->isEmpty()) && (!isset($pendingSwapRequests) || $pendingSwapRequests->isEmpty()) && (!isset($userNotifications) || $userNotifications->isEmpty()))
                <div class="notif-empty-state">
                    <div class="notif-empty-icon">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <div class="notif-empty-title">Belum Ada Notifikasi</div>
                    <div class="notif-empty-desc">Ajakan swap skill baru dan aktivitas akun kamu akan muncul di sini.</div>
                </div>
            @endif
        </div>
    </div>
</div>

@include('partials.level-up-celebration')

<style>
/* ================= NOTIFICATION DROPDOWN STYLES ================= */
.notif-badge-pill {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ff5c7a;
    color: #fff;
    font-size: 0.68rem;
    font-weight: 800;
    min-width: 18px;
    height: 18px;
    border-radius: 999px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    box-shadow: 0 2px 6px rgba(255, 92, 122, 0.45);
    border: 2px solid var(--bg-main, #0c0822);
}

.notif-dropdown-menu {
    display: none;
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    width: 380px;
    max-width: 90vw;
    background: #15103a;
    border: 1px solid rgba(124, 92, 255, 0.28);
    border-radius: 16px;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.65), 0 0 20px rgba(124, 92, 255, 0.15);
    z-index: 1000;
    backdrop-filter: blur(14px);
    overflow: hidden;
    animation: fadeInSlide 0.2s ease-out;
}

@keyframes fadeInSlide {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}

.notif-menu-header {
    padding: 0.9rem 1.15rem;
    background: rgba(255, 255, 255, 0.03);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.btn-mark-read {
    background: transparent;
    border: none;
    color: var(--primary, #7c5cff);
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: underline;
    transition: opacity 0.2s;
}
.btn-mark-read:hover { opacity: 0.8; }

.notif-menu-body {
    max-height: 440px;
    overflow-y: auto;
    padding: 0.75rem 0.9rem;
}

.notif-menu-body::-webkit-scrollbar {
    width: 5px;
}
.notif-menu-body::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.12);
    border-radius: 10px;
}

.notif-section-title {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted, #8e8bb3);
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

/* Swap Card */
.notif-swap-card {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(124, 92, 255, 0.2);
    border-radius: 14px;
    padding: 0.85rem;
    margin-bottom: 0.75rem;
    transition: border-color 0.2s;
}
.notif-swap-card:hover {
    border-color: rgba(124, 92, 255, 0.45);
}

.notif-swap-user {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 0.6rem;
}
.notif-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid rgba(255, 255, 255, 0.2);
}
.notif-user-name {
    font-size: 0.88rem;
    font-weight: 700;
    color: #fff;
}
.notif-time {
    font-size: 0.7rem;
    color: var(--text-muted, #8e8bb3);
}

.notif-swap-details {
    background: rgba(0, 0, 0, 0.22);
    border-radius: 8px;
    padding: 0.55rem 0.75rem;
    margin-bottom: 0.65rem;
    font-size: 0.78rem;
}
.notif-skill-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.25rem;
}
.skill-label { color: var(--text-muted, #8e8bb3); }
.skill-val { font-weight: 700; text-align: right; }
.text-accent { color: #2fd8a0; }
.text-primary { color: #a78bfa; }

.notif-swap-msg {
    margin-top: 0.4rem;
    padding-top: 0.4rem;
    border-top: 1px dashed rgba(255, 255, 255, 0.08);
    font-style: italic;
    color: #cbd5e1;
    font-size: 0.75rem;
    line-height: 1.35;
}

/* Action Buttons */
.notif-action-row {
    display: flex;
    gap: 0.5rem;
}
.btn-swap-approve {
    flex: 1;
    background: linear-gradient(135deg, #2fd8a0, #059669);
    border: none;
    color: #fff;
    padding: 0.45rem 0.65rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.78rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    transition: filter 0.2s;
}
.btn-swap-approve:hover { filter: brightness(1.1); }

.btn-swap-decline {
    flex: 1;
    background: rgba(255, 92, 122, 0.12);
    border: 1px solid rgba(255, 92, 122, 0.3);
    color: #ff5c7a;
    padding: 0.45rem 0.65rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.78rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    transition: background 0.2s;
}
.btn-swap-decline:hover { background: rgba(255, 92, 122, 0.2); }

/* General Notification Item */
.notif-general-item {
    display: flex;
    gap: 0.65rem;
    align-items: flex-start;
    padding: 0.6rem 0.65rem;
    border-radius: 10px;
    margin-bottom: 0.35rem;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid transparent;
    transition: background 0.2s;
}
.notif-general-item.is-unread {
    background: rgba(124, 92, 255, 0.08);
    border-color: rgba(124, 92, 255, 0.2);
}
.notif-general-icon {
    font-size: 1rem;
    margin-top: 2px;
}
.notif-item-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 2px;
}
.notif-item-body {
    font-size: 0.75rem;
    color: var(--text-muted, #8e8bb3);
    line-height: 1.35;
    margin-bottom: 3px;
}
.unread-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #ff5c7a;
    margin-top: 6px;
    flex-shrink: 0;
}

/* Empty State */
.notif-empty-state {
    text-align: center;
    padding: 2.2rem 1.5rem;
}
.notif-empty-icon {
    font-size: 2.5rem;
    color: rgba(255, 255, 255, 0.15);
    margin-bottom: 0.75rem;
}
.notif-empty-title {
    font-size: 0.95rem;
    font-weight: 800;
    color: #fff;
    margin-bottom: 0.3rem;
}
.notif-empty-desc {
    font-size: 0.78rem;
    color: var(--text-muted, #8e8bb3);
    line-height: 1.4;
}
</style>

<script>
/* ================= NOTIFICATION DROPDOWN JAVASCRIPT ================= */
function toggleNotifDropdown(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('notifDropdownMenu');
    if (!menu) return;
    const isShowing = menu.style.display === 'block';
    menu.style.display = isShowing ? 'none' : 'block';
}

// Close when clicking outside
document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('notifWrapper');
    const menu = document.getElementById('notifDropdownMenu');
    if (menu && wrapper && !wrapper.contains(e.target)) {
        menu.style.display = 'none';
    }
});

// Respond to Swap (Accept / Reject)
async function respondSwap(swapId, action, btnEl) {
    const actionRow = document.getElementById(`swapActionRow-${swapId}`);
    if (!actionRow) return;

    const originalHtml = actionRow.innerHTML;
    actionRow.innerHTML = `<span style="font-size: 0.78rem; color: #fbbf24; font-weight: 700;"><i class="fas fa-spinner fa-spin mr-1"></i> Memproses...</span>`;

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
        || '{{ csrf_token() }}';

    try {
        const response = await fetch(`/swaps/${swapId}/${action}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({})
        });

        const data = await response.json();

        if (response.ok && data.status === 'success') {
            if (action === 'accept') {
                actionRow.innerHTML = `
                    <div style="background: rgba(47, 216, 160, 0.15); border: 1px solid rgba(47, 216, 160, 0.35); border-radius: 8px; padding: 0.5rem; text-align: center; width: 100%;">
                        <div style="color: #2fd8a0; font-weight: 800; font-size: 0.8rem; margin-bottom: 0.25rem;">
                            <i class="fas fa-check-circle"></i> Swap Berhasil Disetujui!
                        </div>
                        <a href="{{ route('user.chat') }}" style="display: inline-block; background: var(--primary, #7c5cff); color: #fff; text-decoration: none; font-size: 0.74rem; font-weight: 700; padding: 0.3rem 0.75rem; border-radius: 6px; margin-top: 3px;">
                            <i class="fas fa-comments"></i> Buka Chat Sekarang
                        </a>
                    </div>
                `;
            } else {
                actionRow.innerHTML = `
                    <div style="background: rgba(255, 92, 122, 0.12); border: 1px solid rgba(255, 92, 122, 0.3); border-radius: 8px; padding: 0.45rem; text-align: center; width: 100%; color: #ff5c7a; font-size: 0.78rem; font-weight: 700;">
                        <i class="fas fa-times-circle"></i> Ajakan Swap Ditolak
                    </div>
                `;
            }

            // Decrement badge count
            const badge = document.getElementById('notifBadgePill');
            if (badge) {
                let current = parseInt(badge.textContent.trim()) || 1;
                current--;
                if (current <= 0) {
                    badge.remove();
                } else {
                    badge.textContent = current;
                }
            }
        } else {
            actionRow.innerHTML = originalHtml;
            alert(data.message || 'Gagal memproses permintaan swap.');
        }
    } catch (err) {
        actionRow.innerHTML = originalHtml;
        console.error(err);
        alert('Terjadi kendala jaringan saat memproses permintaan.');
    }
}

// Respond to Incoming Direct Battle Challenge (Bell Notification)
async function respondBattleChallengeNotif(challengeId, action, btnEl) {
    const actionRow = document.getElementById(`battleChalActionRow-${challengeId}`);
    if (!actionRow) return;
    const originalHtml = actionRow.innerHTML;
    actionRow.innerHTML = `<div style="text-align:center; width:100%; font-size:0.78rem; color:var(--text-muted); padding:0.4rem;">Memproses...</div>`;

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    try {
        const res = await fetch(`/battle/challenges/${challengeId}/respond`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ action }),
        });
        const data = await res.json();
        if (res.ok && data.status === 'success') {
            if (action === 'accept' && data.data && data.data.battle) {
                const bId = data.data.battle.id;
                window.location.href = `/battle?battle_id=${bId}`;
                return;
            }
            actionRow.innerHTML = `
                <div style="background: rgba(255, 92, 122, 0.12); border: 1px solid rgba(255, 92, 122, 0.3); border-radius: 8px; padding: 0.45rem; text-align: center; width: 100%; color: #ff5c7a; font-size: 0.78rem; font-weight: 700;">
                    <i class="fas fa-times-circle"></i> Tantangan Duel Ditolak
                </div>
            `;
        } else {
            actionRow.innerHTML = originalHtml;
            alert(data.message || 'Gagal merespons tantangan duel.');
        }
    } catch (err) {
        actionRow.innerHTML = originalHtml;
        alert('Terjadi kesalahan jaringan.');
    }
}

// Mark All Notifications Read
async function markAllNotifsRead(e) {
    if (e) e.stopPropagation();
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
        || '{{ csrf_token() }}';

    try {
        await fetch('{{ route('user.notifications.markAllRead') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            }
        });

        // Hide badge and unread dots
        const badge = document.getElementById('notifBadgePill');
        if (badge) badge.remove();
        document.querySelectorAll('.unread-dot').forEach(el => el.remove());
        document.querySelectorAll('.notif-general-item.is-unread').forEach(el => {
            el.classList.remove('is-unread');
            el.classList.add('is-read');
        });
    } catch (err) {
        console.error(err);
    }
}

// Live Polling for Incoming Swap Confirmations, Challenges & Notifications on Web
(function initLiveWebNotifPoller() {
    let lastNotifSignature = '';
    let knownPendingSwapIds = new Set(@json(isset($pendingSwapRequests) ? $pendingSwapRequests->pluck('id') : []));
    let knownPendingChalIds = new Set(@json(isset($pendingBattleChallenges) ? $pendingBattleChallenges->pluck('id') : []));

    function escHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[s]));
    }

    function showLiveSwapToast(title, body) {
        let toast = document.getElementById('liveIncomingSwapToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'liveIncomingSwapToast';
            toast.style.cssText = 'position:fixed;top:76px;right:20px;z-index:9998;width:330px;max-width:90vw;background:#191244;border:1.5px solid #2fd8a0;border-radius:14px;padding:12px 14px;box-shadow:0 16px 36px rgba(0,0,0,0.65);color:#fff;cursor:pointer;';
            toast.onclick = function() {
                toast.style.display = 'none';
                const menu = document.getElementById('notifDropdownMenu');
                if (menu) menu.classList.add('show');
            };
            document.body.appendChild(toast);
        }
        toast.innerHTML = `
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                <i class="fas fa-handshake" style="color:#2fd8a0;"></i>
                <strong style="font-size:0.86rem;color:#2fd8a0;">${escHtml(title)}</strong>
            </div>
            <div style="font-size:0.78rem;color:#d6d1f0;line-height:1.4;margin-bottom:6px;">${escHtml(body)}</div>
            <div style="font-size:0.72rem;font-weight:800;color:#c4b5fd;">Klik untuk Konfirmasi (Setujui / Tolak) →</div>
        `;
        toast.style.display = 'block';
        setTimeout(() => { if (toast) toast.style.display = 'none'; }, 7000);
    }

    async function pollNotificationsNow() {
        try {
            const res = await fetch('{{ route('user.notifications.poll') }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            if (!json || json.status !== 'success') return;

            const unreadCount = Number(json.unread_count || 0);
            const pendingSwaps = Array.isArray(json.pending_swaps) ? json.pending_swaps : [];
            const pendingChallenges = Array.isArray(json.pending_challenges) ? json.pending_challenges : [];
            const notifs = Array.isArray(json.notifications) ? json.notifications : [];

            // Detect brand-new incoming swap request
            pendingSwaps.forEach(sw => {
                if (!knownPendingSwapIds.has(sw.id)) {
                    knownPendingSwapIds.add(sw.id);
                    const reqName = sw.requester?.name || 'Rekan Komunitas';
                    const pSkill = sw.partner_skill?.name || 'Skill Anda';
                    const rSkill = sw.requester_skill?.name || 'Skill Mitra';
                    showLiveSwapToast('Ajakan Swap Baru Masuk! 🤝', `${reqName} ingin belajar ${pSkill} dan menawarkan ${rSkill}.`);
                }
            });
            pendingChallenges.forEach(ch => {
                if (!knownPendingChalIds.has(ch.id)) {
                    knownPendingChalIds.add(ch.id);
                    showLiveSwapToast('Tantangan Duel 1v1 Masuk! ⚔️', `${ch.challenger?.name || 'Penantang'} menantangmu berduel ${ch.skill?.name || ''}.`);
                }
            });

            // Sync Bell Badge
            const toggleBtn = document.getElementById('notifToggleBtn');
            let badge = document.getElementById('notifBadgePill');
            if (unreadCount > 0) {
                if (!badge && toggleBtn) {
                    badge = document.createElement('span');
                    badge.className = 'notif-badge-pill';
                    badge.id = 'notifBadgePill';
                    toggleBtn.appendChild(badge);
                }
                if (badge) badge.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
            } else if (badge) {
                badge.remove();
            }

            // Update dropdown body only if content changed and user isn't mid-click
            const sig = JSON.stringify({
                s: pendingSwaps.map(x => x.id),
                c: pendingChallenges.map(x => x.id),
                n: notifs.slice(0, 10).map(x => `${x.id}:${x.is_read}`),
            });
            if (sig === lastNotifSignature) return;
            lastNotifSignature = sig;

            const bodyEl = document.getElementById('notifMenuBody');
            if (!bodyEl) return;

            let html = '';
            if (pendingChallenges.length > 0) {
                html += `<div class="notif-section-title"><i class="fas fa-bolt" style="color: var(--warning);"></i><span>Tantangan Duel 1v1 (${pendingChallenges.length})</span></div>`;
                pendingChallenges.forEach(ch => {
                    const av = escHtml(ch.challenger?.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100');
                    html += `
                        <div class="notif-swap-card" id="battleChalCard-${ch.id}">
                            <div class="notif-swap-user">
                                <img src="${av}" class="notif-avatar" alt="Avatar">
                                <div style="flex-grow:1;min-width:0;">
                                    <div class="notif-user-name">${escHtml(ch.challenger?.name || 'Penantang')}</div>
                                    <div class="notif-time">Baru saja • 60s/soal</div>
                                </div>
                            </div>
                            <div class="notif-swap-details">
                                <div class="notif-skill-line"><span class="skill-label">Skill Duel:</span><span class="skill-val text-accent">${escHtml(ch.skill?.name || 'SkillSwap')}</span></div>
                            </div>
                            <div class="notif-action-row" id="battleChalActionRow-${ch.id}">
                                <button type="button" class="btn-swap-approve" onclick="respondBattleChallengeNotif(${ch.id}, 'accept', this)"><i class="fas fa-bolt"></i> Terima Duel</button>
                                <button type="button" class="btn-swap-decline" onclick="respondBattleChallengeNotif(${ch.id}, 'decline', this)"><i class="fas fa-times"></i> Tolak</button>
                            </div>
                        </div>`;
                });
            }

            if (pendingSwaps.length > 0) {
                html += `<div class="notif-section-title"><i class="fas fa-handshake" style="color: var(--accent);"></i><span>Ajakan Swap Menunggu Persetujuan (${pendingSwaps.length})</span></div>`;
                pendingSwaps.forEach(req => {
                    const av = escHtml(req.requester?.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100');
                    html += `
                        <div class="notif-swap-card" id="swapReqCard-${req.id}">
                            <div class="notif-swap-user">
                                <img src="${av}" class="notif-avatar" alt="Avatar">
                                <div style="flex-grow:1;min-width:0;">
                                    <div class="notif-user-name">${escHtml(req.requester?.name || 'Partner')}</div>
                                    <div class="notif-time">Menunggu konfirmasi kamu</div>
                                </div>
                            </div>
                            <div class="notif-swap-details">
                                <div class="notif-skill-line"><span class="skill-label">Ingin belajar:</span><span class="skill-val text-accent">${escHtml(req.partner_skill?.name || 'Skill Anda')}</span></div>
                                <div class="notif-skill-line"><span class="skill-label">Menawarkan:</span><span class="skill-val text-primary">${escHtml(req.requester_skill?.name || 'Keahlian Mitra')}</span></div>
                                ${req.message ? `<div class="notif-swap-msg">&ldquo;${escHtml(req.message)}&rdquo;</div>` : ''}
                            </div>
                            <div class="notif-action-row" id="swapActionRow-${req.id}">
                                <button type="button" class="btn-swap-approve" onclick="respondSwap(${req.id}, 'accept', this)"><i class="fas fa-check"></i> Setujui Swap</button>
                                <button type="button" class="btn-swap-decline" onclick="respondSwap(${req.id}, 'reject', this)"><i class="fas fa-times"></i> Tolak</button>
                            </div>
                        </div>`;
                });
            }

            if (notifs.length > 0) {
                html += `<div class="notif-section-title" style="margin-top:0.75rem;"><i class="fas fa-clock" style="color:var(--text-muted);"></i><span>Riwayat Pemberitahuan</span></div>`;
                notifs.forEach(n => {
                    html += `
                        <div class="notif-general-item ${n.is_read ? 'is-read' : 'is-unread'}">
                            <div class="notif-general-icon"><i class="fas fa-bell" style="color: var(--primary);"></i></div>
                            <div style="flex-grow:1;min-width:0;">
                                <div class="notif-item-title">${escHtml(n.title)}</div>
                                <div class="notif-item-body">${escHtml(n.body)}</div>
                            </div>
                            ${!n.is_read ? '<span class="unread-dot"></span>' : ''}
                        </div>`;
                });
            }

            if (!html) {
                html = `<div class="notif-empty-state"><div class="notif-empty-icon"><i class="fas fa-bell-slash"></i></div><div class="notif-empty-title">Belum Ada Notifikasi</div><div class="notif-empty-desc">Ajakan swap skill baru dan aktivitas akun kamu akan muncul di sini.</div></div>`;
            }

            bodyEl.innerHTML = html;
        } catch (err) {}
    }

    setInterval(pollNotificationsNow, 4000);
})();
</script>

