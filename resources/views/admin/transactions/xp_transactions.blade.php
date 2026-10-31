@extends('layouts.admin')

@section('title', 'Log Transaksi XP')
@section('page_title', 'Log Audit Transaksi XP (Experience Points)')
@section('breadcrumb', 'Transaksi XP')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Buku Besar Audit XP Pengguna</h3>
        <form method="GET" action="{{ url('/admin/xp-transactions') }}" class="form-inline">
            <select name="reason" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Alasan XP</option>
                <option value="meeting_completed" {{ request('reason') == 'meeting_completed' ? 'selected' : '' }}>Pertemuan Selesai (Meeting)</option>
                <option value="battle_win" {{ request('reason') == 'battle_win' ? 'selected' : '' }}>Kemenangan Battle</option>
                <option value="battle_draw" {{ request('reason') == 'battle_draw' ? 'selected' : '' }}>Battle Seri (Draw)</option>
                <option value="battle_lose" {{ request('reason') == 'battle_lose' ? 'selected' : '' }}>Partisipasi Battle</option>
                <option value="badge" {{ request('reason') == 'badge' ? 'selected' : '' }}>Pencapaian Badge</option>
                <option value="review" {{ request('reason') == 'review' ? 'selected' : '' }}>Ulasan Review</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Pengguna</th>
                    <th>Jumlah XP</th>
                    <th>Alasan Transaksi</th>
                    <th>Tipe Referensi</th>
                    <th>ID Referensi</th>
                    <th>Waktu Diberikan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $t)
                    <tr>
                        <td><strong>{{ $t->user->name ?? 'User #' . $t->user_id }}</strong></td>
                        <td>
                            <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                <i class="fas fa-plus mr-1"></i> {{ $t->amount }} XP
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-info">{{ str_replace('_', ' ', ucfirst($t->reason)) }}</span>
                        </td>
                        <td><code>{{ $t->ref_type ?? '-' }}</code></td>
                        <td>#{{ $t->ref_id ?? '-' }}</td>
                        <td><small class="text-muted">{{ $t->created_at->format('d M Y, H:i') }} WIB</small></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat transaksi XP.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $transactions->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
