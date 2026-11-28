@extends('layouts.admin')

@section('title', 'Master Pengguna')
@section('page_title', 'Master Pengguna (Users)')
@section('breadcrumb', 'Pengguna')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Daftar Pengguna & Status Akun</h3>
        <div class="card-tools">
            <form method="GET" action="{{ url('/admin/users') }}" class="form-inline">
                <input type="text" name="search" class="form-control form-control-sm mr-2" placeholder="Cari nama atau email..." value="{{ request('search') }}">
                <select name="role" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Semua Peran</option>
                    <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>User</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Avatar & Nama</th>
                    <th>Email & No Telp</th>
                    <th>Peran</th>
                    <th>Level & XP</th>
                    <th>Streak</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr id="user-row-{{ $user->id }}">
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="{{ $user->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name) }}" class="img-circle mr-2" style="width: 38px; height: 38px; object-fit: cover;">
                                <div>
                                    <strong class="d-block text-dark">{{ $user->name }}</strong>
                                    <small class="text-muted"><i class="fas fa-at"></i> {{ $user->username ?? '-' }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>{{ $user->email }}</div>
                            <small class="text-muted"><i class="fas fa-phone mr-1"></i> {{ $user->phone ?? '-' }}</small>
                        </td>
                        <td>
                            @if($user->role === 'admin')
                                <span class="badge badge-dark px-2 py-1"><i class="fas fa-shield-alt mr-1"></i> Admin</span>
                            @else
                                <span class="badge badge-secondary px-2 py-1">User</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-indigo text-white font-weight-bold" style="background-color: #6366f1;">Lvl {{ $user->level }}</span>
                            <span class="badge badge-warning font-weight-bold ml-1"><i class="fas fa-bolt mr-1"></i> {{ $user->xp }} XP</span>
                            <div class="small text-muted mt-1">Tier: <span class="badge badge-tier">Tier {{ $user->xp_tier }}</span></div>
                        </td>
                        <td>
                            <span class="badge badge-danger px-2 py-1 font-weight-bold"><i class="fas fa-fire mr-1"></i> {{ $user->streak_count }} Hari</span>
                            <div class="small text-muted mt-1">Rekor: {{ $user->longest_streak }} hari</div>
                        </td>
                        <td>
                            <span class="text-warning font-weight-bold"><i class="fas fa-star mr-1"></i> {{ number_format($user->rating, 2) }}</span>
                            <div class="small text-muted">{{ $user->total_swaps }} swap</div>
                        </td>
                        <td>
                            <span id="status-badge-{{ $user->id }}" class="badge badge-{{ $user->is_active ? 'success' : 'danger' }} px-2 py-1">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-{{ $user->is_active ? 'danger' : 'success' }} btn-round toggle-status-btn" data-id="{{ $user->id }}">
                                <i class="fas fa-power-off mr-1"></i> {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $users->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('click', '.toggle-status-btn', function() {
        const btn = $(this);
        const userId = btn.data('id');
        btn.prop('disabled', true);

        $.ajax({
            url: `{{ url('/admin/users') }}/${userId}/toggle`,
            type: 'POST',
            success: function(res) {
                Toast.fire({ icon: 'success', title: res.message });
                const badge = $(`#status-badge-${userId}`);
                if (res.is_active) {
                    badge.removeClass('badge-danger').addClass('badge-success').text('Aktif');
                    btn.removeClass('btn-outline-success').addClass('btn-outline-danger').html('<i class="fas fa-power-off mr-1"></i> Nonaktifkan');
                } else {
                    badge.removeClass('badge-success').addClass('badge-danger').text('Nonaktif');
                    btn.removeClass('btn-outline-danger').addClass('btn-outline-success').html('<i class="fas fa-power-off mr-1"></i> Aktifkan');
                }
            },
            error: function() {
                Swal.fire('Gagal', 'Terjadi kesalahan saat mengubah status.', 'error');
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
</script>
@endpush
