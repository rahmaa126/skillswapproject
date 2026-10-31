@extends('layouts.admin')

@section('title', 'Master Badges')
@section('page_title', 'Master Badges & Lencana Prestasi')
@section('breadcrumb', 'Badges')

@section('content')
<div class="row">
    <!-- Form Tambah Badge (AJAX) -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-white">
                <h3 class="card-title font-weight-bold text-dark"><i class="fas fa-award mr-1"></i> Buat Lencana Baru</h3>
            </div>
            <form id="create-badge-form" action="{{ url('/admin/badges') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="badge_name">Nama Badge <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="badge_name" class="form-control" placeholder="Contoh: Battle Champion..." required>
                    </div>
                    <div class="form-group">
                        <label for="criteria_key">Kode Kriteria Unik <span class="text-danger">*</span></label>
                        <input type="text" name="criteria_key" id="criteria_key" class="form-control" placeholder="Contoh: battle_win_10, swap_master..." required>
                        <small class="text-muted">Digunakan oleh sistem backend untuk trigger otomatis.</small>
                    </div>
                    <div class="form-group">
                        <label for="icon">Icon Class (Bootstrap Icons / FontAwesome)</label>
                        <input type="text" name="icon" id="icon" class="form-control" value="bi-award" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Deskripsi Kriteria</label>
                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="Syarat mendapatkan badge ini..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-white text-right">
                    <button type="submit" class="btn btn-warning btn-round px-4 font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Badge</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Badges -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Daftar Lencana & Jumlah Peraih</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Icon</th>
                            <th>Nama Badge</th>
                            <th>Kode Kriteria</th>
                            <th>Deskripsi Syarat</th>
                            <th>Total Peraih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($badges as $badge)
                            <tr>
                                <td>
                                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 1.1rem;">
                                        <i class="fas fa-award"></i>
                                    </div>
                                </td>
                                <td><strong class="text-dark">{{ $badge->name }}</strong></td>
                                <td><code>{{ $badge->criteria_key }}</code></td>
                                <td><small class="text-muted">{{ $badge->description }}</small></td>
                                <td><span class="badge badge-indigo text-white font-weight-bold" style="background-color: #6366f1;">{{ $badge->users_count }} User</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    handleAjaxForm('#create-badge-form', function() {
        $('#create-badge-form')[0].reset();
        setTimeout(() => location.reload(), 1000);
    });
</script>
@endpush
