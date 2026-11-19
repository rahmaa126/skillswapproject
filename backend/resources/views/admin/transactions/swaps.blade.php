@extends('layouts.admin')

@section('title', 'Transaksi Sesi Swap')
@section('page_title', 'Sesi Pertukaran Skill (Swap Sessions)')
@section('breadcrumb', 'Swap Sessions')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Monitoring Sesi Tukar Keahlian</h3>
        <form method="GET" action="{{ url('/admin/swaps') }}" class="form-inline">
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="accepted" {{ request('status') == 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="ongoing" {{ request('status') == 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Pemohon (Requester)</th>
                    <th>Partner</th>
                    <th>Skill Requester</th>
                    <th>Skill Partner</th>
                    <th>Progres Sesi</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($swaps as $s)
                    <tr id="swap-row-{{ $s->id }}">
                        <td><strong>{{ $s->requester->name }}</strong></td>
                        <td><strong>{{ $s->partner->name }}</strong></td>
                        <td><span class="badge badge-light border">{{ $s->requesterSkill->name ?? '-' }}</span></td>
                        <td><span class="badge badge-light border">{{ $s->partnerSkill->name ?? '-' }}</span></td>
                        <td>
                            @php
                                $done = $s->meetings->where('status', 'completed')->count();
                            @endphp
                            <span class="badge badge-{{ $done >= 2 ? 'success' : 'info' }}">
                                {{ $done }}/2 Sesi Inti Selesai
                            </span>
                        </td>
                        <td>
                            @if($s->status === 'completed')
                                <span class="badge badge-success px-2 py-1">Completed</span>
                            @elseif($s->status === 'accepted')
                                <span class="badge badge-primary px-2 py-1">Accepted</span>
                            @elseif($s->status === 'pending')
                                <span class="badge badge-warning px-2 py-1">Pending</span>
                            @elseif($s->status === 'cancelled')
                                <span class="badge badge-danger px-2 py-1">Cancelled</span>
                            @else
                                <span class="badge badge-secondary px-2 py-1">{{ ucfirst($s->status) }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if(in_array($s->status, ['pending', 'accepted', 'ongoing']))
                                <button class="btn btn-sm btn-outline-danger btn-round cancel-swap-btn" data-id="{{ $s->id }}">
                                    <i class="fas fa-ban mr-1"></i> Batalkan
                                </button>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada sesi swap tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $swaps->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('click', '.cancel-swap-btn', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Batalkan Sesi Swap?',
            text: 'Tindakan ini akan menghentikan proses tukar skill antara kedua pengguna.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Batalkan!',
            cancelButtonText: 'Tutup'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/admin/swaps') }}/${id}/cancel`,
                    type: 'POST',
                    success: function(res) {
                        Toast.fire({ icon: 'success', title: res.message });
                        setTimeout(() => location.reload(), 1000);
                    }
                });
            }
        });
    });
</script>
@endpush
