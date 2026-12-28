@extends('layouts.app')

@section('title', 'Reportes')
@section('page_title', 'Reportes y Estadísticas')

@push('styles')
<style>
    /* Colores de las gráficas (claro / oscuro). s1 = serie principal, s2 = segunda serie */
    :root { --rep-s1: #257de0; --rep-s2: #f47230; --rep-grid: #eef1f5; --rep-tip: #0f172a; }
    [data-theme="dark"] { --rep-s1: #4a94e8; --rep-s2: #f5803f; --rep-grid: #223049; --rep-tip: #000000; }

    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }

    .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1rem; border-radius: 10px; font-weight: 600; font-size: 0.85rem; text-decoration: none; border: 1px solid var(--border-color); cursor: pointer; background-color: var(--bg-card); color: var(--text-main); }
    .btn:hover { background-color: var(--bg-card-hover); }
    .btn-primary { background-color: var(--primary); border-color: var(--primary); color: #fff; }
    .btn-primary:hover { background-color: var(--primary-hover); }

    /* Pestañas horizontales */
    .rep-tabs-bar { display: flex; align-items: flex-end; gap: 1rem; border-bottom: 1px solid var(--border-color); margin-bottom: 1.25rem; flex-wrap: wrap; }
    .rep-tabs { display: flex; gap: 0.25rem; flex-wrap: wrap; }
    .rep-tab { padding: 0.7rem 1rem; font-weight: 600; font-size: 0.875rem; color: var(--text-muted); cursor: pointer; border: none; background: none; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .rep-tab:hover { color: var(--text-main); }
    .rep-tab.on { color: var(--primary); border-bottom-color: var(--primary); }
    .rep-tabs-bar .acciones { margin-left: auto; padding-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; }
    .btn-icon-cake { padding: 0.55rem 0.7rem; color: var(--text-main); }
    .btn-icon-cake:hover { border-color: var(--primary); color: var(--primary); }
    .rep-panel { display: none; }
    .rep-panel.on { display: block; }

    /* Filtros en una fila */
    .rep-filtros { display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; margin-bottom: 1rem; }
    .rep-filtros .lbl { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; }
    .rep-filtros select, .rep-filtros input { border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); border-radius: 8px; padding: 0.45rem 0.6rem; font-size: 0.82rem; }
    .chips { display: flex; gap: 0.35rem; flex-wrap: wrap; }
    .chip { border: 1px solid var(--border-color); border-radius: 999px; padding: 0.3rem 0.7rem; font-size: 0.78rem; cursor: pointer; background: var(--bg-card); color: var(--text-main); user-select: none; }
    .chip.on { background: var(--primary-light); border-color: var(--primary); color: var(--primary); font-weight: 600; }

    /* Tarjetas */
    .rep-grid { display: grid; gap: 1rem; margin-bottom: 1rem; }
    .g4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .g2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .col-stack { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
    @media (max-width: 1000px) { .g4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .g2 { grid-template-columns: minmax(0, 1fr); } }
    .rep-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.1rem 1.25rem; box-shadow: var(--shadow-sm); min-width: 0; }
    .rep-card h3 { margin: 0 0 0.15rem; font-size: 0.92rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }
    .rep-card .hint { color: var(--text-muted); font-size: 0.75rem; margin-bottom: 0.8rem; }
    .link-toggle { margin-left: auto; font-size: 0.75rem; font-weight: 500; color: var(--primary); cursor: pointer; background: none; border: none; padding: 0; }
    .kpi .lbl { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; }
    .kpi .num { font-size: 1.85rem; font-weight: 700; margin: 0.2rem 0 0.1rem; letter-spacing: -0.5px; color: var(--text-main); }
    .kpi .num.chico { font-size: 1.3rem; margin: 0.55rem 0 0.35rem; }
    .kpi .ctx { font-size: 0.75rem; color: var(--text-muted); }
    .vacio { padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.85rem; }

    /* Barras horizontales ordenadas */
    .hbar { display: grid; grid-template-columns: minmax(110px, 38%) 1fr 44px; align-items: center; gap: 0.5rem; padding: 3px 4px; font-size: 0.8rem; border-radius: 4px; }
    .hbar:hover { background: var(--bg-card-hover); }
    .hbar .nom { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .hbar .pista { height: 14px; }
    .hbar .b { display: block; height: 100%; background: var(--rep-s1); border-radius: 0 4px 4px 0; min-width: 2px; }
    .hbar .val { text-align: right; color: var(--text-muted); font-variant-numeric: tabular-nums; }

    /* Bullet: actuales (barra) vs estimado (línea) */
    .bul { display: grid; grid-template-columns: minmax(130px, 30%) 1fr 104px; align-items: center; gap: 0.5rem; padding: 4px; font-size: 0.8rem; border-radius: 4px; }
    .bul:hover { background: var(--bg-card-hover); }
    .bul .nom { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bul .pista { height: 12px; background: var(--rep-grid); border-radius: 4px; position: relative; }
    .bul .b { position: absolute; left: 0; top: 0; bottom: 0; background: var(--rep-s1); border-radius: 0 4px 4px 0; }
    .bul .meta { position: absolute; top: -4px; bottom: -4px; width: 2px; background: var(--text-main); }
    .bul .val { text-align: right; }
    .leyenda { display: flex; gap: 1rem; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.5rem; flex-wrap: wrap; align-items: center; }
    .sw { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: -2px; margin-right: 4px; }
    .sw-line { display: inline-block; width: 2px; height: 14px; background: var(--text-main); vertical-align: -3px; margin-right: 6px; }

    /* Estado con icono + texto (nunca solo color) */
    .st { display: inline-flex; align-items: center; gap: 3px; font-size: 0.72rem; font-weight: 600; padding: 2px 8px; border-radius: 999px; white-space: nowrap; }
    .st.ok { background: rgba(22, 163, 74, .12); color: var(--activo); }
    .st.falta { background: rgba(220, 38, 38, .12); color: var(--baja); }
    .st.sobra { background: rgba(37, 125, 224, .14); color: var(--rep-s1); }

    /* Tablas */
    .t-wrap { overflow-x: auto; }
    table.t { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    table.t th { text-align: left; color: var(--text-muted); font-weight: 600; border-bottom: 1px solid var(--border-color); padding: 0.45rem 0.6rem; font-size: 0.72rem; white-space: nowrap; }
    table.t td { border-bottom: 1px solid var(--border-color); padding: 0.45rem 0.6rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
    table.t tr:hover td { background: var(--bg-card-hover); }
    table.t .num { text-align: right; }

    /* Columnas a exportar */
    .cols-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 0.45rem; margin: 0.75rem 0 1rem; }
    .cols-grid label { display: flex; align-items: center; gap: 0.45rem; padding: 0.4rem 0.6rem; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-page); font-size: 0.8rem; cursor: pointer; }

    #repTip { position: fixed; pointer-events: none; background: var(--rep-tip); color: #fff; font-size: 0.75rem; padding: 6px 9px; border-radius: 6px; display: none; z-index: 2000; max-width: 280px; line-height: 1.4; }
    svg text { font-family: inherit; }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif

    <div class="rep-tabs-bar">
        <div class="rep-tabs" role="tablist">
            <button type="button" class="rep-tab on" data-tab="plantilla">Plantilla</button>
            <button type="button" class="rep-tab" data-tab="estimados">Actuales vs estimados</button>
            <button type="button" class="rep-tab" data-tab="mapa">Mapas de calor</button>
            <button type="button" class="rep-tab" data-tab="movimientos">Ingresos / Renuncias</button>
            <button type="button" class="rep-tab" data-tab="exportar">Exportar a Excel</button>
        </div>
        <div class="acciones">
            <a href="{{ route('reportes.cumpleanos') }}" class="btn btn-icon-cake" title="Reporte de cumpleaños" aria-label="Reporte de cumpleaños">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"></path>
                    <path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"></path>
                    <path d="M2 21h20"></path>
                    <path d="M7 8v3"></path>
                    <path d="M12 8v3"></path>
                    <path d="M17 8v3"></path>
                    <path d="M7 4h.01"></path>
                    <path d="M12 4h.01"></path>
                    <path d="M17 4h.01"></path>
                </svg>
            </a>
            <a href="{{ route('estimados.index') }}" class="btn">Actualizar estimados</a>
        </div>
    </div>

    {{-- ===================== Pestaña: Plantilla ===================== --}}
    <section class="rep-panel on" id="tab-plantilla">
        <div class="rep-filtros">
            <span class="lbl">Filtrar:</span>
            <select id="plFiltroSucursal"><option value="">Sucursal: Todas</option></select>
            <select id="plFiltroRazon"><option value="">Razón social: Todas</option></select>
            <select id="plFiltroDepto"><option value="">Departamento: Todos</option></select>
        </div>
        <div class="rep-grid g4">
            <div class="rep-card kpi"><div class="lbl">Empleados activos</div><div class="num" id="plKpiActivos">0</div><div class="ctx">plantilla actual</div></div>
            <div class="rep-card kpi"><div class="lbl">Bajas registradas</div><div class="num" id="plKpiBajas">{{ number_format($totalBajas) }}</div><div class="ctx">histórico</div></div>
            <div class="rep-card kpi"><div class="lbl">Cobertura vs estimado</div><div class="num" id="plKpiCobertura">—</div><div class="ctx" id="plKpiCoberturaCtx"></div></div>
            <div class="rep-card kpi"><div class="lbl">Puestos con faltante</div><div class="num" id="plKpiFaltante">—</div><div class="ctx" id="plKpiFaltanteCtx"></div></div>
        </div>
        <div class="rep-grid g2">
            <div class="rep-card">
                <h3>Activos por puesto <button type="button" class="link-toggle" id="plVerTodos"></button></h3>
                <div class="hint" id="plPuestoHint">Ordenado de mayor a menor</div>
                <div id="plPuesto"></div>
            </div>
            <div class="col-stack">
                <div class="rep-card"><h3>Activos por departamento</h3><div class="hint">Ordenado de mayor a menor</div><div id="plDepto"></div></div>
                <div class="rep-card"><h3>Activos por razón social</h3><div class="hint">Ordenado de mayor a menor</div><div id="plRazon"></div></div>
                <div class="rep-card"><h3>Empleados por estatus</h3><div class="hint">Activos y bajas con los filtros de arriba</div><div id="plEstatus"></div></div>
            </div>
        </div>
    </section>

    {{-- ===================== Pestaña: Actuales vs estimados ===================== --}}
    <section class="rep-panel" id="tab-estimados">
        <div class="rep-filtros">
            <span class="lbl">Ver:</span>
            <div class="chips" id="estChips"></div>
        </div>
        <div class="rep-grid g4">
            <div class="rep-card kpi"><div class="lbl">Cobertura</div><div class="num" id="estKpiCob">—</div><div class="ctx" id="estKpiCobCtx"></div></div>
            <div class="rep-card kpi"><div class="lbl">Faltan</div><div class="num" id="estKpiFaltan">0</div><div class="ctx" id="estKpiFaltanCtx"></div></div>
            <div class="rep-card kpi"><div class="lbl">Sobran</div><div class="num" id="estKpiSobran">0</div><div class="ctx" id="estKpiSobranCtx"></div></div>
            <div class="rep-card kpi"><div class="lbl">Completos</div><div class="num" id="estKpiOk">0</div><div class="ctx">puestos sin diferencia</div></div>
        </div>
        <div class="rep-card">
            <h3>Actuales vs estimados por puesto <button type="button" class="link-toggle" data-toggle-tabla="est">Ver como tabla</button></h3>
            <div class="hint">La barra es la gente actual; la línea es el estimado. Ordenado por mayor faltante.</div>
            <div class="leyenda"><span><span class="sw" style="background:var(--rep-s1)"></span>Actuales</span><span><span class="sw-line"></span>Estimado</span></div>
            <div id="estGrafica"></div>
            <div id="estTabla" class="t-wrap" hidden></div>
        </div>
    </section>

    {{-- ===================== Pestaña: Mapas de calor ===================== --}}
    <section class="rep-panel" id="tab-mapa">
        {{-- Mapas de calor (varios cruces de datos): pendiente para una versión próxima --}}
        <div class="rep-card"><div class="vacio" style="padding:3rem 1rem">
            <div style="font-size:1rem;font-weight:600;color:var(--text-main);margin-bottom:0.35rem">Próximamente</div>
            Aquí se verán mapas de calor para comparar distintos datos de un vistazo.
        </div></div>
    </section>

    {{-- ===================== Pestaña: Ingresos / Renuncias ===================== --}}
    <section class="rep-panel" id="tab-movimientos">
        <div class="rep-filtros">
            <span class="lbl">Periodo:</span>
            <div class="chips" id="movPeriodo">
                <span class="chip" data-meses="3">3 meses</span>
                <span class="chip" data-meses="6">6 meses</span>
                <span class="chip on" data-meses="12">12 meses</span>
                <span class="chip" data-meses="todo">Todo</span>
                <span class="chip" data-meses="custom">Personalizado</span>
            </div>
            <span id="movCustom" hidden>
                <input type="month" id="movDesde"> a <input type="month" id="movHasta">
            </span>
            <select id="movSucursal"><option value="">Sucursal: Todas</option></select>
        </div>
        <div class="rep-grid g4">
            <div class="rep-card kpi"><div class="lbl">Ingresos</div><div class="num" id="movKpiIng">0</div><div class="ctx">en el periodo</div></div>
            <div class="rep-card kpi"><div class="lbl">Renuncias</div><div class="num" id="movKpiRen">0</div><div class="ctx">en el periodo</div></div>
            <div class="rep-card kpi"><div class="lbl">Neto</div><div class="num" id="movKpiNeto">0</div><div class="ctx">ingresos − renuncias</div></div>
            <div class="rep-card kpi"><div class="lbl">Rotación</div><div class="num" id="movKpiRot">—</div><div class="ctx">renuncias ÷ plantilla activa actual</div></div>
        </div>
        <div class="rep-card">
            <h3>Ingresos vs renuncias por mes <button type="button" class="link-toggle" data-toggle-tabla="mov">Ver como tabla</button></h3>
            <div class="hint">Mismo criterio que el reporte anterior: ingresos = empleados activos por fecha de ingreso; renuncias = bajas por fecha de egreso. Pasa el puntero para ver cada mes.</div>
            <div class="leyenda"><span><span class="sw" style="background:var(--rep-s1)"></span>Ingresos</span><span><span class="sw" style="background:var(--rep-s2)"></span>Renuncias</span></div>
            <div id="movGrafica"></div>
            <div id="movTabla" class="t-wrap" hidden></div>
        </div>
    </section>

    {{-- ===================== Pestaña: Exportar a Excel ===================== --}}
    <section class="rep-panel" id="tab-exportar">
        <div class="rep-card" style="margin-bottom:1rem">
            <h3>Columnas a exportar</h3>
            <div class="hint">Marca las columnas y descarga el archivo .xlsx</div>
            <form method="POST" action="{{ route('reportes.exportarExcel') }}" id="formExportar">
                @csrf
                <div class="chips">
                    <span class="chip" id="expTodas">Marcar todas</span>
                    <span class="chip" id="expNinguna">Desmarcar todas</span>
                </div>
                <div class="cols-grid">
                    @foreach ($columnasDisponibles as $col)
                        <label><input type="checkbox" name="columns[]" value="{{ $col }}"> {{ $col }}</label>
                    @endforeach
                </div>
                <div style="display:flex; gap:0.6rem;">
                    <button type="button" class="btn" id="expPreview">Vista previa</button>
                    <button type="submit" class="btn btn-primary">Descargar .xlsx</button>
                </div>
            </form>
        </div>
        <div class="rep-card">
            <h3>Vista previa <span class="hint" style="margin:0;font-weight:400">(primeras 50 filas)</span></h3>
            <div id="expTabla" class="t-wrap"><div class="vacio">Selecciona columnas y presiona "Vista previa".</div></div>
        </div>
    </section>

    <div id="repTip"></div>
@endsection

@push('scripts')
<script>
(function () {
    // ---------- Datos del servidor ----------
    const PLANTILLA = @json($plantillaGrupos);              // [{puesto, razon, depto, sucursal, total}]
    const COMP_CRUDO = @json($comparativaFilas);            // [{sucursal, depto, puesto, actuales, estimados}]
    const COMP_GLOBAL = @json($comparativaGlobalPorPuesto); // [{puesto, actuales, estimados, diferencia}]
    const ESTATUS = @json($estatusGrupos);                  // [{estatus, razon, depto, sucursal, total}]
    const MOVS = @json($movimientosMes);                    // [{tipo, mes 'YYYY-MM', sucursal, total}]

    // ---------- Utilidades ----------
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = n => Number(n).toLocaleString('es-MX');
    // Compara sucursales/departamentos sin acentos ni mayúsculas ('QUERÉTARO' = 'QUERETARO'), como hace MySQL
    const norm = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase().trim();
    const unicos = arr => [...new Set(arr)].sort((a, b) => a.localeCompare(b, 'es', { numeric: true }));
    const sumar = (arr, k) => arr.reduce((s, x) => s + x[k], 0);

    // En empleados_estimados hay sucursales escritas con y sin acento ('TAPATIA' y 'TAPATÍA').
    // Se juntan en una sola: los estimados se suman y los actuales se toman una vez (MySQL ya los contó
    // para cada forma escrita, así que sumarlos los duplicaría).
    const COMP_FILAS = (() => {
        const m = {}, nombreSuc = {};
        COMP_CRUDO.forEach(f => {
            const ns = norm(f.sucursal);
            nombreSuc[ns] = nombreSuc[ns] || f.sucursal;
            const k = ns + '|' + norm(f.depto) + '|' + norm(f.puesto);
            if (!m[k]) m[k] = { sucursal: nombreSuc[ns], depto: f.depto, puesto: f.puesto, actuales: 0, estimados: 0 };
            m[k].actuales = Math.max(m[k].actuales, f.actuales);
            m[k].estimados += f.estimados;
        });
        return Object.values(m);
    })();

    const tip = $('repTip');
    function showTip(e, html) {
        tip.innerHTML = html; tip.style.display = 'block';
        const x = Math.min(e.clientX + 14, window.innerWidth - tip.offsetWidth - 8);
        tip.style.left = x + 'px'; tip.style.top = (e.clientY + 14) + 'px';
    }
    function hideTip() { tip.style.display = 'none'; }
    // Tooltip por delegación: cualquier elemento con data-tip lo muestra
    document.addEventListener('mousemove', e => {
        const el = e.target.closest('[data-tip]');
        if (el) showTip(e, el.dataset.tip); else if (!e.target.closest('#movGrafica')) hideTip();
    });

    function estado(a, e) {
        const d = a - e;
        if (d < 0) return `<span class="st falta">▼ faltan ${-d}</span>`;
        if (d > 0) return `<span class="st sobra">▲ sobran ${d}</span>`;
        return '<span class="st ok">✓ completo</span>';
    }

    // Barras horizontales ordenadas de mayor a menor
    function hbars(cont, pares, total) {
        if (!pares.length) { cont.innerHTML = '<div class="vacio">Sin datos con estos filtros.</div>'; return; }
        const max = pares[0][1];
        cont.innerHTML = pares.map(([n, v]) => {
            const t = `<b>${esc(n || '(sin dato)')}</b><br>${fmt(v)} empleados · ${total ? Math.round(v / total * 100) : 0}% del total`;
            return `<div class="hbar" data-tip="${esc(t)}"><span class="nom">${esc(n || '(sin dato)')}</span>`
                + `<span class="pista"><span class="b" style="width:${v / max * 100}%"></span></span><span class="val">${fmt(v)}</span></div>`;
        }).join('');
    }
    function contarPor(filas, k) {
        const m = {};
        filas.forEach(f => { m[f[k]] = (m[f[k]] || 0) + f.total; });
        return Object.entries(m).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], 'es'));
    }
    function llenarSelect(sel, valores) {
        valores.forEach(v => sel.insertAdjacentHTML('beforeend', `<option value="${esc(v)}">${esc(v || '(sin dato)')}</option>`));
    }

    // ---------- Pestañas ----------
    const tabs = [...document.querySelectorAll('.rep-tab')];
    function verTab(nombre) {
        if (!$('tab-' + nombre)) nombre = 'plantilla';
        tabs.forEach(t => t.classList.toggle('on', t.dataset.tab === nombre));
        document.querySelectorAll('.rep-panel').forEach(p => p.classList.toggle('on', p.id === 'tab-' + nombre));
        try { history.replaceState(null, '', location.pathname + location.search + '#' + nombre); } catch (e) { /* sin historial: no pasa nada */ } // al recargar se queda en la misma pestaña
    }
    tabs.forEach(t => t.addEventListener('click', () => verTab(t.dataset.tab)));

    // "Ver como tabla" / "Ver como gráfica"
    document.querySelectorAll('[data-toggle-tabla]').forEach(btn => btn.addEventListener('click', () => {
        const p = btn.dataset.toggleTabla, tabla = $(p + 'Tabla'), graf = $(p + 'Grafica');
        const verTabla = tabla.hidden;
        tabla.hidden = !verTabla; graf.hidden = verTabla;
        btn.textContent = verTabla ? 'Ver como gráfica' : 'Ver como tabla';
    }));

    // Chips de una sola selección
    function chipsUnicos(cont, alCambiar) {
        cont.addEventListener('click', e => {
            const c = e.target.closest('.chip'); if (!c) return;
            cont.querySelectorAll('.chip').forEach(x => x.classList.toggle('on', x === c));
            alCambiar(c);
        });
    }
    const cssVar = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();

    // =============== PLANTILLA ===============
    const plSuc = $('plFiltroSucursal'), plRaz = $('plFiltroRazon'), plDep = $('plFiltroDepto');
    llenarSelect(plSuc, unicos(PLANTILLA.map(f => f.sucursal)));
    llenarSelect(plRaz, unicos(PLANTILLA.map(f => f.razon)));
    llenarSelect(plDep, unicos(PLANTILLA.map(f => f.depto)));
    let plTodos = false;

    function renderPlantilla() {
        const s = plSuc.value, r = plRaz.value, d = plDep.value;
        const filas = PLANTILLA.filter(f => (!s || f.sucursal === s) && (!r || f.razon === r) && (!d || f.depto === d));
        const total = sumar(filas, 'total');
        $('plKpiActivos').textContent = fmt(total);

        const puestos = contarPor(filas, 'puesto');
        hbars($('plPuesto'), plTodos ? puestos : puestos.slice(0, 10), total);
        $('plPuestoHint').textContent = (plTodos || puestos.length <= 10 ? 'Todos' : 'Top 10') + ' · ordenado de mayor a menor';
        $('plVerTodos').textContent = puestos.length > 10 ? (plTodos ? 'Ver solo top 10' : `Ver los ${puestos.length} puestos`) : '';
        hbars($('plDepto'), contarPor(filas, 'depto'), total);
        hbars($('plRazon'), contarPor(filas, 'razon'), total);

        // Estatus: incluye bajas, por eso viene de otra lista (ESTATUS) con los mismos filtros
        const filasEstatus = ESTATUS.filter(f => (!s || f.sucursal === s) && (!r || f.razon === r) && (!d || f.depto === d));
        const porEst = contarPor(filasEstatus, 'estatus');
        hbars($('plEstatus'), porEst, sumar(filasEstatus, 'total'));
        $('plKpiBajas').textContent = fmt((porEst.find(([k]) => k === 'BAJA') || [0, 0])[1]);

        // Cobertura: los estimados se capturan por sucursal + departamento + puesto (no por razón social)
        if (r) {
            $('plKpiCobertura').textContent = '—'; $('plKpiCoberturaCtx').textContent = 'no aplica con razón social';
            $('plKpiFaltante').textContent = '—'; $('plKpiFaltanteCtx').textContent = 'no aplica con razón social';
            return;
        }
        const comp = COMP_FILAS.filter(f => (!s || norm(f.sucursal) === norm(s)) && (!d || norm(f.depto) === norm(d)));
        const act = sumar(comp, 'actuales'), est = sumar(comp, 'estimados');
        $('plKpiCobertura').textContent = est ? Math.round(act / est * 100) + '%' : '—';
        $('plKpiCoberturaCtx').textContent = est ? `${fmt(act)} de ${fmt(est)} estimados` : 'sin estimados capturados';
        const conFalta = comp.filter(f => f.actuales < f.estimados);
        $('plKpiFaltante').textContent = fmt(conFalta.length);
        $('plKpiFaltanteCtx').textContent = `por sucursal · faltan ${fmt(conFalta.reduce((t, f) => t + f.estimados - f.actuales, 0))} personas`;
    }
    [plSuc, plRaz, plDep].forEach(el => el.addEventListener('change', renderPlantilla));
    $('plVerTodos').addEventListener('click', () => { plTodos = !plTodos; renderPlantilla(); });
    renderPlantilla();

    // =============== ACTUALES VS ESTIMADOS ===============
    const estChips = $('estChips');
    estChips.innerHTML = '<span class="chip on" data-suc="">Global</span>'
        + unicos(COMP_FILAS.map(f => f.sucursal)).map(s => `<span class="chip" data-suc="${esc(s)}">${esc(s)}</span>`).join('');

    function renderEstimados(suc) {
        let filas = suc
            ? COMP_FILAS.filter(f => f.sucursal === suc).map(f => ({ ...f, diferencia: f.actuales - f.estimados }))
            : COMP_GLOBAL.filter(f => f.actuales || f.estimados);
        filas = [...filas].sort((a, b) => a.diferencia - b.diferencia || a.puesto.localeCompare(b.puesto, 'es'));
        const act = sumar(filas, 'actuales'), est = sumar(filas, 'estimados');
        const faltan = filas.filter(f => f.diferencia < 0), sobran = filas.filter(f => f.diferencia > 0);
        $('estKpiCob').textContent = est ? Math.round(act / est * 100) + '%' : '—';
        $('estKpiCobCtx').textContent = `${fmt(act)} de ${fmt(est)} estimados`;
        $('estKpiFaltan').textContent = fmt(-faltan.reduce((t, f) => t + f.diferencia, 0));
        $('estKpiFaltanCtx').textContent = `en ${faltan.length} puestos`;
        $('estKpiSobran').textContent = fmt(sobran.reduce((t, f) => t + f.diferencia, 0));
        $('estKpiSobranCtx').textContent = `en ${sobran.length} puestos`;
        $('estKpiOk').textContent = fmt(filas.length - faltan.length - sobran.length);

        if (!filas.length) { $('estGrafica').innerHTML = $('estTabla').innerHTML = '<div class="vacio">Sin estimados registrados.</div>'; return; }
        const max = Math.max(...filas.map(f => Math.max(f.actuales, f.estimados)), 1) * 1.05;
        $('estGrafica').innerHTML = filas.map(f => {
            const t = `<b>${esc(f.puesto)}</b><br>Actuales: ${f.actuales}<br>Estimado: ${f.estimados}` + (f.estimados ? `<br>Cobertura: ${Math.round(f.actuales / f.estimados * 100)}%` : '');
            return `<div class="bul" data-tip="${esc(t)}"><span class="nom">${esc(f.puesto)}</span>`
                + `<span class="pista"><span class="b" style="width:${f.actuales / max * 100}%"></span>`
                + (f.estimados ? `<span class="meta" style="left:${f.estimados / max * 100}%"></span>` : '')
                + `</span><span class="val">${estado(f.actuales, f.estimados)}</span></div>`;
        }).join('');
        $('estTabla').innerHTML = '<table class="t"><thead><tr><th>Puesto</th><th class="num">Actuales</th><th class="num">Estimados</th><th class="num">Diferencia</th><th>Estado</th></tr></thead><tbody>'
            + filas.map(f => `<tr><td>${esc(f.puesto)}</td><td class="num">${f.actuales}</td><td class="num">${f.estimados}</td><td class="num">${f.diferencia > 0 ? '+' : ''}${f.diferencia}</td><td>${estado(f.actuales, f.estimados)}</td></tr>`).join('')
            + '</tbody></table>';
    }
    chipsUnicos(estChips, c => renderEstimados(c.dataset.suc));
    renderEstimados('');

    // =============== INGRESOS / RENUNCIAS ===============
    const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const movSuc = $('movSucursal');
    llenarSelect(movSuc, unicos(MOVS.map(m => m.sucursal)));
    const hoy = new Date();
    const mesActual = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}`;
    const sumarMeses = (ym, n) => { const [y, m] = ym.split('-').map(Number); const d = new Date(y, m - 1 + n, 1); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; };
    const etiquetaMes = ym => { const [y, m] = ym.split('-'); return `${MESES[+m - 1]} ${y}`; };
    let movMeses = '12';
    $('movHasta').value = mesActual; $('movDesde').value = sumarMeses(mesActual, -11);

    function rangoMov() {
        if (movMeses === 'custom') {
            let a = $('movDesde').value || mesActual, b = $('movHasta').value || mesActual;
            if (a > b) [a, b] = [b, a];
            return [a, b];
        }
        if (movMeses === 'todo') return [MOVS.reduce((m, x) => (x.mes < m ? x.mes : m), mesActual), mesActual];
        return [sumarMeses(mesActual, -(+movMeses - 1)), mesActual];
    }
    // Paso "bonito" para el eje Y (1, 2, 5, 10, 20, 50...)
    function pasoEje(max) {
        const crudo = max / 4, base = Math.pow(10, Math.floor(Math.log10(crudo || 1)));
        return [1, 2, 5, 10].map(m => m * base).find(p => p >= crudo) || base * 10;
    }

    function renderMov() {
        const [desde, hasta] = rangoMov(), s = movSuc.value;
        const meses = [];
        for (let m = desde; m <= hasta && meses.length < 600; m = sumarMeses(m, 1)) meses.push(m);
        const ing = {}, ren = {};
        MOVS.forEach(x => {
            if ((s && x.sucursal !== s) || x.mes < desde || x.mes > hasta) return;
            const dest = x.tipo === 'ingresos' ? ing : ren;
            dest[x.mes] = (dest[x.mes] || 0) + x.total;
        });
        const A = meses.map(m => ing[m] || 0), B = meses.map(m => ren[m] || 0);
        const tA = A.reduce((a, b) => a + b, 0), tB = B.reduce((a, b) => a + b, 0);
        $('movKpiIng').textContent = fmt(tA);
        $('movKpiRen').textContent = fmt(tB);
        $('movKpiNeto').textContent = (tA - tB > 0 ? '+' : '') + fmt(tA - tB);
        const plantilla = sumar(PLANTILLA.filter(f => !s || norm(f.sucursal) === norm(s)), 'total');
        $('movKpiRot').textContent = plantilla ? Math.round(tB / plantilla * 100) + '%' : '—';

        // Tabla
        $('movTabla').innerHTML = '<table class="t"><thead><tr><th>Mes</th><th class="num">Ingresos</th><th class="num">Renuncias</th><th class="num">Neto</th></tr></thead><tbody>'
            + meses.map((m, i) => `<tr><td>${etiquetaMes(m)}</td><td class="num">${A[i]}</td><td class="num">${B[i]}</td><td class="num">${A[i] - B[i] > 0 ? '+' : ''}${A[i] - B[i]}</td></tr>`).join('')
            + '</tbody></table>';

        // Gráfica de líneas (SVG) con cruz y tooltip
        const W = 900, H = 280, ml = 36, mr = 100, mt = 14, mb = 28, iw = W - ml - mr, ih = H - mt - mb;
        const maxV = Math.max(...A, ...B, 1), paso = pasoEje(maxV), top = Math.ceil(maxV / paso) * paso;
        const n = meses.length, last = n - 1;
        const x = i => ml + (n > 1 ? i * (iw / last) : iw / 2), y = v => mt + ih - v / top * ih;
        const path = arr => arr.map((v, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ',' + y(v).toFixed(1)).join(' ');
        const txtCol = cssVar('--text-muted'), grid = cssVar('--rep-grid'), main = cssVar('--text-main');
        const s1 = cssVar('--rep-s1'), s2 = cssVar('--rep-s2'), fondo = cssVar('--bg-card');
        let g = '';
        for (let v = 0; v <= top; v += paso) g += `<line x1="${ml}" x2="${ml + iw}" y1="${y(v)}" y2="${y(v)}" stroke="${grid}"/><text x="${ml - 6}" y="${y(v) + 4}" font-size="11" fill="${txtCol}" text-anchor="end">${v}</text>`;
        const cadaCuanto = Math.ceil(n / 12);
        meses.forEach((m, i) => { if (i % cadaCuanto === 0) g += `<text x="${x(i)}" y="${H - 8}" font-size="11" fill="${txtCol}" text-anchor="middle">${etiquetaMes(m)}</text>`; });
        // Etiquetas al final de cada línea; si quedan encimadas se separan
        const piso = mt + ih - 2; // no bajar hasta las etiquetas de los meses
        let yA = Math.min(y(A[last]) + 4, piso), yB = Math.min(y(B[last]) + 4, piso);
        if (Math.abs(yA - yB) < 14) { if (yA >= yB) yB = yA - 14; else yA = yB - 14; }
        $('movGrafica').innerHTML = `<svg viewBox="0 0 ${W} ${H}" width="100%" style="display:block" id="movSvg">${g}
            <path d="${path(A)}" fill="none" stroke="${s1}" stroke-width="2"/>
            <path d="${path(B)}" fill="none" stroke="${s2}" stroke-width="2"/>
            <circle cx="${x(last)}" cy="${y(A[last])}" r="4" fill="${s1}" stroke="${fondo}" stroke-width="2"/>
            <circle cx="${x(last)}" cy="${y(B[last])}" r="4" fill="${s2}" stroke="${fondo}" stroke-width="2"/>
            <text x="${x(last) + 9}" y="${yA}" font-size="11.5" fill="${main}">Ingresos ${A[last]}</text>
            <text x="${x(last) + 9}" y="${yB}" font-size="11.5" fill="${main}">Renuncias ${B[last]}</text>
            <line id="movCross" y1="${mt}" y2="${mt + ih}" stroke="${txtCol}" stroke-dasharray="3 3" style="display:none"/>
            <rect x="${ml - 10}" y="${mt}" width="${iw + 20}" height="${ih}" fill="transparent" id="movHit"/></svg>`;
        const hit = $('movHit'), cross = $('movCross'), svg = $('movSvg');
        hit.addEventListener('mousemove', e => {
            const r = svg.getBoundingClientRect(), px = (e.clientX - r.left) * (W / r.width);
            const i = n > 1 ? Math.max(0, Math.min(last, Math.round((px - ml) / (iw / last)))) : 0;
            cross.setAttribute('x1', x(i)); cross.setAttribute('x2', x(i)); cross.style.display = '';
            const neto = A[i] - B[i];
            showTip(e, `<b>${etiquetaMes(meses[i])}</b><br><span class="sw" style="background:${s1}"></span>Ingresos: ${A[i]}<br><span class="sw" style="background:${s2}"></span>Renuncias: ${B[i]}<br>Neto: ${neto > 0 ? '+' : ''}${neto}`);
        });
        hit.addEventListener('mouseleave', () => { cross.style.display = 'none'; hideTip(); });
    }
    chipsUnicos($('movPeriodo'), c => { movMeses = c.dataset.meses; $('movCustom').hidden = movMeses !== 'custom'; renderMov(); });
    [movSuc, $('movDesde'), $('movHasta')].forEach(el => el.addEventListener('change', renderMov));
    renderMov();

    // Al cambiar claro/oscuro se recalculan los colores dibujados con JS
    document.addEventListener('themeChanged', () => setTimeout(renderMov, 0));

    // =============== EXPORTAR A EXCEL ===============
    const form = $('formExportar');
    const checks = () => [...form.querySelectorAll('input[name="columns[]"]')];
    $('expTodas').addEventListener('click', () => checks().forEach(c => { c.checked = true; }));
    $('expNinguna').addEventListener('click', () => checks().forEach(c => { c.checked = false; }));
    form.addEventListener('submit', e => {
        if (!checks().some(c => c.checked)) { e.preventDefault(); alert('Selecciona al menos una columna para exportar.'); }
    });
    $('expPreview').addEventListener('click', async () => {
        if (!checks().some(c => c.checked)) { alert('Selecciona al menos una columna.'); return; }
        const cont = $('expTabla');
        cont.innerHTML = '<div class="vacio">Cargando…</div>';
        try {
            const resp = await fetch(@json(route('reportes.exportar')), {
                method: 'POST', body: new FormData(form),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            if (!data.filas.length) { cont.innerHTML = '<div class="vacio">Sin datos.</div>'; return; }
            cont.innerHTML = '<table class="t"><thead><tr>' + data.columnas.map(c => `<th>${esc(c)}</th>`).join('') + '</tr></thead><tbody>'
                + data.filas.map(f => '<tr>' + f.map(v => `<td>${esc(v)}</td>`).join('') + '</tr>').join('') + '</tbody></table>';
        } catch (err) {
            cont.innerHTML = '<div class="vacio">No se pudo cargar la vista previa (' + esc(err.message) + ').</div>';
        }
    });

    // Abrir la pestaña indicada en la URL (#mapa, #movimientos...)
    verTab(location.hash.slice(1) || 'plantilla');
})();
</script>
@endpush
