<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Checador Móvil - Grupo Ascencio</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="manifest" href="{{ route('checador-movil.manifest') }}">
    <meta name="theme-color" content="#1d4ed8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Checador GA">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f1f5f9;
            --bg-card: #ffffff;
            --bg-input: #f8fafc;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --ok: #059669;
            --ok-bg: #ecfdf5;
            --err: #dc2626;
            --err-bg: #fef2f2;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(160deg, #0f172a 0%, #1e3a8a 52%, #f1f5f9 52.2%, #f1f5f9 100%);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .shell {
            width: 100%;
            max-width: 410px;
            animation: loginReveal 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes loginReveal {
            from { opacity: 0; transform: translateY(14px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .transition-overlay {
            position: fixed;
            inset: 0;
            background: rgba(248, 250, 252, 0.96);
            backdrop-filter: blur(6px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            color: #0f172a;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .transition-overlay.show {
            opacity: 1;
            pointer-events: auto;
        }
        .loader-ring {
            position: relative;
            width: 68px;
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .loader-ring::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 3px solid #eff6ff;
            border-top-color: #1d4ed8;
            animation: spinRing 0.8s linear infinite;
        }
        .loader-badge {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: linear-gradient(135deg, #1d4ed8 0%, #4f46e5 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.05rem;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.28);
        }
        @keyframes spinRing {
            to { transform: rotate(360deg); }
        }
        .loader-text {
            font-size: 0.92rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            color: #0f172a;
        }
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            color: #ffffff;
        }
        .brand-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.15rem;
        }
        .brand-title { font-size: 1.2rem; font-weight: 700; line-height: 1.15; }
        .brand-sub { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.12em; opacity: 0.85; }
        .card {
            background: var(--bg-card);
            border-radius: 22px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
            border: 1px solid rgba(226, 232, 240, 0.85);
            padding: 1.65rem 1.45rem 1.75rem;
        }
        .heading { font-size: 1.22rem; font-weight: 700; margin-bottom: 0.3rem; }
        .sub { font-size: 0.86rem; color: var(--text-muted); margin-bottom: 1.3rem; line-height: 1.45; }
        .alert {
            border-radius: 12px;
            padding: 0.8rem 0.95rem;
            font-size: 0.84rem;
            font-weight: 600;
            margin-bottom: 1rem;
            line-height: 1.4;
        }
        .alert-err { background: var(--err-bg); color: var(--err); border: 1px solid rgba(220, 38, 38, 0.25); }
        .alert-ok { background: var(--ok-bg); color: var(--ok); border: 1px solid rgba(5, 150, 105, 0.25); }
        .field { margin-bottom: 1rem; }
        .field label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.38rem;
        }
        .field input {
            width: 100%;
            padding: 0.82rem 0.95rem;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            background: var(--bg-input);
            color: var(--text-main);
            font-family: inherit;
            font-size: 1rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .field input:focus {
            outline: none;
            border-color: var(--primary);
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
        }
        .btn-submit {
            width: 100%;
            margin-top: 0.4rem;
            padding: 0.92rem 1rem;
            border: none;
            border-radius: 14px;
            background: var(--primary);
            color: #ffffff;
            font-family: inherit;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        .btn-submit:hover { background: var(--primary-hover); }
        .btn-submit:active { transform: scale(0.99); }
        .footer-note {
            text-align: center;
            margin-top: 1.15rem;
            font-size: 0.79rem;
            color: var(--text-muted);
            line-height: 1.45;
        }
        .pwa-install-btn {
            display: inline-flex;
            width: 100%;
            margin-top: 0.85rem;
            padding: 0.78rem 1rem;
            border-radius: 13px;
            border: 1.5px solid #bfdbfe;
            background: #eff6ff;
            color: #1d4ed8;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        .pwa-install-btn:hover { background: #dbeafe; }
        .pwa-install-btn:active { transform: scale(0.99); }
        .pwa-install-btn.hidden { display: none; }
        .brand-logo-img {
            max-width: 210px;
            max-height: 52px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .loader-badge img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: inherit;
            display: block;
        }
    </style>
</head>
<body>
    <div class="shell">
        <div class="brand" style="flex-direction: column; gap: 0.35rem; text-align: center;">
            <img src="{{ asset('images/logo-claro.png') }}" alt="Grupo Ascencio" class="brand-logo-img">
            <div class="brand-sub">Checador Móvil</div>
        </div>

        <div class="card">
            @if (session('status'))
                <div class="alert alert-ok">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-err">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <h1 class="heading">Acceso de Empleados</h1>
            <p class="sub">Ingresa tu número de empleado y el PIN asignado por Recursos Humanos para registrar tu entrada o salida.</p>

            <form method="POST" action="{{ route('checador-movil.login.post') }}" id="loginMovilForm">
                @csrf
                <div class="field">
                    <label for="n_empleado">N° de Empleado</label>
                    <input type="text" inputmode="numeric" pattern="[0-9]*" id="n_empleado" name="n_empleado"
                           value="{{ old('n_empleado') }}" placeholder="Ej. 1945" required autofocus>
                </div>

                <div class="field">
                    <label for="pin">PIN de Acceso</label>
                    <input type="password" id="pin" name="pin" placeholder="••••" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn-submit" id="btnLoginSubmit">Entrar al Checador</button>
            </form>

            <button type="button" class="pwa-install-btn" id="btnInstalarPwa">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Instalar App en tu celular</span>
            </button>
        </div>

        <p class="footer-note">
            Solo empleados autorizados por Recursos Humanos pueden ingresar.<br>
            ¿No tienes PIN o lo olvidaste? Solicítalo en RH.
        </p>
    </div>

    <div class="transition-overlay" id="loginOverlay" aria-hidden="true">
        <div class="loader-ring">
            <div class="loader-badge" style="padding: 0; overflow: hidden; background: transparent;">
                <img src="{{ asset('images/favicon.png') }}?v=2" alt="Grupo Ascencio">
            </div>
        </div>
        <div class="loader-text">Verificando acceso...</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('loginMovilForm').addEventListener('submit', function () {
            document.getElementById('btnLoginSubmit').disabled = true;
            document.getElementById('loginOverlay').classList.add('show');
        });

        // Registro de Service Worker e instalación PWA
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(@json(route('checador-movil.sw')), {
                scope: @json(parse_url(route('checador-movil.index'), PHP_URL_PATH) ?: '/checador-movil')
            }).catch(() => {});
        }

        (function () {
            const btnInstall = document.getElementById('btnInstalarPwa');
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            if (isStandalone) {
                btnInstall.classList.add('hidden');
                return;
            }

            let deferredPrompt = null;
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
            });

            btnInstall.addEventListener('click', async () => {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    const res = await deferredPrompt.userChoice;
                    if (res && res.outcome === 'accepted') {
                        btnInstall.classList.add('hidden');
                    }
                    deferredPrompt = null;
                    return;
                }

                const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
                const titulo = isIos ? 'Instalar en iPhone' : 'Instalar Checador GA';
                const html = isIos
                    ? '1. Toca el botón <strong>Compartir</strong> en la barra inferior de Safari.<br>2. Selecciona <strong>"Agregar a pantalla de inicio"</strong>.'
                    : 'Abre el menú del navegador (<strong>⋮</strong>) y toca <strong>"Instalar aplicación"</strong> o <strong>"Agregar a la pantalla principal"</strong>.';

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: titulo,
                        html: html,
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#1d4ed8',
                    });
                } else {
                    alert(titulo + '\n' + html.replace(/<[^>]+>/g, ''));
                }
            });

            window.addEventListener('appinstalled', () => {
                btnInstall.classList.add('hidden');
            });
        })();
    </script>
</body>
</html>
