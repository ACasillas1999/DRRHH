<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Recursos Humanos</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f3f5f8;
            --bg-card: rgba(255, 255, 255, 0.88);
            --bg-input: rgba(248, 250, 252, 0.92);
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --primary-light: #dbeafe;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: rgba(226, 232, 240, 0.9);
            --shadow-lg: 0 20px 45px -15px rgba(15, 23, 42, 0.10), 0 4px 12px -4px rgba(15, 23, 42, 0.05);
            --baja: #dc2626;
            --baja-bg: #fef2f2;

            /* Capas del fondo minimalista (Tema Claro) */
            --wave-bg-1: #eef1f5;
            --wave-bg-2: #f9fafb;
            --wave-layer-1: #e4e8ee;
            --wave-layer-2: #f3f5f9;
            --wave-layer-3: #ffffff;
            --wave-layer-4: #eaedf2;
            --wave-layer-5: #fbfcfe;
            --wave-line: rgba(255, 255, 255, 0.85);
            --wave-line-alt: rgba(148, 163, 184, 0.28);
            --wave-shadow: rgba(15, 23, 42, 0.11);
        }

        [data-theme="dark"] {
            --bg-page: #080c14;
            --bg-card: rgba(19, 28, 46, 0.84);
            --bg-input: rgba(11, 15, 25, 0.82);
            --primary: #3b82f6;
            --primary-hover: #60a5fa;
            --primary-light: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: rgba(51, 65, 85, 0.65);
            --shadow-lg: 0 24px 50px -12px rgba(0, 0, 0, 0.55), 0 6px 18px -6px rgba(0, 0, 0, 0.35);
            --baja: #f87171;
            --baja-bg: rgba(127, 29, 29, 0.35);

            /* Capas del fondo minimalista (Tema Oscuro) */
            --wave-bg-1: #070b13;
            --wave-bg-2: #0d1424;
            --wave-layer-1: #10182b;
            --wave-layer-2: #141f36;
            --wave-layer-3: #192642;
            --wave-layer-4: #0e1627;
            --wave-layer-5: #1c2a48;
            --wave-line: rgba(148, 163, 184, 0.18);
            --wave-line-alt: rgba(96, 165, 250, 0.14);
            --wave-shadow: rgba(0, 0, 0, 0.55);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--wave-bg-1) 0%, var(--wave-bg-2) 100%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: background 0.35s ease, color 0.25s ease;
        }

        /* ===== Fondo animado minimalista de ondas orgánicas ===== */
        .login-bg-scene {
            position: fixed;
            inset: -4%;
            width: 108%;
            height: 108%;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .login-bg-svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .wave-drop {
            filter: drop-shadow(-8px 12px 18px var(--wave-shadow));
            transition: fill 0.4s ease, filter 0.4s ease;
        }

        .wave-drop-soft {
            filter: drop-shadow(0px 10px 16px var(--wave-shadow));
            transition: fill 0.4s ease, filter 0.4s ease;
        }

        .wave-lines {
            fill: none;
            stroke: var(--wave-line);
            stroke-width: 1.25;
            stroke-linecap: round;
            transition: stroke 0.4s ease;
        }

        .wave-lines-alt {
            fill: none;
            stroke: var(--wave-line-alt);
            stroke-width: 1.15;
            stroke-linecap: round;
            transition: stroke 0.4s ease;
        }

        /* Animaciones sutiles y fluidas por capa */
        .anim-layer-1 {
            transform-origin: center;
            animation: waveDriftA 22s ease-in-out infinite alternate;
            will-change: transform;
        }

        .anim-layer-2 {
            transform-origin: center;
            animation: waveDriftB 26s ease-in-out infinite alternate;
            will-change: transform;
        }

        .anim-layer-3 {
            transform-origin: center;
            animation: waveDriftC 20s ease-in-out infinite alternate;
            will-change: transform;
        }

        .anim-layer-4 {
            transform-origin: center;
            animation: waveDriftD 28s ease-in-out infinite alternate;
            will-change: transform;
        }

        .anim-lines-top {
            transform-origin: 0% 0%;
            animation: linesFloat 19s ease-in-out infinite alternate;
            will-change: transform;
        }

        @keyframes waveDriftA {
            0%   { transform: translate3d(0px, 0px, 0) scale(1); }
            100% { transform: translate3d(-22px, 16px, 0) scale(1.02); }
        }

        @keyframes waveDriftB {
            0%   { transform: translate3d(0px, 0px, 0) rotate(0deg); }
            100% { transform: translate3d(20px, -18px, 0) rotate(0.9deg); }
        }

        @keyframes waveDriftC {
            0%   { transform: translate3d(0px, 0px, 0) scale(1); }
            100% { transform: translate3d(-16px, -14px, 0) scale(1.018); }
        }

        @keyframes waveDriftD {
            0%   { transform: translate3d(0px, 0px, 0); }
            100% { transform: translate3d(18px, 14px, 0); }
        }

        @keyframes linesFloat {
            0%   { transform: translate3d(0px, 0px, 0) rotate(0deg); }
            100% { transform: translate3d(14px, 10px, 0) rotate(-1.2deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-layer-1, .anim-layer-2, .anim-layer-3, .anim-layer-4, .anim-lines-top {
                animation: none !important;
            }
        }

        /* Botón discreto para alternar tema en Login */
        .theme-toggle-btn {
            position: fixed;
            top: 1.25rem;
            right: 1.25rem;
            z-index: 10;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow-lg);
            transition: all 0.2s ease;
        }

        .theme-toggle-btn:hover {
            color: var(--primary);
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        /* ===== Contenedor del Login ===== */
        .login-stack {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 390px;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .login-card {
            background-color: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-color);
            border-radius: 22px;
            box-shadow: var(--shadow-lg);
            padding: 2.5rem;
            width: 100%;
            transition: background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .login-logo-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .login-logo {
            max-width: 230px;
            width: 100%;
            height: auto;
            object-fit: contain;
        }

        .login-logo-dark { display: none; }
        [data-theme="dark"] .login-logo-light { display: none; }
        [data-theme="dark"] .login-logo-dark { display: block; }

        .subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.88rem;
            font-weight: 500;
            margin-bottom: 1.75rem;
        }

        .campo { margin-bottom: 1rem; }

        .campo label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 0.4rem;
        }

        .campo input {
            width: 100%;
            padding: 0.68rem 0.9rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-input);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.9rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }

        .campo input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
        }

        .btn-login {
            width: 100%;
            padding: 0.78rem;
            border-radius: 10px;
            border: none;
            background-color: var(--primary);
            color: white;
            font-family: inherit;
            font-weight: 600;
            font-size: 0.92rem;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: background-color 0.18s ease, transform 0.15s ease;
        }

        .btn-login:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .error-msg {
            background-color: var(--baja-bg);
            border: 1px solid var(--baja);
            color: var(--baja);
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }

        .btn-kiosko-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            width: 100%;
            padding: 0.85rem 1.1rem;
            border-radius: 14px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            color: var(--text-main);
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            box-shadow: var(--shadow-lg);
            transition: all 0.18s ease;
        }

        .btn-kiosko-link:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-1px);
        }
    </style>
</head>
<body data-theme="light">
    <!-- Fondo animado minimalista de ondas en capas (tema claro y oscuro) -->
    <div class="login-bg-scene" aria-hidden="true">
        <svg class="login-bg-svg" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="waveGradA" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="var(--wave-layer-1)" />
                    <stop offset="100%" stop-color="var(--wave-layer-2)" />
                </linearGradient>
                <linearGradient id="waveGradB" x1="100%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="var(--wave-layer-3)" />
                    <stop offset="100%" stop-color="var(--wave-layer-2)" />
                </linearGradient>
                <linearGradient id="waveGradC" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="var(--wave-layer-4)" />
                    <stop offset="100%" stop-color="var(--wave-layer-5)" />
                </linearGradient>
            </defs>

            <!-- Líneas finas concéntricas esquina superior izquierda -->
            <g class="anim-lines-top">
                <path class="wave-lines" d="M -40 40 Q 120 140 280 -20" />
                <path class="wave-lines" d="M -40 58 Q 130 162 302 -20" />
                <path class="wave-lines" d="M -40 76 Q 140 184 324 -20" />
                <path class="wave-lines" d="M -40 94 Q 150 206 346 -20" />
                <path class="wave-lines" d="M -40 112 Q 160 228 368 -20" />
                <path class="wave-lines" d="M -40 130 Q 170 250 390 -20" />
                <path class="wave-lines-alt" d="M -40 148 Q 180 272 412 -20" />
            </g>

            <!-- Capa trasera derecha + barrido inferior -->
            <g class="anim-layer-1">
                <path class="wave-drop" fill="url(#waveGradA)"
                      d="M 760 -60 C 660 110, 880 240, 840 440 C 800 630, 560 640, 320 560 C 140 500, 10 530, -80 610 L -80 960 L 1520 960 L 1520 -60 Z" />
            </g>

            <!-- Capa intermedia fluida estilo papel recortado -->
            <g class="anim-layer-2">
                <path class="wave-drop" fill="url(#waveGradB)"
                      d="M 880 -60 C 720 70, 960 270, 930 470 C 900 660, 620 710, 360 620 C 170 555, 40 585, -80 675 L -80 960 L 1520 960 L 1520 -60 Z" />
                <!-- Líneas orgánicas paralelas siguiendo la onda principal -->
                <path class="wave-lines" d="M 815 -40 C 990 190, 1140 420, 920 670 C 760 850, 440 810, 120 720" />
                <path class="wave-lines" d="M 835 -40 C 1010 195, 1160 428, 942 682 C 780 865, 455 828, 132 738" />
                <path class="wave-lines" d="M 855 -40 C 1030 200, 1180 436, 964 694 C 800 880, 470 846, 144 756" />
                <path class="wave-lines" d="M 875 -40 C 1050 205, 1200 444, 986 706 C 820 895, 485 864, 156 774" />
                <path class="wave-lines-alt" d="M 895 -40 C 1070 210, 1220 452, 1008 718 C 840 910, 500 882, 168 792" />
            </g>

            <!-- Onda envolvente inferior izquierda -->
            <g class="anim-layer-3">
                <path class="wave-drop-soft" fill="url(#waveGradC)"
                      d="M -80 715 C 140 620, 390 670, 610 770 C 840 875, 1130 895, 1310 720 C 1410 620, 1430 430, 1310 270 C 1220 150, 1270 20, 1440 -50 L 1520 -50 L 1520 960 L -80 960 Z" />
                <!-- Líneas finas inferiores izquierdas -->
                <path class="wave-lines" d="M -50 790 Q 170 705 430 810" />
                <path class="wave-lines" d="M -50 810 Q 175 725 438 830" />
                <path class="wave-lines" d="M -50 830 Q 180 745 446 850" />
                <path class="wave-lines" d="M -50 850 Q 185 765 454 870" />
                <path class="wave-lines-alt" d="M -50 870 Q 190 785 462 890" />
            </g>

            <!-- Primer plano elegante inferior y lateral derecho -->
            <g class="anim-layer-4">
                <path class="wave-drop" fill="var(--wave-layer-3)"
                      d="M 270 960 C 210 810, 340 720, 610 775 C 880 830, 1180 935, 1340 755 C 1440 640, 1370 430, 1280 280 C 1210 165, 1265 45, 1410 -40 L 1520 -40 L 1520 960 Z" />
            </g>
        </svg>
    </div>

    <!-- Botón de tema claro / oscuro -->
    <button type="button" class="theme-toggle-btn" id="loginThemeToggle" title="Cambiar tema" aria-label="Cambiar tema claro u oscuro">
        <svg id="loginSunIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="5"></circle>
            <line x1="12" y1="1" x2="12" y2="3"></line>
            <line x1="12" y1="21" x2="12" y2="23"></line>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
            <line x1="1" y1="12" x2="3" y2="12"></line>
            <line x1="21" y1="12" x2="23" y2="12"></line>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>
        <svg id="loginMoonIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
    </button>

    <div class="login-stack">
        <div class="login-card">
            <div class="login-logo-wrap">
                <img src="{{ asset('images/logo-claro.png') }}" alt="Grupo Ascencio" class="login-logo login-logo-light">
                <img src="{{ asset('images/logo-oscuro.png') }}?v=2" alt="Grupo Ascencio" class="login-logo login-logo-dark">
            </div>
            <p class="subtitle">Recursos Humanos</p>

            @if ($errors->any())
                <div class="error-msg">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="campo">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus>
                </div>
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn-login">Iniciar Sesión</button>
            </form>
        </div>

        <a href="{{ route('kiosko.vacaciones.index') }}" class="btn-kiosko-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><path d="M9 16l2 2 4-4"></path></svg>
            Solicitar Vacaciones (Kiosko de Empleados)
        </a>
    </div>

    <script>
        (function () {
            const sunIcon = document.getElementById('loginSunIcon');
            const moonIcon = document.getElementById('loginMoonIcon');
            const toggleBtn = document.getElementById('loginThemeToggle');

            function aplicarTema(theme) {
                const t = theme === 'dark' ? 'dark' : 'light';
                document.body.setAttribute('data-theme', t);
                if (sunIcon && moonIcon) {
                    sunIcon.style.display = t === 'dark' ? 'none' : 'block';
                    moonIcon.style.display = t === 'dark' ? 'block' : 'none';
                }
            }

            aplicarTema(localStorage.getItem('theme') || 'light');

            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    const actual = document.body.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                    const nuevo = actual === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('theme', nuevo);
                    aplicarTema(nuevo);
                });
            }
        })();
    </script>
</body>
</html>
