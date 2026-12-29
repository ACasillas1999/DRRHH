@extends('layouts.app')

@section('title', 'Usuarios')
@section('page_title', 'Usuarios del Sistema')

@push('styles')
<style>
    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }

    .top-row { display: flex; justify-content: flex-end; margin-bottom: 1.5rem; }

    /* 12-29: buscador + filtros (Rol / Estado) en la misma fila que "+ Agregar Usuario" */
    .top-row { justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
    .filtros-usuarios { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; flex: 1; }
    .filtros-usuarios input,
    .filtros-usuarios select {
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        background-color: var(--bg-card);
        color: var(--text-main);
        font-size: 0.85rem;
    }
    .filtros-usuarios input { flex: 1; min-width: 220px; max-width: 420px; }
    .contador-usuarios { font-size: 0.78rem; color: var(--text-muted); margin: -1rem 0 0.75rem 0.25rem; }
    /* .btn, .modal-*, .campo, .form-actions y .errores vienen del partial usuarios._modal-crear */

    .table-card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; box-shadow: var(--shadow-sm); overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    thead th { text-align: left; font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); padding: 0.85rem 1rem; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
    tbody td { padding: 0.65rem 1rem; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; white-space: nowrap; }
    tbody tr:last-child td { border-bottom: none; }
    .ver-link { color: var(--primary); font-weight: 600; text-decoration: none; font-size: 0.85rem; cursor: pointer; background: none; border: none; }
    .ver-link:hover { text-decoration: underline; }
    .empty-state { padding: 2rem; text-align: center; color: var(--text-muted); }

    .rol-badge { display: inline-block; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background-color: var(--primary-light); color: var(--primary); }

    /* 12-18: cuentas desactivadas (usuarios.Activo = 0) */
    .form-activo { display: inline; margin-left: 0.75rem; }
    .link-peligro { color: var(--baja); }
    .link-ok { color: var(--activo); }
    .fila-inactiva td { opacity: 0.55; }
    .fila-inactiva td:last-child { opacity: 1; } /* el botón Activar se ve completo */
    .inactiva-badge { display: inline-block; margin-left: 0.4rem; padding: 0.1rem 0.5rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; border: 1px solid var(--baja); color: var(--baja); }

    .conn-online-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.14rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        background-color: rgba(22, 163, 74, 0.12);
        color: #15803d;
    }
    [data-theme="dark"] .conn-online-pill {
        background-color: rgba(34, 197, 94, 0.2);
        color: #86efac;
    }
    .conn-online-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #16a34a;
        display: inline-block;
    }
    .conn-sub {
        font-size: 0.72rem;
        color: var(--text-muted);
        margin-top: 0.12rem;
    }

</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="status-msg status-error">
            <ul style="margin-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="top-row">
        {{-- 12-29: buscador y filtros; filtran en el navegador las filas ya cargadas (no recargan la página) --}}
        <div class="filtros-usuarios">
            <input type="search" id="buscar-usuario" placeholder="Buscar por usuario, nombre, rol, correo o teléfono..."
                   oninput="filtrarUsuarios()" autocomplete="off">
            {{-- Roles que tienen los usuarios de la tabla (incluye roles que ya no existen en /roles, p. ej. BAJA) --}}
            <select id="filtro-rol" onchange="filtrarUsuarios()">
                <option value="">Todos los roles</option>
                @foreach($usuarios->pluck('Rol')->filter()->unique()->sort() as $rolOpcion)
                    <option value="{{ $rolOpcion }}">{{ $rolOpcion }}</option>
                @endforeach
            </select>
            <select id="filtro-estado" onchange="filtrarUsuarios()">
                <option value="">Activos y desactivados</option>
                <option value="1">Solo activos</option>
                <option value="0">Solo desactivados</option>
            </select>
        </div>
        <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">+ Agregar Usuario</button>
    </div>
    {{-- Cuántos usuarios quedan visibles con los filtros --}}
    <p id="contador-usuarios" class="contador-usuarios"></p>

    <div class="table-card">
        <table>
            <thead>
                <tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Correo</th><th>Teléfono</th><th>Última Conexión</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @php
                    $ahoraMxTabla = now('America/Mexico_City');
                @endphp
                @forelse($usuarios as $u)
                    @php
                        // 12-18: ?? 1 = si la columna aún no existe (migración sin correr) se toma como activa
                        $activo = (int) ($u->Activo ?? 1) === 1;
                        $esYo = (int) $u->ID === (int) auth()->id();
                        $ultimaConn = !empty($u->Ultima_Conexion)
                            ? \Carbon\Carbon::parse($u->Ultima_Conexion, 'America/Mexico_City')->locale('es')
                            : null;
                        $enLinea = $ultimaConn && $ultimaConn->diffInMinutes($ahoraMxTabla, false) <= 5 && $ultimaConn->diffInMinutes($ahoraMxTabla, false) >= -1;
                    @endphp
                    {{-- 12-29: data-* para el buscador: texto donde se busca, rol exacto y si está activo --}}
                    <tr class="fila-usuario {{ $activo ? '' : 'fila-inactiva' }}"
                        data-busqueda="{{ $u->Username }} {{ $u->Nombre }} {{ $u->Rol }} {{ $u->Correo }} {{ $u->Telefono }}"
                        data-rol="{{ $u->Rol }}"
                        data-activo="{{ $activo ? '1' : '0' }}">
                        <td>
                            {{ $u->Username }}
                            @unless($activo)
                                <span class="inactiva-badge">Desactivada</span>
                            @endunless
                        </td>
                        <td>{{ $u->Nombre }}</td>
                        <td><span class="rol-badge">{{ $u->Rol }}</span></td>
                        <td>{{ $u->Correo }}</td>
                        <td>{{ $u->Telefono }}</td>
                        <td>
                            @if($ultimaConn)
                                @if($enLinea && $activo)
                                    <span class="conn-online-pill" title="{{ $ultimaConn->format('d/m/Y H:i:s') }}">
                                        <span class="conn-online-dot"></span>
                                        En línea
                                    </span>
                                    <div class="conn-sub">{{ $ultimaConn->format('d/m/Y H:i') }}</div>
                                @else
                                    <div style="font-weight: 600;" title="{{ $ultimaConn->format('d/m/Y H:i:s') }}">
                                        {{ $ultimaConn->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="conn-sub">{{ $ultimaConn->diffForHumans($ahoraMxTabla) }}</div>
                                @endif
                            @else
                                <span style="color: var(--text-muted); font-size: 0.78rem;">Sin registro</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="ver-link" onclick='abrirModalEditar(@json($u))'>Editar</button>
                            {{-- Tu propia cuenta no lleva el botón: no puedes desactivarte a ti mismo --}}
                            @unless($esYo)
                                {{-- Formulario PATCH: el navegador solo manda GET/POST, @method agrega el campo
                                     oculto _method=PATCH que Laravel usa para encontrar la ruta usuarios.activo --}}
                                <form method="POST" action="{{ route('usuarios.activo', $u->ID) }}" class="form-activo"
                                      onsubmit='return confirmarCambioActivo(event, this, @json($u->Username), {{ $activo ? 'true' : 'false' }})'>
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ver-link {{ $activo ? 'link-peligro' : 'link-ok' }}">
                                        {{ $activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No hay usuarios registrados.</td></tr>
                @endforelse
                {{-- 12-29: se muestra cuando los filtros no dejan ningún usuario --}}
                <tr id="sin-resultados-usuarios" style="display: none;">
                    <td colspan="7" class="empty-state">Ningún usuario coincide con la búsqueda.</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Modal Crear: partial (trae su CSS y las funciones JS
         llenarSubdepartamentos/normalizar que también usa el modal Editar de abajo) --}}
    @include('usuarios._modal-crear', ['rolesCrear' => $roles])

    {{-- Modal Editar: partial (depende del de Crear de arriba) --}}
    @include('usuarios._modal-editar', ['rolesEditar' => $roles])
@endsection

{{-- abrirModalCrear/abrirModalEditar y sus funciones JS vienen de los partials usuarios._modal-crear y _modal-editar --}}

@push('scripts')
<script>
    // --- 12-29: BUSCADOR Y FILTROS DE USUARIOS (en el navegador, sobre las filas ya cargadas) ---

    // Quita acentos y pasa a minúsculas: "GARCÍA" y "garcia" quedan iguales
    function normalizarBusqueda(texto) {
        return (texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    // Muestra solo las filas que cumplen texto + rol + estado, y actualiza el contador
    function filtrarUsuarios() {
        const texto = normalizarBusqueda(document.getElementById('buscar-usuario').value);
        const rol = document.getElementById('filtro-rol').value;
        const estado = document.getElementById('filtro-estado').value; // '' = todos, '1' activos, '0' desactivados

        const filas = document.querySelectorAll('tr.fila-usuario');
        let visibles = 0;

        filas.forEach(fila => {
            const coincideTexto = !texto || normalizarBusqueda(fila.dataset.busqueda).includes(texto);
            const coincideRol = !rol || fila.dataset.rol === rol;
            const coincideEstado = !estado || fila.dataset.activo === estado;
            const mostrar = coincideTexto && coincideRol && coincideEstado;

            fila.style.display = mostrar ? '' : 'none';
            if (mostrar) visibles++;
        });

        // Mensaje "ningún usuario coincide" solo si hay usuarios pero ninguno pasa los filtros
        document.getElementById('sin-resultados-usuarios').style.display =
            (filas.length > 0 && visibles === 0) ? '' : 'none';

        document.getElementById('contador-usuarios').textContent =
            `Mostrando ${visibles} de ${filas.length} usuarios`;
    }

    // Al cargar la página: poner el contador (y respetar lo que el navegador haya dejado escrito al regresar)
    document.addEventListener('DOMContentLoaded', filtrarUsuarios);

    // 12-18: confirma antes de desactivar/activar. Regresa false para detener el envío normal del
    // formulario; si la persona confirma, se manda a mano con form.submit().
    function confirmarCambioActivo(event, form, username, activo) {
        const titulo = activo ? `¿Desactivar la cuenta de ${username}?` : `¿Activar la cuenta de ${username}?`;
        const texto = activo
            ? 'No podrá iniciar sesión en DRRHH y, si está dentro, saldrá en su siguiente clic.'
            : 'Podrá volver a iniciar sesión con su misma contraseña.';

        // Sin SweetAlert (no cargó): confirm() nativo del navegador
        if (!window.Swal) {
            return confirm(`${titulo}\n${texto}`);
        }

        event.preventDefault();
        Swal.fire({
            icon: activo ? 'warning' : 'question',
            title: titulo,
            text: texto,
            showCancelButton: true,
            confirmButtonText: activo ? 'Desactivar' : 'Activar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: activo ? '#dc2626' : '#16a34a',
        }).then((r) => { if (r.isConfirmed) form.submit(); });
        return false;
    }
</script>
@endpush
