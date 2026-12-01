@extends('layouts.app')

@section('title', 'Altas y Bajas IMSS')
@section('page_title', 'Altas y Bajas IMSS')

@push('styles')
<style>
    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }

    .filtros-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.25rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
    }
    .campo label { display: block; font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 0.35rem; }
    input[type="text"], input[type="date"], select {
        width: 100%; padding: 0.5rem 0.65rem; border-radius: 8px; border: 1px solid var(--border-color);
        background-color: var(--bg-page); color: var(--text-main); font-family: inherit; font-size: 0.85rem;
    }

    .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.6rem 1.1rem; border-radius: 10px; font-weight: 600; font-size: 0.875rem; text-decoration: none; border: 1px solid transparent; cursor: pointer; }
    .btn-primary { background-color: var(--primary); color: white; }
    .btn-primary:hover { opacity: 0.9; }
    .btn-secundario { background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main); }
    .btn-sm { padding: 0.4rem 0.7rem; font-size: 0.75rem; }

    /* La página ocupa justo la pantalla (menos topbar y padding de main) para que no scrollee */
    .imss-pagina { display: flex; flex-direction: column; height: calc(100vh - var(--topbar-height) - 4rem); min-height: 480px; }
    @media (max-width: 480px) { .imss-pagina { height: calc(100vh - var(--topbar-height) - 2rem); } }
    /* La tabla toma el espacio que sobra y scrollea por dentro; min-height: 0 deja que se encoja */
    .table-card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; box-shadow: var(--shadow-sm); overflow: auto; flex: 0 1 auto; min-height: 0; }
    table { width: 100%; border-collapse: collapse; }
    /* Encabezado fijo al bajar; necesita fondo para que las filas no se vean detrás */
    thead th { position: sticky; top: 0; z-index: 1; background-color: var(--bg-card); text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 0.75rem 0.75rem; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
    /* Encabezados que ordenan al hacer clic (como el legacy) */
    thead th[onclick] { cursor: pointer; user-select: none; }
    thead th[onclick]:hover { color: var(--primary); }

    /* Paginación en el navegador (ver script): Mostrar N, info y Anterior/Siguiente */
    .paginador { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem; font-size: 0.85rem; color: var(--text-muted); }
    .paginador select { width: auto; } /* el select general de esta vista es width: 100% */
    .paginador .btn:disabled { opacity: 0.4; cursor: not-allowed; }
    tbody td { padding: 0.55rem 0.75rem; border-bottom: 1px solid var(--border-color); font-size: 0.82rem; white-space: nowrap; }
    /* Columnas de texto largo: bajan de renglón en vez de ensanchar la tabla */
    tbody td.col-texto { white-space: normal; min-width: 120px; max-width: 180px; }
    /* Empleado = nombre + número debajo (solo texto; los detalles se abren desde la columna Acciones) */
    tbody td.col-empleado { white-space: normal; min-width: 180px; max-width: 240px; }
    .empleado-nombre { display: block; color: var(--text-main); font-weight: 600; }
    .empleado-num { font-size: 0.72rem; color: var(--text-muted); }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background-color: var(--primary-light); }

    .ver-link { color: var(--primary); font-weight: 600; text-decoration: none; font-size: 0.85rem; }
    .ver-link:hover { text-decoration: underline; }
    .empty-state { padding: 3rem; text-align: center; color: var(--text-muted); }

    .accion-inline { display: flex; gap: 0.4rem; align-items: center; }
    .accion-inline input { width: 135px; }
    .accion-inline .archivo-oculto { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
    .accion-inline label { position: relative; }
    .archivo-nombre { max-width: 90px; overflow: hidden; text-overflow: ellipsis; font-size: 0.75rem; color: var(--text-muted); }

    /* Estatus como etiqueta chica de color */
    .estatus-pill { display: inline-block; padding: 0.15rem 0.55rem; border-radius: 999px; font-size: 0.7rem; font-weight: 700; }
    .estatus-activo { color: var(--activo); background-color: rgba(22, 163, 74, 0.1); }
    .estatus-baja { color: var(--baja); background-color: rgba(220, 38, 38, 0.1); }
</style>
@endpush

@section('content')
<div class="imss-pagina">
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="status-msg status-error">{{ $errors->first() }}</div>
    @endif

    <div class="filtros-card">
        <div class="campo">
            <label for="buscarTabla">Buscar</label>
            {{-- Como el legacy (filterTable): busca en vivo en todas las columnas, sin botón --}}
            <input type="text" id="buscarTabla" onkeyup="buscarEnTabla()" placeholder="Buscar en todos los campos...">
        </div>
    </div>

    <div class="table-card">
        <table id="tablaImss">
            <thead>
                <tr>
                    {{-- Como el legacy (sortTable): clic en el encabezado ordena; segundo clic invierte --}}
                    <th onclick="ordenarTabla(0, true)">Empleado &#x2195;</th>
                    <th onclick="ordenarTabla(1, false)">Estatus &#x2195;</th>
                    <th onclick="ordenarTabla(2, false)">Fecha Ingreso &#x2195;</th>
                    <th onclick="ordenarTabla(3, false)">Fecha IMSS &#x2195;</th>
                    <th onclick="ordenarTabla(4, false)">Documento &#x2195;</th>
                    <th onclick="ordenarTabla(5, false)">Puesto &#x2195;</th>
                    <th onclick="ordenarTabla(6, false)">N° IMSS &#x2195;</th>
                    <th onclick="ordenarTabla(7, false)">Razón Social &#x2195;</th>
                    <th onclick="ordenarTabla(8, false)">Ubicación Física &#x2195;</th>
                    {{-- Columna nueva: el nombre ya no es enlace, los detalles se abren desde aquí --}}
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registros as $r)
                    @php
                        $esActivo = $r->Estatus === 'ACTIVO';
                        $fechaMostrar = $esActivo ? $r->Fecha_Alta_IMSS : $r->Fecha_Baja_IMSS;
                    @endphp
                    <tr>
                        {{-- data-valor: valor con el que se ORDENA la celda (no se ve). Aquí el número, como el legacy --}}
                        <td class="col-empleado" data-valor="{{ $r->N_Empleado }}">
                            {{-- Solo texto: ya no lleva a detalles (eso pasó a la columna Acciones) --}}
                            <span class="empleado-nombre">{{ $r->Nombre_Completo }}</span>
                            <span class="empleado-num">N° {{ $r->N_Empleado }}</span>
                        </td>
                        <td><span class="estatus-pill {{ $esActivo ? 'estatus-activo' : 'estatus-baja' }}">{{ $r->Estatus }}</span></td>
                        <td>{{ $r->Fecha_Ingreso ?: '—' }}</td>
                        {{-- Ordena por la fecha; si falta (hay formulario) queda vacío y no por el texto "Guardar" --}}
                        <td data-valor="{{ $fechaMostrar }}">
                            @if($fechaMostrar)
                                {{ $fechaMostrar }}
                            @else
                                <form class="accion-inline" method="POST" action="{{ $esActivo ? route('altas-imss.fechaAlta', $r->N_Empleado) : route('altas-imss.fechaBaja', $r->N_Empleado) }}" onsubmit="return confirm('¿Confirmas actualizar esta fecha?')">
                                    @csrf
                                    <input type="date" name="{{ $esActivo ? 'fecha_alta_imss' : 'fecha_baja_imss' }}" required>
                                    <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                </form>
                            @endif
                        </td>
                        {{-- Ordena por si ya tiene documento o no, no por el texto del formulario --}}
                        <td data-valor="{{ $r->ruta_documento ? 'Ver Documento' : '' }}">
                            @if($r->ruta_documento)
                                {{-- LegacyFile::url convierte la ruta relativa del legacy (uploads/Docs_Altas_Bajas/...) en URL completa del servidor legacy --}}
                                <a class="ver-link" href="{{ \App\Support\LegacyFile::url($r->ruta_documento) }}" target="_blank">Ver Documento</a>
                            @else
                                <form class="accion-inline" method="POST" action="{{ route('altas-imss.documento', $r->N_Empleado) }}" enctype="multipart/form-data" onsubmit="return confirm('¿Confirmas subir este documento?')">
                                    @csrf
                                    <input type="hidden" name="tipo" value="{{ $esActivo ? 'activo' : 'baja' }}">
                                    <label class="btn btn-secundario btn-sm">
                                        Seleccionar
                                        <input type="file" name="documento" accept=".pdf,.doc,.docx" required class="archivo-oculto"
                                               onchange="this.closest('form').querySelector('.archivo-nombre').textContent = this.files[0]?.name || 'Sin archivo'">
                                    </label>
                                    <span class="archivo-nombre">Sin archivo</span>
                                    <button type="submit" class="btn btn-primary btn-sm">Subir</button>
                                </form>
                            @endif
                        </td>
                        <td class="col-texto">{{ $r->Nombre_Puesto }}</td>
                        <td>{{ $r->IMSS }}</td>
                        <td class="col-texto">{{ $r->Nomeclatura }}</td>
                        <td class="col-texto">{{ $r->Fisica }}</td>
                        {{-- Acciones: abre el expediente del empleado (misma ruta que antes tenía el nombre) --}}
                        <td><a class="ver-link" href="{{ route('empleados.show', $r->N_Empleado) }}">Ver detalles</a></td>
                    </tr>
                @empty
                    {{-- colspan 10: son 10 columnas con la nueva de Acciones --}}
                    {{-- fila-vacia: el script de paginación la ignora --}}
                    <tr class="fila-vacia"><td colspan="10" class="empty-state">No hay registros pendientes de alta/baja IMSS.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación en el navegador (igual que Empleados): se cargan todas las filas, como el legacy,
         pero se muestran por páginas; buscar y ordenar abarcan a todas --}}
    <div class="paginador">
        <label for="porPagina">Mostrar</label>
        <select id="porPagina" onchange="cambiarPagina(0, true)">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
        </select>
        <span id="paginaInfo"></span>
        <button type="button" class="btn btn-secundario" id="btnAnterior" onclick="cambiarPagina(-1)">‹ Anterior</button>
        <button type="button" class="btn btn-secundario" id="btnSiguiente" onclick="cambiarPagina(1)">Siguiente ›</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Paginación en el navegador. Las filas que coinciden con la búsqueda se reparten en páginas
    let paginaActual = 1;

    function aplicarPaginacion() {
        const texto = document.getElementById('buscarTabla').value.toLowerCase();
        const porPagina = parseInt(document.getElementById('porPagina').value, 10);
        const filas = Array.from(document.querySelectorAll('#tablaImss tbody tr:not(.fila-vacia)'));

        // Port de filterTable() del legacy: coincide si el texto está en cualquier columna
        const coinciden = filas.filter(fila => fila.textContent.toLowerCase().includes(texto));
        const totalPaginas = Math.max(1, Math.ceil(coinciden.length / porPagina));
        paginaActual = Math.min(Math.max(paginaActual, 1), totalPaginas);

        // Se ocultan todas y solo se muestran las de la página actual
        const inicio = (paginaActual - 1) * porPagina;
        filas.forEach(fila => fila.style.display = 'none');
        coinciden.slice(inicio, inicio + porPagina).forEach(fila => fila.style.display = '');

        document.getElementById('paginaInfo').textContent =
            `Página ${paginaActual} de ${totalPaginas} · ${coinciden.length} registros`;
        document.getElementById('btnAnterior').disabled = paginaActual === 1;
        document.getElementById('btnSiguiente').disabled = paginaActual === totalPaginas;
    }

    // delta: -1 anterior, 1 siguiente. reiniciar: volver a la página 1 (al buscar o cambiar "Mostrar")
    function cambiarPagina(delta, reiniciar = false) {
        paginaActual = reiniciar ? 1 : paginaActual + delta;
        aplicarPaginacion();
    }

    // Lo llama el input de búsqueda (onkeyup)
    function buscarEnTabla() {
        cambiarPagina(0, true);
    }

    // Valor para ordenar: data-valor si la celda lo tiene (número de empleado, fecha, documento), si no el texto
    function valorCelda(fila, columna) {
        const celda = fila.cells[columna];
        return (celda.dataset.valor ?? celda.textContent).trim();
    }

    // Port de sortTable() del legacy: cada clic alterna ascendente/descendente
    function ordenarTabla(columna, esNumerico) {
        const tabla = document.getElementById('tablaImss');
        const filas = Array.from(tabla.tBodies[0].querySelectorAll('tr:not(.fila-vacia)'));
        const asc = tabla.getAttribute('data-sort') !== 'asc';

        filas.sort((a, b) => {
            const ca = valorCelda(a, columna);
            const cb = valorCelda(b, columna);
            if (esNumerico) return asc ? parseFloat(ca) - parseFloat(cb) : parseFloat(cb) - parseFloat(ca);
            return asc ? ca.localeCompare(cb) : cb.localeCompare(ca);
        });

        filas.forEach(fila => tabla.tBodies[0].appendChild(fila));
        tabla.setAttribute('data-sort', asc ? 'asc' : 'desc');

        // Después de ordenar se vuelve a la página 1 con el nuevo orden
        cambiarPagina(0, true);
    }

    // Primera página al cargar
    aplicarPaginacion();
</script>
@endpush
