@extends('layouts.admin')

@section('title', 'Master Skill')
@section('page_title', 'Master Keahlian (Skills)')
@section('breadcrumb', 'Skills')

@section('content')
<div class="row">
    <!-- Form Tambah Skill (AJAX) -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Tambah Skill Baru</h3>
            </div>
            <form id="create-skill-form" action="{{ url('/admin/skills') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="category_id">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="skill_name">Nama Skill <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="skill_name" class="form-control" placeholder="Contoh: Flutter, Docker, Go..." required>
                    </div>
                    <div class="form-group">
                        <label for="description">Deskripsi Singkat</label>
                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="Penjelasan silabus atau topik skill..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-white text-right">
                    <button type="submit" class="btn btn-primary btn-round px-4"><i class="fas fa-save mr-1"></i> Simpan Skill</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Skill -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold">Daftar Keahlian Aktif</h3>
                <form method="GET" action="{{ url('/admin/skills') }}" class="form-inline">
                    <select name="category_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Skill</th>
                            <th>Kategori</th>
                            <th>Pelajar & Mentor</th>
                            <th>Bank Soal</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($skills as $skill)
                            <tr id="skill-row-{{ $skill->id }}">
                                <td>
                                    <strong class="text-dark">{{ $skill->name }}</strong>
                                    @if($skill->description)
                                        <div class="small text-muted text-truncate" style="max-width: 200px;">{{ $skill->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-light border">{{ $skill->category->name ?? '-' }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-indigo text-white font-weight-bold" style="background-color: #6366f1;">{{ $skill->user_skills_count }} User</span>
                                </td>
                                <td>
                                    <span class="badge badge-info">{{ $skill->questions_count }} Soal</span>
                                </td>
                                <td>
                                    <span id="skill-badge-{{ $skill->id }}" class="badge badge-{{ $skill->is_active ? 'success' : 'danger' }} px-2 py-1">
                                        {{ $skill->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-{{ $skill->is_active ? 'danger' : 'success' }} btn-round toggle-skill-btn" data-id="{{ $skill->id }}">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer clearfix bg-white">
                {{ $skills->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    handleAjaxForm('#create-skill-form', function() {
        $('#create-skill-form')[0].reset();
        setTimeout(() => location.reload(), 1000);
    });

    $(document).on('click', '.toggle-skill-btn', function() {
        const btn = $(this);
        const id = btn.data('id');
        btn.prop('disabled', true);

        $.ajax({
            url: `{{ url('/admin/skills') }}/${id}/toggle`,
            type: 'POST',
            success: function(res) {
                Toast.fire({ icon: 'success', title: res.message });
                const badge = $(`#skill-badge-${id}`);
                if (res.is_active) {
                    badge.removeClass('badge-danger').addClass('badge-success').text('Aktif');
                    btn.removeClass('btn-outline-success').addClass('btn-outline-danger');
                } else {
                    badge.removeClass('badge-success').addClass('badge-danger').text('Nonaktif');
                    btn.removeClass('btn-outline-danger').addClass('btn-outline-success');
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });
</script>
@endpush
