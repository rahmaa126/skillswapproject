<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - SkillSwap</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-dark.png') }}">
    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --bg-main: #0c0822;
            --bg-card: rgba(21, 16, 58, 0.88);
            --bg-card-inner: #0d0928;
            --border-card: rgba(124, 92, 255, 0.22);
            --border-card-hover: rgba(124, 92, 255, 0.45);
            
            --primary: #7c5cff;
            --primary-hover: #6c4af5;
            --primary-light: rgba(124, 92, 255, 0.16);
            --primary-border: rgba(124, 92, 255, 0.35);
            
            --accent: #2fd8a0;
            --warning: #f5b942;
            --danger: #ff5c7a;
            
            --text-main: #ffffff;
            --text-muted: #8e8bb3;
            --text-sub: #b3aed8;
            
            --radius-card: 22px;
            --radius-pill: 999px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.25rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient Glowing Background Orbs */
        .ambient-glow-1 {
            position: absolute;
            top: 10%;
            left: 20%;
            width: 480px;
            height: 480px;
            background: radial-gradient(circle, rgba(124, 92, 255, 0.22) 0%, transparent 70%);
            filter: blur(80px);
            z-index: 0;
            pointer-events: none;
        }
        .ambient-glow-2 {
            position: absolute;
            bottom: 10%;
            right: 20%;
            width: 440px;
            height: 440px;
            background: radial-gradient(circle, rgba(236, 72, 153, 0.16) 0%, transparent 70%);
            filter: blur(80px);
            z-index: 0;
            pointer-events: none;
        }

        /* Glassmorphic Register Card */
        .auth-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 500px;
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 2.5rem 2.25rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.6), 0 0 40px rgba(124, 92, 255, 0.12);
            transition: border-color 0.25s ease;
        }
        .auth-card:hover {
            border-color: var(--border-card-hover);
        }

        /* Brand Header */
        .brand-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .brand-logo-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            color: #fff;
            margin-bottom: 0.75rem;
            box-shadow: 0 8px 24px rgba(124, 92, 255, 0.45);
        }
        .brand-title {
            font-size: 1.6rem;
            font-weight: 900;
            letter-spacing: -0.02em;
            color: #fff;
        }
        .brand-subtitle {
            color: var(--text-muted);
            font-size: 0.88rem;
            margin-top: 0.25rem;
            line-height: 1.5;
        }

        /* Alerts */
        .alert-error {
            background: rgba(255, 92, 122, 0.15);
            border: 1px solid rgba(255, 92, 122, 0.35);
            color: var(--danger);
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: 1.1rem;
        }
        .form-label {
            display: block;
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.4rem;
            color: var(--text-muted);
        }
        .input-group-custom {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon-left {
            position: absolute;
            left: 1.1rem;
            color: var(--text-muted);
            font-size: 0.95rem;
            pointer-events: none;
            transition: color 0.2s;
        }
        .form-control {
            width: 100%;
            background: var(--bg-card-inner);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            color: #fff;
            font-size: 0.92rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 92, 255, 0.25);
            background: rgba(13, 9, 40, 0.95);
        }
        .form-control::placeholder {
            color: #555075;
        }
        .btn-toggle-eye {
            position: absolute;
            right: 1rem;
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.95rem;
            padding: 4px;
            transition: color 0.2s;
        }
        .btn-toggle-eye:hover {
            color: #fff;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            color: #fff;
            border: none;
            padding: 0.9rem;
            border-radius: var(--radius-pill);
            font-size: 0.95rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            box-shadow: 0 6px 20px rgba(124, 92, 255, 0.4);
            transition: all 0.2s ease;
            margin-top: 0.5rem;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124, 92, 255, 0.6);
        }

        /* Auth Footer */
        .auth-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.84rem;
            color: var(--text-muted);
        }
        .auth-footer a {
            color: #d1c4ff;
            text-decoration: none;
            font-weight: 700;
            transition: color 0.15s;
        }
        .auth-footer a:hover {
            color: var(--primary);
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <div class="auth-card">
        <!-- Brand Header -->
        <div class="brand-header">
            <a href="{{ url('/') }}" style="text-decoration: none; display: inline-block;">
                <img src="{{ asset('images/logo-light.png') }}" alt="SkillSwap" style="height: 48px; width: auto; object-fit: contain; margin-bottom: 0.75rem; filter: drop-shadow(0 6px 20px rgba(124, 92, 255, 0.45));">
            </a>
            <h1 class="brand-title">Daftar Akun Baru</h1>
            <p class="brand-subtitle">Gabung bersama komunitas barter skill dan mulai bertukar ilmu!</p>
        </div>

        @if($errors->any())
            <div class="alert-error">
                <i class="fas fa-circle-exclamation"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Register Form -->
        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="form-group">
                <label for="name" class="form-label">Nama Lengkap</label>
                <div class="input-group-custom">
                    <input type="text" name="name" id="name" class="form-control" placeholder="Contoh: Rian Hidayat" value="{{ old('name') }}" required autofocus>
                    <i class="fas fa-user input-icon-left"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Alamat Email</label>
                <div class="input-group-custom">
                    <input type="email" name="email" id="email" class="form-control" placeholder="nama@example.com" value="{{ old('email') }}" required>
                    <i class="fas fa-envelope input-icon-left"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="location" class="form-label">Lokasi / Kota</label>
                <div class="input-group-custom">
                    <input type="text" name="location" id="location" class="form-control" placeholder="Contoh: Bandung, Indonesia" value="{{ old('location') }}">
                    <i class="fas fa-map-marker-alt input-icon-left"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi (Min. 6 Karakter)</label>
                <div class="input-group-custom">
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                    <i class="fas fa-lock input-icon-left"></i>
                    <button type="button" class="btn-toggle-eye" onclick="togglePasswordVisibility('password', this)" title="Lihat Kata Sandi">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
                <div class="input-group-custom">
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="••••••••" required>
                    <i class="fas fa-shield-halved input-icon-left"></i>
                    <button type="button" class="btn-toggle-eye" onclick="togglePasswordVisibility('password_confirmation', this)" title="Lihat Konfirmasi">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-user-plus"></i>
                <span>Buat Akun Saya</span>
            </button>
        </form>

        <!-- Footer Links -->
        <div class="auth-footer">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a> &bull; <a href="{{ url('/') }}">Beranda</a>
        </div>
    </div>

    <script>
        function togglePasswordVisibility(fieldId, btn) {
            const input = document.getElementById(fieldId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    </script>
</body>
</html>
