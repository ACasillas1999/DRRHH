<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checar Asistencia - Grupo Ascencio</title>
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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <style>
        :root {
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --bg-card-hover: #f1f5f9;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --primary-light: #eff6ff;
            --border-color: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --activo: #16a34a;
            --activo-bg: #ecfdf5;
            --baja: #dc2626;
            --baja-bg: #fef2f2;
            --pendiente: #d97706;
            --pendiente-bg: #fffbeb;
            color-scheme: light;
        }
        [data-theme="dark"] {
            --bg-page: #0b0f19;
            --bg-card: #151f32;
            --bg-card-hover: #1b2940;
            --primary: #3b82f6;
            --primary-hover: #60a5fa;
            --primary-light: #1e293b;
            --border-color: #223049;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --activo: #4ade80;
            --activo-bg: rgba(22, 163, 74, 0.16);
            --baja: #f87171;
            --baja-bg: rgba(220, 38, 38, 0.16);
            --pendiente: #fbbf24;
            --pendiente-bg: rgba(217, 119, 6, 0.18);
            color-scheme: dark;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        html, body {
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
            background: var(--bg-page);
            color: var(--text-main);
        }

        .app-shell {
            height: 100%;
            max-width: 460px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            background: var(--bg-card);
            position: relative;
            overflow: hidden;
        }
        @media (min-width: 500px) {
            body {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 12px;
                background: var(--bg-page);
            }
            .app-shell {
                height: min(860px, 100%);
                width: 100%;
                border-radius: 26px;
                border: 1px solid var(--border-color);
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.12);
            }
        }

        /* Header corporativo limpio */
        .topbar {
            flex-shrink: 0;
            padding: calc(0.7rem + env(safe-area-inset-top, 0px)) 0.9rem 0.65rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
        }
        .emp-pill {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            min-width: 0;
            flex: 1;
        }
        .emp-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            color: #ffffff;
            flex-shrink: 0;
            overflow: hidden;
            border: 1.5px solid var(--border-color);
        }
        .emp-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .emp-text { min-width: 0; flex: 1; }
        .emp-name {
            font-size: 0.88rem;
            font-weight: 700;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-main);
        }
        .emp-meta {
            font-size: 0.72rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 0.08rem;
        }
        .top-actions {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            flex-shrink: 0;
        }
        .icon-pill {
            position: relative;
            height: 36px;
            padding: 0 0.65rem;
            border-radius: 10px;
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .icon-pill:hover { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }
        .icon-pill.icon-only { width: 36px; padding: 0; }
        .count-badge {
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9999px;
            background: var(--primary);
            color: #ffffff;
            font-size: 0.68rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Fila de reloj + selector Entrada/Salida */
        .control-strip {
            flex-shrink: 0;
            padding: 0.65rem 0.9rem 0.55rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
        }
        .clock-box {
            display: flex;
            flex-direction: column;
            line-height: 1.08;
        }
        .clock-time {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            font-variant-numeric: tabular-nums;
            color: var(--primary);
        }
        .clock-date {
            font-size: 0.71rem;
            color: var(--text-muted);
            text-transform: capitalize;
            margin-top: 0.08rem;
        }
        .segmented {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 3px;
            gap: 3px;
            min-width: 196px;
        }
        .tipo-btn {
            border: none;
            background: transparent;
            border-radius: 9px;
            padding: 0.46rem 0.65rem;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            transition: all 0.18s ease;
        }
        .tipo-btn.active[data-tipo="ENTRADA"] {
            background: #16a34a;
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(22, 163, 74, 0.28);
        }
        .tipo-btn.active[data-tipo="SALIDA"] {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(29, 78, 216, 0.28);
        }

        /* Visor de cámara */
        .stage {
            flex: 1;
            min-height: 0;
            padding: 0 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .camera-wrap {
            flex: 1;
            min-height: 0;
            position: relative;
            width: 100%;
            background: #0f172a;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .camera-wrap video,
        .camera-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .camera-wrap video { transform: scaleX(-1); }

        /* Guía ovalada sutil para encuadrar rostro */
        .face-guide {
            position: absolute;
            width: 56%;
            max-width: 215px;
            aspect-ratio: 3 / 4;
            border-radius: 50%;
            border: 2px dashed rgba(255, 255, 255, 0.32);
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.22);
            pointer-events: none;
            z-index: 2;
        }
        .face-hint {
            position: absolute;
            top: 0.7rem;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(15, 23, 42, 0.68);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: #e2e8f0;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.28rem 0.72rem;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            white-space: nowrap;
            z-index: 4;
            pointer-events: none;
        }

        /* Destello breve al tomar selfie */
        .cam-flash {
            position: absolute;
            inset: 0;
            background: #ffffff;
            opacity: 0;
            pointer-events: none;
            z-index: 8;
        }
        .cam-flash.flash { animation: camFlash 0.35s ease-out; }
        @keyframes camFlash {
            0% { opacity: 0.85; }
            100% { opacity: 0; }
        }

        .camera-placeholder {
            color: #94a3b8;
            text-align: center;
            padding: 1.25rem;
            font-size: 0.84rem;
            line-height: 1.45;
            z-index: 3;
        }

        /* Toast flotante dentro del visor */
        .status-toast {
            position: absolute;
            bottom: 0.7rem;
            left: 0.7rem;
            right: 0.7rem;
            border-radius: 13px;
            padding: 0.62rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 700;
            text-align: center;
            display: none;
            z-index: 9;
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
        }
        .status-toast.show { display: block; }
        .status-toast.ok { background: rgba(5, 150, 105, 0.94); color: #ffffff; }
        .status-toast.err { background: rgba(220, 38, 38, 0.94); color: #ffffff; }

        /* Mini mapa integrado con estado GPS */
        .minimap-card {
            flex-shrink: 0;
            position: relative;
            height: clamp(165px, 26dvh, 230px);
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            background: var(--bg-page);
        }
        #miniMap { width: 100%; height: 100%; z-index: 1; }
        .minimap-placeholder {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            background: var(--bg-page);
            z-index: 2;
        }
        .gps-chip {
            position: absolute;
            top: 0.45rem;
            left: 0.45rem;
            z-index: 400;
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.26rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 700;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.16);
        }
        .gps-loading { background: rgba(255, 251, 235, 0.94); color: #b45309; border: 1px solid rgba(217, 119, 6, 0.3); }
        .gps-ok { background: rgba(255, 255, 255, 0.94); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.3); }
        .gps-err { background: rgba(254, 242, 242, 0.95); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); }
        .gps-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            animation: pulseDot 1.6s infinite;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.8); }
        }
        .map-refresh-btn {
            position: absolute;
            top: 0.45rem;
            right: 0.45rem;
            z-index: 400;
            width: 30px;
            height: 30px;
            border-radius: 9px;
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.92);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
        }
        [data-theme="dark"] .map-refresh-btn { background: rgba(21, 31, 50, 0.9); color: #f8fafc; }
        .map-refresh-btn:active { transform: scale(0.92); }
        .minimap-coords {
            position: absolute;
            bottom: 0.42rem;
            left: 0.45rem;
            z-index: 400;
            background: rgba(15, 23, 42, 0.8);
            color: #f8fafc;
            font-size: 0.66rem;
            font-weight: 600;
            padding: 0.18rem 0.5rem;
            border-radius: 7px;
            backdrop-filter: blur(6px);
            pointer-events: none;
            font-variant-numeric: tabular-nums;
        }
        .minimap-pin {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--primary);
            border: 3px solid #ffffff;
            box-shadow: 0 0 0 4px rgba(29, 78, 216, 0.3), 0 2px 6px rgba(15, 23, 42, 0.4);
        }

        /* Dock inferior de captura / confirmación */
        .dock {
            flex-shrink: 0;
            padding: 0.65rem 0.9rem calc(0.8rem + env(safe-area-inset-bottom, 0px));
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            background: var(--bg-card);
        }

        /* Botón obturador corporativo (Paso 1: Tomar Selfie) */
        .shutter-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }
        .btn-shutter {
            width: 62px;
            height: 62px;
            border-radius: 50%;
            border: 3.5px solid var(--primary);
            background: var(--primary-light);
            padding: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.12s ease, opacity 0.15s ease;
            box-shadow: 0 6px 18px rgba(29, 78, 216, 0.22);
        }
        .btn-shutter-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            transition: transform 0.12s ease;
        }
        .btn-shutter:active:not(:disabled) .btn-shutter-inner { transform: scale(0.88); }
        .btn-shutter:disabled { opacity: 0.35; cursor: not-allowed; }

        /* Botones de confirmación (Paso 2: Repetir / Registrar) */
        .confirm-bar {
            width: 100%;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 0.6rem;
        }
        .btn-action {
            height: 50px;
            border-radius: 14px;
            border: none;
            font-family: inherit;
            font-size: 0.94rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0 1.1rem;
            transition: transform 0.1s ease, opacity 0.15s ease;
        }
        .btn-action:active:not(:disabled) { transform: scale(0.98); }
        .btn-action:disabled { opacity: 0.45; cursor: not-allowed; }
        .btn-retake {
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }
        .btn-confirm-in {
            background: #16a34a;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.28);
        }
        .btn-confirm-out {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(29, 78, 216, 0.28);
        }
        .fallback-btn {
            width: 100%;
            height: 50px;
            border-radius: 14px;
            background: var(--primary);
            color: #ffffff;
            font-size: 0.94rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        /* Bottom sheet de Checadas de hoy */
        .sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(3px);
            display: none;
            align-items: flex-end;
            justify-content: center;
            z-index: 500;
        }
        .sheet-backdrop.open { display: flex; }
        .sheet {
            width: 100%;
            max-width: 460px;
            max-height: 76dvh;
            background: var(--bg-card);
            color: var(--text-main);
            border-top: 1px solid var(--border-color);
            border-radius: 22px 22px 0 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 -10px 30px rgba(15, 23, 42, 0.15);
        }
        .sheet-handle {
            width: 40px;
            height: 4px;
            border-radius: 9999px;
            background: var(--border-color);
            margin: 0.6rem auto 0.2rem;
        }
        .sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.55rem 1.15rem 0.85rem;
            border-bottom: 1px solid var(--border-color);
        }
        .sheet-title { font-size: 0.96rem; font-weight: 700; }
        .sheet-close {
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 9px;
            padding: 0.32rem 0.72rem;
            font-family: inherit;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-main);
            cursor: pointer;
        }
        .sheet-body {
            padding: 0.85rem 1.05rem 1.3rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .hist-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.55rem;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            background: var(--bg-page);
        }
        .hist-thumb {
            width: 44px;
            height: 44px;
            border-radius: 9px;
            object-fit: cover;
            flex-shrink: 0;
            background: var(--border-color);
        }
        .hist-info { flex: 1; min-width: 0; }
        .hist-top {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 700;
            font-size: 0.86rem;
        }
        .pill {
            font-size: 0.66rem;
            font-weight: 700;
            padding: 0.14rem 0.52rem;
            border-radius: 9999px;
        }
        .pill-in { background: var(--activo-bg); color: var(--activo); }
        .pill-out { background: var(--primary-light); color: var(--primary); }
        .hist-sub { font-size: 0.74rem; color: var(--text-muted); margin-top: 0.12rem; }

        /* Sidebar deslizable del empleado (misma línea gráfica del sistema) */
        .drawer-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.22s ease;
            z-index: 450;
        }
        .drawer-backdrop.open { opacity: 1; pointer-events: auto; }
        .drawer {
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: min(84%, 315px);
            background: var(--bg-card);
            border-right: 1px solid var(--border-color);
            transform: translateX(-100%);
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 460;
            display: flex;
            flex-direction: column;
            box-shadow: 12px 0 32px rgba(15, 23, 42, 0.16);
        }
        .drawer.open { transform: translateX(0); }
        .drawer-header {
            padding: calc(1rem + env(safe-area-inset-top, 0px)) 1rem 0.85rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
        }
        .drawer-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            margin: 0.7rem 1rem 0;
            padding: 3px;
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 11px;
            flex-shrink: 0;
        }
        .drawer-tab {
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-family: inherit;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.44rem 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .drawer-tab.active {
            background: var(--primary);
            color: #ffffff;
        }
        .drawer-panel {
            display: none;
            flex-direction: column;
            gap: 0.9rem;
        }
        .drawer-panel.active { display: flex; }
        .drawer-profile {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            min-width: 0;
        }
        .drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 0.95rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.95rem;
        }
        .drawer-sec-title {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-muted);
            margin-bottom: 0.45rem;
        }
        .drawer-kpis {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }
        .drawer-kpi {
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.6rem 0.7rem;
        }
        .drawer-kpi-lbl { font-size: 0.68rem; color: var(--text-muted); font-weight: 600; }
        .drawer-kpi-val { font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 0.12rem; }
        .drawer-info-card {
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 13px;
            padding: 0.7rem 0.8rem;
            display: flex;
            flex-direction: column;
            gap: 0.52rem;
        }
        .drawer-info-row {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.79rem;
        }
        .drawer-info-row span:first-child { color: var(--text-muted); }
        .drawer-info-row strong { color: var(--text-main); text-align: right; font-weight: 600; }
        .drawer-footer {
            padding: 0.8rem 1rem calc(0.9rem + env(safe-area-inset-bottom, 0px));
            border-top: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .drawer-install {
            width: 100%;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.68rem;
            border-radius: 12px;
            border: 1px solid #bfdbfe;
            background: var(--primary-light);
            color: var(--primary);
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
        }
        .drawer-install.show { display: flex; }
        .drawer-logout {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.7rem;
            border-radius: 12px;
            border: 1px solid rgba(220, 38, 38, 0.28);
            background: var(--baja-bg);
            color: var(--baja);
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
        }

        /* Splash de entrada y transición de cierre de sesión (corporativo Azul/Blanco) */
        .app-transition {
            position: absolute;
            inset: 0;
            background: var(--bg-card);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.9rem;
            z-index: 900;
            opacity: 1;
            transition: opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.42s ease;
        }
        .app-transition.fade-out {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .app-transition.logout-mode {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        .splash-ring {
            position: relative;
            width: 74px;
            height: 74px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .splash-ring::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 3px solid var(--primary-light);
            border-top-color: var(--primary);
            animation: spinSplash 0.85s linear infinite;
        }
        .splash-badge {
            width: 54px;
            height: 54px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.15rem;
            color: #ffffff;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.28);
        }
        .splash-badge img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        @keyframes spinSplash { to { transform: rotate(360deg); } }
        .splash-title {
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.01em;
        }
        .splash-sub {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-top: -0.55rem;
        }
        .hidden { display: none !important; }
    </style>
</head>
<body>
    @php
        $partesNombre = preg_split('/\s+/', trim((string) $empleado->Nombre_Completo)) ?: [];
        $iniciales = strtoupper(mb_substr($partesNombre[0] ?? 'E', 0, 1) . mb_substr($partesNombre[1] ?? '', 0, 1));
        $primerNombre = ucfirst(mb_strtolower($partesNombre[0] ?? ''));
    @endphp
    <div class="app-shell">
        {{-- Splash de bienvenida / transición de cierre de sesión --}}
        <div class="app-transition" id="appTransition">
            <div class="splash-ring">
                <div class="splash-badge">
                    @if(!empty($fotoPerfilUrl))
                        <img src="{{ $fotoPerfilUrl }}" alt="{{ $empleado->Nombre_Completo }}" onerror="this.src='{{ asset('images/favicon.png') }}?v=2';">
                    @else
                        <img src="{{ asset('images/favicon.png') }}?v=2" alt="Grupo Ascencio">
                    @endif
                </div>
            </div>
            <div class="splash-title" id="transitionTitle">Hola, {{ $primerNombre ?: 'bienvenido' }}</div>
            <div class="splash-sub" id="transitionSub">Preparando tu checador móvil...</div>
        </div>
        {{-- Header limpio --}}
        <header class="topbar">
            <div class="emp-pill">
                <button type="button" class="icon-pill icon-only" id="btnAbrirDrawer" title="Ver mi información" aria-label="Abrir menú">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="emp-text">
                    <div class="emp-name">{{ $empleado->Nombre_Completo }}</div>
                    <div class="emp-meta">#{{ $empleado->N_Empleado }}@if($empleado->Fisica) · {{ $empleado->Fisica }}@endif</div>
                </div>
            </div>

            <div class="top-actions">
                <button type="button" class="icon-pill" id="btnAbrirHoy" title="Checadas de hoy">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span class="count-badge" id="countHoy">{{ $checadasHoy->count() }}</span>
                </button>
                <form method="POST" action="{{ route('checador-movil.logout') }}" class="js-logout-form" style="display:inline;">
                    @csrf
                    <button type="submit" class="icon-pill icon-only" title="Cerrar sesión">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </button>
                </form>
            </div>
        </header>

        {{-- Reloj + Selector Entrada / Salida --}}
        <div class="control-strip">
            <div class="clock-box">
                <div class="clock-time" id="relojVivo">--:--:--</div>
                <div class="clock-date">{{ now('America/Mexico_City')->locale('es')->translatedFormat('D d M Y') }}</div>
            </div>

            <div class="segmented">
                <button type="button" class="tipo-btn {{ $tipoSugerido === 'ENTRADA' ? 'active' : '' }}" data-tipo="ENTRADA">
                    Entrada
                </button>
                <button type="button" class="tipo-btn {{ $tipoSugerido === 'SALIDA' ? 'active' : '' }}" data-tipo="SALIDA">
                    Salida
                </button>
            </div>
        </div>

        {{-- Área principal: Cámara + Mini Mapa --}}
        <main class="stage">
            <div class="camera-wrap">
                <div class="face-hint" id="faceHint">Centra tu rostro y toma la selfie</div>
                <div class="face-guide" id="faceGuide"></div>
                <div class="cam-flash" id="camFlash"></div>

                <video id="videoCam" autoplay playsinline muted class="hidden"></video>
                <img id="fotoPreview" alt="Vista previa selfie" class="hidden">
                <div class="camera-placeholder" id="camPlaceholder">
                    Iniciando cámara frontal...
                </div>

                <div class="status-toast {{ session('status') ? 'ok show' : '' }}" id="statusBanner">
                    {{ session('status') }}
                </div>
            </div>
            <canvas id="canvasCam" class="hidden"></canvas>

            {{-- Mini mapa con GPS integrado --}}
            <div class="minimap-card">
                <div id="miniMap"></div>
                <div class="minimap-placeholder" id="miniMapPlaceholder">
                    Localizando ubicación GPS...
                </div>
                <div class="gps-chip gps-loading" id="gpsBar">
                    <span class="gps-dot"></span>
                    <span id="gpsText">Buscando GPS...</span>
                </div>
                <button type="button" class="map-refresh-btn" id="btnRetryGps" title="Actualizar ubicación GPS">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </button>
                <div class="minimap-coords hidden" id="miniMapCoords"></div>
            </div>
        </main>

        {{-- Dock inferior: Paso 1 Obturador / Paso 2 Confirmar --}}
        <footer class="dock">
            <div class="shutter-wrap" id="stepShutter">
                <button type="button" class="btn-shutter" id="btnTomarFoto" disabled aria-label="Tomar selfie">
                    <span class="btn-shutter-inner">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                            <circle cx="12" cy="13" r="4"></circle>
                        </svg>
                    </span>
                </button>
            </div>

            <label class="fallback-btn hidden" id="fallbackCamControls" for="inputFotoArchivo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Tomar Selfie</span>
            </label>
            <input type="file" id="inputFotoArchivo" accept="image/*" capture="user" class="hidden">

            <div class="confirm-bar hidden" id="stepConfirm">
                <button type="button" class="btn-action btn-retake" id="btnRepetirFoto">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="1 4 1 10 7 10"></polyline>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                    </svg>
                    <span>Repetir</span>
                </button>
                <button type="button" class="btn-action {{ $tipoSugerido === 'ENTRADA' ? 'btn-confirm-in' : 'btn-confirm-out' }}" id="btnRegistrar" disabled>
                    Registrar {{ $tipoSugerido }}
                </button>
            </div>
        </footer>

        {{-- Sidebar deslizable de información del empleado --}}
        <div class="drawer-backdrop" id="drawerBackdrop"></div>
        <aside class="drawer" id="empDrawer" aria-label="Información del empleado">
            <div class="drawer-header">
                <div class="drawer-profile">
                    <div class="emp-avatar">
                        @if(!empty($fotoPerfilUrl))
                            <img src="{{ $fotoPerfilUrl }}" alt="{{ $empleado->Nombre_Completo }}" onerror="this.parentElement.textContent='{{ $iniciales }}';">
                        @else
                            {{ $iniciales }}
                        @endif
                    </div>
                    <div class="emp-text">
                        <div class="emp-name">{{ $empleado->Nombre_Completo }}</div>
                        <div class="emp-meta">Empleado #{{ $empleado->N_Empleado }}</div>
                    </div>
                </div>
                <button type="button" class="icon-pill icon-only" id="btnCerrarDrawer" aria-label="Cerrar menú">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="drawer-tabs">
                <button type="button" class="drawer-tab active" data-dtab="perfil">Mi Perfil</button>
                <button type="button" class="drawer-tab" data-dtab="historial">Historial</button>
            </div>

            <div class="drawer-body">
                {{-- Pestaña 1: Perfil y Resumen --}}
                <div class="drawer-panel active" id="dpanel-perfil">
                    <div>
                        <div class="drawer-sec-title">Resumen de hoy</div>
                        <div class="drawer-kpis">
                            <div class="drawer-kpi">
                                <div class="drawer-kpi-lbl">Entrada hoy</div>
                                <div class="drawer-kpi-val" id="kpiEntradaHoy" style="color: var(--activo);">{{ $primeraHoy }}</div>
                            </div>
                            <div class="drawer-kpi">
                                <div class="drawer-kpi-lbl">Salida hoy</div>
                                <div class="drawer-kpi-val" id="kpiSalidaHoy" style="color: var(--primary);">{{ $ultimaHoy }}</div>
                            </div>
                            <div class="drawer-kpi">
                                <div class="drawer-kpi-lbl">Checadas este mes</div>
                                <div class="drawer-kpi-val" id="kpiMes">{{ $checadasMes }}</div>
                            </div>
                            <div class="drawer-kpi">
                                <div class="drawer-kpi-lbl">Vacaciones disp.</div>
                                <div class="drawer-kpi-val">{{ (int) ($empleado->Dias_Vacaciones_Disponibles ?? 0) }} d</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="drawer-sec-title">Mi perfil laboral</div>
                        <div class="drawer-info-card">
                            <div class="drawer-info-row">
                                <span>Puesto</span>
                                <strong>{{ $empleado->Nombre_Puesto ?: '—' }}</strong>
                            </div>
                            <div class="drawer-info-row">
                                <span>Sucursal</span>
                                <strong>{{ $empleado->Fisica ?: '—' }}</strong>
                            </div>
                            <div class="drawer-info-row">
                                <span>Horario</span>
                                <strong>{{ $empleado->Horario ?: '—' }}</strong>
                            </div>
                            <div class="drawer-info-row">
                                <span>Jefe directo</span>
                                <strong>{{ $empleado->Jefe_Nombre ?: 'Recursos Humanos' }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pestaña 2: Historial completo dentro del mismo sidebar --}}
                <div class="drawer-panel" id="dpanel-historial">
                    <div id="histList" style="display: flex; flex-direction: column; gap: 0.55rem;">
                        @forelse ($recientes as $ch)
                            <div class="hist-item">
                                <img class="hist-thumb" src="{{ route('checador-movil.foto', ['id' => $ch->id]) }}" alt="Selfie">
                                <div class="hist-info">
                                    <div class="hist-top">
                                        <span class="pill {{ $ch->tipo === 'ENTRADA' ? 'pill-in' : 'pill-out' }}">{{ $ch->tipo }}</span>
                                        <span>{{ substr((string) $ch->hora, 0, 5) }}</span>
                                    </div>
                                    <div class="hist-sub">
                                        {{ $ch->fecha?->format('d/m/Y') }} · {{ number_format($ch->latitud, 4) }}, {{ number_format($ch->longitud, 4) }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div id="histEmpty" style="font-size: 0.83rem; color: var(--text-muted); text-align: center; padding: 1.5rem 0;">
                                Aún no tienes checadas registradas desde el móvil.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="drawer-footer">
                <button type="button" class="drawer-install" id="btnDrawerInstallPwa">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Instalar App</span>
                </button>
                <form method="POST" action="{{ route('checador-movil.logout') }}" class="js-logout-form">
                    @csrf
                    <button type="submit" class="drawer-logout">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </div>
        </aside>
    </div>

    {{-- Bottom sheet 1: Solo checadas de HOY (acceso directo en pantalla principal) --}}
    <div class="sheet-backdrop" id="sheetHoy" onclick="if(event.target===this) this.classList.remove('open')">
        <div class="sheet">
            <div class="sheet-handle"></div>
            <div class="sheet-head">
                <span class="sheet-title">Checadas de hoy</span>
                <button type="button" class="sheet-close" onclick="document.getElementById('sheetHoy').classList.remove('open')">Cerrar</button>
            </div>
            <div class="sheet-body" id="hoyList">
                @forelse ($checadasHoy as $ch)
                    <div class="hist-item">
                        <img class="hist-thumb" src="{{ route('checador-movil.foto', ['id' => $ch->id]) }}" alt="Selfie">
                        <div class="hist-info">
                            <div class="hist-top">
                                <span class="pill {{ $ch->tipo === 'ENTRADA' ? 'pill-in' : 'pill-out' }}">{{ $ch->tipo }}</span>
                                <span>{{ substr((string) $ch->hora, 0, 5) }}</span>
                            </div>
                            <div class="hist-sub">
                                Hoy · GPS {{ number_format($ch->latitud, 5) }}, {{ number_format($ch->longitud, 5) }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="hoyEmpty" style="font-size: 0.85rem; color: var(--text-muted); text-align: center; padding: 1.4rem 0;">
                        Aún no tienes checadas registradas el día de hoy.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const urlChecar = @json(route('checador-movil.checar'));

            // Registro de Service Worker + botón Instalar App (PWA)
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register(@json(route('checador-movil.sw')), {
                    scope: @json(parse_url(route('checador-movil.index'), PHP_URL_PATH) ?: '/checador-movil')
                }).catch(() => {});
            }

            (function () {
                const btnInstall = document.getElementById('btnDrawerInstallPwa');
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                if (isStandalone || !btnInstall) return;

                let deferredPrompt = null;
                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    deferredPrompt = e;
                    btnInstall.classList.add('show');
                });

                btnInstall.addEventListener('click', async () => {
                    if (deferredPrompt) {
                        deferredPrompt.prompt();
                        const res = await deferredPrompt.userChoice;
                        if (res && res.outcome === 'accepted') {
                            btnInstall.classList.remove('show');
                        }
                        deferredPrompt = null;
                    } else if (/iphone|ipad|ipod/i.test(navigator.userAgent) && typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Instalar en iPhone',
                            text: 'En Safari toca el botón Compartir y elige "Agregar a pantalla de inicio".',
                            confirmButtonText: 'Entendido',
                            confirmButtonColor: '#1d4ed8',
                        });
                    }
                });

                if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
                    btnInstall.classList.add('show');
                }

                window.addEventListener('appinstalled', () => {
                    btnInstall.classList.remove('show');
                });
            })();

            // 0. Transición profesional de entrada y cierre de sesión
            const appTransition = document.getElementById('appTransition');
            const transitionTitle = document.getElementById('transitionTitle');
            const transitionSub = document.getElementById('transitionSub');

            setTimeout(() => {
                appTransition.classList.add('fade-out');
            }, 650);

            document.querySelectorAll('.js-logout-form').forEach(form => {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    transitionTitle.textContent = 'Cerrando sesión...';
                    transitionSub.textContent = 'Hasta pronto';
                    appTransition.classList.remove('fade-out');
                    appTransition.classList.add('logout-mode');
                    setTimeout(() => form.submit(), 380);
                });
            });

            // 1. Reloj sincronizado con hora del servidor
            const serverStart = new Date(@json($horaServidor)).getTime();
            const clientStart = Date.now();
            const relojEl = document.getElementById('relojVivo');

            function tickReloj() {
                const now = new Date(serverStart + (Date.now() - clientStart));
                relojEl.textContent =
                    String(now.getHours()).padStart(2, '0') + ':' +
                    String(now.getMinutes()).padStart(2, '0') + ':' +
                    String(now.getSeconds()).padStart(2, '0');
            }
            tickReloj();
            setInterval(tickReloj, 1000);

            // 2. Estado
            let tipoActual = @json($tipoSugerido);
            const registroHoy = {
                ENTRADA: @json($primeraHoy !== '—' ? $primeraHoy : null),
                SALIDA: @json($ultimaHoy !== '—' ? $ultimaHoy : null),
            };
            let coords = null;
            let fotoBase64 = null;
            let fotoArchivo = null;
            let mediaStream = null;
            let usandoFallback = false;
            let enviando = false;
            let toastTimer = null;

            const statusBanner = document.getElementById('statusBanner');
            const gpsBar = document.getElementById('gpsBar');
            const gpsText = document.getElementById('gpsText');
            const btnRetryGps = document.getElementById('btnRetryGps');
            const videoCam = document.getElementById('videoCam');
            const fotoPreview = document.getElementById('fotoPreview');
            const camPlaceholder = document.getElementById('camPlaceholder');
            const faceGuide = document.getElementById('faceGuide');
            const faceHint = document.getElementById('faceHint');
            const camFlash = document.getElementById('camFlash');
            const canvasCam = document.getElementById('canvasCam');
            const stepShutter = document.getElementById('stepShutter');
            const stepConfirm = document.getElementById('stepConfirm');
            const fallbackCamControls = document.getElementById('fallbackCamControls');
            const inputFotoArchivo = document.getElementById('inputFotoArchivo');
            const btnTomarFoto = document.getElementById('btnTomarFoto');
            const btnRepetirFoto = document.getElementById('btnRepetirFoto');
            const btnRegistrar = document.getElementById('btnRegistrar');
            const hoyList = document.getElementById('hoyList');
            const histList = document.getElementById('histList');
            const countHoyEl = document.getElementById('countHoy');
            const miniMapPlaceholder = document.getElementById('miniMapPlaceholder');
            const miniMapCoords = document.getElementById('miniMapCoords');
            let miniMap = null;
            let miniMarker = null;
            let miniCircle = null;

            document.getElementById('btnAbrirHoy').addEventListener('click', () => {
                document.getElementById('sheetHoy').classList.add('open');
            });

            // Sidebar deslizable
            const empDrawer = document.getElementById('empDrawer');
            const drawerBackdrop = document.getElementById('drawerBackdrop');
            function toggleDrawer(abrir) {
                empDrawer.classList.toggle('open', abrir);
                drawerBackdrop.classList.toggle('open', abrir);
            }
            document.getElementById('btnAbrirDrawer').addEventListener('click', () => toggleDrawer(true));
            document.getElementById('btnCerrarDrawer').addEventListener('click', () => toggleDrawer(false));
            drawerBackdrop.addEventListener('click', () => toggleDrawer(false));

            document.querySelectorAll('.drawer-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    const target = tab.dataset.dtab;
                    document.querySelectorAll('.drawer-tab').forEach(t => t.classList.toggle('active', t === tab));
                    document.querySelectorAll('.drawer-panel').forEach(p => p.classList.toggle('active', p.id === 'dpanel-' + target));
                });
            });

            function mostrarBanner(tipo, texto) {
                clearTimeout(toastTimer);
                statusBanner.className = 'status-toast show ' + tipo;
                statusBanner.textContent = texto;
                toastTimer = setTimeout(() => statusBanner.classList.remove('show'), 4500);
            }
            if (statusBanner.classList.contains('show')) {
                toastTimer = setTimeout(() => statusBanner.classList.remove('show'), 4000);
            }

            function actualizarUI() {
                const tieneFoto = Boolean(fotoBase64 || fotoArchivo);
                const tieneGps = Boolean(coords);

                stepConfirm.classList.toggle('hidden', !tieneFoto);
                stepShutter.classList.toggle('hidden', tieneFoto || usandoFallback);
                fallbackCamControls.classList.toggle('hidden', tieneFoto || !usandoFallback);
                faceGuide.classList.toggle('hidden', tieneFoto || usandoFallback);
                faceHint.textContent = tieneFoto ? 'Foto lista · Confirma tu checada' : 'Centra tu rostro y toma la selfie';

                btnRegistrar.classList.toggle('btn-confirm-in', tipoActual === 'ENTRADA');
                btnRegistrar.classList.toggle('btn-confirm-out', tipoActual === 'SALIDA');
                btnRegistrar.disabled = enviando || !tieneFoto || !tieneGps;
                btnRegistrar.textContent = enviando ? 'Guardando...' : `Registrar ${tipoActual}`;
            }

            function alertarYaChecado(tipo, hora) {
                const esEntrada = tipo === 'ENTRADA';
                const titulo = esEntrada ? 'Entrada ya registrada' : 'Salida ya registrada';
                const texto = hora
                    ? `Ya registraste tu ${esEntrada ? 'entrada' : 'salida'} hoy a las ${hora}. Solo se permite una entrada y una salida por día.`
                    : `Ya registraste tu ${esEntrada ? 'entrada' : 'salida'} el día de hoy. Solo se permite una entrada y una salida por día.`;

                if (typeof Swal !== 'undefined') {
                    const esDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    Swal.fire({
                        icon: 'warning',
                        title: titulo,
                        text: texto,
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#1d4ed8',
                        background: esDark ? '#151f32' : '#ffffff',
                        color: esDark ? '#f8fafc' : '#0f172a',
                    });
                } else {
                    mostrarBanner('err', texto);
                }
            }

            document.querySelectorAll('.tipo-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const elegido = btn.dataset.tipo;
                    if (registroHoy[elegido]) {
                        alertarYaChecado(elegido, registroHoy[elegido]);
                        return;
                    }
                    tipoActual = elegido;
                    document.querySelectorAll('.tipo-btn').forEach(b => b.classList.toggle('active', b === btn));
                    actualizarUI();
                });
            });

            // 3. Mini mapa + GPS obligatorio
            function actualizarMiniMapa(lat, lng, acc) {
                if (typeof L === 'undefined') return;
                miniMapPlaceholder.classList.add('hidden');
                miniMapCoords.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                miniMapCoords.classList.remove('hidden');

                if (!miniMap) {
                    miniMap = L.map('miniMap', {
                        zoomControl: false,
                        attributionControl: false,
                        dragging: true,
                        scrollWheelZoom: false,
                        doubleClickZoom: false,
                    }).setView([lat, lng], 17);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(miniMap);

                    const pinIcon = L.divIcon({
                        className: '',
                        html: '<div class="minimap-pin"></div>',
                        iconSize: [14, 14],
                        iconAnchor: [7, 7],
                    });

                    miniCircle = L.circle([lat, lng], {
                        radius: Math.max(acc || 15, 10),
                        color: '#2563eb',
                        fillColor: '#3b82f6',
                        fillOpacity: 0.2,
                        weight: 1.5,
                    }).addTo(miniMap);

                    miniMarker = L.marker([lat, lng], { icon: pinIcon }).addTo(miniMap);
                } else {
                    miniMap.setView([lat, lng], 17);
                    miniMarker.setLatLng([lat, lng]);
                    miniCircle.setLatLng([lat, lng]).setRadius(Math.max(acc || 15, 10));
                }

                setTimeout(() => miniMap && miniMap.invalidateSize(), 120);
            }

            function pedirGps() {
                coords = null;
                gpsBar.className = 'gps-chip gps-loading';
                gpsText.textContent = 'Buscando GPS...';
                actualizarUI();

                if (!navigator.geolocation) {
                    gpsBar.className = 'gps-chip gps-err';
                    gpsText.textContent = 'Sin soporte GPS';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        coords = {
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                            acc: Math.round(pos.coords.accuracy || 0),
                        };
                        gpsBar.className = 'gps-chip gps-ok';
                        gpsText.textContent = `GPS listo · ±${coords.acc} m`;
                        actualizarMiniMapa(coords.lat, coords.lng, coords.acc);
                        actualizarUI();
                    },
                    (err) => {
                        coords = null;
                        gpsBar.className = 'gps-chip gps-err';
                        gpsText.textContent = err.code === 1
                            ? 'Permite el GPS'
                            : (!window.isSecureContext ? 'Requiere HTTPS' : 'GPS no disponible');
                        miniMapPlaceholder.textContent = 'Activa la ubicación GPS para continuar.';
                        miniMapPlaceholder.classList.remove('hidden');
                        miniMapCoords.classList.add('hidden');
                        actualizarUI();
                    },
                    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            }

            btnRetryGps.addEventListener('click', pedirGps);
            pedirGps();

            // 4. Cámara frontal + fallback
            async function iniciarCamara() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    activarFallbackCamara('Toca "Tomar Selfie" para usar la cámara de tu celular.');
                    return;
                }
                try {
                    mediaStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } },
                        audio: false,
                    });
                    videoCam.srcObject = mediaStream;
                    videoCam.classList.remove('hidden');
                    camPlaceholder.classList.add('hidden');
                    btnTomarFoto.disabled = false;
                } catch (e) {
                    activarFallbackCamara('Toca "Tomar Selfie" para abrir la cámara del dispositivo.');
                }
            }

            function activarFallbackCamara(mensaje) {
                usandoFallback = true;
                camPlaceholder.textContent = mensaje;
                camPlaceholder.classList.remove('hidden');
                videoCam.classList.add('hidden');
                actualizarUI();
            }

            btnTomarFoto.addEventListener('click', () => {
                if (registroHoy[tipoActual]) {
                    alertarYaChecado(tipoActual, registroHoy[tipoActual]);
                    return;
                }
                if (!videoCam.videoWidth) return;
                camFlash.classList.remove('flash');
                void camFlash.offsetWidth;
                camFlash.classList.add('flash');

                const maxW = 900;
                const scale = Math.min(1, maxW / videoCam.videoWidth);
                canvasCam.width = Math.round(videoCam.videoWidth * scale);
                canvasCam.height = Math.round(videoCam.videoHeight * scale);
                canvasCam.getContext('2d').drawImage(videoCam, 0, 0, canvasCam.width, canvasCam.height);
                fotoBase64 = canvasCam.toDataURL('image/jpeg', 0.82);
                fotoArchivo = null;

                fotoPreview.src = fotoBase64;
                fotoPreview.classList.remove('hidden');
                videoCam.classList.add('hidden');
                actualizarUI();
            });

            btnRepetirFoto.addEventListener('click', () => {
                fotoBase64 = null;
                fotoArchivo = null;
                inputFotoArchivo.value = '';
                fotoPreview.classList.add('hidden');
                if (mediaStream) {
                    videoCam.classList.remove('hidden');
                } else {
                    camPlaceholder.classList.remove('hidden');
                }
                actualizarUI();
            });

            inputFotoArchivo.addEventListener('change', (e) => {
                const file = e.target.files && e.target.files[0];
                if (!file) return;
                fotoArchivo = file;
                fotoBase64 = null;
                const reader = new FileReader();
                reader.onload = () => {
                    fotoPreview.src = reader.result;
                    fotoPreview.classList.remove('hidden');
                    camPlaceholder.classList.add('hidden');
                };
                reader.readAsDataURL(file);
                actualizarUI();
            });

            iniciarCamara();

            // 5. Registrar checada
            btnRegistrar.addEventListener('click', async () => {
                if (registroHoy[tipoActual]) {
                    alertarYaChecado(tipoActual, registroHoy[tipoActual]);
                    return;
                }
                if (!coords) {
                    mostrarBanner('err', 'Activa y actualiza tu GPS antes de checar.');
                    return;
                }
                if (!fotoBase64 && !fotoArchivo) {
                    mostrarBanner('err', 'Toma tu selfie primero.');
                    return;
                }

                enviando = true;
                actualizarUI();

                const form = new FormData();
                form.append('tipo', tipoActual);
                form.append('latitud', coords.lat);
                form.append('longitud', coords.lng);
                form.append('precision_metros', coords.acc);
                if (fotoArchivo) {
                    form.append('foto_archivo', fotoArchivo);
                } else {
                    form.append('foto_base64', fotoBase64);
                }

                try {
                    const res = await fetch(urlChecar, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: form,
                    });

                    if (res.status === 419) {
                        mostrarBanner('err', 'Actualizando sesión, intenta registrar de nuevo...');
                        setTimeout(() => location.reload(), 900);
                        return;
                    }

                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        if (data.ya_registrada) {
                            registroHoy[data.tipo || tipoActual] = data.hora_existente || true;
                            alertarYaChecado(data.tipo || tipoActual, data.hora_existente);
                            return;
                        }
                        const msg = data.error || (data.errors ? Object.values(data.errors).flat()[0] : 'No se pudo registrar la checada.');
                        mostrarBanner('err', msg);
                        return;
                    }

                    mostrarBanner('ok', `${data.mensaje} · ${data.checada.incidencia}`);
                    registroHoy[data.checada.tipo] = data.checada.hora;

                    const hoyEmptyEl = document.getElementById('hoyEmpty');
                    if (hoyEmptyEl) hoyEmptyEl.remove();
                    const emptyEl = document.getElementById('histEmpty');
                    if (emptyEl) emptyEl.remove();

                    const ch = data.checada;
                    const pillClass = ch.tipo === 'ENTRADA' ? 'pill-in' : 'pill-out';
                    const itemHtml = `
                        <img class="hist-thumb" src="${ch.foto_url}" alt="Selfie">
                        <div class="hist-info">
                            <div class="hist-top">
                                <span class="pill ${pillClass}">${ch.tipo}</span>
                                <span>${ch.hora}</span>
                            </div>
                            <div class="hist-sub">Hoy · GPS ${Number(ch.latitud).toFixed(5)}, ${Number(ch.longitud).toFixed(5)}</div>
                        </div>
                    `;
                    const itemHoy = document.createElement('div');
                    itemHoy.className = 'hist-item';
                    itemHoy.innerHTML = itemHtml;
                    hoyList.prepend(itemHoy);

                    const itemHist = document.createElement('div');
                    itemHist.className = 'hist-item';
                    itemHist.innerHTML = itemHtml;
                    histList.prepend(itemHist);
                    countHoyEl.textContent = String(parseInt(countHoyEl.textContent || '0', 10) + 1);
                    const kpiMesEl = document.getElementById('kpiMes');
                    if (kpiMesEl) kpiMesEl.textContent = String(parseInt(kpiMesEl.textContent || '0', 10) + 1);
                    if (ch.tipo === 'ENTRADA') {
                        const kpiEnt = document.getElementById('kpiEntradaHoy');
                        if (kpiEnt && kpiEnt.textContent.trim() === '—') kpiEnt.textContent = ch.hora;
                    } else if (ch.tipo === 'SALIDA') {
                        const kpiSal = document.getElementById('kpiSalidaHoy');
                        if (kpiSal) kpiSal.textContent = ch.hora;
                    }

                    fotoBase64 = null;
                    fotoArchivo = null;
                    inputFotoArchivo.value = '';
                    fotoPreview.classList.add('hidden');
                    if (mediaStream) {
                        videoCam.classList.remove('hidden');
                    } else {
                        camPlaceholder.classList.remove('hidden');
                    }

                    if (tipoActual === 'ENTRADA') {
                        tipoActual = 'SALIDA';
                        document.querySelectorAll('.tipo-btn').forEach(b => b.classList.toggle('active', b.dataset.tipo === 'SALIDA'));
                    }
                } catch (e) {
                    mostrarBanner('err', 'Error de conexión con el servidor. Intenta de nuevo.');
                } finally {
                    enviando = false;
                    actualizarUI();
                }
            });
        })();
    </script>
</body>
</html>
