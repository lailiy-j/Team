<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel login admin Teman Abadi Makmur – Pengelola Toko Stationery & Printing.">
    <title>Admin Login – Teman Abadi Makmur</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --teal-dark:   #1a3a4a;
            --teal-mid:    #1e4a5c;
            --teal-light:  #2a5f74;
            --crimson:     #8b1a1a;
            --crimson-btn: #c0392b;
            --crimson-hover: #a93226;
            --white:       #ffffff;
            --gray-50:     #f8f9fa;
            --gray-100:    #f1f3f4;
            --gray-200:    #e8eaed;
            --gray-400:    #9aa0a6;
            --gray-600:    #5f6368;
            --text-dark:   #1a1a2e;
        }

        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            background: var(--white);
            overflow: hidden;
        }

        /* ── LEFT PANEL ─────────────────────────────────────── */
        .left-panel {
            width: 50%;
            background: var(--teal-dark);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 36px 48px;
            position: relative;
            overflow: hidden;
        }

        /* subtle background pattern */
        .left-panel::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 360px; height: 360px;
            border-radius: 50%;
            background: rgba(255,255,255,0.03);
        }
        .left-panel::after {
            content: '';
            position: absolute;
            bottom: -100px; left: -60px;
            width: 420px; height: 420px;
            border-radius: 50%;
            background: rgba(255,255,255,0.03);
        }

        /* Logo top-left */
        .logo-area {
            display: flex;
            align-items: center;
            gap: 16px;
            z-index: 1;
        }
        .logo-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.97);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 6px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.25);
        }
        .logo-icon img {
            width: 68px;
            height: 68px;
            object-fit: contain;
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
        }
        .logo-text h2 {
            color: var(--white);
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.5px;
            line-height: 1.3;
        }
        .logo-text p {
            color: rgba(255,255,255,0.60);
            font-size: 12px;
            font-weight: 400;
            margin-top: 3px;
        }

        /* Center content */
        .left-content {
            z-index: 1;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .left-content h1 {
            color: var(--white);
            font-size: clamp(28px, 3.2vw, 42px);
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 18px;
        }
        .left-content p {
            color: rgba(255,255,255,0.65);
            font-size: 14px;
            line-height: 1.7;
            max-width: 320px;
        }

        /* Bottom badges */
        .feature-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            z-index: 1;
        }
        .badge {
            background: rgba(255,255,255,0.10);
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.85);
            font-size: 12px;
            font-weight: 500;
            padding: 7px 16px;
            border-radius: 100px;
            backdrop-filter: blur(4px);
            transition: background 0.2s;
        }
        .badge:hover { background: rgba(255,255,255,0.18); }

        /* ── RIGHT PANEL ─────────────────────────────────────── */
        .right-panel {
            width: 50%;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
        }

        .login-box {
            width: 100%;
            max-width: 380px;
        }

        /* Admin badge pill */
        .admin-pill {
            display: inline-block;
            background: #fff3cd;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 5px 14px;
            border-radius: 100px;
            margin-bottom: 18px;
            text-transform: uppercase;
            border: 1px solid #fde68a;
        }

        .login-box h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 28px;
            line-height: 1.3;
        }

        /* Alert messages */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        /* Form groups */
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 7px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            display: flex;
            align-items: center;
        }
        .input-wrapper input {
            width: 100%;
            padding: 12px 42px;
            background: var(--gray-100);
            border: 1.5px solid var(--gray-200);
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: var(--text-dark);
            outline: none;
            transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
        }
        .input-wrapper input::placeholder { color: var(--gray-400); }
        .input-wrapper input:focus {
            border-color: var(--teal-dark);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(26,58,74,0.10);
        }
        .input-wrapper input.is-error {
            border-color: #ef4444;
            background: #fef2f2;
        }
        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray-400);
            display: flex;
            align-items: center;
            padding: 2px;
            transition: color 0.2s;
        }
        .toggle-password:hover { color: var(--teal-dark); }

        .field-error {
            color: #ef4444;
            font-size: 12px;
            margin-top: 5px;
        }

        /* Remember + forgot */
        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }
        .remember-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 13px;
            color: var(--gray-600);
            user-select: none;
        }
        .remember-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--teal-dark);
            cursor: pointer;
        }
        .forgot-link {
            font-size: 13px;
            color: var(--crimson-btn);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .forgot-link:hover { color: var(--crimson-hover); text-decoration: underline; }

        /* Submit button */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--crimson-btn);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s, box-shadow 0.2s;
            letter-spacing: 0.3px;
        }
        .btn-submit:hover {
            background: var(--crimson-hover);
            box-shadow: 0 4px 16px rgba(192,57,43,0.30);
        }
        .btn-submit:active { transform: scale(0.99); }
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Footer note */
        .login-note {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: var(--gray-400);
            line-height: 1.6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body { flex-direction: column; overflow: auto; }
            .left-panel { width: 100%; min-height: 220px; padding: 28px 28px 20px; }
            .left-content h1 { font-size: 24px; }
            .left-content p { display: none; }
            .right-panel { width: 100%; padding: 32px 24px; align-items: flex-start; }
        }
    </style>
</head>
<body>

    {{-- ───────── LEFT PANEL ───────── --}}
    <div class="left-panel">
        {{-- Logo --}}
        <div class="logo-area">
            <div class="logo-icon">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Abadi Makmur">
            </div>
            <div class="logo-text">
                <h2>TEMAN ABADI MAKMUR</h2>
                <p>Panel Pengelola Toko</p>
            </div>
        </div>

        {{-- Main copy --}}
        <div class="left-content">
            <h1>Kelola pesanan toko<br>dalam satu layar.</h1>
            <p>Pantau pesanan masuk dari web &amp; chatbot, verifikasi pembayaran QRIS, siapkan cetakan, dan cek Order ID saat pick-up.</p>
        </div>

        {{-- Feature badges --}}
        <div class="feature-badges">
            <span class="badge">Pesanan real-time</span>
            <span class="badge">Verifikasi QRIS</span>
            <span class="badge">Antrian cetak</span>
        </div>
    </div>

    {{-- ───────── RIGHT PANEL ───────── --}}
    <div class="right-panel">
        <div class="login-box">

            <span class="admin-pill">Khusus Admin</span>
            <h1>Masuk ke dashboard</h1>

            {{-- Session success message --}}
            @if (session('success'))
                <div class="alert alert-success">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ session('success') }}
                </div>
            @endif

            {{-- Error message --}}
            @if (session('error'))
                <div class="alert alert-error">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->has('email') && !$errors->has('password'))
                <div class="alert alert-error">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $errors->first('email') }}
                </div>
            @endif

            {{-- Login Form --}}
            <form id="admin-login-form" action="{{ route('admin.login.post') }}" method="POST" novalidate>
                @csrf

                {{-- Email --}}
                <div class="form-group">
                    <label for="email">Email admin</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="admin@abadimakmur.id"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            class="{{ $errors->has('email') ? 'is-error' : '' }}"
                            required
                        >
                    </div>
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="form-group">
                    <label for="password">Kata sandi</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4"/>
                            </svg>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            class="{{ $errors->has('password') ? 'is-error' : '' }}"
                            required
                        >
                        <button type="button" class="toggle-password" id="toggle-pwd" aria-label="Toggle password visibility">
                            <svg id="eye-icon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Remember me + Forgot password --}}
                <div class="form-footer">
                    <label class="remember-label">
                        <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        Ingat saya
                    </label>
                    <a href="#" class="forgot-link">Lupa kata sandi?</a>
                </div>

                {{-- Submit --}}
                <button type="submit" id="btn-masuk" class="btn-submit">Masuk</button>
            </form>

            <p class="login-note">
                Akses hanya untuk pengelola UMKM Abadi Makmur.<br>
                Aktivitas login dicatat.
            </p>

        </div>
    </div>

    <script>
        // Toggle show/hide password
        const toggleBtn = document.getElementById('toggle-pwd');
        const pwdInput  = document.getElementById('password');
        const eyeIcon   = document.getElementById('eye-icon');

        const eyeOpen = `<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
        const eyeClosed = `<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`;

        toggleBtn.addEventListener('click', () => {
            const isPassword = pwdInput.type === 'password';
            pwdInput.type = isPassword ? 'text' : 'password';
            eyeIcon.innerHTML = isPassword ? eyeClosed : eyeOpen;
        });

        // Disable button on submit
        document.getElementById('admin-login-form').addEventListener('submit', function () {
            const btn = document.getElementById('btn-masuk');
            btn.disabled = true;
            btn.textContent = 'Memproses...';
        });
    </script>
</body>
</html>
