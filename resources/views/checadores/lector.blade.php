@extends('layouts.app')

@section('title', 'Consultas HikCentral')

@section('content')
<div class="lector-layout">
    <!-- Encabezado -->
    <div class="lector-header-card">
        <div class="header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </div>
        <div class="header-text-box">
            <h1>Consultas Específicas a HikCentral</h1>
            <p>Consulta checadas directamente desde HikCentral OpenAPI filtrando por puerta, rango de fechas, empleado o tipo de verificación.</p>
        </div>
    </div>

    @if(!$hikCentralConfigured)
        <div class="alert-box-error">
            <div class="alert-icon">⚠️</div>
            <div class="alert-message">
                <strong>HikCentral no configurado:</strong> Verifica las variables <code>HIKCENTRAL_HOST</code>, <code>HIKCENTRAL_APP_KEY</code> y <code>HIKCENTRAL_APP_SECRET</code> en el archivo <code>.env</code>.
            </div>
        </div>
    @elseif($hikError)
        <div class="alert-box-error">
            <div class="alert-icon">⚠️</div>
            <div class="alert-message">
                <strong>Aviso de HikCentral:</strong> {{ $hikError }}
            </div>
        </div>
    @endif

    <!-- Controles superiores -->
    <div class="control-filters-card">
        <div class="filters-grid" style="align-items: flex-end;">
            <div class="filter-group">
                <label for="hik_door">Puerta / Checador:</label>
                <select id="hik_door" class="form-control">
                    <option value="all" selected>★ Todas las Puertas (HikCentral)</option>
                    @foreach($hikDoors as $door)
                        <option value="{{ $door['code'] }}">{{ $door['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label for="hik_fecha_inicio">Desde:</label>
                <input type="date" id="hik_fecha_inicio" value="{{ now('America/Mexico_City')->toDateString() }}" class="form-control">
            </div>

            <div class="filter-group">
                <label for="hik_fecha_fin">Hasta:</label>
                <input type="date" id="hik_fecha_fin" value="{{ now('America/Mexico_City')->toDateString() }}" class="form-control">
            </div>

            <div class="filter-group compact-input">
                <label for="hik_event_type">Verificación:</label>
                <select id="hik_event_type" class="form-control" style="min-width: 145px;">
                    <option value="all" selected>Todas (Rostro/Huella/Tarjeta)</option>
                    <option value="196893">Solo Rostro</option>
                    <option value="197127">Solo Huella</option>
                    <option value="198914">Solo Tarjeta</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="hik_empleado">Empleado (opcional):</label>
                <input type="text" id="hik_empleado" placeholder="# EMP o Nombre..." class="form-control" onkeydown="if(event.key==='Enter') queryHikCentralEvents()">
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="button" class="btn-primary-action" onclick="queryHikCentralEvents()" {{ !$hikCentralConfigured ? 'disabled' : '' }}>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    Consultar HikCentral
                </button>
                <button type="button" id="btn-export-hik" class="btn-excel-export hidden" onclick="exportHikEventsCsv()">
                    Exportar CSV
                </button>
            </div>
        </div>
    </div>

    <!-- Alerta de error -->
    <div id="lector-error-alert" class="alert-box-error hidden">
        <div class="alert-icon">⚠️</div>
        <div class="alert-message">
            <strong>Error de consulta:</strong>
            <span id="lector-error-text"></span>
        </div>
    </div>

    <!-- Resultados -->
    <div class="table-container-card">
        <div class="table-header-toolbar flex-between">
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <h3 class="table-toolbar-title">Eventos de HikCentral</h3>
                <span id="hik-query-summary" class="hidden summary-pill"></span>
            </div>
            <div class="search-input-box compact">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="lectorSearch" onkeyup="filterLectorTable()" placeholder="Filtrar resultados en pantalla...">
            </div>
        </div>

        <!-- Loader -->
        <div id="lector-loader" class="loader-container hidden">
            <div class="spinner"></div>
            <p>Consultando eventos directamente en HikCentral OpenAPI...</p>
            <span class="subtext">Paginando y cruzando registros contra el padrón de empleados.</span>
        </div>

        <!-- Vacío -->
        <div id="lector-empty-state" class="empty-state-card">
            <div class="empty-state-icon">🔎</div>
            <h4>Consultas Específicas a HikCentral</h4>
            <p>Elige la puerta, el rango de fechas o un empleado específico y haz clic en <strong>Consultar HikCentral</strong>.</p>
        </div>

        <!-- Tabla -->
        <div class="table-responsive hidden" id="lector-table-box">
            <table class="premium-table" id="lectorTable">
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th># EMP</th>
                        <th>Empleado</th>
                        <th>Tipo de Marca</th>
                        <th>Puerta / Checador</th>
                        <th>Verificación</th>
                        <th>Detalle Técnico</th>
                    </tr>
                </thead>
                <tbody id="lector-tbody"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .lector-layout {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        animation: fadeIn 0.4s ease;
    }

    .lector-header-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        box-shadow: var(--shadow-sm);
    }

    .header-icon-box {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, var(--primary) 0%, #6366f1 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        flex-shrink: 0;
    }

    .header-text-box h1 {
        font-size: 1.4rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    .header-text-box p {
        font-size: 0.875rem;
        color: var(--text-muted);
    }

    .control-filters-card, .table-container-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-sm);
    }

    .control-filters-card {
        padding: 1.25rem;
    }

    .table-container-card {
        overflow: hidden;
    }

    .filters-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .filter-group label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
    }

    .form-control {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        font-family: inherit;
        font-size: 0.875rem;
        color: var(--text-main);
        outline: none;
        min-width: 170px;
    }

    .form-control:focus {
        border-color: var(--primary);
    }

    .btn-primary-action {
        background-color: var(--primary);
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.15rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        height: 38px;
    }

    .btn-primary-action:hover {
        background-color: var(--primary-hover);
    }

    .btn-excel-export {
        background-color: #16a34a;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1rem;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        height: 38px;
    }

    .btn-excel-export:hover {
        background-color: #15803d;
    }

    .table-header-toolbar {
        padding: 1.15rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
    }

    .flex-between {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .table-toolbar-title {
        font-size: 1.05rem;
        font-weight: 700;
    }

    .summary-pill {
        font-size: 0.78rem;
        color: var(--text-muted);
        background: var(--bg-page);
        border: 1px solid var(--border-color);
        padding: 0.25rem 0.7rem;
        border-radius: 9999px;
    }

    .search-input-box {
        position: relative;
        width: 100%;
        max-width: 300px;
    }

    .search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
    }

    .search-input-box input {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 0.9rem 0.5rem 2.2rem;
        font-size: 0.85rem;
        color: var(--text-main);
        outline: none;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .premium-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.875rem;
    }

    .premium-table th {
        background-color: var(--bg-page);
        color: var(--text-muted);
        font-weight: 600;
        padding: 0.8rem 1.15rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.78rem;
        text-transform: uppercase;
    }

    .premium-table td {
        padding: 0.8rem 1.15rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
    }

    .premium-table tr:hover td {
        background-color: var(--bg-card-hover);
    }

    .loader-container, .empty-state-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 3.5rem 1rem;
        gap: 0.6rem;
        color: var(--text-muted);
        text-align: center;
    }

    .empty-state-icon {
        font-size: 2.3rem;
    }

    .spinner {
        width: 36px;
        height: 36px;
        border: 3px solid var(--border-color);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .alert-box-error {
        background-color: rgba(220, 38, 38, 0.06);
        border: 1px solid rgba(220, 38, 38, 0.2);
        color: var(--baja);
        padding: 0.95rem 1.1rem;
        border-radius: 12px;
        display: flex;
        gap: 0.7rem;
        align-items: center;
    }

    .text-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.8rem;
    }

    .badge-verif {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 700;
    }

    .verif-rostro { background-color: rgba(37, 99, 235, 0.12); color: #2563eb; }
    .verif-huella { background-color: rgba(22, 163, 74, 0.12); color: #16a34a; }
    .verif-tarjeta { background-color: rgba(147, 51, 234, 0.12); color: #9333ea; }
    .verif-otro { background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color); }

    .marca-entrada { background-color: rgba(22, 163, 74, 0.12); color: #15803d; }
    .marca-comida-sal { background-color: rgba(245, 158, 11, 0.16); color: #b45309; }
    .marca-comida-reg { background-color: rgba(14, 165, 233, 0.14); color: #0369a1; }
    .marca-salida { background-color: rgba(124, 58, 237, 0.12); color: #6d28d9; }
    .marca-rebote { background-color: var(--bg-page); color: var(--text-muted); border: 1px dashed var(--border-color); }

    .hidden {
        display: none !important;
    }
</style>
@endpush

@push('scripts')
<script>
    let lastHikEvents = [];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function queryHikCentralEvents() {
        const doorCode = document.getElementById('hik_door').value;
        const fechaInicio = document.getElementById('hik_fecha_inicio').value;
        const fechaFin = document.getElementById('hik_fecha_fin').value;
        const eventType = document.getElementById('hik_event_type').value;
        const empleado = document.getElementById('hik_empleado').value.trim();

        const loader = document.getElementById('lector-loader');
        const emptyState = document.getElementById('lector-empty-state');
        const tableBox = document.getElementById('lector-table-box');
        const errorAlert = document.getElementById('lector-error-alert');
        const summaryEl = document.getElementById('hik-query-summary');
        const exportBtn = document.getElementById('btn-export-hik');
        const tbody = document.getElementById('lector-tbody');

        errorAlert.classList.add('hidden');
        tableBox.classList.add('hidden');
        emptyState.classList.add('hidden');
        summaryEl.classList.add('hidden');
        exportBtn.classList.add('hidden');
        loader.classList.remove('hidden');
        tbody.innerHTML = '';

        const params = new URLSearchParams({
            door_code: doorCode,
            fecha_inicio: fechaInicio,
            fecha_fin: fechaFin,
            event_type: eventType,
            empleado: empleado
        });

        try {
            const resp = await fetch(`{{ route('checadores.lector.datos') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json().catch(() => ({}));
            loader.classList.add('hidden');

            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudieron consultar los eventos en HikCentral.');
            }

            lastHikEvents = Array.isArray(data.events) ? data.events : [];

            summaryEl.innerHTML = `<strong>${data.total ?? 0}</strong> eventos · <strong>${data.empleados_unicos ?? 0}</strong> empleados · <strong>${data.doors_count ?? 0}</strong> puerta(s)`;
            summaryEl.classList.remove('hidden');

            if (lastHikEvents.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding: 2.5rem; color: var(--text-muted); font-style: italic;">No se encontraron checadas en HikCentral con los filtros seleccionados.</td></tr>`;
            } else {
                exportBtn.classList.remove('hidden');
                tbody.innerHTML = lastHikEvents.map(ev => {
                    let vClass = 'verif-otro';
                    if (ev.verificacion === 'Rostro') vClass = 'verif-rostro';
                    else if (ev.verificacion === 'Huella') vClass = 'verif-huella';
                    else if (ev.verificacion === 'Tarjeta') vClass = 'verif-tarjeta';

                    let mClass = 'marca-rebote';
                    if (ev.tipo_marca === 'Entrada') mClass = 'marca-entrada';
                    else if (ev.tipo_marca === 'Salida a comer') mClass = 'marca-comida-sal';
                    else if (ev.tipo_marca === 'Regreso de comer') mClass = 'marca-comida-reg';
                    else if (ev.tipo_marca === 'Salida') mClass = 'marca-salida';

                    const comidaSub = ev.tiempo_comida
                        ? `<span style="margin-left: 0.35rem; font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">(${escapeHtml(ev.tiempo_comida)})</span>`
                        : '';

                    return `
                        <tr>
                            <td class="text-mono" style="white-space: nowrap;">${escapeHtml(ev.fecha_hora)}</td>
                            <td class="text-mono" style="font-weight: 700;">${escapeHtml(ev.n_empleado)}</td>
                            <td style="font-weight: 600;">${escapeHtml(ev.nombre)}</td>
                            <td style="white-space: nowrap;"><span class="badge-verif ${mClass}">${escapeHtml(ev.tipo_marca || '—')}</span>${comidaSub}</td>
                            <td>${escapeHtml(ev.puerta)}</td>
                            <td><span class="badge-verif ${vClass}">${escapeHtml(ev.verificacion)}</span></td>
                            <td class="text-mono" style="color: var(--text-muted); font-size: 0.75rem;">personId: ${escapeHtml(ev.person_id)} · type: ${escapeHtml(ev.event_type)}</td>
                        </tr>
                    `;
                }).join('');
            }

            tableBox.classList.remove('hidden');
            filterLectorTable();
        } catch (err) {
            loader.classList.add('hidden');
            document.getElementById('lector-error-text').textContent = err.message || 'Error de conexión con HikCentral.';
            errorAlert.classList.remove('hidden');
            emptyState.classList.remove('hidden');
        }
    }

    function filterLectorTable() {
        const input = (document.getElementById('lectorSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#lectorTable tbody tr');
        rows.forEach(row => {
            if (row.cells.length < 2) return;
            const txt = (row.textContent || '').toLowerCase();
            row.style.display = (input === '' || txt.includes(input)) ? '' : 'none';
        });
    }

    function exportHikEventsCsv() {
        if (!lastHikEvents.length) return;
        const headers = ['Fecha y Hora', 'N_Empleado', 'Empleado', 'Tipo de Marca', 'Tiempo Comida', 'Puerta', 'Verificacion', 'PersonId', 'EventType'];
        const csvRows = [headers.join(',')];
        lastHikEvents.forEach(ev => {
            const vals = [ev.fecha_hora, ev.n_empleado, ev.nombre, ev.tipo_marca, ev.tiempo_comida || '', ev.puerta, ev.verificacion, ev.person_id, ev.event_type]
                .map(v => `"${String(v ?? '').replace(/"/g, '""')}"`);
            csvRows.push(vals.join(','));
        });

        const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        const f1 = document.getElementById('hik_fecha_inicio').value;
        const f2 = document.getElementById('hik_fecha_fin').value;
        link.download = `Eventos_HikCentral_${f1}_a_${f2}.csv`;
        link.click();
    }
</script>
@endpush

{{-- 12-23: columnas de la tabla ajustables con el puntero (ancho guardado por navegador) --}}
@push('scripts')
<script src="{{ asset('js/columnas-ajustables.js') }}?v=1"></script>
@endpush
