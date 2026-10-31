@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')

<!-- Banner Status Server REST API (Reference Style: Mint Green Transparent) -->
<div class="alert-mint-banner alert alert-dismissible fade show" role="alert">
    <div class="d-flex align-items-center">
        <div class="alert-mint-icon">
            <i class="fas fa-check"></i>
        </div>
        <div>
            <strong class="text-white">Server REST API Aktif!</strong>
            <span class="text-muted ml-2">
                Terhubung ke endpoint <code class="px-2 py-1 rounded" style="background: rgba(0,0,0,0.3); color: var(--accent); font-size: 0.85rem;">http://192.168.1.4:8000/api/v1</code> &bull; Siap melayani client mobile React Native.
            </span>
        </div>
    </div>
    <button type="button" class="alert-mint-close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>

<!-- 8 Kartu Statistik (Grid 4 Kolom Responsive) -->
<div class="stat-card-grid">
    <!-- Card 1: Total Pengguna -->
    <a href="{{ url('/admin/users') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">TOTAL PENGGUNA</div>
            <div class="stat-card-number">{{ number_format($stats['total_users']) }}</div>
            <p class="stat-card-desc">Pengguna terdaftar aktif</p>
        </div>
        <div class="stat-card-icon icon-box-purple">
            <i class="fas fa-users"></i>
        </div>
    </a>

    <!-- Card 2: Sesi Swap Aktif -->
    <a href="{{ url('/admin/swaps') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">SESI SWAP AKTIF</div>
            <div class="stat-card-number">{{ number_format($stats['active_swaps']) }}</div>
            <p class="stat-card-desc">Pertukaran berlangsung</p>
        </div>
        <div class="stat-card-icon icon-box-mint">
            <i class="fas fa-arrows-rotate"></i>
        </div>
    </a>

    <!-- Card 3: Pertukaran Selesai -->
    <a href="{{ url('/admin/swaps') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">PERTUKARAN SELESAI</div>
            <div class="stat-card-number">{{ number_format($stats['completed_swaps']) }}</div>
            <p class="stat-card-desc">Transfer ilmu sukses</p>
        </div>
        <div class="stat-card-icon icon-box-blue">
            <i class="fas fa-handshake"></i>
        </div>
    </a>

    <!-- Card 4: 1v1 Battle Arena -->
    <a href="{{ url('/admin/battles') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">1V1 BATTLE ARENA</div>
            <div class="stat-card-number">{{ number_format($stats['total_battles']) }}</div>
            <p class="stat-card-desc">Duel kuis skill terekam</p>
        </div>
        <div class="stat-card-icon icon-box-red">
            <i class="fas fa-gamepad"></i>
        </div>
    </a>

    <!-- Card 5: XP Didistribusikan -->
    <a href="{{ url('/admin/xp-transactions') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">XP DIDISTRIBUSIKAN</div>
            <div class="stat-card-number">{{ number_format($stats['total_xp_awarded']) }}</div>
            <p class="stat-card-desc">Total poin reward komunitas</p>
        </div>
        <div class="stat-card-icon icon-box-yellow">
            <i class="fas fa-bolt"></i>
        </div>
    </a>

    <!-- Card 6: Keahlian Tersedia -->
    <a href="{{ url('/admin/skills') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">KEAHLIAN TERSEDIA</div>
            <div class="stat-card-number">{{ number_format($stats['total_skills']) }}</div>
            <p class="stat-card-desc">Skill aktif di katalog</p>
        </div>
        <div class="stat-card-icon icon-box-deeppurple">
            <i class="fas fa-graduation-cap"></i>
        </div>
    </a>

    <!-- Card 7: Pertemuan & Video Call -->
    <a href="{{ url('/admin/meetings') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">VIDEO CALL & PERTEMUAN</div>
            <div class="stat-card-number">{{ number_format($stats['total_meetings']) }}</div>
            <p class="stat-card-desc">Jadwal tatap muka live</p>
        </div>
        <div class="stat-card-icon icon-box-orange">
            <i class="fas fa-video"></i>
        </div>
    </a>

    <!-- Card 8: Laporan Terbuka -->
    <a href="{{ url('/admin/reports') }}" class="stat-card">
        <div class="stat-card-content">
            <div class="stat-card-label">LAPORAN TERBUKA</div>
            <div class="stat-card-number">{{ number_format($stats['pending_reports']) }}</div>
            <p class="stat-card-desc">Perlu tindakan moderasi</p>
        </div>
        <div class="stat-card-icon icon-box-gray">
            <i class="fas fa-shield-halved"></i>
        </div>
    </a>
</div>

<!-- Baris Utama: Tabel Aktivitas & Leaderboard XP -->
<div class="row">
    <!-- Kolom Kiri: Tabel Battle & Swap Sesi -->
    <div class="col-lg-7">
        
        <!-- Tabel Pertandingan 1v1 Battle Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-gamepad" style="color: var(--primary);"></i> Pertandingan 1v1 Battle Terbaru
                </h3>
                <a href="{{ url('/admin/battles') }}" class="btn btn-sm btn-outline-primary">
                    Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Skill & Tier</th>
                            <th>Pemain 1</th>
                            <th>Pemain 2</th>
                            <th>Skor</th>
                            <th>Hasil / Pemenang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBattles as $b)
                            <tr>
                                <td>
                                    <span class="pill-badge pill-muted">{{ $b->skill->name ?? 'Skill' }}</span>
                                    <span class="pill-badge pill-purple ml-1">Tier {{ $b->tier }}</span>
                                </td>
                                <td>
                                    <strong class="text-white">{{ $b->player1->name }}</strong>
                                </td>
                                <td>
                                    <strong class="text-white">{{ $b->player2->name }}</strong>
                                </td>
                                <td>
                                    <span class="pill-badge pill-blue">{{ $b->player1_score }}</span>
                                    <span class="text-muted mx-1">vs</span>
                                    <span class="pill-badge pill-muted">{{ $b->player2_score }}</span>
                                </td>
                                <td>
                                    @if($b->winner)
                                        <span class="pill-badge pill-mint">
                                            <i class="fas fa-trophy mr-1"></i> {{ $b->winner->name }}
                                        </span>
                                    @elseif($b->result === 'draw')
                                        <span class="pill-badge pill-yellow">Seri (Draw)</span>
                                    @else
                                        <span class="pill-badge pill-blue">Berlangsung</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas 1v1 battle terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Sesi Pertukaran Skill Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-arrows-rotate" style="color: var(--accent);"></i> Sesi Pertukaran Skill Terbaru
                </h3>
                <a href="{{ url('/admin/swaps') }}" class="btn btn-sm btn-outline-success">
                    Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pemohon (A)</th>
                            <th>Partner (B)</th>
                            <th>Skill Ditukar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSwaps as $s)
                            <tr>
                                <td>
                                    <strong class="d-block text-white">{{ $s->requester->name }}</strong>
                                    <small class="text-muted"><i class="fas fa-book-open mr-1"></i> {{ $s->requesterSkill->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <strong class="d-block text-white">{{ $s->partner->name }}</strong>
                                    <small class="text-muted"><i class="fas fa-graduation-cap mr-1"></i> {{ $s->partnerSkill->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="pill-badge pill-blue">
                                        <i class="fas fa-exchange-alt mr-1"></i> 2 Sesi
                                    </span>
                                </td>
                                <td>
                                    @if($s->status === 'completed')
                                        <span class="pill-badge pill-mint">
                                            <i class="fas fa-check-circle mr-1"></i> Selesai
                                        </span>
                                    @elseif($s->status === 'accepted')
                                        <span class="pill-badge pill-blue">
                                            <i class="fas fa-handshake mr-1"></i> Accepted
                                        </span>
                                    @elseif($s->status === 'pending')
                                        <span class="pill-badge pill-yellow">
                                            <i class="fas fa-clock mr-1"></i> Pending
                                        </span>
                                    @else
                                        <span class="pill-badge pill-muted">{{ ucfirst($s->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada sesi pertukaran aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Kolom Kanan: Top Leaderboard XP & Status REST API Server -->
    <div class="col-lg-5">
        
        <!-- Top Leaderboard XP -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-crown text-warning mr-2"></i> Top Leaderboard XP
                </h3>
                <span class="pill-badge pill-yellow" style="font-size: 0.7rem;">Top 5 Global</span>
            </div>
            <div class="card-body p-0">
                <ul class="leaderboard-list">
                    @foreach($topUsers as $index => $u)
                        <li class="leaderboard-item {{ $index === 0 ? 'rank-badge-first' : '' }}">
                            <div class="leaderboard-rank">
                                @if($index === 0) 🥇 @elseif($index === 1) 🥈 @elseif($index === 2) 🥉 @else #{{ $index + 1 }} @endif
                            </div>
                            <img src="{{ $u->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($u->name) }}" alt="{{ $u->name }}" class="leaderboard-avatar">
                            <div class="leaderboard-info">
                                <span class="leaderboard-name">{{ $u->name }}</span>
                                <div class="leaderboard-sub">
                                    <span class="pill-badge pill-purple py-0 px-2" style="font-size: 0.68rem;">Tier {{ $u->xp_tier }}</span>
                                    <span class="text-muted">&bull;</span>
                                    <span style="color: var(--danger); font-weight: 700;">
                                        <i class="fas fa-fire mr-1"></i> {{ $u->streak_count }} Hari
                                    </span>
                                </div>
                            </div>
                            <div>
                                <span class="pill-badge pill-yellow">
                                    <i class="fas fa-bolt mr-1"></i> {{ number_format($u->xp) }} XP
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-footer text-center">
                <a href="{{ url('/admin/laporan/leaderboard') }}" class="font-weight-bold" style="color: var(--primary); text-decoration: none;">
                    Buka Laporan Leaderboard Lengkap <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>

        <!-- Status REST API Server Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-server text-info mr-2"></i> Status REST API Server
                </h3>
                <span class="pill-badge pill-mint">
                    <span class="status-dot-pulse"></span> Online
                </span>
            </div>
            <div class="card-body">
                <div class="p-3 rounded mb-3" style="background: rgba(15, 11, 36, 0.7); border: 1px solid var(--border-card);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted font-weight-bold text-uppercase">Gateway Address</small>
                        <span class="badge badge-success px-2 py-1" style="font-size: 0.68rem;">READY</span>
                    </div>
                    <code class="d-block text-white" style="font-family: 'JetBrains Mono', monospace; font-size: 0.95rem;">
                        http://192.168.1.4:8000/api/v1
                    </code>
                </div>

                <div class="p-3 rounded mb-3" style="background: rgba(124, 92, 255, 0.05); border: 1px solid var(--primary-border);">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-mobile-screen-button mr-2" style="color: var(--primary);"></i>
                        <strong class="text-white">Aplikasi Mobile React Native (Expo)</strong>
                    </div>
                    <p class="text-muted small mb-0">
                        Folder <code>mobileskillswapproject</code> terhubung langsung via REST API dengan autentikasi Bearer token, matchmaking 1v1 battle, dan integrasi video call.
                    </p>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#modalApiPlayground">
                        <i class="fas fa-terminal mr-1"></i> Buka API Playground
                    </button>
                    <a href="{{ url('/api/v1/categories') }}" target="_blank" class="btn btn-sm btn-outline-success">
                        <i class="fas fa-external-link-alt mr-1"></i> Test Endpoint
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

@endsection
