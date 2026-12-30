@extends('layouts.app')

@section('title', 'Accesos Checador Móvil')
@section('page_title', 'Accesos al Checador Móvil')

@push('styles')
<style>
    .am-status { border-radius: 12px; padding: 0.9rem 1rem; margin-bottom: 1.25rem; font-weight: 600; font-size: 0.88rem; }
    .am-ok { border: 1px solid var(--activo); color: var(--activo); background: rgba(22, 163, 74, 0.06); }
    .am-err { border: 1px solid var(--baja); color: var(--baja); background: rgba(220, 38, 38, 0.06); }

    .am-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        margin-bottom: 1.25rem;
    }
    .am-stat {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 0.85rem 1.2rem;
        min-width: 170px;
        box-shadow: var(--shadow-sm);
    }
    .am-stat-lbl { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 700; }
    .am-stat-val { font-size: 1.45rem; font-weight: 800; margin-top: 0.15rem; }

    .am-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.9rem;
        margin-bottom: 1.25rem;
    }
    .am-filters, .am-actions-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        align-items: center;
    }
    .am-input, .am-select {
        padding: 0.56rem 0.82rem;
        border-radius: 10px;
        border: 1px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.86rem;
    }
    .am-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.58rem 1.05rem;
        border-radius: 10px;
        border: 1px solid transparent;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .am-btn-primary { background: var(--primary); color: #fff; }
    .am-btn-secondary { background: var(--bg-card); border-color: var(--border-color); color: var(--text-main); }

    .am-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 18px;
        box-shadow: var(--shadow-sm);
        overflow-x: auto;
    }
    .am-table { width: 100%; border-collapse: collapse; }
    .am-table thead th {
        text-align: left;
        font-size: 0.7rem;
        text-transform: uppercase;
        color: var(--text-muted);
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
    }
    .am-table tbody td {
        padding: 0.7rem 1rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.85rem;
        white-space: nowrap;
    }
    .am-table tbody tr:last-child td { border-bottom: none; }
    .am-row-off td { opacity: 0.6; }
    .am-row-off td:last-child { opacity: 1; }

    .am-pill {
        display: inline-block;
        padding: 0.2rem 0.62rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .am-pill-ok { background: rgba(22, 163, 74, 0.14); color: #15803d; }
    .am-pill-off { background: rgba(220, 38, 38, 0.12); color: var(--baja); }

    .am-link {
        background: none;
        border: none;
        font-family: inherit;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
        padding: 0;
        margin-right: 0.75rem;
        color: var(--primary);
    }
    .am-link:hover { text-decoration: underline; }
    .am-link-warn { color: #d97706; }
    .am-link-ok { color: var(--activo); }
    .am-link-del { color: var(--baja); margin-right: 0; }

    .am-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 1rem;
    }
    .am-modal.open { display: flex; }
    .am-modal-box {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 18px;
        padding: 1.4rem 1.5rem;
        max-width: 460px;
        width: 100%;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
    }
    .am-modal-title { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.3rem; }
    .am-modal-sub { font-size: 0.83rem; color: var(--text-muted); margin-bottom: 1.15rem; }
    .am-field { margin-bottom: 0.95rem; }
    .am-field label {
        display: block;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 0.35rem;
    }
    .am-field input, .am-field select { width: 100%; }
    .am-pin-row { display: flex; gap: 0.5rem; }
    .am-pin-row input { flex: 1; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: 0.08em; }
    .am-modal-actions { display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.2rem; }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="am-status am-ok">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="am-status am-err">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="am-stats">
        <div class="am-stat">
            <div class="am-stat-lbl">Habilitados</div>
            <div class="am-stat-val" style="color: var(--activo);">{{ $totalHabilitados }}</div>
        </div>
        <div class="am-stat">
            <div class="am-stat-lbl">Suspendidos</div>
            <div class="am-stat-val" style="color: var(--baja);">{{ $totalSuspendidos }}</div>
        </div>
    </div>

    <div class="am-top">
        <form method="GET" action="{{ route('checadores.movil.accesos') }}" class="am-filters">
            <input type="text" name="q" class="am-input" value="{{ $busqueda }}" placeholder="Buscar empleado, # o sucursal...">
            <select name="estado" class="am-select">
                <option value="">Todos los estados</option>
                <option value="activos" {{ $estado === 'activos' ? 'selected' : '' }}>Solo habilitados</option>
                <option value="suspendidos" {{ $estado === 'suspendidos' ? 'selected' : '' }}>Solo suspendidos</option>
            </select>
            <button type="submit" class="am-btn am-btn-secondary">Filtrar</button>
            @if ($busqueda !== '' || $estado !== '')
                <a href="{{ route('checadores.movil.accesos') }}" class="am-btn am-btn-secondary">Limpiar</a>
            @endif
        </form>

        <div class="am-actions-bar">
            <a href="{{ route('checadores.movil.index') }}" class="am-btn am-btn-secondary">Ver Checadas Móviles</a>
            <button type="button" class="am-btn am-btn-primary" onclick="abrirModalCrear()">+ Dar Acceso a Empleado</button>
        </div>
    </div>

    <div class="am-card">
        <table class="am-table">
            <thead>
                <tr>
                    <th>N° Emp</th>
                    <th>Empleado</th>
                    <th>Puesto</th>
                    <th>Sucursal</th>
                    <th>Estado</th>
                    <th>Checadas</th>
                    <th>Último Acceso</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accesos as $acc)
                    <tr class="{{ $acc->activo ? '' : 'am-row-off' }}">
                        <td><strong>{{ $acc->N_Empleado }}</strong></td>
                        <td>{{ $acc->Nombre_Completo ?: '—' }}</td>
                        <td>{{ $acc->Nombre_Puesto ?: '—' }}</td>
                        <td>{{ $acc->Sucursal ?: '—' }}</td>
                        <td>
                            @if ($acc->activo)
                                <span class="am-pill am-pill-ok">Habilitado</span>
                            @else
                                <span class="am-pill am-pill-off">Suspendido</span>
                            @endif
                        </td>
                        <td>{{ (int) ($acc->total_checadas ?? 0) }}</td>
                        <td>
                            {{ $acc->ultimo_acceso_at ? $acc->ultimo_acceso_at->format('d/m/Y H:i') : 'Sin ingresos' }}
                        </td>
                        <td>
                            <button type="button" class="am-link"
                                    onclick="abrirModalPin({{ $acc->id }}, '{{ e($acc->Nombre_Completo ?: ('#' . $acc->N_Empleado)) }}', {{ $acc->N_Empleado }})">
                                Cambiar PIN
                            </button>

                            <form method="POST" action="{{ route('checadores.movil.accesos.toggle', ['id' => $acc->id]) }}" style="display:inline;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="am-link {{ $acc->activo ? 'am-link-warn' : 'am-link-ok' }}">
                                    {{ $acc->activo ? 'Suspender' : 'Habilitar' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('checadores.movil.accesos.destroy', ['id' => $acc->id]) }}"
                                  style="display:inline;"
                                  onsubmit="return confirm('¿Quitar el acceso móvil al empleado #{{ $acc->N_Empleado }}? Sus checadas anteriores se conservarán.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="am-link am-link-del">Quitar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2.2rem; color: var(--text-muted);">
                            Aún no hay empleados autorizados para checar desde el móvil. Usa <strong>+ Dar Acceso a Empleado</strong> para habilitar al primero.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($accesos->hasPages())
        <div style="margin-top: 1.25rem;">{{ $accesos->links() }}</div>
    @endif

    {{-- Modal: Dar acceso a nuevo empleado --}}
    <div class="am-modal" id="modalCrearAcceso" onclick="if(event.target===this) cerrarModal('modalCrearAcceso')">
        <div class="am-modal-box">
            <div class="am-modal-title">Habilitar Acceso al Checador Móvil</div>
            <div class="am-modal-sub">Selecciona un empleado activo y asígnale su PIN de entrada.</div>

            <form method="POST" action="{{ route('checadores.movil.accesos.store') }}" onsubmit="return validarEmpleadoNuevo()">
                @csrf
                <div class="am-field">
                    <label for="buscarEmpNuevo">Buscar y Seleccionar Empleado Activo</label>
                    {{-- 12-30: UN solo campo (escribir + lista), el mismo buscador que Incapacidades/Vacaciones/Horas Extras.
                         data-combo-empleado = lo arma el JS del layout; el select queda oculto y es el que se envía (n_empleado).
                         Sin "required": un campo oculto obligatorio bloquea el envío sin avisar; se valida en validarEmpleadoNuevo() --}}
                    <select id="selectEmpleadoNuevo" name="n_empleado" class="am-select" data-combo-empleado data-combo-input-id="buscarEmpNuevo">
                        <option value="">-- Selecciona un empleado --</option>
                        @foreach ($empleadosDisponibles as $emp)
                            <option value="{{ $emp->N_Empleado }}">
                                #{{ $emp->N_Empleado }} — {{ $emp->Nombre_Completo }}{{ $emp->Sucursal ? ' (' . $emp->Sucursal . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="am-field">
                    <label for="inputPinCrear">PIN de acceso (mín. 4 caracteres)</label>
                    <div class="am-pin-row">
                        <input type="text" id="inputPinCrear" name="pin" class="am-input" minlength="4" maxlength="32" required placeholder="Ej. 4829">
                        <button type="button" class="am-btn am-btn-secondary" onclick="generarPin('inputPinCrear')">Generar</button>
                    </div>
                </div>

                <div class="am-modal-actions">
                    <button type="button" class="am-btn am-btn-secondary" onclick="cerrarModal('modalCrearAcceso')">Cancelar</button>
                    <button type="submit" class="am-btn am-btn-primary">Habilitar Acceso</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Cambiar PIN --}}
    <div class="am-modal" id="modalCambiarPin" onclick="if(event.target===this) cerrarModal('modalCambiarPin')">
        <div class="am-modal-box">
            <div class="am-modal-title">Cambiar PIN Móvil</div>
            <div class="am-modal-sub" id="subModalPin"></div>

            <form method="POST" id="formCambiarPin" action="">
                @csrf
                @method('PUT')
                <div class="am-field">
                    <label for="inputPinEditar">Nuevo PIN (mín. 4 caracteres)</label>
                    <div class="am-pin-row">
                        <input type="text" id="inputPinEditar" name="pin" class="am-input" minlength="4" maxlength="32" required placeholder="Escribe el nuevo PIN">
                        <button type="button" class="am-btn am-btn-secondary" onclick="generarPin('inputPinEditar')">Generar</button>
                    </div>
                </div>

                <div class="am-modal-actions">
                    <button type="button" class="am-btn am-btn-secondary" onclick="cerrarModal('modalCambiarPin')">Cancelar</button>
                    <button type="submit" class="am-btn am-btn-primary">Guardar PIN</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const urlBasePin = @json(url('/checadores-movil/accesos'));
    const selectEmp = document.getElementById('selectEmpleadoNuevo');

    function abrirModalCrear() {
        selectEmp.value = '';
        syncComboEmpleado('selectEmpleadoNuevo'); // deja vacío el buscador al abrir
        document.getElementById('inputPinCrear').value = '';
        document.getElementById('modalCrearAcceso').classList.add('open');
    }

    // 12-30: reemplaza el "required" del select (ahora oculto por el buscador)
    function validarEmpleadoNuevo() {
        if (selectEmp.value) return true;
        alert('Selecciona un empleado de la lista.');
        document.getElementById('buscarEmpNuevo')?.focus();
        return false;
    }

    function abrirModalPin(id, nombre, nEmp) {
        document.getElementById('subModalPin').textContent = `#${nEmp} — ${nombre}`;
        document.getElementById('formCambiarPin').action = `${urlBasePin}/${id}/pin`;
        document.getElementById('inputPinEditar').value = '';
        document.getElementById('modalCambiarPin').classList.add('open');
        document.getElementById('inputPinEditar').focus();
    }

    function cerrarModal(id) {
        document.getElementById(id).classList.remove('open');
    }

    function generarPin(inputId) {
        const pin = String(Math.floor(1000 + Math.random() * 9000));
        document.getElementById(inputId).value = pin;
    }
</script>
@endpush
