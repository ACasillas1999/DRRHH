@extends('layouts.app')

@section('title', 'Usuarios')
@section('page_title', 'Usuarios del Sistema')

@push('styles')
<style>
    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }

    .top-row { display: flex; justify-content: flex-end; margin-bottom: 1.5rem; }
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
        <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">+ Agregar Usuario</button>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Correo</th><th>Teléfono</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td>{{ $u->Username }}</td>
                        <td>{{ $u->Nombre }}</td>
                        <td><span class="rol-badge">{{ $u->Rol }}</span></td>
                        <td>{{ $u->Correo }}</td>
                        <td>{{ $u->Telefono }}</td>
                        <td>
                            <button type="button" class="ver-link" onclick='abrirModalEditar(@json($u))'>Editar</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No hay usuarios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Crear: partial compartido con el Organigrama (trae su CSS y las funciones JS
         llenarSubdepartamentos/normalizar que también usa el modal Editar de abajo) --}}
    @include('usuarios._modal-crear', ['rolesCrear' => $roles])

    {{-- Modal Editar --}}
    <div id="modalEditar" class="modal-overlay">
        <div class="modal-box">
            <h3>Editar Usuario</h3>
            <form method="POST" id="formEditar" action="">
                @csrf
                @method('PUT')
                <div class="campo"><label>Nombre de Usuario</label><input type="text" name="username" id="editarUsername" required></div>
                <div class="campo" style="margin-top:0.75rem;"><label>Nombre</label><input type="text" name="nombre" id="editarNombre" required></div>
                <div class="campo" style="margin-top:0.75rem;"><label>Correo</label><input type="email" name="correo" id="editarCorreo" required></div>
                <div class="campo" style="margin-top:0.75rem;"><label>Teléfono</label><input type="text" name="telefono" id="editarTelefono"></div>
                <div class="campo" style="margin-top:0.75rem;">
                    <label>Rol</label>
                    <select name="rol" id="editarRol" required>
                        @foreach($roles as $r)
                            <option value="{{ $r }}">{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo" style="margin-top:0.75rem;">
                    <label>Departamento</label>
                    <select name="departamento" id="editarDepartamento" onchange="llenarSubdepartamentos('editar')">
                        <option value="">Seleccione un departamento</option>
                        @foreach($departamentos as $dep)
                            <option value="{{ $dep }}">{{ $dep }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="campo" style="margin-top:0.75rem;">
                    <label>Subdepartamento</label>
                    <select name="responsable" id="editarResponsable">
                        <option value="">Seleccione un departamento primero</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secundario" onclick="document.getElementById('modalEditar').style.display='none'">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // abrirModalCrear(), llenarSubdepartamentos() y normalizar() vienen del partial usuarios._modal-crear

    function abrirModalEditar(usuario) {
        document.getElementById('formEditar').action = '{{ url('usuarios') }}/' + usuario.ID;
        document.getElementById('editarUsername').value = usuario.Username;
        document.getElementById('editarNombre').value = usuario.Nombre;
        document.getElementById('editarCorreo').value = usuario.Correo;
        document.getElementById('editarTelefono').value = usuario.Telefono || '';
        document.getElementById('editarRol').value = usuario.Rol;
        document.getElementById('editarDepartamento').value = usuario.Departamento || '';
        // Se pasa el Responsable actual para que quede seleccionado (o protegido si no está en la lista)
        llenarSubdepartamentos('editar', usuario.Responsable);
        document.getElementById('modalEditar').style.display = 'flex';
    }
</script>
@endpush
