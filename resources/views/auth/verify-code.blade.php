<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - SkillSwap</title>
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
            padding: 2rem 1.25rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient Glowing Background Orbs */
        .ambient-glow-1 {
            position: absolute;
            top: 15%;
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

        /* Glassmorphic Card */
        .auth-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 480px;
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-card);
            border-radius: var(--radius-card);
            padding: 2.5rem 2.25rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.6), 0 0 40px rgba(124, 92, 255, 0.12);
        }

        /* Brand Header */
        .brand-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .icon-badge {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--primary), #ec4899);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: #fff;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(124, 92, 255, 0.45);
        }
        .brand-title {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #fff;
        }
        .brand-subtitle {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 0.4rem;
            line-height: 1.5;
        }

        .email-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--primary-light);
            border: 1px solid var(--primary-border);
            color: #d1c4ff;
            padding: 0.45rem 0.9rem;
            border-radius: var(--radius-pill);
            font-size: 0.88rem;
            font-weight: 600;
            margin-top: 0.75rem;
            word-break: break-all;
        }

        /* Alerts */
        .alert-error {
            background: rgba(255, 92, 122, 0.12);
            border: 1px solid rgba(255, 92, 122, 0.35);
            color: #ffa8b8;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.88rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .alert-success {
            background: rgba(47, 216, 160, 0.12);
            border: 1px solid rgba(47, 216, 160, 0.35);
            color: #79f2c6;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.88rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* Code Form */
        .code-input-wrap {
            margin-bottom: 1.75rem;
            text-align: center;
        }
        .code-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-sub);
            margin-bottom: 0.75rem;
        }
        .code-input {
            width: 100%;
            height: 64px;
            background: var(--bg-card-inner);
            border: 2px solid var(--border-card);
            border-radius: 16px;
            color: #fff;
            font-size: 1.9rem;
            font-weight: 800;
            text-align: center;
            letter-spacing: 14px;
            padding-left: 14px;
            font-family: 'Courier New', Courier, monospace;
            transition: all 0.25s ease;
            outline: none;
        }
        .code-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 24px rgba(124, 92, 255, 0.4);
            background: #100b2e;
        }
        .code-input::placeholder {
            color: rgba(255, 255, 255, 0.18);
            letter-spacing: 12px;
        }

        /* Buttons */
        .btn-submit {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, #6366f1 50%, #ec4899 100%);
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(124, 92, 255, 0.4);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(124, 92, 255, 0.55);
            filter: brightness(1.1);
        }
        .btn-submit:active {
            transform: translateY(0);
        }

        /* Resend & Secondary Actions */
        .action-row {
            margin-top: 1.75rem;
            text-align: center;
            padding-top: 1.25rem;
            border-top: 1px solid var(--border-card);
        }
        .resend-text {
            color: var(--text-muted);
            font-size: 0.88rem;
        }
        .resend-btn {
            background: none;
            border: none;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            text-decoration: underline;
            padding: 0;
            margin-left: 0.35rem;
            transition: color 0.2s;
        }
        .resend-btn:hover {
            color: #a389ff;
        }

        .back-link {
            display: inline-block;
            margin-top: 1rem;
            color: var(--text-muted);
            font-size: 0.82rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: #fff;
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
            <div style="margin: 0.5rem 0;">
                <div class="icon-badge">
                    <i class="fas fa-envelope-circle-check"></i>
                </div>
            </div>
            <h1 class="brand-title">Verifikasi Email Anda</h1>
            <p class="brand-subtitle">
                Masukkan 6 digit kode verifikasi yang telah kami kirimkan ke:
            </p>
            <div class="email-pill">
                <i class="fas fa-paper-plane" style="font-size: 0.8rem;"></i>
                <span>{{ $email ?? session('verify_email') }}</span>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success">
                <i class="fas fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alert-error">
                <i class="fas fa-circle-exclamation"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Verification Form -->
        <form method="POST" action="{{ route('verification.submit') }}">
            @csrf

            <div class="code-input-wrap">
                <label for="code" class="code-label">6 Digit Kode Verifikasi</label>
                <input 
                    type="text" 
                    id="code" 
                    name="code" 
                    class="code-input" 
                    placeholder="------" 
                    maxlength="6" 
                    pattern="[0-9]*" 
                    inputmode="numeric" 
                    required 
                    autofocus 
                    autocomplete="one-time-code"
                >
            </div>

            <button type="submit" class="btn-submit">
                <span>Verifikasi Akun Saya</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <!-- Resend Code Form -->
        <div class="action-row">
            <form method="POST" action="{{ route('verification.resend') }}" style="display: inline;">
                @csrf
                <span class="resend-text">Belum menerima email?</span>
                <button type="submit" class="resend-btn">Kirim Ulang Kode</button>
            </form>
            <div>
                <a href="{{ route('register') }}" class="back-link">
                    <i class="fas fa-arrow-left mr-1"></i> Gunakan email lain / Daftar ulang
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto filter only numeric input
        const input = document.getElementById('code');
        input.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>

