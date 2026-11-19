@extends('layouts.admin')

@section('title', 'Transaksi Rekomendasi Matches')
@section('page_title', 'Rekomendasi Matches & Smart Matching')
@section('breadcrumb', 'Matches')

@section('content')
<div class="card shadow-sm">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Daftar Pasangan Matchmaking Partner Swap</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-striped mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Pengguna A</th>
                    <th>Pengguna B</th>
                    <th>Skill Diajarkan A</th>
                    <th>Skill Diajarkan B</th>
                    <th>Kesesuaian (Score)</th>
                    <th>Sumber Match</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($matches as $m)
                    <tr>
                        <td><strong>{{ $m->userA->name ?? '-' }}</strong></td>
                        <td><strong>{{ $m->userB->name ?? '-' }}</strong></td>
                        <td><span class="badge badge-light border">{{ $m->skillA->name ?? '-' }}</span></td>
                        <td><span class="badge badge-light border">{{ $m->skillB->name ?? '-' }}</span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="font-weight-bold text-success mr-2">{{ $m->match_score }}%</span>
                                <div class="progress flex-grow-1" style="height: 6px; width: 60px;">
                                    <div class="progress-bar bg-success" style="width: {{ $m->match_score }}%"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($m->match_source === 'ai_semantic')
                                <span class="badge badge-purple" style="background-color: #8b5cf6; color: white;"><i class="fas fa-brain mr-1"></i> AI Semantic</span>
                            @else
                                <span class="badge badge-secondary">Rule Based</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-{{ $m->status === 'accepted' ? 'success' : ($m->status === 'suggested' ? 'info' : 'danger') }}">
                                {{ ucfirst($m->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada rekomendasi matches yang dibuat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix bg-white">
        {{ $matches->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
