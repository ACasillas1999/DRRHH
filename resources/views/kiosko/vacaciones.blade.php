<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiosko de Vacaciones - Grupo Ascencio</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --bg-subtle: #f1f5f9;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --primary-light: #eff6ff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --ok: #059669;
            --ok-bg: rgba(16, 185, 129, 0.12);
            --warn: #d97706;
            --warn-bg: rgba(245, 158, 11, 0.12);
            --err: #dc2626;
        }
        [data-theme="dark"] {
            --bg-page: #0b0f19;
            --bg-card: #111827;
            --bg-subtle: #1a2438;
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --primary-light: rgba(59, 130, 246, 0.16);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #24324a;
            --ok: #34d399;
            --ok-bg: rgba(16, 185, 129, 0.18);
            --warn: #fbbf24;
            --warn-bg: rgba(245, 158, 11, 0.18);
            --err: #f87171;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            height: 100%;
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-card);
            color: var(--text-main);
        }

        /* Layout Split Corporativo 42 / 58 */
        .kiosk-split {
            display: grid;
            grid-template-columns: minmax(340px, 42%) 1fr;
            min-height: 100vh;
            width: 100%;
        }

        /* Panel Izquierdo Corporativo */
        .kiosk-hero {
            background: linear-gradient(155deg, #0f2557 0%, #1e3a8a 42%, #1d4ed8 100%);
            color: #ffffff;
            padding: 2.5rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .kiosk-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: 0.55;
            pointer-events: none;
        }
        .kiosk-hero::after {
            content: '';
            position: absolute;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(96, 165, 250, 0.25) 0%, transparent 70%);
            bottom: -120px;
            right: -100px;
            pointer-events: none;
        }
        .hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 2.25rem;
        }

        .hero-brand {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.45rem;
        }
        .hero-logo-img {
            max-width: 210px;
            max-height: 52px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .hero-logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: -0.02em;
            flex-shrink: 0;
        }
        .hero-brand-title {
            font-size: 1.2rem;
            font-weight: 700;
            line-height: 1.2;
        }
        .hero-brand-sub {
            font-size: 0.82rem;
            color: rgba(219, 234, 254, 0.85);
            margin-top: 0.1rem;
        }

        .hero-clock-block {
            padding: 1.35rem 1.5rem;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(6px);
        }
        .hero-date {
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #bfdbfe;
        }
        .hero-time {
            font-size: 2.9rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.1;
            margin-top: 0.2rem;
            font-variant-numeric: tabular-nums;
        }

        .hero-steps-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #bfdbfe;
            margin-bottom: 1rem;
        }
        .hero-steps {
            display: flex;
            flex-direction: column;
            gap: 1.05rem;
        }
        .hero-step {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            opacity: 0.72;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .hero-step.is-active {
            opacity: 1;
        }
        .hero-step-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .hero-step.is-active .hero-step-num {
            background: #ffffff;
            color: #1e3a8a;
            border-color: #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .hero-step.is-done .hero-step-num {
            background: #10b981;
            border-color: #10b981;
            color: #ffffff;
        }
        .hero-step-text {
            font-size: 0.9rem;
            line-height: 1.45;
            color: #eff6ff;
        }
        .hero-step-text strong {
            display: block;
            font-size: 0.94rem;
            color: #ffffff;
        }

        .hero-footer {
            position: relative;
            z-index: 2;
            padding-top: 1.5rem;
            margin-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .hero-footer-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-hero-ghost {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 0.95rem;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-hero-ghost:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        /* Panel Derecho de Trabajo */
        .kiosk-workspace {
            background-color: var(--bg-card);
            padding: 2.5rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            overflow-y: auto;
        }
        .workspace-inner {
            width: 100%;
            max-width: 560px;
            display: flex;
            flex-direction: column;
            gap: 1.35rem;
        }

        .ws-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--primary);
        }
        .ws-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            margin-top: 0.3rem;
            line-height: 1.18;
        }
        .ws-desc {
            font-size: 0.92rem;
            color: var(--text-muted);
            margin-top: 0.35rem;
            line-height: 1.45;
        }

        .search-wrap {
            position: relative;
        }
        .search-wrap .search-icon {
            position: absolute;
            left: 1.15rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            padding: 1.05rem 3rem 1.05rem 3.15rem;
            border-radius: 14px;
            border: 2px solid var(--border-color);
            background-color: var(--bg-page);
            color: var(--text-main);
            font-family: inherit;
            font-size: 1.05rem;
            font-weight: 500;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(29, 78, 216, 0.12);
        }
        .btn-clear-search {
            position: absolute;
            right: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: none;
            background: var(--bg-subtle);
            color: var(--text-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-clear-search:hover { color: var(--text-main); }

        .results-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            max-height: 360px;
            overflow-y: auto;
            padding-right: 0.15rem;
        }
        .result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            padding: 0.95rem 1.1rem;
            border-radius: 14px;
            border: 1.5px solid var(--border-color);
            background-color: var(--bg-page);
            cursor: pointer;
            text-align: left;
            width: 100%;
            font-family: inherit;
            color: var(--text-main);
            transition: all 0.15s ease;
        }
        .result-item:hover {
            border-color: var(--primary);
            background-color: var(--primary-light);
            transform: translateY(-1px);
        }
        .result-name {
            font-weight: 700;
            font-size: 0.96rem;
        }
        .result-meta {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.18rem;
        }
        .result-days {
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.32rem 0.72rem;
            border-radius: 9999px;
            background-color: var(--ok-bg);
            color: var(--ok);
            white-space: nowrap;
            flex-shrink: 0;
        }

        .ws-info-strip {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            background-color: var(--bg-page);
            border: 1px solid var(--border-color);
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Paso 2 */
        .selected-emp-card {
            background-color: var(--bg-page);
            border: 1.5px solid var(--border-color);
            border-radius: 16px;
            padding: 1.1rem 1.2rem;
            display: flex;
            flex-direction: column;
            gap: 0.95rem;
        }
        .selected-emp-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .btn-change-emp {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 0.42rem 0.8rem;
            border-radius: 9px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s ease;
        }
        .btn-change-emp:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .emp-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.65rem;
        }
        .emp-stat-box {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.7rem 0.8rem;
        }
        .emp-stat-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
        }
        .emp-stat-val {
            font-size: 0.96rem;
            font-weight: 800;
            margin-top: 0.18rem;
        }

        .presets-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .presets-label {
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            margin-right: 0.25rem;
        }
        .preset-chip {
            padding: 0.42rem 0.82rem;
            border-radius: 9px;
            border: 1.5px solid var(--border-color);
            background-color: var(--bg-page);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .preset-chip:hover,
        .preset-chip.active {
            border-color: var(--primary);
            background-color: var(--primary);
            color: #ffffff;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }
        .campo label {
            display: block;
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.4rem;
        }
        .campo input,
        .campo textarea {
            width: 100%;
            padding: 0.78rem 0.95rem;
            border-radius: 11px;
            border: 1.5px solid var(--border-color);
            background-color: var(--bg-page);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.95rem;
            transition: border-color 0.15s ease;
        }
        .campo input:focus,
        .campo textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        /* 12-28: formato de solicitud y solicitud firmada */
        .formato-box {
            border: 1.5px dashed var(--border-color);
            border-radius: 12px;
            padding: 0.85rem 0.95rem;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .formato-acciones { display: flex; gap: 0.55rem; flex-wrap: wrap; }
        .btn-formato {
            display: inline-flex; align-items: center; gap: 0.45rem;
            padding: 0.55rem 0.9rem; border-radius: 10px;
            border: 1.5px solid var(--border-color); background: transparent;
            color: var(--text-main); font: inherit; font-size: 0.85rem; font-weight: 700;
            text-decoration: none; cursor: pointer;
        }
        .btn-formato:hover { border-color: var(--primary); }
        .btn-formato-main { border-color: var(--primary); color: var(--primary); }
        .btn-formato:disabled { opacity: 0.6; cursor: wait; }
        .formato-hint { font-size: 0.78rem; color: var(--text-muted); }
        .formato-upload {
            display: flex !important; align-items: center; gap: 0.5rem;
            padding: 0.7rem 0.9rem; border-radius: 10px;
            background-color: var(--bg-page); border: 1.5px solid var(--border-color);
            font-size: 0.85rem !important; font-weight: 700 !important; text-transform: none !important;
            letter-spacing: 0 !important; color: var(--text-main) !important; margin: 0 !important; cursor: pointer;
        }
        .formato-upload:hover { border-color: var(--primary); }
        .formato-upload.has-file { border-color: var(--ok); color: var(--ok) !important; }

        .days-summary-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.65rem;
            padding: 0.9rem 1.05rem;
            border-radius: 12px;
            background-color: var(--ok-bg);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--ok);
            font-size: 0.9rem;
            font-weight: 600;
        }
        .days-summary-bar.is-warn {
            background-color: var(--warn-bg);
            border-color: rgba(245, 158, 11, 0.35);
            color: var(--warn);
        }

        .btn-submit-kiosk {
            width: 100%;
            padding: 1rem 1.25rem;
            border-radius: 13px;
            border: none;
            background-color: var(--primary);
            color: #ffffff;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            box-shadow: 0 8px 20px -6px rgba(29, 78, 216, 0.45);
            transition: background-color 0.15s ease, transform 0.15s ease;
        }
        .btn-submit-kiosk:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }
        .btn-submit-kiosk:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

        .kiosk-hint {
            font-size: 0.82rem;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.45;
        }
        .hidden { display: none !important; }

        /* Responsive tablet vertical y móvil */
        @media (max-width: 900px) {
            .kiosk-split {
                grid-template-columns: 1fr;
                min-height: 100vh;
            }
            .kiosk-hero {
                padding: 1.4rem 1.25rem;
            }
            .hero-inner { gap: 1.15rem; }
            .hero-clock-block {
                padding: 0.85rem 1rem;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .hero-time { font-size: 1.65rem; margin-top: 0; }
            .hero-steps-wrap { display: none; }
            .hero-footer { margin-top: 1rem; padding-top: 0.9rem; }
            .kiosk-workspace {
                padding: 1.5rem 1.15rem 2.5rem;
                justify-content: flex-start;
            }
            .ws-title { font-size: 1.35rem; }
            .emp-stats-grid { grid-template-columns: 1fr; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body data-theme="light">
    <div class="kiosk-split">
        <!-- PANEL IZQUIERDO CORPORATIVO -->
        <aside class="kiosk-hero">
            <div class="hero-inner">
                <div class="hero-brand">
                    <img src="{{ asset('images/logo-oscuro.png') }}?v=2" alt="Grupo Ascencio" class="hero-logo-img">
                    <div class="hero-brand-sub">Kiosko de Autoservicio · Recursos Humanos</div>
                </div>

                <div class="hero-clock-block">
                    <div class="hero-date" id="heroLiveDate">—</div>
                    <div class="hero-time" id="heroLiveTime">--:--</div>
                </div>

                <div class="hero-steps-wrap">
                    <div class="hero-steps-title">¿Cómo solicitar tus vacaciones?</div>
                    <div class="hero-steps">
                        <div class="hero-step is-active" id="heroStep1">
                            <span class="hero-step-num" id="heroStep1Num">1</span>
                            <div class="hero-step-text">
                                <strong>Búscate en el sistema</strong>
                                Escribe tu número de empleado o nombre completo y selecciónate.
                            </div>
                        </div>
                        <div class="hero-step" id="heroStep2">
                            <span class="hero-step-num">2</span>
                            <div class="hero-step-text">
                                <strong>Elige tus fechas</strong>
                                Confirma tu identidad, selecciona el periodo y verifica tus días hábiles.
                            </div>
                        </div>
                        <div class="hero-step" id="heroStep3">
                            <span class="hero-step-num">3</span>
                            <div class="hero-step-text">
                                <strong>Seguimiento por WhatsApp</strong>
                                Tu jefe directo recibe el aviso al instante y te notificamos cada avance.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-footer">
                <span style="font-size: 0.78rem; color: rgba(219, 234, 254, 0.8);">Portal de Empleados</span>
                <div class="hero-footer-actions">
                    <button type="button" class="btn-hero-ghost" onclick="toggleKioskTheme()" title="Cambiar tema claro/oscuro">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
                    </button>
                    <a href="{{ route('login') }}" class="btn-hero-ghost">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        Iniciar Sesión
                    </a>
                </div>
            </div>
        </aside>

        <!-- PANEL DERECHO DE TRABAJO -->
        <main class="kiosk-workspace">
            <!-- PASO 1: BUSCAR EMPLEADO -->
            <div class="workspace-inner" id="stepSearchCard">
                <div>
                    <div class="ws-kicker">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Paso 1 de 2 · Kiosko de Vacaciones
                    </div>
                    <h1 class="ws-title">Encuentra tu expediente</h1>
                    <p class="ws-desc">
                        Escribe tu <strong>número de empleado</strong> o tu <strong>nombre</strong> para consultar tus días disponibles y enviar tu solicitud.
                    </p>
                </div>

                <div class="search-wrap">
                    <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" id="kioskSearchInput" class="search-input" placeholder="Ej. 1020 o Juan Pérez..." autocomplete="off" autofocus>
                    <button type="button" id="btnClearSearch" class="btn-clear-search hidden" onclick="clearSearchInput()" title="Limpiar búsqueda">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <div id="kioskSearchStatus" class="kiosk-hint hidden"></div>
                <div id="kioskResultsList" class="results-list hidden"></div>

                <div class="ws-info-strip">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; color: var(--primary);"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span>Si no apareces en la búsqueda o tus días disponibles no coinciden, acude con <strong>Recursos Humanos</strong> para actualizar tu expediente.</span>
                </div>
            </div>

            <!-- PASO 2: FORMULARIO DE SOLICITUD -->
            <div class="workspace-inner hidden" id="stepFormCard">
                <div>
                    <div class="ws-kicker">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Paso 2 de 2 · Completa tu solicitud
                    </div>
                    <h1 class="ws-title">Selecciona tus fechas</h1>
                </div>

                <div class="selected-emp-card">
                    <div class="selected-emp-head">
                        <div>
                            <div id="selEmpNombre" style="font-weight: 800; font-size: 1.05rem;">—</div>
                            <div id="selEmpMeta" style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
                        </div>
                        <button type="button" class="btn-change-emp" onclick="resetKiosk()">Cambiar empleado</button>
                    </div>

                    <div class="emp-stats-grid">
                        <div class="emp-stat-box">
                            <div class="emp-stat-label">Disponibles</div>
                            <div class="emp-stat-val" id="selEmpDisp" style="color: var(--ok);">—</div>
                        </div>
                        <div class="emp-stat-box">
                            <div class="emp-stat-label">Jefe Directo</div>
                            <div class="emp-stat-val" id="selEmpJefe" style="font-size: 0.84rem;">—</div>
                        </div>
                        <div class="emp-stat-box">
                            <div class="emp-stat-label">Jornada</div>
                            <div class="emp-stat-val" id="selEmpJornada" style="font-size: 0.84rem;">—</div>
                        </div>
                    </div>
                </div>

                <div class="campo hidden" id="campoFnacWrap">
                    <label for="kioskFnac">Confirma tu fecha de nacimiento (verificación de identidad)</label>
                    <input type="date" id="kioskFnac">
                </div>

                <div class="presets-row">
                    <span class="presets-label">Atajos:</span>
                    <button type="button" class="preset-chip" onclick="applyPresetDays(1, this)">1 día</button>
                    <button type="button" class="preset-chip" onclick="applyPresetDays(3, this)">3 días</button>
                    <button type="button" class="preset-chip" onclick="applyPresetDays(5, this)">5 días</button>
                    <button type="button" class="preset-chip" onclick="applyPresetDays(6, this)">6 días</button>
                </div>

                <div class="form-grid-2">
                    <div class="campo">
                        <label for="kioskFechaIni">Fecha de inicio</label>
                        <input type="date" id="kioskFechaIni" min="{{ $hoyMx }}" value="{{ $hoyMx }}" onchange="clearPresetActive(); recalcKioskDays()">
                    </div>
                    <div class="campo">
                        <label for="kioskFechaFin">Fecha final</label>
                        <input type="date" id="kioskFechaFin" min="{{ $hoyMx }}" value="{{ $hoyMx }}" onchange="clearPresetActive(); recalcKioskDays()">
                    </div>
                </div>

                <div class="days-summary-bar" id="kioskDaysSummary">
                    <span>Días hábiles a solicitar: <strong id="kioskDaysCount">0</strong></span>
                    <span>Saldo estimado: <strong id="kioskSaldoEst">—</strong></span>
                </div>

                <div class="campo">
                    <label for="kioskConcepto">Motivo o comentario</label>
                    <textarea id="kioskConcepto" rows="2" maxlength="500" placeholder="Ej. Vacaciones familiares, descanso programado..."></textarea>
                </div>

                {{-- 12-28: formato de solicitud (en blanco o llenado) + solicitud firmada opcional --}}
                <div class="campo">
                    <label>Solicitud de vacaciones (formato)</label>
                    <div class="formato-box">
                        <div class="formato-acciones">
                            <button type="button" class="btn-formato btn-formato-main" id="btnFormatoLlenado" onclick="descargarFormatoLlenado()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><polyline points="7 10 12 15 17 10"/><line x1="4" y1="20" x2="20" y2="20"/></svg>
                                <span>Descargar solicitud llenada</span>
                            </button>
                            <a href="{{ route('kiosko.vacaciones.formato') }}" class="btn-formato">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><polyline points="7 10 12 15 17 10"/><line x1="4" y1="20" x2="20" y2="20"/></svg>
                                <span>Descargar formato en blanco</span>
                            </a>
                        </div>
                        <div class="formato-hint">La solicitud llenada trae tus datos y las fechas de arriba. Imprímela, fírmala y súbela aquí.</div>

                        <label class="formato-upload" for="kioskArchivo">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3"/><polyline points="7 8 12 3 17 8"/><line x1="4" y1="20" x2="20" y2="20"/></svg>
                            <span id="kioskArchivoNombre">Subir solicitud firmada (opcional) · PDF, foto o Excel</span>
                        </label>
                        <input type="file" id="kioskArchivo" hidden accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls" onchange="onKioskArchivo(this)">
                    </div>
                </div>

                <button type="button" id="btnEnviarKiosk" class="btn-submit-kiosk" onclick="submitKioskVacacion()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    Enviar Solicitud de Vacaciones
                </button>
            </div>
        </main>
    </div>

    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script>
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) document.body.setAttribute('data-theme', savedTheme);

        function toggleKioskTheme() {
            const next = document.body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.body.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
        }

        // Reloj en vivo para el panel izquierdo del kiosko
        function updateHeroClock() {
            const now = new Date();
            const dateStr = now.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            const timeStr = now.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', hour12: true });
            const dEl = document.getElementById('heroLiveDate');
            const tEl = document.getElementById('heroLiveTime');
            if (dEl) dEl.textContent = dateStr;
            if (tEl) tEl.textContent = timeStr;
        }
        updateHeroClock();
        setInterval(updateHeroClock, 15000);

        const HOY_MX = @json($hoyMx);
        const CSRF_TOKEN = @json(csrf_token());
        let selectedEmp = null;
        let searchTimer = null;

        function escHtml(s) {
            return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function setHeroStep(stepNum) {
            const s1 = document.getElementById('heroStep1');
            const s1Num = document.getElementById('heroStep1Num');
            const s2 = document.getElementById('heroStep2');
            if (stepNum === 1) {
                s1?.classList.add('is-active');
                s1?.classList.remove('is-done');
                if (s1Num) s1Num.textContent = '1';
                s2?.classList.remove('is-active');
            } else {
                s1?.classList.remove('is-active');
                s1?.classList.add('is-done');
                if (s1Num) s1Num.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
                s2?.classList.add('is-active');
            }
        }

        function clearSearchInput() {
            const inp = document.getElementById('kioskSearchInput');
            inp.value = '';
            document.getElementById('btnClearSearch').classList.add('hidden');
            document.getElementById('kioskResultsList').classList.add('hidden');
            document.getElementById('kioskResultsList').innerHTML = '';
            document.getElementById('kioskSearchStatus').classList.add('hidden');
            inp.focus();
        }

        document.getElementById('kioskSearchInput').addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            const listEl = document.getElementById('kioskResultsList');
            const statusEl = document.getElementById('kioskSearchStatus');
            document.getElementById('btnClearSearch').classList.toggle('hidden', q.length === 0);

            if (q.length < 2) {
                listEl.classList.add('hidden');
                listEl.innerHTML = '';
                statusEl.classList.add('hidden');
                return;
            }

            statusEl.textContent = 'Buscando...';
            statusEl.classList.remove('hidden');

            searchTimer = setTimeout(async () => {
                try {
                    const resp = await fetch(`{{ route('kiosko.vacaciones.buscar') }}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await resp.json();
                    const emps = Array.isArray(data.empleados) ? data.empleados : [];

                    if (emps.length === 0) {
                        listEl.classList.add('hidden');
                        listEl.innerHTML = '';
                        statusEl.textContent = 'No se encontraron empleados activos con esa búsqueda.';
                        return;
                    }

                    statusEl.classList.add('hidden');
                    listEl.innerHTML = emps.map((emp, idx) => `
                        <button type="button" class="result-item" data-idx="${idx}">
                            <div>
                                <div class="result-name">#${emp.n_empleado} — ${escHtml(emp.nombre)}</div>
                                <div class="result-meta">${escHtml(emp.puesto)} · ${escHtml(emp.sucursal)} · Jefe: ${escHtml(emp.jefe_directo)}</div>
                            </div>
                            <span class="result-days">${emp.disponibles} día(s)</span>
                        </button>
                    `).join('');
                    listEl.classList.remove('hidden');

                    listEl.querySelectorAll('.result-item').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            selectEmployee(emps[parseInt(btn.dataset.idx, 10)]);
                        });
                    });
                } catch (e) {
                    statusEl.textContent = 'Error al buscar. Intenta nuevamente.';
                }
            }, 240);
        });

        function selectEmployee(emp) {
            selectedEmp = emp;
            document.getElementById('selEmpNombre').textContent = `#${emp.n_empleado} — ${emp.nombre}`;
            document.getElementById('selEmpMeta').textContent = `${emp.puesto} · ${emp.sucursal}`;
            document.getElementById('selEmpDisp').textContent = `${emp.disponibles} día(s)`;
            document.getElementById('selEmpJefe').textContent = emp.jefe_directo;
            document.getElementById('selEmpJornada').textContent = emp.etiqueta_dias;

            const fnacWrap = document.getElementById('campoFnacWrap');
            const fnacInput = document.getElementById('kioskFnac');
            fnacInput.value = '';
            fnacWrap.classList.toggle('hidden', !emp.requiere_fnac);

            document.getElementById('kioskFechaIni').value = HOY_MX;
            document.getElementById('kioskFechaFin').value = HOY_MX;
            document.getElementById('kioskConcepto').value = '';
            clearPresetActive();

            document.getElementById('stepSearchCard').classList.add('hidden');
            document.getElementById('stepFormCard').classList.remove('hidden');
            setHeroStep(2);
            recalcKioskDays();
        }

        function resetKiosk() {
            selectedEmp = null;
            limpiarKioskArchivo();
            document.getElementById('stepFormCard').classList.add('hidden');
            document.getElementById('stepSearchCard').classList.remove('hidden');
            setHeroStep(1);
            clearSearchInput();
        }

        function clearPresetActive() {
            document.querySelectorAll('.preset-chip').forEach(b => b.classList.remove('active'));
        }

        // Calcula la fecha final para cubrir exactamente N días laborales según la jornada del empleado
        function applyPresetDays(targetWorkingDays, btnEl) {
            if (!selectedEmp) return;
            clearPresetActive();
            if (btnEl) btnEl.classList.add('active');

            const iniInput = document.getElementById('kioskFechaIni');
            const finInput = document.getElementById('kioskFechaFin');
            const iniStr = iniInput.value || HOY_MX;
            const diasLab = selectedEmp.dias_laborales || [1, 2, 3, 4, 5];

            const cur = new Date(iniStr + 'T00:00:00');
            let counted = 0;
            let guard = 0;
            while (counted < targetWorkingDays && guard < 60) {
                const isoDay = cur.getDay() === 0 ? 7 : cur.getDay();
                if (diasLab.includes(isoDay)) counted++;
                if (counted < targetWorkingDays) cur.setDate(cur.getDate() + 1);
                guard++;
            }

            const y = cur.getFullYear();
            const m = String(cur.getMonth() + 1).padStart(2, '0');
            const d = String(cur.getDate()).padStart(2, '0');
            finInput.value = `${y}-${m}-${d}`;
            recalcKioskDays();
        }

        function calcWorkingDays(iniStr, finStr, diasLab) {
            if (!iniStr || !finStr || finStr < iniStr) return 0;
            const dIni = new Date(iniStr + 'T00:00:00');
            const dFin = new Date(finStr + 'T00:00:00');
            let count = 0;
            const cur = new Date(dIni);
            while (cur <= dFin) {
                const isoDay = cur.getDay() === 0 ? 7 : cur.getDay();
                if (diasLab.includes(isoDay)) count++;
                cur.setDate(cur.getDate() + 1);
            }
            return count;
        }

        function recalcKioskDays() {
            if (!selectedEmp) return 0;
            const ini = document.getElementById('kioskFechaIni').value;
            const finEl = document.getElementById('kioskFechaFin');
            if (ini && finEl.value && finEl.value < ini) {
                finEl.value = ini;
            }
            const dias = calcWorkingDays(ini, finEl.value, selectedEmp.dias_laborales || [1, 2, 3, 4, 5]);
            const saldoEst = selectedEmp.disponibles - dias;

            document.getElementById('kioskDaysCount').textContent = `${dias} día(s)`;
            document.getElementById('kioskSaldoEst').textContent = `${saldoEst} día(s)`;

            const bar = document.getElementById('kioskDaysSummary');
            bar.classList.toggle('is-warn', dias === 0 || saldoEst < 0);
            return dias;
        }

        // 12-28: solicitud firmada opcional
        function onKioskArchivo(input) {
            const archivo = input.files && input.files[0];
            const etiqueta = document.querySelector('label[for="kioskArchivo"]');
            if (archivo && archivo.size > 10 * 1024 * 1024) {
                Swal.fire({ icon: 'warning', title: 'Archivo muy pesado', text: 'La solicitud firmada no debe pesar más de 10 MB.', confirmButtonText: 'Entendido' });
                limpiarKioskArchivo();
                return;
            }
            document.getElementById('kioskArchivoNombre').textContent = archivo
                ? `Solicitud firmada: ${archivo.name} (toca para cambiarla)`
                : 'Subir solicitud firmada (opcional) · PDF, foto o Excel';
            etiqueta.classList.toggle('has-file', !!archivo);
        }

        function limpiarKioskArchivo() {
            const input = document.getElementById('kioskArchivo');
            if (input) { input.value = ''; onKioskArchivo(input); }
        }

        // 12-28: descarga la solicitud llenada con los datos del empleado y las fechas elegidas
        async function descargarFormatoLlenado() {
            if (!selectedEmp) return;
            const fechaInicial = document.getElementById('kioskFechaIni').value;
            const fechaFinal = document.getElementById('kioskFechaFin').value;
            const fnac = document.getElementById('kioskFnac').value;

            if (selectedEmp.requiere_fnac && !fnac) {
                Swal.fire({ icon: 'warning', title: 'Confirma tu identidad', text: 'Ingresa tu fecha de nacimiento para descargar tu solicitud llenada.', confirmButtonText: 'Entendido' });
                return;
            }
            if (!fechaInicial || !fechaFinal || recalcKioskDays() < 1) {
                Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'Primero selecciona las fechas de tus vacaciones.', confirmButtonText: 'Entendido' });
                return;
            }

            const btn = document.getElementById('btnFormatoLlenado');
            btn.disabled = true;
            try {
                const resp = await fetch(`{{ route('kiosko.vacaciones.formatoLlenado') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        n_empleado: selectedEmp.n_empleado,
                        fecha_inicial: fechaInicial,
                        fecha_final: fechaFinal,
                        fecha_nacimiento: fnac || null,
                    }),
                });
                if (!resp.ok) {
                    const payload = await resp.json().catch(() => ({}));
                    throw new Error(payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo generar tu solicitud.');
                }
                // El servidor regresa el Excel: se descarga como archivo
                const blob = await resp.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `Solicitud_Vacaciones_${selectedEmp.n_empleado}_${fechaInicial.replaceAll('-', '')}.xlsx`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 2000);
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'No se pudo descargar', text: err.message, confirmButtonText: 'Entendido' });
            } finally {
                btn.disabled = false;
            }
        }

        async function submitKioskVacacion() {
            if (!selectedEmp) return;

            const fechaInicial = document.getElementById('kioskFechaIni').value;
            const fechaFinal = document.getElementById('kioskFechaFin').value;
            const concepto = document.getElementById('kioskConcepto').value.trim();
            const fnac = document.getElementById('kioskFnac').value;
            const dias = recalcKioskDays();

            if (selectedEmp.requiere_fnac && !fnac) {
                Swal.fire({ icon: 'warning', title: 'Confirma tu identidad', text: 'Ingresa tu fecha de nacimiento para continuar.', confirmButtonText: 'Entendido' });
                return;
            }
            if (!fechaInicial || !fechaFinal || dias < 1) {
                Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'Selecciona un rango que incluya al menos 1 día laboral.', confirmButtonText: 'Entendido' });
                return;
            }
            if (concepto.length < 3) {
                Swal.fire({ icon: 'warning', title: 'Falta motivo', text: 'Escribe un breve motivo o comentario para tu solicitud.', confirmButtonText: 'Entendido' });
                return;
            }

            const confirm = await Swal.fire({
                icon: 'question',
                title: '¿Enviar solicitud de vacaciones?',
                html: `<strong>${escHtml(selectedEmp.nombre)}</strong><br>Del <strong>${fechaInicial}</strong> al <strong>${fechaFinal}</strong> (<strong>${dias} día(s)</strong>)<br><small>Se enviará a: ${escHtml(selectedEmp.jefe_directo)}</small><br><small>${document.getElementById('kioskArchivo').files[0] ? 'Con solicitud firmada' : '<span style="color:#dc2626">Sin solicitud firmada</span>'}</small>`,
                showCancelButton: true,
                confirmButtonText: 'Sí, enviar solicitud',
                cancelButtonText: 'Revisar',
                confirmButtonColor: '#1d4ed8',
                cancelButtonColor: '#64748b',
            });
            if (!confirm.isConfirmed) return;

            const btn = document.getElementById('btnEnviarKiosk');
            btn.disabled = true;
            try {
                // 12-28: FormData (en vez de JSON) para poder mandar la solicitud firmada
                const datos = new FormData();
                datos.append('n_empleado', selectedEmp.n_empleado);
                datos.append('fecha_inicial', fechaInicial);
                datos.append('fecha_final', fechaFinal);
                datos.append('concepto', concepto);
                if (fnac) datos.append('fecha_nacimiento', fnac);
                const archivoFirmado = document.getElementById('kioskArchivo').files[0];
                if (archivoFirmado) datos.append('archivo', archivoFirmado);

                const resp = await fetch(`{{ route('kiosko.vacaciones.store') }}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: datos,
                });
                const payload = await resp.json().catch(() => ({}));
                if (!resp.ok || !payload.success) {
                    const msg = payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo enviar tu solicitud.';
                    throw new Error(msg);
                }

                await Swal.fire({
                    icon: 'success',
                    title: `¡Solicitud enviada! Folio #${payload.folio}`,
                    html: `${escHtml(payload.message)}<br><br><small>Periodo: <strong>${escHtml(payload.periodo)}</strong></small>`,
                    confirmButtonText: 'Finalizar (siguiente empleado)',
                    confirmButtonColor: '#059669',
                });
                resetKiosk();
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'No se pudo enviar', text: err.message, confirmButtonText: 'Entendido' });
            } finally {
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>
