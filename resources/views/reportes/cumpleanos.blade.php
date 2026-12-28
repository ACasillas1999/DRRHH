@extends('layouts.app')

@section('title', 'Reporte de Cumpleaños')
@section('page_title', 'Reporte de Cumpleaños')

@push('styles')
<style>
    .cumple-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .back-link:hover {
        color: var(--primary);
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.55rem 1rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        border: 1px solid var(--border-color);
        cursor: pointer;
        background-color: var(--bg-card);
        color: var(--text-main);
        font-family: inherit;
    }

    .btn:hover {
        background-color: var(--bg-card-hover);
    }

    .btn-primary {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    .btn-primary:hover {
        background-color: var(--primary-hover);
    }

    .cumple-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.25rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1rem;
    }

    .meses-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-bottom: 1rem;
    }

    .mes-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border: 1px solid var(--border-color);
        border-radius: 999px;
        padding: 0.35rem 0.8rem;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        background: var(--bg-page);
        color: var(--text-main);
        font-family: inherit;
        transition: all 0.15s ease;
    }

    .mes-chip:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .mes-chip.on {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
        font-weight: 600;
    }

    .mes-chip .cnt {
        font-size: 0.72rem;
        padding: 0.05rem 0.4rem;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.08);
        font-variant-numeric: tabular-nums;
    }

    [data-theme="dark"] .mes-chip .cnt {
        background: rgba(255, 255, 255, 0.12);
    }

    .mes-chip.on .cnt {
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
    }

    .cumple-filtros {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .cumple-filtros input,
    .cumple-filtros select {
        border: 1px solid var(--border-color);
        background: var(--bg-page);
        color: var(--text-main);
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        font-size: 0.84rem;
        font-family: inherit;
    }

    .cumple-filtros input {
        min-width: 240px;
        flex: 1;
        max-width: 360px;
    }

    .cumple-resumen {
        margin-left: auto;
        font-size: 0.84rem;
        color: var(--text-muted);
        font-weight: 500;
    }

    .cumple-resumen strong {
        color: var(--text-main);
    }

    .t-wrap {
        overflow-x: auto;
    }

    table.cumple-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }

    table.cumple-table th {
        text-align: left;
        color: var(--text-muted);
        font-weight: 600;
        border-bottom: 1px solid var(--border-color);
        padding: 0.65rem 0.75rem;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    table.cumple-table td {
        border-bottom: 1px solid var(--border-color);
        padding: 0.65rem 0.75rem;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    table.cumple-table tr:hover td {
        background: var(--bg-card-hover);
    }

    table.cumple-table tr.es-hoy td {
        background: var(--primary-light);
    }

    .badge-hoy {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        margin-left: 0.5rem;
        padding: 0.1rem 0.5rem;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        background: var(--primary);
        color: #fff;
    }

    .mes-separador td {
        background: var(--bg-page) !important;
        font-weight: 700;
        font-size: 0.8rem;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.5rem 0.75rem;
    }

    .vacio {
        padding: 2.5rem 1rem;
        text-align: center;
        color: var(--text-muted);
        font-size: 0.9rem;
    }
</style>
@endpush

@section('content')
    <div class="cumple-topbar">
        <a class="back-link" href="{{ route('reportes.index') }}">&larr; Volver a Reportes</a>
        <a id="btnExportarExcel" class="btn btn-primary" href="{{ route('reportes.cumpleanos.excel', ['mes' => $mesSeleccionado]) }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            Exportar a Excel
        </a>
    </div>

    <div class="cumple-card">
        <div class="meses-bar" id="mesesBar" role="tablist" aria-label="Filtrar por mes"></div>

        <div class="cumple-filtros">
            <input type="search" id="filtroBuscar" placeholder="Buscar por N° Empleado, nombre o puesto..." autocomplete="off">
            <select id="filtroUbicacion">
                <option value="">Ubicación Física: Todas</option>
                @foreach ($ubicaciones as $ub)
                    <option value="{{ $ub }}">{{ $ub }}</option>
                @endforeach
            </select>
            <div class="cumple-resumen" id="resumenConteo"></div>
        </div>
    </div>

    <div class="cumple-card" style="padding: 0.5rem 0;">
        <div class="t-wrap">
            <table class="cumple-table">
                <thead>
                    <tr>
                        <th>N° Empleado</th>
                        <th>Nombre Completo</th>
                        <th>Fecha de Nacimiento</th>
                        <th>Puesto</th>
                        <th>Ubicación Física</th>
                    </tr>
                </thead>
                <tbody id="cumpleBody"></tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const EMPLEADOS = @json($empleados);
    const MES_ACTUAL = {{ $mesActual }};
    const DIA_ACTUAL = {{ $diaActual }};
    const EXCEL_BASE = @json(route('reportes.cumpleanos.excel'));
    const MESES = [
        { id: '1', nombre: 'Enero' },
        { id: '2', nombre: 'Febrero' },
        { id: '3', nombre: 'Marzo' },
        { id: '4', nombre: 'Abril' },
        { id: '5', nombre: 'Mayo' },
        { id: '6', nombre: 'Junio' },
        { id: '7', nombre: 'Julio' },
        { id: '8', nombre: 'Agosto' },
        { id: '9', nombre: 'Septiembre' },
        { id: '10', nombre: 'Octubre' },
        { id: '11', nombre: 'Noviembre' },
        { id: '12', nombre: 'Diciembre' },
    ];

    let mesActivo = @json($mesSeleccionado);

    const mesesBar = document.getElementById('mesesBar');
    const filtroBuscar = document.getElementById('filtroBuscar');
    const filtroUbicacion = document.getElementById('filtroUbicacion');
    const cumpleBody = document.getElementById('cumpleBody');
    const resumenConteo = document.getElementById('resumenConteo');
    const btnExportarExcel = document.getElementById('btnExportarExcel');

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const norm = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

    function formatearFecha(iso) {
        if (!iso) return '—';
        const partes = String(iso).slice(0, 10).split('-');
        if (partes.length !== 3) return iso;
        return `${partes[2]}/${partes[1]}/${partes[0]}`;
    }

    function actualizarUrlExcel() {
        const params = new URLSearchParams();
        params.set('mes', mesActivo);
        if (filtroUbicacion.value) {
            params.set('ubicacion', filtroUbicacion.value);
        }
        btnExportarExcel.href = `${EXCEL_BASE}?${params.toString()}`;
    }

    function renderMeses() {
        const ubic = filtroUbicacion.value;
        const base = ubic ? EMPLEADOS.filter(e => e.Fisica === ubic) : EMPLEADOS;

        const conteos = {};
        base.forEach(e => {
            const m = String(e.mes);
            conteos[m] = (conteos[m] || 0) + 1;
        });

        let html = `<button type="button" class="mes-chip ${mesActivo === 'todos' ? 'on' : ''}" data-mes="todos">Todos <span class="cnt">${base.length}</span></button>`;
        MESES.forEach(m => {
            const c = conteos[m.id] || 0;
            const on = mesActivo === m.id ? 'on' : '';
            html += `<button type="button" class="mes-chip ${on}" data-mes="${m.id}">${m.nombre} <span class="cnt">${c}</span></button>`;
        });

        mesesBar.innerHTML = html;
        mesesBar.querySelectorAll('.mes-chip').forEach(btn => {
            btn.addEventListener('click', () => {
                mesActivo = btn.dataset.mes;
                renderMeses();
                renderTabla();
            });
        });
    }

    function renderTabla() {
        const q = norm(filtroBuscar.value);
        const ubic = filtroUbicacion.value;

        const filtrados = EMPLEADOS.filter(e => {
            if (mesActivo !== 'todos' && String(e.mes) !== mesActivo) return false;
            if (ubic && e.Fisica !== ubic) return false;
            if (q) {
                const hay = norm(`${e.N_Empleado} ${e.Nombre_Completo} ${e.Nombre_Puesto} ${e.Fisica}`).includes(q);
                if (!hay) return false;
            }
            return true;
        });

        const nombreMes = mesActivo === 'todos'
            ? 'Todos los meses'
            : (MESES.find(m => m.id === mesActivo)?.nombre || '');

        resumenConteo.innerHTML = `<strong>${filtrados.length}</strong> ${filtrados.length === 1 ? 'cumpleañero' : 'cumpleañeros'} · ${esc(nombreMes)}`;
        actualizarUrlExcel();

        if (filtrados.length === 0) {
            cumpleBody.innerHTML = `<tr><td colspan="5" class="vacio">No se encontraron empleados activos que cumplan años con los filtros seleccionados.</td></tr>`;
            return;
        }

        const mostrarSeparadorMes = mesActivo === 'todos';
        let ultimoMes = null;
        let rowsHtml = '';

        filtrados.forEach(e => {
            if (mostrarSeparadorMes && e.mes !== ultimoMes) {
                ultimoMes = e.mes;
                const mNombre = MESES.find(m => m.id === String(e.mes))?.nombre || '';
                rowsHtml += `<tr class="mes-separador"><td colspan="5">${esc(mNombre)}</td></tr>`;
            }

            const esHoy = Number(e.mes) === MES_ACTUAL && Number(e.dia) === DIA_ACTUAL;
            const badgeHoy = esHoy ? '<span class="badge-hoy">Hoy</span>' : '';

            rowsHtml += `
                <tr class="${esHoy ? 'es-hoy' : ''}">
                    <td><strong>${esc(e.N_Empleado)}</strong></td>
                    <td>${esc(e.Nombre_Completo)}${badgeHoy}</td>
                    <td>${esc(formatearFecha(e.Fecha_Nacimiento))}</td>
                    <td>${esc(e.Nombre_Puesto || '—')}</td>
                    <td>${esc(e.Fisica || '—')}</td>
                </tr>
            `;
        });

        cumpleBody.innerHTML = rowsHtml;
    }

    filtroBuscar.addEventListener('input', renderTabla);
    filtroUbicacion.addEventListener('change', () => {
        renderMeses();
        renderTabla();
    });

    renderMeses();
    renderTabla();
})();
</script>
@endpush
