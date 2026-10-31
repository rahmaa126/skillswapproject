@extends('layouts.admin')

@section('title', 'Transaksi Pertemuan & Video Call')
@section('page_title', 'Jadwal Pertemuan & Video Call Log')
@section('breadcrumb', 'Pertemuan & Video Call')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Log Pertemuan Sesi 1 & 2 (Validasi Video Call 10-30 Menit)</h3>
        <form method="GET" action="{{ url('/admin/meetings') }}" class="form-inline">
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="missed" {{ request('status') == 'missed' ? 'selected' : '' }}>Missed (No Show)</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Sesi Ke</th>
                    <th>Mentor (Pengajar)</th>
                    <th>Pelajar</th>
                    <th>Skill Diajarkan</th>
                    <th>Jadwal Sesi</th>
                    <th>Durasi Sah</th>
                    <th>XP Diberikan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($meetings as $m)
                    <tr>
                        <td><span class="badge badge-dark">Sesi {{ $m->meeting_no }}</span></td>
                        <td><strong>{{ $m->teacher->name }}</strong></td>
                        <td><strong>{{ $m->learner->name }}</strong></td>
                        <td><span class="badge badge-light border">{{ $m->skill->name ?? '-' }}</span></td>
                        <td>
                            <div>{{ $m->scheduled_at ? $m->scheduled_at->format('d M Y, H:i') : '-' }} WIB</div>
                        </td>
                        <td>
                            @if($m->valid_duration_seconds)
                                <span class="badge badge-success font-weight-bold">
                                    <i class="fas fa-stopwatch mr-1"></i> {{ round($m->valid_duration_seconds / 60) }} Menit ({{ $m->valid_duration_seconds }}s)
                                </span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            @if($m->xp_awarded)
                                <span class="badge badge-warning text-dark font-weight-bold"><i class="fas fa-bolt mr-1"></i> +{{ $m->xp_awarded }} XP</span>
                            @else
                                <span class="text-muted small">0 XP</span>
                            @endif
                        </td>
                        <td>
                            @if($m->status === 'completed')
                                <span class="badge badge-success">Completed</span>
                            @elseif($m->status === 'scheduled')
                                <span class="badge badge-info">Scheduled</span>
                            @elseif($m->status === 'missed')
                                <span class="badge badge-danger">Missed</span>
                            @else
                                <span class="badge badge-secondary">{{ ucfirst($m->status) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada pertemuan terjadwal.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $meetings->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
