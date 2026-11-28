@extends('layouts.admin')

@section('title', 'Transaksi Percakapan')
@section('page_title', 'Audit Percakapan Chat Pengguna')
@section('breadcrumb', 'Audit Chat')

@section('content')
<div class="row">
    <!-- List Percakapan -->
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-light font-weight-bold">
                <i class="fas fa-inbox mr-1"></i> Daftar Percakapan Terbuka
            </div>
            <div class="card-body p-0" style="max-height: 550px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    @forelse($conversations as $c)
                        <li class="list-group-item list-group-item-action {{ $selectedConvId == $c->id ? 'active' : '' }} p-3">
                            <a href="{{ url('/admin/messages?conversation_id=' . $c->id) }}" class="text-decoration-none {{ $selectedConvId == $c->id ? 'text-white' : 'text-dark' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong style="font-size: 0.95rem;">{{ $c->userOne->name }} &amp; {{ $c->userTwo->name }}</strong>
                                    <span class="badge {{ $selectedConvId == $c->id ? 'badge-light text-dark' : 'badge-primary' }}">{{ $c->messages_count }} pesan</span>
                                </div>
                                <div class="small {{ $selectedConvId == $c->id ? 'text-white-50' : 'text-muted' }}">
                                    Update: {{ $c->last_message_at ? $c->last_message_at->diffForHumans() : '-' }}
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-4">Belum ada percakapan.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <!-- Riwayat Pesan -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-comments text-primary mr-1"></i> Log Percakapan Pasangan
            </div>
            <div class="card-body p-4" style="min-height: 400px; max-height: 550px; overflow-y: auto; background-color: #f8fafc;">
                @forelse($messages as $msg)
                    <div class="mb-3 d-flex flex-column">
                        <div class="d-flex align-items-center mb-1">
                            <strong class="text-dark mr-2">{{ $msg->sender->name }}</strong>
                            <small class="text-muted">{{ $msg->created_at->format('d M H:i') }}</small>
                        </div>
                        <div class="p-3 rounded bg-white border shadow-sm" style="max-width: 80%;">
                            {{ $msg->body }}
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-comment-slash fa-3x mb-3 text-muted"></i>
                        <p>Pilih percakapan di samping untuk melihat log audit chat.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
