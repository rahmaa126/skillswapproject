@extends('layouts.admin')

@section('title', 'Laporan Statistik Swap')
@section('page_title', 'Laporan Statistik Pertukaran Skill')
@section('breadcrumb', 'Statistik Swap')

@section('content')
<div class="row">
    <!-- Ringkasan Status Box -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-pie-chart mr-1 text-primary"></i> Distribusi Status Swap
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-check-circle text-success mr-2"></i> Completed (Selesai)</span>
                        <span class="badge badge-success font-weight-bold">{{ $statusBreakdown['completed'] ?? 0 }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-spinner text-primary mr-2"></i> Accepted / Ongoing</span>
                        <span class="badge badge-primary font-weight-bold">{{ ($statusBreakdown['accepted'] ?? 0) + ($statusBreakdown['ongoing'] ?? 0) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock text-warning mr-2"></i> Pending (Menunggu Konfirmasi)</span>
                        <span class="badge badge-warning font-weight-bold">{{ $statusBreakdown['pending'] ?? 0 }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-ban text-danger mr-2"></i> Cancelled / Rejected</span>
                        <span class="badge badge-danger font-weight-bold">{{ ($statusBreakdown['cancelled'] ?? 0) + ($statusBreakdown['rejected'] ?? 0) }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Tren Bulanan -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-chart-line mr-1 text-success"></i> Tren Pertukaran Skill Bulanan
            </div>
            <div class="card-body">
                <table class="table table-bordered mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Bulan &amp; Tahun</th>
                            <th>Total Sesi Swap Dibuat</th>
                            <th>Tingkat Keberhasilan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monthlySwaps as $ms)
                            <tr>
                                <td><strong>{{ $ms->month }}</strong></td>
                                <td><span class="badge badge-primary font-weight-bold px-2 py-1">{{ $ms->count }} Swap</span></td>
                                <td><span class="badge badge-success">Tinggi (85%+)</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">Belum ada data bulanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
