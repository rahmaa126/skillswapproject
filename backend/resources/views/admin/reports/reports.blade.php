@extends('layouts.admin')

@section('title', 'Laporan Pelanggaran')
@section('page_title', 'Moderasi & Laporan Pelanggaran Pengguna')
@section('breadcrumb', 'Laporan Pelanggaran')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Tiket Laporan Pelanggaran (Reports)</h3>
        <form method="GET" action="{{ url('/admin/reports') }}" class="form-inline">
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>Open (Perlu Ditangani)</option>
                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved (Selesai)</option>
                <option value="dismissed" {{ request('status') == 'dismissed' ? 'selected' : '' }}>Dismissed (Diabaikan)</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Pelapor (Reporter)</th>
                    <th>Terlapor (Reported)</th>
                    <th>Alasan Pelanggaran</th>
                    <th>Status</th>
                    <th>Ditangani Oleh</th>
                    <th>Waktu Laporan</th>
                    <th class="text-center">Tindakan Moderasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                    <tr id="report-row-{{ $r->id }}">
                        <td><strong>{{ $r->reporter->name ?? '-' }}</strong></td>
                        <td><strong class="text-danger">{{ $r->reported->name ?? '-' }}</strong></td>
                        <td>{{ $r->reason }}</td>
                        <td>
                            <span class="badge badge-{{ $r->status === 'open' ? 'danger' : ($r->status === 'resolved' ? 'success' : 'secondary') }} px-2 py-1">
                                {{ ucfirst($r->status) }}
                            </span>
                        </td>
                        <td>{{ $r->handler->name ?? '-' }}</td>
                        <td><small class="text-muted">{{ $r->created_at->format('d M Y, H:i') }}</small></td>
                        <td class="text-center">
                            @if($r->status === 'open')
                                <button class="btn btn-sm btn-outline-success btn-round resolve-btn mr-1" data-id="{{ $r->id }}">
                                    <i class="fas fa-check mr-1"></i> Selesaikan
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-round dismiss-btn" data-id="{{ $r->id }}">
                                    <i class="fas fa-times mr-1"></i> Abaikan
                                </button>
                            @else
                                <span class="badge badge-light border">Selesai Ditangani</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada laporan pelanggaran aktif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $reports->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('click', '.resolve-btn', function() {
        const id = $(this).data('id');
        $.ajax({
            url: `{{ url('/admin/reports') }}/${id}/resolve`,
            type: 'POST',
            success: function(res) {
                Toast.fire({ icon: 'success', title: res.message });
                setTimeout(() => location.reload(), 1000);
            }
        });
    });

    $(document).on('click', '.dismiss-btn', function() {
        const id = $(this).data('id');
        $.ajax({
            url: `{{ url('/admin/reports') }}/${id}/dismiss`,
            type: 'POST',
            success: function(res) {
                Toast.fire({ icon: 'info', title: res.message });
                setTimeout(() => location.reload(), 1000);
            }
        });
    });
</script>
@endpush
