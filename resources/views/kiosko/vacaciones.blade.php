<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiosko de Vacaciones - Grupo Ascencio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f1f5f9;
            --bg-card: #ffffff;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --primary-light: #dbeafe;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-lg: 0 12px 30px -8px rgba(15, 23, 42, 0.08);
            --ok: #059669;
            --ok-bg: rgba(16, 185, 129, 0.12);
            --warn: #d97706;
            --warn-bg: rgba(245, 158, 11, 0.12);
            --err: #dc2626;
        }
        [data-theme="dark"] {
            --bg-page: #0b0f19;
            --bg-card: #151f32;
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --primary-light: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #24324a;
            --shadow-lg: 0 14px 32px -8px rgba(0, 0, 0, 0.5);
            --ok: #34d399;
            --ok-bg: rgba(16, 185, 129, 0.18);
            --warn: #fbbf24;
            --warn-bg: rgba(245, 158, 11, 0.18);
            --err: #f87171;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            padding: 1.5rem 1rem 2.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .kiosk-shell {
            width: 100%;
            max-width: 680px;
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
        }

        .kiosk-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .kiosk-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .kiosk-logo {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            color: #ffffff;
            font-weight: 800;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .kiosk-brand h1 {
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }
        .kiosk-brand p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .btn-back-login {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.55rem 0.95rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            color: var(--text-main);
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .btn-back-login:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .kiosk-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            padding: 1.6rem;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
        }

        .step-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--primary);
            margin-bottom: 0.35rem;
        }
        .step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background-color: var(--primary);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .search-wrap {
            position: relative;
        }
        .search-wrap svg {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            padding: 0.88rem 1rem 0.88rem 2.8rem;
            border-radius: 12px;
            border: 1.5px solid var(--border-color);
            background-color: var(--bg-page);
            color: var(--text-main);
            font-family: inherit;
            font-size: 1rem;
            transition: border-color 0.15s ease;
        }
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .results-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.75rem;
            max-height: 300px;
            overflow-y: auto;
        }
        .result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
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
        }
        .result-name {
            font-weight: 700;
            font-size: 0.94rem;
        }
        .result-meta {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin-top: 0.15rem;
        }
        .result-days {
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.28rem 0.65rem;
            border-radius: 9999px;
            background-color: var(--ok-bg);
            color: var(--ok);
            white-space: nowrap;
            flex-shrink: 0;
        }

        .selected-emp-card {
            background-color: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .selected-emp-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .btn-change-emp {
            background: none;
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            padding: 0.38rem 0.75rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-change-emp:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        .emp-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.6rem;
        }
        .emp-stat-box {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.65rem 0.75rem;
        }
        .emp-stat-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
        }
        .emp-stat-val {
            font-size: 0.92rem;
            font-weight: 700;
            margin-top: 0.15rem;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }
        .campo label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 0.4rem;
        }
        .campo input,
        .campo textarea {
            width: 100%;
            padding: 0.75rem 0.9rem;
            border-radius: 10px;
            border: 1.5px solid var(--border-color);
            background-color: var(--bg-page);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.95rem;
        }
        .campo input:focus,
        .campo textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        .days-summary-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.65rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            background-color: var(--ok-bg);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--ok);
            font-size: 0.88rem;
            font-weight: 600;
        }
        .days-summary-bar.is-warn {
            background-color: var(--warn-bg);
            border-color: rgba(245, 158, 11, 0.35);
            color: var(--warn);
        }

        .btn-submit-kiosk {
            width: 100%;
            padding: 0.95rem 1.25rem;
            border-radius: 12px;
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
            gap: 0.5rem;
            transition: background-color 0.15s ease;
        }
        .btn-submit-kiosk:hover { background-color: var(--primary-hover); }
        .btn-submit-kiosk:disabled { opacity: 0.55; cursor: not-allowed; }

        .kiosk-hint {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.4;
        }
        .hidden { display: none !important; }

        @media (max-width: 600px) {
            body { padding: 1rem 0.75rem 2rem; }
            .kiosk-card { padding: 1.15rem; border-radius: 16px; }
            .emp-stats-grid { grid-template-columns: 1fr; }
            .form-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body data-theme="light">
    <div class="kiosk-shell">
        <div class="kiosk-topbar">
            <div class="kiosk-brand">
                <div class="kiosk-logo">AS</div>
                <div>
                    <h1>Kiosko de Vacaciones</h1>
                    <p>Grupo Ascencio · Solicitud directa a tu Jefe Directo</p>
                </div>
            </div>
            <a href="{{ route('login') }}" class="btn-back-login">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Iniciar Sesión
            </a>
        </div>

        <!-- PASO 1: BUSCAR EMPLEADO -->
        <div class="kiosk-card" id="stepSearchCard">
            <div>
                <div class="step-badge"><span class="step-num">1</span> Búscate en el sistema</div>
                <p style="font-size: 0.86rem; color: var(--text-muted);">
                    Escribe tu <strong>número de empleado</strong> o tu <strong>nombre</strong> y selecciónate en la lista.
                </p>
            </div>

            <div class="search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="kioskSearchInput" class="search-input" placeholder="Ej. 1020 o Juan Pérez..." autocomplete="off" autofocus>
            </div>

            <div id="kioskSearchStatus" class="kiosk-hint hidden"></div>
            <div id="kioskResultsList" class="results-list hidden"></div>
        </div>

        <!-- PASO 2: FORMULARIO DE SOLICITUD -->
        <div class="kiosk-card hidden" id="stepFormCard">
            <div>
                <div class="step-badge"><span class="step-num">2</span> Completa tu solicitud de vacaciones</div>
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
                        <div class="emp-stat-label">Días disponibles</div>
                        <div class="emp-stat-val" id="selEmpDisp" style="color: var(--ok);">—</div>
                    </div>
                    <div class="emp-stat-box">
                        <div class="emp-stat-label">Jefe Directo</div>
                        <div class="emp-stat-val" id="selEmpJefe" style="font-size: 0.82rem;">—</div>
                    </div>
                    <div class="emp-stat-box">
                        <div class="emp-stat-label">Jornada</div>
                        <div class="emp-stat-val" id="selEmpJornada" style="font-size: 0.82rem;">—</div>
                    </div>
                </div>
            </div>

            <div class="campo hidden" id="campoFnacWrap">
                <label for="kioskFnac">Confirma tu fecha de nacimiento (verificación de identidad)</label>
                <input type="date" id="kioskFnac">
            </div>

            <div class="form-grid-2">
                <div class="campo">
                    <label for="kioskFechaIni">Fecha de inicio</label>
                    <input type="date" id="kioskFechaIni" min="{{ $hoyMx }}" value="{{ $hoyMx }}" onchange="recalcKioskDays()">
                </div>
                <div class="campo">
                    <label for="kioskFechaFin">Fecha final</label>
                    <input type="date" id="kioskFechaFin" min="{{ $hoyMx }}" value="{{ $hoyMx }}" onchange="recalcKioskDays()">
                </div>
            </div>

            <div class="days-summary-bar" id="kioskDaysSummary">
                <span>Días hábiles a solicitar: <strong id="kioskDaysCount">0</strong></span>
                <span>Saldo estimado: <strong id="kioskSaldoEst">—</strong></span>
            </div>

            <div class="campo">
                <label for="kioskConcepto">Motivo o comentario</label>
                <textarea id="kioskConcepto" rows="3" maxlength="500" placeholder="Ej. Vacaciones familiares, descanso programado..."></textarea>
            </div>

            <button type="button" id="btnEnviarKiosk" class="btn-submit-kiosk" onclick="submitKioskVacacion()">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                Enviar Solicitud de Vacaciones
            </button>

            <p class="kiosk-hint">
                Tu solicitud llegará primero a tu <strong>Jefe Directo</strong> para su visto bueno y después a <strong>Recursos Humanos</strong>. Recibirás aviso por WhatsApp en cada cambio de estatus.
            </p>
        </div>
    </div>

    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script>
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) document.body.setAttribute('data-theme', savedTheme);

        const HOY_MX = @json($hoyMx);
        const CSRF_TOKEN = @json(csrf_token());
        let selectedEmp = null;
        let searchTimer = null;

        function escHtml(s) {
            return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        document.getElementById('kioskSearchInput').addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            const listEl = document.getElementById('kioskResultsList');
            const statusEl = document.getElementById('kioskSearchStatus');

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
                                <div class="result-meta">${escHtml(emp.puesto)} · ${escHtml(emp.sucursal)}</div>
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
            }, 260);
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

            document.getElementById('stepSearchCard').classList.add('hidden');
            document.getElementById('stepFormCard').classList.remove('hidden');
            recalcKioskDays();
        }

        function resetKiosk() {
            selectedEmp = null;
            document.getElementById('stepFormCard').classList.add('hidden');
            document.getElementById('stepSearchCard').classList.remove('hidden');
            const inp = document.getElementById('kioskSearchInput');
            inp.value = '';
            document.getElementById('kioskResultsList').classList.add('hidden');
            document.getElementById('kioskResultsList').innerHTML = '';
            document.getElementById('kioskSearchStatus').classList.add('hidden');
            inp.focus();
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
                html: `<strong>${escHtml(selectedEmp.nombre)}</strong><br>Del <strong>${fechaInicial}</strong> al <strong>${fechaFinal}</strong> (<strong>${dias} día(s)</strong>)<br><small>Se enviará a: ${escHtml(selectedEmp.jefe_directo)}</small>`,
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
                const resp = await fetch(`{{ route('kiosko.vacaciones.store') }}`, {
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
                        concepto: concepto,
                        fecha_nacimiento: fnac || null,
                    }),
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
