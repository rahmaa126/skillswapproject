<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') - SkillSwap Enterprise</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- AdminLTE 3.2 (Base CSS) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- SkillSwap Modern Dark Purple Design System Override -->
    <link rel="stylesheet" href="{{ asset('css/skillswap-admin.css') }}">

    <!-- Hotwire Turbo -->
    <script type="module">
        import * as Turbo from "https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017-esm.js";
    </script>

    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Topbar (Navbar) -->
    <nav class="main-header navbar navbar-expand">
        <!-- Left navbar links -->
        <ul class="navbar-nav align-items-center">
            <li class="nav-item mr-2">
                <a class="icon-btn-round" data-widget="pushmenu" href="#" role="button" title="Toggle Sidebar">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-flex align-items-center ml-2">
                <div class="topbar-greeting-wrap">
                    <span class="topbar-greeting">
                        Selamat Siang, Admin <span style="font-size: 1.15rem;">👋</span>
                    </span>
                    <span class="topbar-pill-lvl">
                        <i class="fas fa-bolt text-warning"></i> LVL 10
                    </span>
                </div>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto align-items-center" style="gap: 0.75rem;">
            <!-- Server IP & Mobile API Chips -->
            <li class="nav-item d-none d-lg-flex align-items-center">
                <div class="topbar-chip-server" title="REST API Endpoint Host">
                    <i class="fas fa-network-wired text-muted"></i> 192.168.1.4:8000
                </div>
            </li>
            <li class="nav-item d-none d-md-flex align-items-center">
                <div class="topbar-chip-ready">
                    <span class="status-dot-pulse"></span> React Native API Ready
                </div>
            </li>

            <!-- Ke Halaman Depan / Landing Link -->
            <li class="nav-item d-none d-sm-block">
                <a href="{{ url('/') }}" target="_blank" class="icon-btn-round" title="Lihat Landing Page">
                    <i class="fas fa-external-link-alt" style="font-size: 0.85rem;"></i>
                </a>
            </li>

            <!-- Notifikasi (dengan red dot) -->
            <li class="nav-item">
                <a href="javascript:void(0)" class="icon-btn-round" id="btnNotifications" title="Notifikasi Baru">
                    <i class="fas fa-bell" style="font-size: 0.9rem;"></i>
                    <span class="badge-dot"></span>
                </a>
            </li>

            <!-- Settings -->
            <li class="nav-item d-none d-sm-block">
                <a href="{{ url('/admin/users') }}" class="icon-btn-round" title="Pengaturan Sistem">
                    <i class="fas fa-cog" style="font-size: 0.9rem;"></i>
                </a>
            </li>

            <!-- Admin Profile Avatar Dropdown -->
            <li class="nav-item dropdown ml-1">
                <a class="nav-link p-0 d-flex align-items-center" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80" class="topbar-avatar" alt="Avatar Administrator">
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow-lg">
                    <div class="px-3 py-2 border-bottom" style="border-color: var(--border-card) !important;">
                        <strong class="d-block text-white" style="font-size: 0.9rem;">Administrator</strong>
                        <small class="text-muted">admin@skillswap.id</small>
                    </div>
                    <a href="{{ url('/admin/users') }}" class="dropdown-item">
                        <i class="fas fa-user-shield mr-2 text-primary"></i> Kelola Hak Akses
                    </a>
                    <a href="javascript:void(0)" data-toggle="modal" data-target="#modalApiPlayground" class="dropdown-item">
                        <i class="fas fa-terminal mr-2 text-info"></i> REST API Playground
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="{{ url('/') }}" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt mr-2"></i> Ke Halaman Depan
                    </a>
                </div>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary">
        <!-- Brand Logo (Modern Dark Purple Style) -->
        <a href="{{ url('/admin') }}" class="brand-link">
            <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap" style="height: 32px; width: auto; object-fit: contain; margin-right: 0.6rem; filter: drop-shadow(0 2px 8px rgba(124, 92, 255, 0.35));">
            <span class="brand-title-text">
                Skill<span style="color: var(--primary);">Swap</span>
            </span>
        </a>

        <!-- Sidebar Menu -->
        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu" data-accordion="false">
                    
                    <!-- 1. DASHBOARD -->
                    <li class="nav-item">
                        <a href="{{ url('/admin') }}" class="nav-link {{ request()->is('admin') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-th-large"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <!-- 2. KEAHLIAN & KATEGORI -->
                    <li class="nav-item {{ request()->is('admin/skills*') || request()->is('admin/categories*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->is('admin/skills*') || request()->is('admin/categories*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-graduation-cap"></i>
                            <p>
                                Keahlian & Kategori
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('/admin/skills') }}" class="nav-link {{ request()->is('admin/skills*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Daftar Keahlian</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/categories') }}" class="nav-link {{ request()->is('admin/categories*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Kategori Keahlian</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- 3. 1V1 BATTLE & SOAL AI -->
                    <li class="nav-item {{ request()->is('admin/battles*') || request()->is('admin/questions*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->is('admin/battles*') || request()->is('admin/questions*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-gamepad"></i>
                            <p>
                                1v1 Battle & Soal AI
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('/admin/battles') }}" class="nav-link {{ request()->is('admin/battles*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Arena Battle 1v1</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/questions') }}" class="nav-link {{ request()->is('admin/questions*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Bank Soal Battle</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- 4. SESI SWAP & VIDEO CALL -->
                    <li class="nav-item {{ request()->is('admin/swaps*') || request()->is('admin/meetings*') || request()->is('admin/matches*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->is('admin/swaps*') || request()->is('admin/meetings*') || request()->is('admin/matches*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-arrows-rotate"></i>
                            <p>
                                Sesi Swap & Video Call
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('/admin/swaps') }}" class="nav-link {{ request()->is('admin/swaps*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Sesi Pertukaran Skill</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/meetings') }}" class="nav-link {{ request()->is('admin/meetings*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Pertemuan & Video Call</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/matches') }}" class="nav-link {{ request()->is('admin/matches*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Rekomendasi Matches</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- 5. LAPORAN & MODERASI -->
                    <li class="nav-item {{ request()->is('admin/reports*') || request()->is('admin/activity-days*') || request()->is('admin/laporan*') || request()->is('admin/ai-logs*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->is('admin/reports*') || request()->is('admin/activity-days*') || request()->is('admin/laporan*') || request()->is('admin/ai-logs*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shield-halved"></i>
                            <p>
                                Laporan & Moderasi
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('/admin/reports') }}" class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Laporan Pelanggaran</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/activity-days') }}" class="nav-link {{ request()->is('admin/activity-days*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Aktivitas & Streak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/laporan/swaps') }}" class="nav-link {{ request()->is('admin/laporan/swaps*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Statistik Swap</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/laporan/leaderboard') }}" class="nav-link {{ request()->is('admin/laporan/leaderboard*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Distribusi XP & Rank</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/ai-logs') }}" class="nav-link {{ request()->is('admin/ai-logs*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Log AI Engine</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- 6. AUDIT XP & BADGES -->
                    <li class="nav-item {{ request()->is('admin/xp-transactions*') || request()->is('admin/badges*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->is('admin/xp-transactions*') || request()->is('admin/badges*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-award"></i>
                            <p>
                                Audit XP & Badges
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ url('/admin/xp-transactions') }}" class="nav-link {{ request()->is('admin/xp-transactions*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Log Transaksi XP</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/admin/badges') }}" class="nav-link {{ request()->is('admin/badges*') ? 'active' : '' }}">
                                    <i class="fas fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                                    <p>Badges & Lencana</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- 7. REST API PLAYGROUND -->
                    <li class="nav-item">
                        <a href="javascript:void(0)" data-toggle="modal" data-target="#modalApiPlayground" class="nav-link">
                            <i class="nav-icon fas fa-code"></i>
                            <p>REST API Playground</p>
                        </a>
                    </li>

                    <!-- Additional Management Menu: Users & Messages -->
                    <li class="nav-header">AKUN & KOMUNIKASI</li>
                    <li class="nav-item">
                        <a href="{{ url('/admin/users') }}" class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Pengguna & Akun</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('/admin/messages') }}" class="nav-link {{ request()->is('admin/messages*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-comments"></i>
                            <p>Audit Percakapan</p>
                        </a>
                    </li>

                </ul>
            </nav>
        </div>
        <!-- /.sidebar -->

        <!-- Bottom Sidebar Status Pill (Database Terhubung) -->
        <div class="sidebar-footer-status">
            <div class="status-pill-connected">
                <span class="status-dot-pulse"></span>
                <span>Database Terhubung</span>
            </div>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Print Header for Light Background Reports -->
        <div class="d-none d-print-flex align-items-center mb-4 p-3 bg-white border-bottom">
            <img src="{{ asset('images/logo-dark.png') }}" alt="SkillSwap" style="height: 38px; width: auto; margin-right: 0.75rem;">
            <div>
                <h4 class="m-0 font-weight-bold text-dark">SkillSwap Enterprise</h4>
                <small class="text-muted">Platform Barter Keahlian &amp; Gamifikasi</small>
            </div>
        </div>
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('page_title', 'Dashboard')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right mb-0">
                            <li class="breadcrumb-item"><a href="{{ url('/admin') }}">Admin</a></li>
                            <li class="breadcrumb-item active">@yield('breadcrumb', 'Dashboard')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                        <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <!-- Main Footer -->
    <footer class="main-footer">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong style="color: var(--text-main);">SkillSwap Enterprise &copy; {{ date('Y') }}.</strong> Platform Pertukaran Skill & Gamifikasi 1v1 Battle Modern.
            </div>
            <div class="d-none d-sm-block">
                <span class="topbar-chip-server py-1 px-3">Hotwire Turbo + REST API Ready</span>
            </div>
        </div>
    </footer>

</div>
<!-- ./wrapper -->

<!-- Modal REST API Playground -->
<div class="modal fade" id="modalApiPlayground" tabindex="-1" role="dialog" aria-labelledby="apiModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="apiModalTitle">
                    <i class="fas fa-terminal text-primary mr-2"></i> REST API Playground & Endpoint Monitor
                </h5>
                <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center justify-content-between p-3 rounded mb-3" style="background: rgba(124, 92, 255, 0.08); border: 1px solid var(--primary-border);">
                    <div>
                        <small class="text-muted text-uppercase font-weight-bold">Base Endpoint URL</small>
                        <div class="font-weight-bold text-white mt-1" style="font-family: monospace; font-size: 1rem;">
                            http://192.168.1.4:8000/api/v1
                        </div>
                    </div>
                    <span class="pill-badge pill-mint">
                        <span class="status-dot-pulse"></span> Active
                    </span>
                </div>

                <p class="text-muted small mb-3">
                    Uji langsung respons JSON dari endpoint REST API backend yang digunakan oleh aplikasi mobile (React Native / Expo) dan client web.
                </p>

                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <button type="button" class="btn btn-outline-primary btn-block text-left" onclick="testApiEndpoint('/api/v1/categories')">
                            <span class="badge badge-primary mr-2">GET</span> /categories (Kategori Skill)
                        </button>
                    </div>
                    <div class="col-md-6 mb-2">
                        <button type="button" class="btn btn-outline-primary btn-block text-left" onclick="testApiEndpoint('/api/v1/skills')">
                            <span class="badge badge-primary mr-2">GET</span> /skills (Katalog Keahlian)
                        </button>
                    </div>
                    <div class="col-md-6 mb-2">
                        <button type="button" class="btn btn-outline-primary btn-block text-left" onclick="testApiEndpoint('/api/v1/swaps')">
                            <span class="badge badge-primary mr-2">GET</span> /swaps (Sesi Pertukaran)
                        </button>
                    </div>
                    <div class="col-md-6 mb-2">
                        <button type="button" class="btn btn-outline-primary btn-block text-left" onclick="testApiEndpoint('/api/v1/reports/leaderboard')">
                            <span class="badge badge-primary mr-2">GET</span> /reports/leaderboard (Top XP)
                        </button>
                    </div>
                </div>

                <div class="position-relative">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted font-weight-bold">LIVE JSON RESPONSE</small>
                        <small id="apiResponseStatus" class="text-muted"></small>
                    </div>
                    <pre id="apiJsonOutput" class="p-3 rounded text-success" style="background: #0b0819; border: 1px solid var(--border-card); max-height: 250px; overflow-y: auto; font-family: 'JetBrains Mono', monospace; font-size: 0.8rem;">Klik salah satu tombol endpoint di atas untuk menguji respons REST API...</pre>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <a href="{{ url('/api/v1/categories') }}" target="_blank" class="btn btn-primary">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka di Tab Baru
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Core Scripts -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Setup AJAX CSRF
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        }
    });

    // Helper Toast SweetAlert2
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });

    // Interactive REST API Testing Helper
    window.testApiEndpoint = function(endpoint) {
        const out = $('#apiJsonOutput');
        const status = $('#apiResponseStatus');
        out.text('Memanggil ' + endpoint + '...');
        status.html('<i class="fas fa-spinner fa-spin text-primary"></i> Menghubungi...');

        $.ajax({
            url: endpoint,
            type: 'GET',
            success: function(data, textStatus, xhr) {
                status.html('<span class="text-success font-weight-bold">200 OK (' + xhr.statusText + ')</span>');
                out.text(JSON.stringify(data, null, 2));
            },
            error: function(xhr) {
                status.html('<span class="text-danger font-weight-bold">' + xhr.status + ' ' + xhr.statusText + '</span>');
                out.text(JSON.stringify(xhr.responseJSON || { error: 'Gagal terhubung ke API' }, null, 2));
            }
        });
    };

    // Universal AJAX Form submit helper
    window.handleAjaxForm = function(formElement, successCallback) {
        $(formElement).on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submitBtn = form.find('button[type="submit"]');
            const originalText = submitBtn.html();
            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

            $.ajax({
                url: form.attr('action'),
                type: form.attr('method') || 'POST',
                data: form.serialize(),
                success: function(res) {
                    Toast.fire({ icon: 'success', title: res.message || 'Data berhasil disimpan!' });
                    if (successCallback) successCallback(res);
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON?.message || 'Terjadi kesalahan sistem.';
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: msg });
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html(originalText);
                }
            });
        });
    };
</script>

@stack('scripts')
</body>
</html>
