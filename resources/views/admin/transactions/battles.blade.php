@extends('layouts.admin')

@section('title', 'Transaksi Arena Battle 1v1')
@section('page_title', 'Monitoring Arena Battle 1v1')
@section('breadcrumb', 'Battles')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Daftar Pertarungan Kuis 1v1 & Alokasi XP Pool</h3>
        <form method="GET" action="{{ url('/admin/battles') }}" class="form-inline">
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="finished" {{ request('status') == 'finished' ? 'selected' : '' }}>Selesai</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Skill & Tier</th>
                    <th>Pemain 1 & Skor</th>
                    <th>Pemain 2 & Skor</th>
                    <th>Total XP Pool</th>
                    <th>Hasil / Pemenang</th>
                    <th>Distribusi XP</th>
                    <th>Waktu Battle</th>
                </tr>
            </thead>
            <tbody>
                @forelse($battles as $b)
                    <tr>
                        <td>
                            <strong>{{ $b->skill->name ?? '-' }}</strong><br>
                            <span class="badge badge-tier">Tier {{ $b->tier }}</span>
                        </td>
                        <td>
                            <strong>{{ $b->player1->name }}</strong>
                            <div><span class="badge badge-primary font-weight-bold">{{ $b->player1_score }} Poin</span></div>
                        </td>
                        <td>
                            <strong>{{ $b->player2->name }}</strong>
                            <div><span class="badge badge-secondary font-weight-bold">{{ $b->player2_score }} Poin</span></div>
                        </td>
                        <td>
                            <span class="badge badge-warning text-dark font-weight-bold px-2 py-1"><i class="fas fa-coins mr-1"></i> {{ $b->xp_pool }} XP</span>
                        </td>
                        <td>
                            @if($b->status === 'finished')
                                @if($b->winner)
                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-trophy mr-1"></i> {{ $b->winner->name }} Menang</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1">Draw (Seri)</span>
                                @endif
                            @else
                                <span class="badge badge-info px-2 py-1">Sedang Bertarung</span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted d-block">P1: +{{ $b->player1_xp_gain ?? 0 }} XP</small>
                            <small class="text-muted d-block">P2: +{{ $b->player2_xp_gain ?? 0 }} XP</small>
                        </td>
                        <td>
                            <small class="text-muted">{{ $b->created_at->diffForHumans() }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat battle arena.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $battles->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
