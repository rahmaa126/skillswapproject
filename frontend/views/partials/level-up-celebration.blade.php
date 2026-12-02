<!-- ================= GLOBAL LEVEL UP CELEBRATION MODAL & ANIMATION ================= -->
<div id="levelUpOverlay" style="display:none; position:fixed; inset:0; background:rgba(8,5,24,0.86); backdrop-filter:blur(8px); z-index:9999; align-items:center; justify-content:center; padding:1.25rem;">
    <div class="lvlup-card">
        <div class="lvlup-confetti-layer" id="lvlUpConfettiLayer"></div>
        <div class="lvlup-badge-ring">
            <span class="lvlup-star">⭐</span>
            <span class="lvlup-num" id="lvlUpNewNum">2</span>
        </div>
        <div class="lvlup-pill">LEVEL UP! NAIK TINGKAT</div>
        <h2 class="lvlup-title" id="lvlUpTitleText">Selamat Naik ke Level 2!</h2>
        <p class="lvlup-desc" id="lvlUpDescText">
            Kerja kerasmu membuahkan hasil! Kamu naik level dan berhak mendapatkan tambahan XP bonus.
        </p>
        <div class="lvlup-bonus-box">
            <i class="fas fa-bolt" style="color:#f5b942;"></i>
            <span id="lvlUpBonusText">+50 XP Bonus Naik Level</span>
        </div>
        <button type="button" class="lvlup-cta-btn" onclick="dismissLevelUpOverlay()">
            <i class="fas fa-check-circle"></i> Keren! Lanjutkan
        </button>
    </div>
</div>

<style>
.lvlup-card {
    position: relative;
    overflow: hidden;
    width: 100%;
    max-width: 420px;
    background: linear-gradient(160deg, #1b1448 0%, #110c30 100%);
    border: 1.5px solid rgba(124, 92, 255, 0.55);
    border-radius: 24px;
    padding: 2.25rem 1.75rem 1.85rem;
    text-align: center;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65), 0 0 40px rgba(124, 92, 255, 0.35);
    animation: lvlUpPopIn 0.45s cubic-bezier(0.22, 1.28, 0.36, 1) forwards;
}
@keyframes lvlUpPopIn {
    0% { opacity: 0; transform: scale(0.72) translateY(20px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
.lvlup-confetti-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
}
.lvlup-confetti-piece {
    position: absolute;
    top: -14px;
    width: 9px;
    height: 14px;
    border-radius: 3px;
    animation: lvlUpFall 2.6s linear infinite;
}
@keyframes lvlUpFall {
    0% { transform: translateY(-10px) rotate(0deg); opacity: 1; }
    100% { transform: translateY(420px) rotate(540deg); opacity: 0; }
}
.lvlup-badge-ring {
    width: 96px;
    height: 96px;
    margin: 0 auto 1rem;
    border-radius: 50%;
    background: linear-gradient(135deg, #f5b942, #ec4899, #7c5cff);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 32px rgba(245, 185, 66, 0.55);
    animation: lvlUpPulse 1.6s ease-in-out infinite alternate;
    position: relative;
    z-index: 2;
}
@keyframes lvlUpPulse {
    from { transform: scale(1); }
    to { transform: scale(1.07); }
}
.lvlup-star { font-size: 1.15rem; line-height: 1; }
.lvlup-num { font-size: 2.15rem; font-weight: 900; color: #fff; line-height: 1.05; }
.lvlup-pill {
    display: inline-block;
    padding: 0.25rem 0.85rem;
    border-radius: 999px;
    background: rgba(47, 216, 160, 0.16);
    border: 1px solid rgba(47, 216, 160, 0.45);
    color: #2fd8a0;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    margin-bottom: 0.65rem;
}
.lvlup-title {
    color: #fff;
    font-size: 1.4rem;
    font-weight: 900;
    margin-bottom: 0.45rem;
}
.lvlup-desc {
    color: #b7b1db;
    font-size: 0.88rem;
    line-height: 1.5;
    margin-bottom: 1.15rem;
}
.lvlup-bonus-box {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(245, 185, 66, 0.14);
    border: 1px solid rgba(245, 185, 66, 0.42);
    color: #fcd34d;
    font-weight: 800;
    font-size: 0.92rem;
    padding: 0.55rem 1.15rem;
    border-radius: 999px;
    margin-bottom: 1.35rem;
}
.lvlup-cta-btn {
    width: 100%;
    padding: 0.82rem 1.2rem;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #2fd8a0, #16a34a);
    color: #091318;
    font-weight: 900;
    font-size: 0.95rem;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(47, 216, 160, 0.35);
}
</style>

@php
    $sessionLevelUp = session('level_up_event');
    $dbLevelUpNotif = (! $sessionLevelUp && isset($pendingLevelUpNotif) && $pendingLevelUpNotif) ? $pendingLevelUpNotif : null;
    $initialLevelUpPayload = $sessionLevelUp ?: ($dbLevelUpNotif ? [
        'notification_id' => $dbLevelUpNotif->id,
        'new_level' => (int) ($dbLevelUpNotif->reference_id ?: ($user->level ?? 2)),
        'bonus_xp' => 50,
        'title' => $dbLevelUpNotif->title,
        'body' => $dbLevelUpNotif->body,
    ] : null);
@endphp

<script>
let activeLevelUpNotifId = null;

window.triggerLevelUpCelebration = function(evt) {
    if (!evt) return;
    activeLevelUpNotifId = evt.notification_id || null;
    const overlay = document.getElementById('levelUpOverlay');
    if (!overlay) return;

    const newLvl = evt.new_level || 2;
    const bonusXp = evt.bonus_xp || 50;
    document.getElementById('lvlUpNewNum').textContent = String(newLvl);
    document.getElementById('lvlUpTitleText').textContent = evt.title || `Selamat Naik ke Level ${newLvl}!`;
    document.getElementById('lvlUpDescText').textContent = evt.body || `Progresmu luar biasa! Kamu naik ke Level ${newLvl} dan mendapatkan tambahan bonus XP.`;
    document.getElementById('lvlUpBonusText').textContent = `+${bonusXp} XP Bonus Naik Level`;

    const layer = document.getElementById('lvlUpConfettiLayer');
    if (layer) {
        layer.innerHTML = '';
        const colors = ['#f5b942', '#2fd8a0', '#7c5cff', '#ec4899', '#38bdf8'];
        for (let i = 0; i < 24; i++) {
            const p = document.createElement('div');
            p.className = 'lvlup-confetti-piece';
            p.style.left = `${(i * 4.2) % 98}%`;
            p.style.background = colors[i % colors.length];
            p.style.animationDelay = `${(i % 7) * 0.18}s`;
            layer.appendChild(p);
        }
    }

    overlay.style.display = 'flex';
};

window.dismissLevelUpOverlay = async function() {
    const overlay = document.getElementById('levelUpOverlay');
    if (overlay) overlay.style.display = 'none';
    if (activeLevelUpNotifId) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
        try {
            await fetch(`/notifications/${activeLevelUpNotifId}/read`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            });
        } catch (e) {}
        activeLevelUpNotifId = null;
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const initialLvlEvt = @json($initialLevelUpPayload);
    if (initialLvlEvt) {
        window.triggerLevelUpCelebration(initialLvlEvt);
    }
});
</script>
