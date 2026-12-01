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
    .filtros-grid { display: grid; grid-template-columns: 1fr auto; gap: 0.75rem; align-items: end; }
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

    <form class="filtros-card" method="GET" action="{{ route('altas-imss.index') }}">
        <div class="filtros-grid">
            <div class="campo">
                <label for="busqueda">Buscar</label>
                <input type="text" name="busqueda" id="busqueda" value="{{ $busqueda ?? '' }}" placeholder="Número o nombre de empleado...">
            </div>
            <div class="campo" style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <a href="{{ route('altas-imss.index') }}" class="btn btn-secundario">Limpiar</a>
            </div>
        </div>
    </form>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Estatus</th>
                    <th>Fecha Ingreso</th>
                    <th>Fecha IMSS</th>
                    <th>Documento</th>
                    <th>Puesto</th>
                    <th>N° IMSS</th>
                    <th>Razón Social</th>
                    <th>Ubicación Física</th>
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
                        <td class="col-empleado">
                            {{-- Solo texto: ya no lleva a detalles (eso pasó a la columna Acciones) --}}
                            <span class="empleado-nombre">{{ $r->Nombre_Completo }}</span>
                            <span class="empleado-num">N° {{ $r->N_Empleado }}</span>
                        </td>
                        <td><span class="estatus-pill {{ $esActivo ? 'estatus-activo' : 'estatus-baja' }}">{{ $r->Estatus }}</span></td>
                        <td>{{ $r->Fecha_Ingreso ?: '—' }}</td>
                        <td>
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
                        <td>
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
                    <tr><td colspan="10" class="empty-state">No hay registros pendientes de alta/baja IMSS.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $registros->links() }}
    </div>
</div>
@endsection
