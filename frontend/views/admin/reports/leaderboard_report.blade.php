@extends('layouts.admin')

@section('title', 'Laporan Leaderboard & XP')
@section('page_title', 'Laporan Peringkat (Leaderboard) & Distribusi XP')
@section('breadcrumb', 'Leaderboard & XP')

@section('content')
<div class="row">
    <!-- Distribusi Tier Battle -->
    <div class="col-md-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-layer-group text-warning mr-1"></i> Distribusi Pengguna Berdasarkan XP Tier Battle
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>XP Tier (Kelipatan 50)</th>
                            <th>Status Battle</th>
                            <th>Jumlah Pengguna</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tierDistribution as $td)
                            <tr>
                                <td><span class="badge badge-tier px-2 py-1">Tier {{ $td->xp_tier }}</span></td>
                                <td>
                                    @if($td->xp_tier >= 50)
                                        <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> Siap Battle</span>
                                    @else
                                        <span class="badge badge-secondary"><i class="fas fa-lock mr-1"></i> Terkunci (&lt; 50 XP)</span>
                                    @endif
                                </td>
                                <td><strong>{{ $td->total }} User</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Alasan Distribusi XP -->
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-coins text-warning mr-1"></i> Alokasi XP Menurut Aktivitas
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Aktivitas</th>
                            <th>Total XP</th>
                            <th>Frekuensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($xpReasonBreakdown as $rb)
                            <tr>
                                <td>{{ str_replace('_', ' ', ucfirst($rb->reason)) }}</td>
                                <td><span class="badge badge-warning font-weight-bold text-dark">+{{ number_format($rb->total_amount) }} XP</span></td>
                                <td>{{ $rb->total_tx }}x</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top 20 Leaderboard -->
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-trophy text-warning mr-1"></i> Peringkat 20 Teratas Pengguna SkillSwap
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 50px;">Rank</th>
                            <th>Pengguna</th>
                            <th>Level & XP</th>
                            <th>Streak</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topXpUsers as $index => $u)
                            <tr>
                                <td>
                                    @if($index === 0) 🥇 @elseif($index === 1) 🥈 @elseif($index === 2) 🥉 @else #{{ $index + 1 }} @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $u->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($u->name) }}" class="img-circle mr-2" style="width: 32px; height: 32px; object-fit: cover;">
                                        <strong>{{ $u->name }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-bolt mr-1"></i> {{ number_format($u->xp) }} XP</span>
                                    <span class="badge badge-tier ml-1">Tier {{ $u->xp_tier }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-danger font-weight-bold"><i class="fas fa-fire mr-1"></i> {{ $u->streak_count }} Hari</span>
                                </td>
                                <td>
                                    <span class="text-warning font-weight-bold"><i class="fas fa-star mr-1"></i> {{ number_format($u->rating, 2) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
