@extends('layouts.admin')

@section('title', 'Log AI Engine & Token')
@section('page_title', 'Audit Log AI Engine & Konsumsi Token')
@section('breadcrumb', 'AI Engine Logs')

@section('content')
<!-- Metric Cards -->
<div class="row mb-3">
    <div class="col-md-6">
        <div class="info-box shadow-sm">
            <span class="info-box-icon bg-purple text-white" style="background-color: #8b5cf6 !important;"><i class="fas fa-microchip"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-muted">Total Token Terpakai (Prompt + Completion)</span>
                <span class="info-box-number font-weight-bold" style="font-size: 1.4rem;">{{ number_format($totalTokens) }} Tokens</span>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="info-box shadow-sm">
            <span class="info-box-icon bg-success"><i class="fas fa-check-double"></i></span>
            <div class="info-box-content">
                <span class="info-box-text text-muted">Tingkat Keberhasilan Request AI</span>
                <span class="info-box-number font-weight-bold" style="font-size: 1.4rem;">{{ number_format($successRate, 1) }}% Sukses</span>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold">Daftar Eksekusi AI (Generate Soal Battle &amp; Smart Matching)</h3>
        <form method="GET" action="{{ url('/admin/ai-logs') }}" class="form-inline">
            <select name="feature" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Semua Fitur AI</option>
                <option value="question_generation" {{ request('feature') == 'question_generation' ? 'selected' : '' }}>Generate Soal Battle</option>
                <option value="matching" {{ request('feature') == 'matching' ? 'selected' : '' }}>Smart Matching Partner</option>
            </select>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Fitur AI</th>
                    <th>Model AI</th>
                    <th>User / Skill Terkait</th>
                    <th>Prompt Tokens</th>
                    <th>Completion Tokens</th>
                    <th>Status</th>
                    <th>Waktu Eksekusi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>
                            @if($log->feature === 'question_generation')
                                <span class="badge badge-info"><i class="fas fa-brain mr-1"></i> Soal Battle</span>
                            @else
                                <span class="badge badge-primary"><i class="fas fa-users-viewfinder mr-1"></i> Smart Matching</span>
                            @endif
                        </td>
                        <td><code>{{ $log->model }}</code></td>
                        <td>
                            @if($log->skill)
                                <span class="badge badge-light border">{{ $log->skill->name }}</span>
                            @elseif($log->user)
                                <span>{{ $log->user->name }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ number_format($log->prompt_tokens) }}</td>
                        <td>{{ number_format($log->completion_tokens) }}</td>
                        <td>
                            <span class="badge badge-{{ $log->status === 'success' ? 'success' : 'danger' }}">
                                {{ ucfirst($log->status) }}
                            </span>
                        </td>
                        <td><small class="text-muted">{{ $log->created_at->format('d M Y, H:i:s') }}</small></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada log AI tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $logs->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
