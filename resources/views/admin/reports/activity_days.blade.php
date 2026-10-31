@extends('layouts.admin')

@section('title', 'Log Aktivitas & Streak')
@section('page_title', 'Audit Aktivitas Harian & Streak Duolingo')
@section('breadcrumb', 'Aktivitas & Streak')

@section('content')
<div class="card shadow-sm">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Log Hari Aktif Swap (Zona Waktu Asia/Jakarta WIB)</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Pengguna</th>
                    <th>Tanggal Aktivitas (WIB)</th>
                    <th>Runtutan Saat Ini (Streak)</th>
                    <th>Rekor Streak Terpanjang</th>
                    <th>Waktu Pencatatan Sistem</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activities as $a)
                    <tr>
                        <td><strong>{{ $a->user->name ?? 'User #' . $a->user_id }}</strong></td>
                        <td>
                            <span class="badge badge-indigo text-white font-weight-bold px-2 py-1" style="background-color: #6366f1;">
                                <i class="fas fa-calendar-day mr-1"></i> {{ $a->activity_date ? $a->activity_date->format('d F Y') : '-' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-danger font-weight-bold px-2 py-1">
                                <i class="fas fa-fire mr-1"></i> {{ $a->user->streak_count ?? 1 }} Hari
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                <i class="fas fa-crown mr-1"></i> {{ $a->user->longest_streak ?? 1 }} Hari
                            </span>
                        </td>
                        <td><small class="text-muted">{{ $a->created_at->format('d M Y, H:i') }}</small></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas hari yang tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $activities->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
