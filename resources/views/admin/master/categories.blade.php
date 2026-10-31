@extends('layouts.admin')

@section('title', 'Master Kategori')
@section('page_title', 'Master Kategori Keahlian')
@section('breadcrumb', 'Kategori')

@section('content')
<div class="row">
    <div class="col-md-4">
        <!-- Card Form Tambah Kategori (AJAX) -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-indigo text-white" style="background-color: #4f46e5 !important;">
                <h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Tambah Kategori Baru</h3>
            </div>
            <form id="create-category-form" action="{{ url('/admin/categories') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="name">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Contoh: Mobile App, Cloud Computing..." required>
                    </div>
                </div>
                <div class="card-footer bg-white text-right">
                    <button type="submit" class="btn btn-primary btn-round px-4"><i class="fas fa-save mr-1"></i> Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <!-- Daftar Kategori -->
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold">Daftar Kategori Terdaftar</h3>
                <span class="badge badge-light border">{{ count($categories) }} Kategori</span>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0" id="categories-table">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Nama Kategori</th>
                            <th>Jumlah Skill Terkait</th>
                            <th class="text-center" style="width: 140px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $index => $cat)
                            <tr id="category-row-{{ $cat->id }}">
                                <td>{{ $index + 1 }}</td>
                                <td><strong class="text-dark">{{ $cat->name }}</strong></td>
                                <td><span class="badge badge-info px-2 py-1">{{ $cat->skills_count }} Skill</span></td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-danger btn-round delete-cat-btn" data-id="{{ $cat->id }}" data-name="{{ $cat->name }}">
                                        <i class="fas fa-trash-alt"></i> Hapus
                                    </button>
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

@push('scripts')
<script>
    // AJAX Tambah Kategori
    handleAjaxForm('#create-category-form', function(res) {
        $('#create-category-form')[0].reset();
        setTimeout(() => location.reload(), 1000);
    });

    // AJAX Hapus Kategori
    $(document).on('click', '.delete-cat-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');

        Swal.fire({
            title: 'Hapus Kategori?',
            text: `Yakin ingin menghapus kategori "${name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/admin/categories') }}/${id}`,
                    type: 'DELETE',
                    success: function(res) {
                        Toast.fire({ icon: 'success', title: res.message });
                        $(`#category-row-${id}`).fadeOut(400, function() { $(this).remove(); });
                    },
                    error: function() {
                        Swal.fire('Gagal!', 'Tidak dapat menghapus kategori yang masih memiliki skill aktif.', 'error');
                    }
                });
            }
        });
    });
</script>
@endpush
