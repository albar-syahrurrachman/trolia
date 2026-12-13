<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trolia Admin Panel</title>
    <link rel="icon" type="image/png" href="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/trolia_logo.png'))) }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --tg: #1a7e12; --tgd: #166810; --to: #FF4C00; }
        html, body { height: 100%; width: 100%; overflow: hidden; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        #trl-page { display: flex; width: 100vw; height: 100vh; overflow: hidden; }
        #trl-left { width: 43%; height: 100vh; background: var(--tg); position: relative; overflow: hidden; }
        #trl-left::before { content: ''; position: absolute; width: 460px; height: 460px; border-radius: 50%; background: rgba(255,255,255,0.065); top: -150px; right: -130px; pointer-events: none; }
        #trl-left::after { content: ''; position: absolute; width: 260px; height: 260px; border-radius: 50%; background: rgba(255,255,255,0.042); bottom: 50px; left: -80px; pointer-events: none; }
        #trl-wave { position: absolute; right: 0; top: 0; height: 100%; width: 80px; z-index: 4; pointer-events: none; }
        #trl-inner { position: absolute; top: 50%; left: 0; right: 80px; transform: translateY(-50%); z-index: 5; padding: 0 2.8rem; }
        #trl-logo-name { font-size: 72px; font-weight: 900; color: #fff; letter-spacing: -3px; line-height: 1; }
        #trl-logo-name em { color: var(--to); font-style: normal; }
        #trl-logo-tag { font-size: 13px; color: rgba(255,255,255,0.7); margin-top: 8px; }
        #trl-logo-tag b { color: var(--to); font-weight: 600; }
        #trl-hero { margin-top: 2.8rem; }
        #trl-hero h2 { color: #fff; font-size: 36px; font-weight: 800; line-height: 1.2; margin-bottom: 0.9rem; }
        #trl-hero h2 em { color: var(--to); font-style: normal; }
        #trl-hero p { color: rgba(255,255,255,0.68); font-size: 14px; line-height: 1.75; }
        #trl-feats { display: flex; gap: 1.2rem; margin-top: 2.5rem; padding-top: 1.8rem; }
        .trl-feat { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 9px; }
        .trl-feat-ico { width: 58px; height: 58px; border-radius: 50%; background: rgba(255,255,255,0.11); border: 1.5px solid rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; }
        .trl-feat-ico i { font-size: 24px; color: #fff; }
        .trl-feat span { font-size: 11.5px; color: rgba(255,255,255,0.82); text-align: center; font-weight: 500; line-height: 1.4; }
        #trl-right { width: 57%; height: 100vh; background: #ffffff; position: relative; overflow: hidden; }
        #trl-dots { position: absolute; top: 1.5rem; right: 1.5rem; width: 200px; height: 200px; background-image: radial-gradient(circle, #888 1.5px, transparent 1.5px); background-size: 16px 16px; opacity: 0.15; pointer-events: none; z-index: 1; }
        #trl-box { background: #ffffff; border-radius: 20px; box-shadow: 0 8px 48px rgba(0,0,0,0.10), 0 1px 6px rgba(0,0,0,0.05); padding: 2.8rem 2.6rem 2.4rem; width: 430px; max-width: 88%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 2; }
        #trl-head { text-align: center; margin-bottom: 2rem; }
        #trl-head h1 { font-size: 32px; font-weight: 800; letter-spacing: -0.5px; line-height: 1; }
        #trl-head h1 .tg { color: var(--tg); }
        #trl-head h1 .to { color: var(--to); }
        #trl-head p { font-size: 13.5px; color: #aaa; margin-top: 7px; }
        .trl-lbl { display: block; font-size: 13.5px; font-weight: 700; color: #111; margin-bottom: 8px; }
        .trl-iw { position: relative; margin-bottom: 1.3rem; }
        .trl-iw .il, .trl-iw .ir { position: absolute; top: 50%; transform: translateY(-50%); font-size: 17px; color: var(--tg); }
        .trl-iw .il { left: 14px; pointer-events: none; }
        .trl-iw .ir { right: 14px; cursor: pointer; }
        .trl-iw input { width: 100%; padding: 13px 46px; border: 1.5px solid #e3e3e3; border-radius: 10px; font-size: 14px; font-family: inherit; color: #333; background: #ffffff; outline: none; transition: border-color .2s, box-shadow .2s; appearance: none; -webkit-appearance: none; }
        .trl-iw input::placeholder { color: #c0c0c0; }
        .trl-iw input:focus { border-color: var(--tg); box-shadow: 0 0 0 3px rgba(26,126,18,0.10); }
        .trl-iw input.trl-err { border-color: #e53935; box-shadow: 0 0 0 3px rgba(229,57,53,0.08); }
        .trl-iw input:-webkit-autofill, .trl-iw input:-webkit-autofill:hover, .trl-iw input:-webkit-autofill:focus { -webkit-box-shadow: 0 0 0px 1000px #fff inset !important; box-shadow: 0 0 0px 1000px #fff inset !important; -webkit-text-fill-color: #333 !important; }

        /* ===== TOAST NOTIFICATION ===== */
        #trl-toast-container {
            position: fixed;
            top: 1.4rem;
            right: 1.4rem;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }
        .trl-toast {
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 14px 16px 17px;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 500;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #ffffff;
            box-shadow: 0 10px 40px rgba(0,0,0,0.13), 0 2px 10px rgba(0,0,0,0.07);
            border-left: 4px solid #e53935;
            color: #2d2d2d;
            min-width: 290px;
            max-width: 360px;
            pointer-events: all;
            overflow: hidden;
            opacity: 0;
            transform: translateX(24px);
            animation: trl-toast-in 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .trl-toast.trl-toast-warn { border-left-color: #FF4C00; }
        .trl-toast.trl-toast-warn .trl-toast-ico { color: #FF4C00; }
        .trl-toast.trl-toast-warn .trl-toast-bar { background: #FF4C00; }
        @keyframes trl-toast-in { to { opacity: 1; transform: translateX(0); } }
        .trl-toast.trl-toast-hide { animation: trl-toast-out 0.35s cubic-bezier(0.55, 0, 0.45, 1) forwards; }
        @keyframes trl-toast-out { to { opacity: 0; transform: translateX(24px); } }
        .trl-toast-ico { font-size: 17px; color: #e53935; flex-shrink: 0; margin-top: 1px; }
        .trl-toast-body { flex: 1; }
        .trl-toast-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #999; margin-bottom: 3px; }
        .trl-toast-msg { font-size: 13.5px; font-weight: 500; color: #2d2d2d; line-height: 1.45; }
        .trl-toast-close { font-size: 15px; color: #bbb; cursor: pointer; flex-shrink: 0; padding: 1px 3px; border-radius: 4px; transition: color 0.15s, background 0.15s; margin-top: -1px; }
        .trl-toast-close:hover { color: #555; background: #f0f0f0; }
        .trl-toast-bar { position: absolute; bottom: 0; left: 0; height: 3px; width: 100%; background: #e53935; opacity: 0.3; border-radius: 0 0 0 10px; transform-origin: left; animation: trl-shrink 4.5s linear forwards; }
        @keyframes trl-shrink { from { transform: scaleX(1); } to { transform: scaleX(0); } }
        /* ===== END TOAST ===== */

        #trl-extras { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.6rem; }
        #trl-extras label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #555; cursor: pointer; user-select: none; }
        #trl-forgot { font-size: 13px; color: var(--tg); font-weight: 500; text-decoration: none; }
        #trl-forgot:hover { text-decoration: underline; }
        #trl-remember { appearance: none; -webkit-appearance: none; width: 17px !important; height: 17px !important; border: 2px solid #ccc !important; border-radius: 4px !important; padding: 0 !important; margin: 0 !important; cursor: pointer; position: relative; flex-shrink: 0; background: #fff !important; outline: none; transition: border-color .2s, background .2s; box-shadow: none !important; }
        #trl-remember:checked { background: var(--tg) !important; border-color: var(--tg) !important; }
        #trl-remember:checked::after { content: ''; position: absolute; left: 3px; top: 0px; width: 6px; height: 10px; border: 2px solid #fff; border-top: none; border-left: none; transform: rotate(45deg); }
        #trl-submit { width: 100%; padding: 14px; background: var(--tg); color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; font-family: inherit; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background .2s; margin-bottom: 1.4rem; letter-spacing: 0.1px; }
        #trl-submit:hover { background: var(--tgd); }
        #trl-or { display: flex; align-items: center; gap: 10px; margin-bottom: 1rem; }
        #trl-or hr { flex: 1; border: none; border-top: 1px solid #f0f0f0; }
        #trl-or span { font-size: 11.5px; color: #c5c5c5; }
        #trl-foot { display: flex; flex-direction: column; align-items: center; gap: 4px; }
        #trl-secure { display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--tg); font-weight: 500; }
        #trl-copy { font-size: 11px; color: #c5c5c5; }
        @media (max-width: 768px) {
            html, body {
                height: auto;
                min-height: 100%;
                overflow-x: hidden;
                overflow-y: auto;
            }
            #trl-page {
                width: 100%;
                height: auto;
                min-height: 100vh;
                min-height: 100svh;
                overflow: visible;
            }
            #trl-left { display: none; }
            #trl-right {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 100%;
                height: auto;
                min-height: 100vh;
                min-height: 100svh;
                padding: 24px 0;
                overflow: visible;
            }
            #trl-box {
                position: relative;
                top: auto;
                left: auto;
                width: min(430px, calc(100% - 32px));
                max-width: none;
                margin: auto;
                padding: 2rem 1.5rem;
                transform: none;
            }
            #trl-toast-container {
                top: 12px;
                right: 12px;
                left: 12px;
            }
            .trl-toast {
                width: 100%;
                min-width: 0;
                max-width: none;
            }
        }
        @media (max-width: 380px) {
            #trl-box {
                padding: 1.75rem 1.25rem;
            }
            #trl-head h1 {
                font-size: 28px;
            }
            #trl-extras {
                align-items: flex-start;
                flex-wrap: wrap;
                gap: 12px;
            }
        }
    </style>
</head>
<body>

{{-- ===== TOAST CONTAINER ===== --}}
@if ($errors->any())
<div id="trl-toast-container">
    @php $accessError = 'Akun ini tidak memiliki akses admin.'; @endphp
    @foreach ($errors->all() as $error)
        @php $isAccess = $error === $accessError; @endphp
        <div class="trl-toast {{ $isAccess ? 'trl-toast-warn' : '' }}" role="alert">
            <i class="bi {{ $isAccess ? 'bi-shield-x' : 'bi-exclamation-circle-fill' }} trl-toast-ico"></i>
            <div class="trl-toast-body">
                <div class="trl-toast-title">{{ $isAccess ? 'Akses Ditolak' : 'Login Gagal' }}</div>
                <div class="trl-toast-msg">{{ $error }}</div>
            </div>
            <i class="bi bi-x trl-toast-close" onclick="dismissToast(this.closest('.trl-toast'))"></i>
            <div class="trl-toast-bar"></div>
        </div>
    @endforeach
</div>
@endif
{{-- ===== END TOAST ===== --}}

<div id="trl-page">
    <div id="trl-left">
        <svg id="trl-wave" viewBox="0 0 80 900" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,0 Q40,225 12,450 Q-12,675 35,900 L80,900 L80,0 Z" fill="#FF4C00" opacity="0.9"/>
            <path d="M18,0 Q58,225 30,450 Q2,675 50,900 L80,900 L80,0 Z" fill="#ffffff"/>
        </svg>
        <div id="trl-inner">
            <div id="trl-logo">
                <div id="trl-logo-name">tr<em>o</em>lia</div>
                <p id="trl-logo-tag">— Belanja <b>Mudah</b>, Harga <b>Hemat</b> —</p>
            </div>
            <div id="trl-hero">
                <h2>Solusi Belanja<br>Cerdas & <em>Hemat</em></h2>
                <p>Kelola admin yang dirancang untuk<br>kemudahan, keamanan, dan efisiensi.</p>
            </div>
            <div id="trl-feats">
                <div class="trl-feat">
                    <div class="trl-feat-ico"><i class="bi bi-shield-check"></i></div>
                    <span>Keamanan Terjamin</span>
                </div>
                <div class="trl-feat">
                    <div class="trl-feat-ico"><i class="bi bi-bar-chart-line"></i></div>
                    <span>Data Real-time</span>
                </div>
                <div class="trl-feat">
                    <div class="trl-feat-ico"><i class="bi bi-people"></i></div>
                    <span>Mudah Digunakan</span>
                </div>
            </div>
        </div>
    </div>
    <div id="trl-right">
        <div id="trl-dots"></div>
        <div id="trl-box">
            <div id="trl-head">
                <h1><span class="tg">Trolia </span><span class="to">Admin</span></h1>
                <p>Masuk untuk melanjutkan</p>
            </div>

            <form action="{{ route('admin.login.post') }}" method="POST" novalidate>
                @csrf

                {{-- Email --}}
                <label class="trl-lbl" for="email">Email Address</label>
                <div class="trl-iw">
                    <i class="bi bi-person il"></i>
                    <input type="email" id="email" name="email"
                        placeholder="Masukkan email Anda"
                        value="{{ old('email') }}"
                        class="{{ $errors->has('email') ? 'trl-err' : '' }}"
                        required autocomplete="email">
                </div>

                {{-- Password --}}
                <label class="trl-lbl" for="password">Password</label>
                <div class="trl-iw">
                    <i class="bi bi-lock il"></i>
                    <input type="password" id="password" name="password"
                        placeholder="Masukkan password Anda"
                        class="{{ $errors->has('password') ? 'trl-err' : '' }}"
                        required autocomplete="new-password">
                    <i class="bi bi-eye ir" id="trl-eye"></i>
                </div>

                <div id="trl-extras">
                    <label>
                        <input type="checkbox" name="remember" id="trl-remember">
                        Ingat saya
                    </label>
                    <a href="#" id="trl-forgot">Lupa password?</a>
                </div>

                <button type="submit" id="trl-submit">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </form>

            <div id="trl-foot">
                <div id="trl-secure"><i class="bi bi-shield-check"></i> Akses aman & terenkripsi</div>
                <p id="trl-copy">&copy; {{ date('Y') }} Trolia. All Rights Reserved.</p>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle password visibility
    const e = document.getElementById('trl-eye');
    const p = document.getElementById('password');
    if (e && p) {
        e.addEventListener('click', () => {
            p.type = p.type === 'password' ? 'text' : 'password';
            e.classList.toggle('bi-eye');
            e.classList.toggle('bi-eye-slash');
        });
    }

    // Toast dismiss
    function dismissToast(el) {
        el.classList.add('trl-toast-hide');
        setTimeout(() => {
            el.remove();
            const container = document.getElementById('trl-toast-container');
            if (container && container.children.length === 0) container.remove();
        }, 380);
    }

    // Auto-dismiss setelah 4.5s
    document.querySelectorAll('.trl-toast').forEach((toast, i) => {
        setTimeout(() => dismissToast(toast), 4500 + (i * 300));
    });
</script>
</body>
</html>