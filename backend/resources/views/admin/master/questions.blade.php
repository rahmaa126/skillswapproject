@extends('layouts.admin')

@section('title', 'Master Bank Soal Battle')
@section('page_title', 'Bank Soal 1v1 Battle Arena')
@section('breadcrumb', 'Bank Soal')

@section('content')
<div class="row">
    <!-- Form Tambah Soal (AJAX) -->
    <div class="col-md-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Tambah Soal Battle Baru</h3>
            </div>
            <form id="create-question-form" action="{{ url('/admin/questions') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="skill_id">Skill Terkait <span class="text-danger">*</span></label>
                        <select name="skill_id" id="skill_id" class="form-control" required>
                            <option value="">-- Pilih Skill --</option>
                            @foreach($skills as $skill)
                                <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="question">Pertanyaan Soal <span class="text-danger">*</span></label>
                        <textarea name="question" id="question" class="form-control" rows="2" placeholder="Tuliskan pertanyaan kuis battle..." required></textarea>
                    </div>

                    <label>Pilihan Jawaban (Minimal 2, Tandai Radio untuk Jawaban Benar) <span class="text-danger">*</span></label>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <div class="input-group-text">
                                <input type="radio" name="correct_option" value="0" checked>
                            </div>
                        </div>
                        <input type="text" name="options[0]" class="form-control" placeholder="Pilihan A (Benar)" required>
                    </div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <div class="input-group-text">
                                <input type="radio" name="correct_option" value="1">
                            </div>
                        </div>
                        <input type="text" name="options[1]" class="form-control" placeholder="Pilihan B" required>
                    </div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <div class="input-group-text">
                                <input type="radio" name="correct_option" value="2">
                            </div>
                        </div>
                        <input type="text" name="options[2]" class="form-control" placeholder="Pilihan C">
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <div class="input-group-text">
                                <input type="radio" name="correct_option" value="3">
                            </div>
                        </div>
                        <input type="text" name="options[3]" class="form-control" placeholder="Pilihan D">
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="difficulty">Tingkat Kesulitan</label>
                                <select name="difficulty" id="difficulty" class="form-control">
                                    <option value="easy">Easy (Mudah)</option>
                                    <option value="medium" selected>Medium (Sedang)</option>
                                    <option value="hard">Hard (Sulit)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="points">Bobot Poin</label>
                                <input type="number" name="points" id="points" class="form-control" value="10" min="5" max="100">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="explanation">Pembahasan Singkat (Opsional)</label>
                        <textarea name="explanation" id="explanation" class="form-control" rows="2" placeholder="Penjelasan jawaban setelah ronde selesai..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-white text-right">
                    <button type="submit" class="btn btn-info btn-round px-4 text-white font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Soal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Soal -->
    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold">Daftar Soal Battle Terverifikasi</h3>
                <form method="GET" action="{{ url('/admin/questions') }}" class="form-inline">
                    <select name="skill_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Semua Skill</option>
                        @foreach($skills as $skill)
                            <option value="{{ $skill->id }}" {{ request('skill_id') == $skill->id ? 'selected' : '' }}>{{ $skill->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse($questions as $q)
                        <li class="list-group-item p-3" id="question-item-{{ $q->id }}">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge badge-light border font-weight-bold mr-1">{{ $q->skill->name ?? '-' }}</span>
                                    <span class="badge badge-{{ $q->difficulty === 'easy' ? 'success' : ($q->difficulty === 'medium' ? 'warning' : 'danger') }}">{{ ucfirst($q->difficulty) }}</span>
                                    <span class="badge badge-secondary ml-1">{{ $q->points }} Poin</span>
                                    @if($q->source === 'ai')
                                        <span class="badge badge-purple ml-1" style="background-color: #8b5cf6; color: white;"><i class="fas fa-robot mr-1"></i> AI Gen</span>
                                    @endif
                                </div>
                                <span class="badge badge-{{ $q->status === 'approved' ? 'success' : 'secondary' }}">{{ ucfirst($q->status) }}</span>
                            </div>
                            <h6 class="font-weight-bold text-dark mb-2">{{ $q->question }}</h6>
                            <div class="small mb-2">
                                @if(is_array($q->options))
                                    @foreach($q->options as $idx => $opt)
                                        <span class="badge {{ $idx === $q->correct_option ? 'badge-success' : 'badge-light border' }} mr-1 mb-1">
                                            {{ chr(65 + $idx) }}. {{ $opt }}
                                        </span>
                                    @endforeach
                                @endif
                            </div>
                            @if($q->explanation)
                                <div class="alert alert-light border p-2 mb-0 small text-muted">
                                    <i class="fas fa-info-circle text-info mr-1"></i> <strong>Pembahasan:</strong> {{ $q->explanation }}
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-4">Belum ada soal battle di database.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card-footer clearfix bg-white">
                {{ $questions->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    handleAjaxForm('#create-question-form', function() {
        $('#create-question-form')[0].reset();
        setTimeout(() => location.reload(), 1000);
    });
</script>
@endpush
