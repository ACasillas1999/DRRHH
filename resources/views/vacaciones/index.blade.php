@extends('layouts.app')

@section('title', 'Vacaciones')
@section('page_title', 'Control de Vacaciones')

@section('content')
<div class="vac-container">
    <!-- Cabecera -->
    <div class="vac-header-card">
        <div class="vac-header-left">
            <div class="vac-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <div>
                <h1>Solicitudes y Control de Vacaciones</h1>
                <p>Envía solicitudes de vacaciones y gestiona su visto bueno por Recursos Humanos o Administración. Al aprobarse se reflejan automáticamente en la Matriz de Asistencia y el Diario.</p>
                @if(!auth()->user()->veTodoElPersonal())
                    <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #1d4ed8; background: rgba(37, 99, 235, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        Mostrando únicamente personal a tu cargo ({{ $empleadosActivos->count() }} empleado(s))
                    </span>
                @endif
            </div>
        </div>
        @can('actions.vacaciones_solicitar')
            <button type="button" class="btn-primary-action" onclick="openNewVacacionModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Nueva Solicitud
            </button>
        @endcan
    </div>

    <!-- Tarjetas KPI -->
    <div class="vac-kpi-grid">
        <div class="vac-kpi-card kpi-team" onclick="switchVacTab('vac-personal-tab')" title="Ver listado de empleados">
            <span class="kpi-label">{{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Empleados a tu Cargo' }}</span>
            <strong class="kpi-value">{{ $empleadosActivos->count() }}</strong>
        </div>
        <div class="vac-kpi-card kpi-pending" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('PENDIENTE')" title="Ver solicitudes pendientes">
            <span class="kpi-label">Pendientes de Visto Bueno</span>
            <strong class="kpi-value">{{ $kpis['pendientes'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-today" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('APROBADO')" title="Ver aprobadas">
            <span class="kpi-label">En Vacaciones Hoy</span>
            <strong class="kpi-value">{{ $kpis['en_vacaciones_hoy'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-approved" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('APROBADO')" title="Filtrar aprobadas">
            <span class="kpi-label">Aprobadas</span>
            <strong class="kpi-value">{{ $kpis['aprobadas'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-rejected" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('RECHAZADO')" title="Filtrar rechazadas">
            <span class="kpi-label">Rechazadas</span>
            <strong class="kpi-value">{{ $kpis['rechazadas'] }}</strong>
        </div>
    </div>

    <!-- Pestañas -->
    <div class="vac-tabs">
        <button type="button" class="vac-tab-btn active" data-tab="vac-personal-tab" onclick="switchVacTab('vac-personal-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            {{ auth()->user()->veTodoElPersonal() ? 'Personal y Saldos' : 'Personal a tu Cargo' }}
            <span class="vac-tab-count">{{ $empleadosActivos->count() }}</span>
        </button>
        <button type="button" class="vac-tab-btn" data-tab="vac-solicitudes-tab" onclick="switchVacTab('vac-solicitudes-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Bandeja de Solicitudes
            @if($kpis['pendientes'] > 0)
                <span class="vac-tab-badge-pending">{{ $kpis['pendientes'] }}</span>
            @endif
        </button>
    </div>

    <!-- PESTAÑA 1: PERSONAL A CARGO / SALDOS -->
    <div id="vac-personal-tab" class="vac-tab-panel active">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title">{{ auth()->user()->veTodoElPersonal() ? 'Listado de Empleados y Días Disponibles' : 'Empleados a tu Cargo' }}</h3>
                    @if($sucursalesList->count() > 1)
                        <select id="vacEmpSucursalFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                            <option value="">Todas las sucursales</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}">{{ $suc }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="search-input-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="vacEmpSearch" onkeyup="empCurrentPage = 1; applyEmpTableView()" placeholder="Buscar por # EMP, nombre, puesto...">
                    </div>
                    <select id="vacEmpPageSize" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                        <option value="15">15</option>
                        <option value="30" selected>30</option>
                        <option value="100">100</option>
                        <option value="all">Todos</option>
                    </select>
                </div>
            </div>

            <div class="vac-pagination-bar">
                <span id="vacEmpPageInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" id="vacEmpPrevBtn" onclick="empCurrentPage--; applyEmpTableView()">« Anterior</button>
                    <button type="button" class="btn-secondary" id="vacEmpNextBtn" onclick="empCurrentPage++; applyEmpTableView()">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="vacEmpleadosTable">
                    <thead>
                        <tr>
                            <th># EMP</th>
                            <th>Nombre Completo</th>
                            <th>Puesto / Departamento</th>
                            <th>Sucursal</th>
                            <th>Jornada</th>
                            <th style="text-align: center;">Iniciales</th>
                            <th style="text-align: center;">Disponibles</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($empleadosActivos as $emp)
                            <tr class="vac-emp-row" data-sucursal="{{ $emp['sucursal'] }}">
                                <td class="font-semibold">{{ $emp['n_empleado'] }}</td>
                                <td>
                                    <div class="font-semibold">
                                        {{ $emp['nombre'] }}
                                        @if($emp['en_vacaciones_hoy'])
                                            <span class="badge-hoy">En vacaciones hoy</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $emp['razon_social'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $emp['puesto'] }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $emp['departamento'] }}</div>
                                </td>
                                <td>{{ $emp['sucursal'] }}</td>
                                <td style="white-space: nowrap; font-size: 0.8rem; color: var(--text-muted);">{{ $emp['etiqueta_dias'] }}</td>
                                <td style="text-align: center; font-weight: 600;">{{ $emp['iniciales'] }}</td>
                                <td style="text-align: center;">
                                    <span class="badge-saldo {{ $emp['disponibles'] > 0 ? 'saldo-ok' : ($emp['disponibles'] < 0 ? 'saldo-neg' : 'saldo-zero') }}">
                                        {{ $emp['disponibles'] }} días
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    @can('actions.vacaciones_solicitar')
                                        <button type="button" class="btn-solicitar-row" onclick="openNewVacacionModal({{ $emp['n_empleado'] }})">
                                            + Solicitar
                                        </button>
                                    @else
                                        <span style="color: var(--text-muted);">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr class="vac-emp-empty">
                                <td colspan="8" class="no-records-row">
                                    {{ auth()->user()->veTodoElPersonal() ? 'No hay empleados activos registrados.' : 'No tienes empleados asignados como jefe directo todavía.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PESTAÑA 2: BANDEJA DE SOLICITUDES -->
    <div id="vac-solicitudes-tab" class="vac-tab-panel">
    <div class="table-container-card">
        <div class="table-header-toolbar flex-between">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Bandeja de Solicitudes</h3>
                <button type="button" class="vac-filter-pill {{ $kpis['pendientes'] > 0 ? 'active' : '' }}" data-status="PENDIENTE" onclick="setVacStatusFilter('PENDIENTE')">
                    Pendientes ({{ $kpis['pendientes'] }})
                </button>
                <button type="button" class="vac-filter-pill" data-status="APROBADO" onclick="setVacStatusFilter('APROBADO')">
                    Aprobadas
                </button>
                <button type="button" class="vac-filter-pill" data-status="RECHAZADO" onclick="setVacStatusFilter('RECHAZADO')">
                    Rechazadas
                </button>
                <button type="button" class="vac-filter-pill {{ $kpis['pendientes'] === 0 ? 'active' : '' }}" data-status="ALL" onclick="setVacStatusFilter('ALL')">
                    Todas
                </button>
            </div>
            <div class="search-input-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="vacSearch" onkeyup="applyVacFilter()" placeholder="Buscar empleado, sucursal, concepto...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="premium-table" id="vacacionesTable">
                <thead>
                    <tr>
                        <th>Empleado</th>
                        <th>Periodo</th>
                        <th>Días / Saldo</th>
                        <th>Concepto</th>
                        <th>Solicitado por</th>
                        <th>Estatus / Revisión</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $vac)
                        @php
                            $est = strtoupper((string) ($vac->Estatus ?: 'PENDIENTE'));
                            $esHoy = $est === 'APROBADO' && $hoyMx >= $vac->Fecha_Inicial && $hoyMx <= $vac->Fecha_Final;
                            $solicitanteNombre = $vac->solicitanteUsuario?->Nombre ?: ($vac->solicitanteUsuario?->Username ?: ($vac->Solicitante ? 'Usuario #' . $vac->Solicitante : '—'));
                            $solicitanteRol = $vac->solicitanteUsuario?->Rol ?: '';
                        @endphp
                        <tr class="vac-row" data-status="{{ $est }}" id="vac-row-{{ $vac->ID }}">
                            <td>
                                <div class="font-semibold">
                                    #{{ $vac->N_Empleado }} — {{ $vac->personal->Nombre_Completo ?? 'Empleado #' . $vac->N_Empleado }}
                                    @if($esHoy)
                                        <span class="badge-hoy">En curso hoy</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    {{ $vac->personal->laboral->puesto->Nombre_Puesto ?? '—' }} · {{ $vac->personal->laboral->Fisica ?? '—' }}
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div class="font-semibold">
                                    {{ \Carbon\Carbon::parse($vac->Fecha_Inicial)->format('d/m/Y') }}
                                    <span style="color: var(--text-muted); margin: 0 0.2rem;">→</span>
                                    {{ \Carbon\Carbon::parse($vac->Fecha_Final)->format('d/m/Y') }}
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <span class="badge-dias">{{ (int) $vac->Tomadas }} día(s)</span>
                                <div style="font-size: 0.73rem; color: {{ (int) $vac->Saldo < 0 ? 'var(--baja)' : 'var(--text-muted)' }}; margin-top: 0.2rem;">
                                    {{ $est === 'PENDIENTE' ? 'Saldo est.:' : 'Saldo:' }} <strong>{{ (int) $vac->Saldo }}</strong>
                                </div>
                            </td>
                            <td style="max-width: 240px; font-size: 0.82rem; line-height: 1.35;">{{ $vac->Concepto ?: '—' }}</td>
                            <td style="font-size: 0.8rem;">
                                <div class="font-semibold">{{ $solicitanteNombre }}</div>
                                <div style="font-size: 0.72rem; color: var(--text-muted);">
                                    {{ $solicitanteRol ? $solicitanteRol . ($vac->Fecha_Solicitud ? ' · ' : '') : '' }}
                                    {{ $vac->Fecha_Solicitud ? $vac->Fecha_Solicitud->timezone('America/Mexico_City')->format('d/m/Y H:i') : '' }}
                                </div>
                            </td>
                            <td>
                                @if($est === 'PENDIENTE')
                                    <span class="status-badge badge-pending-req">⏳ Pendiente</span>
                                @elseif($est === 'APROBADO')
                                    <span class="status-badge badge-ontime">✓ Aprobado</span>
                                    @if($vac->Revisado_Nombre || $vac->Fecha_Revision)
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">
                                            Por {{ $vac->Revisado_Nombre ?: 'RH/Admin' }}
                                            @if($vac->Fecha_Revision) · {{ $vac->Fecha_Revision->format('d/m/Y H:i') }} @endif
                                        </div>
                                    @endif
                                @else
                                    <span class="status-badge badge-falta">✕ Rechazado</span>
                                    @if($vac->Revisado_Nombre || $vac->Fecha_Revision)
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">
                                            Por {{ $vac->Revisado_Nombre ?: 'RH/Admin' }}
                                            @if($vac->Fecha_Revision) · {{ $vac->Fecha_Revision->format('d/m/Y H:i') }} @endif
                                        </div>
                                    @endif
                                    @if($vac->Motivo_Rechazo)
                                        <div style="font-size: 0.74rem; color: var(--baja); margin-top: 0.2rem; font-style: italic;">
                                            "{{ $vac->Motivo_Rechazo }}"
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                @if($est === 'PENDIENTE')
                                    @can('actions.vacaciones_aprobar')
                                        <div style="display: flex; gap: 0.4rem;">
                                            <button type="button" class="btn-action-approve" onclick="approveVacacion({{ $vac->ID }}, this)">
                                                Aprobar
                                            </button>
                                            <button type="button" class="btn-action-delete" onclick="openRejectVacModal({{ $vac->ID }})">
                                                Rechazar
                                            </button>
                                        </div>
                                    @else
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">En espera de RH/Admin</span>
                                    @endcan
                                @else
                                    <span style="color: var(--text-muted);">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="vac-empty-default">
                            <td colspan="7" class="no-records-row">No hay solicitudes de vacaciones registradas.</td>
                        </tr>
                    @endforelse
                    <tr id="vac-empty-filtered" class="hidden">
                        <td colspan="7" class="no-records-row">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>
</div>

@can('actions.vacaciones_solicitar')
<!-- MODAL: NUEVA SOLICITUD DE VACACIONES -->
<div id="newVacacionModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Nueva Solicitud de Vacaciones</h4>
            <button type="button" class="btn-close-modal" onclick="closeNewVacacionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="vac-notice-box">
                La solicitud se registrará como <strong>PENDIENTE</strong> y solo se aplicará y descontará del saldo cuando <strong>RH o Admin</strong> le dé el visto bueno.
            </div>

            <div class="form-group-modal">
                <label for="nv-emp-filter">Buscar y Seleccionar Empleado:</label>
                <input type="text" id="nv-emp-filter" class="form-control-modal" placeholder="Escribe # EMP o nombre para filtrar..." oninput="filterEmpDropdown()">
                <select id="nv-emp-select" class="form-control-modal" style="margin-top: 0.35rem;" onchange="onEmpSelected()">
                    <option value="">-- Selecciona un empleado --</option>
                    @foreach($empleadosActivos as $emp)
                        <option value="{{ $emp['n_empleado'] }}">
                            #{{ $emp['n_empleado'] }} — {{ $emp['nombre'] }} (Disp: {{ $emp['disponibles'] }} días)
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Resumen del empleado seleccionado -->
            <div id="nv-emp-info" class="vac-emp-summary hidden">
                <div>
                    <span class="vac-mini-label">Iniciales</span>
                    <strong id="nv-info-iniciales">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Disponibles</span>
                    <strong id="nv-info-disponibles" style="color: var(--primary);">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Jornada</span>
                    <strong id="nv-info-jornada">Lun–Sáb</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Saldo Resultante</span>
                    <strong id="nv-info-resultante">—</strong>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div class="form-group-modal">
                    <label for="nv-fecha-inicial">Fecha Inicial:</label>
                    <input type="date" id="nv-fecha-inicial" class="form-control-modal" onchange="recalcVacationDays()">
                </div>
                <div class="form-group-modal">
                    <label for="nv-fecha-final">Fecha Final:</label>
                    <input type="date" id="nv-fecha-final" class="form-control-modal" onchange="recalcVacationDays()">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="nv-tomadas">Días a descontar (editable):</label>
                <input type="number" id="nv-tomadas" class="form-control-modal" min="1" max="365" value="1" oninput="updateProjectedBalance()">
                <span id="nv-calc-hint" style="font-size: 0.74rem; color: var(--text-muted);">
                    Se calcula automáticamente según los días laborales del empleado (excluyendo descansos). Puedes ajustarlo manualmente si aplica.
                </span>
                <span id="nv-saldo-warning" class="error-msg-modal hidden">
                    ⚠️ Atención: los días solicitados superan el saldo disponible actual del empleado (quedará en saldo negativo si RH/Admin aprueba).
                </span>
            </div>

            <div class="form-group-modal">
                <label for="nv-concepto">Concepto / Observaciones:</label>
                <textarea id="nv-concepto" rows="2" class="form-control-modal" placeholder="Ej. Vacaciones anuales correspondientes al periodo...">Vacaciones tomadas</textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeNewVacacionModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" id="btn-submit-vacacion" onclick="submitNewVacacion(this)">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

@can('actions.vacaciones_aprobar')
<!-- MODAL: RECHAZAR SOLICITUD DE VACACIONES -->
<div id="rejectVacModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Vacaciones</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectVacModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. El saldo de días disponibles del empleado no se modificará.</p>
            <input type="hidden" id="reject-vac-id">
            <div class="form-group-modal">
                <label for="reject-vac-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-vac-reason" rows="3" class="form-control-modal" placeholder="Ej. Empalme de personal en sucursal o falta de días disponibles..."></textarea>
                <span class="error-msg-modal hidden" id="reject-vac-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectVacModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitRejectVac(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    .vac-container {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .vac-header-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: var(--shadow-sm);
    }

    .vac-header-left {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        max-width: 760px;
    }

    .vac-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .vac-header-left h1 {
        font-size: 1.35rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }

    .vac-header-left p {
        font-size: 0.86rem;
        color: var(--text-muted);
    }

    .vac-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
    }

    .vac-kpi-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 1rem 1.2rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        cursor: pointer;
        box-shadow: var(--shadow-sm);
        transition: transform 0.15s ease, border-color 0.15s ease;
    }

    .vac-kpi-card:hover {
        transform: translateY(-2px);
        border-color: var(--primary);
    }

    .kpi-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .kpi-team .kpi-value { color: #0f172a; }
    .kpi-pending .kpi-value { color: #d97706; }
    .kpi-today .kpi-value { color: #2563eb; }
    .kpi-approved .kpi-value { color: #16a34a; }
    .kpi-rejected .kpi-value { color: #dc2626; }

    .vac-tabs {
        display: flex;
        gap: 0.5rem;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 1px;
    }

    .vac-tab-btn {
        background: none;
        border: none;
        padding: 0.8rem 1.15rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        border-bottom: 2px solid transparent;
        transition: all 0.15s ease;
    }

    .vac-tab-btn:hover, .vac-tab-btn.active {
        color: var(--primary);
    }

    .vac-tab-btn.active {
        border-bottom-color: var(--primary);
    }

    .vac-tab-count {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.1rem 0.5rem;
        border-radius: 9999px;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
    }

    .vac-tab-badge-pending {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 9999px;
        background-color: #f59e0b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
    }

    .vac-tab-panel { display: none; }
    .vac-tab-panel.active { display: block; }

    .vac-mini-select {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.45rem 0.65rem;
        font-size: 0.82rem;
        color: var(--text-main);
        outline: none;
    }

    .vac-pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.7rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .vac-pagination-bar .btn-secondary:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .badge-saldo {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 700;
    }
    .saldo-ok { background-color: rgba(22, 163, 74, 0.12); color: #15803d; }
    .saldo-zero { background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color); }
    .saldo-neg { background-color: rgba(220, 38, 38, 0.12); color: #dc2626; }

    .btn-solicitar-row {
        background-color: rgba(37, 99, 235, 0.1);
        color: var(--primary);
        border: 1px solid rgba(37, 99, 235, 0.25);
        border-radius: 7px;
        padding: 0.35rem 0.75rem;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-solicitar-row:hover {
        background-color: var(--primary);
        color: #ffffff;
    }

    .table-container-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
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
        font-size: 1.02rem;
        font-weight: 700;
    }

    .vac-filter-pill {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        border-radius: 9999px;
        padding: 0.3rem 0.78rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .vac-filter-pill:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .vac-filter-pill.active {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
    }

    .search-input-box {
        position: relative;
        width: 100%;
        max-width: 310px;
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
        font-size: 0.86rem;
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
        padding: 0.85rem 1.15rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
    }

    .premium-table tr:last-child td {
        border-bottom: none;
    }

    .premium-table tr:hover td {
        background-color: var(--bg-card-hover);
    }

    .font-semibold { font-weight: 600; }

    .no-records-row {
        text-align: center;
        padding: 2.5rem !important;
        color: var(--text-muted);
        font-style: italic;
    }

    .badge-hoy {
        display: inline-flex;
        align-items: center;
        margin-left: 0.4rem;
        padding: 0.12rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 700;
        background-color: rgba(37, 99, 235, 0.12);
        color: #2563eb;
    }

    .badge-dias {
        display: inline-flex;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.24rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        font-weight: 700;
    }

    .badge-pending-req {
        background-color: rgba(245, 158, 11, 0.14);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.35);
    }
    .badge-ontime { background-color: rgba(22, 163, 74, 0.1); color: var(--activo); }
    .badge-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }

    .btn-primary-action {
        background-color: var(--primary);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.15rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }

    .btn-action-approve {
        padding: 0.35rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(22, 163, 74, 0.1);
        color: var(--activo);
        border: 1px solid rgba(22, 163, 74, 0.25);
    }
    .btn-action-approve:hover { background-color: var(--activo); color: #ffffff; }

    .btn-action-delete {
        padding: 0.35rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(220, 38, 38, 0.08);
        color: var(--baja);
        border: 1px solid rgba(220, 38, 38, 0.2);
    }
    .btn-action-delete:hover { background-color: var(--baja); color: #ffffff; }

    .vac-notice-box {
        background-color: rgba(217, 119, 6, 0.08);
        border: 1px solid rgba(217, 119, 6, 0.25);
        color: #92400e;
        padding: 0.65rem 0.85rem;
        border-radius: 8px;
        font-size: 0.8rem;
        line-height: 1.35;
    }

    .vac-emp-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.5rem;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 0.7rem 0.85rem;
        text-align: center;
    }

    .vac-mini-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        margin-bottom: 0.15rem;
    }

    /* Modales */
    .modal-overlay {
        position: fixed;
        inset: 0;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }

    .modal-content {
        width: 100%;
        max-width: 480px;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-lg);
        overflow: hidden;
    }

    .modal-header {
        padding: 1.1rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-header h4 { font-size: 1.05rem; font-weight: 700; }

    .btn-close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--text-muted);
        cursor: pointer;
        line-height: 1;
    }

    .modal-body {
        padding: 1.15rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    .modal-desc { font-size: 0.85rem; color: var(--text-muted); }

    .form-group-modal {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .form-group-modal label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-muted);
    }

    .form-control-modal {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-family: inherit;
        font-size: 0.875rem;
        color: var(--text-main);
        outline: none;
    }

    .form-control-modal:focus { border-color: var(--primary); }

    .error-msg-modal {
        font-size: 0.76rem;
        color: var(--baja);
        font-weight: 500;
    }

    .modal-footer {
        padding: 0.95rem 1.25rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 0.65rem;
    }

    .btn-secondary {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-main);
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.825rem;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-danger {
        background-color: var(--baja);
        color: #ffffff;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.825rem;
        font-weight: 600;
        cursor: pointer;
    }

    .hidden { display: none !important; }
</style>
@endpush

@push('scripts')
<script>
    const EMPLEADOS_VAC = @json($empleadosActivos);
    const EMPLEADOS_MAP = {};
    EMPLEADOS_VAC.forEach(e => { EMPLEADOS_MAP[String(e.n_empleado)] = e; });

    let currentVacStatus = @json($kpis['pendientes'] > 0 ? 'PENDIENTE' : 'ALL');
    let empCurrentPage = 1;

    function switchVacTab(tabId) {
        document.querySelectorAll('.vac-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.vac-tab-btn').forEach(b => {
            b.classList.toggle('active', b.getAttribute('data-tab') === tabId);
        });
        const target = document.getElementById(tabId);
        if (target) target.classList.add('active');

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }

    function applyEmpTableView() {
        const search = (document.getElementById('vacEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('vacEmpSucursalFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#vacEmpleadosTable tbody tr.vac-emp-row'));
        const infoEl = document.getElementById('vacEmpPageInfo');
        const prevBtn = document.getElementById('vacEmpPrevBtn');
        const nextBtn = document.getElementById('vacEmpNextBtn');

        if (rows.length === 0) {
            if (infoEl) infoEl.textContent = 'Sin empleados para mostrar.';
            if (prevBtn) prevBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;
            return;
        }

        const matches = rows.filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });

        const pageSizeVal = document.getElementById('vacEmpPageSize')?.value || '30';
        const pageSize = pageSizeVal === 'all' ? Math.max(1, matches.length) : parseInt(pageSizeVal, 10);
        const totalPages = Math.max(1, Math.ceil(matches.length / pageSize));
        empCurrentPage = Math.min(Math.max(1, empCurrentPage), totalPages);

        const start = pageSizeVal === 'all' ? 0 : (empCurrentPage - 1) * pageSize;
        const end = pageSizeVal === 'all' ? matches.length : start + pageSize;
        const visibleSet = new Set(matches.slice(start, end));

        rows.forEach(r => { r.style.display = visibleSet.has(r) ? '' : 'none'; });

        if (infoEl) {
            infoEl.textContent = matches.length === 0
                ? 'Sin coincidencias para la búsqueda.'
                : `Mostrando ${start + 1}–${Math.min(end, matches.length)} de ${matches.length} empleado(s) (página ${empCurrentPage} de ${totalPages})`;
        }
        if (prevBtn) prevBtn.disabled = empCurrentPage <= 1;
        if (nextBtn) nextBtn.disabled = empCurrentPage >= totalPages;
    }

    function setVacStatusFilter(status) {
        currentVacStatus = status;
        document.querySelectorAll('.vac-filter-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-status') === status);
        });
        applyVacFilter();
    }

    function applyVacFilter() {
        const search = (document.getElementById('vacSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#vacacionesTable tbody tr.vac-row');
        let visible = 0;

        rows.forEach(row => {
            const st = row.getAttribute('data-status') || '';
            const statusOk = currentVacStatus === 'ALL' || st === currentVacStatus;
            const textOk = search === '' || (row.textContent || '').toLowerCase().includes(search);
            const show = statusOk && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const emptyFiltered = document.getElementById('vac-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visible > 0);
        }
    }

    // --- MODAL NUEVA SOLICITUD ---
    function openNewVacacionModal(preselectEmp = null) {
        document.getElementById('nv-emp-filter').value = '';
        filterEmpDropdown();
        document.getElementById('nv-emp-select').value = preselectEmp ? String(preselectEmp) : '';
        document.getElementById('nv-fecha-inicial').value = @json($hoyMx);
        document.getElementById('nv-fecha-final').value = @json($hoyMx);
        document.getElementById('nv-tomadas').value = 1;
        document.getElementById('nv-concepto').value = 'Vacaciones tomadas';
        document.getElementById('nv-saldo-warning').classList.add('hidden');
        if (preselectEmp) {
            onEmpSelected();
        } else {
            document.getElementById('nv-emp-info').classList.add('hidden');
        }
        document.getElementById('newVacacionModal').classList.remove('hidden');
    }

    function closeNewVacacionModal() {
        document.getElementById('newVacacionModal').classList.add('hidden');
    }

    function filterEmpDropdown() {
        const q = (document.getElementById('nv-emp-filter')?.value || '').toLowerCase().trim();
        const select = document.getElementById('nv-emp-select');
        if (!select) return;
        const currentVal = select.value;

        select.innerHTML = '<option value="">-- Selecciona un empleado --</option>';
        EMPLEADOS_VAC.forEach(emp => {
            const label = `#${emp.n_empleado} — ${emp.nombre} (Disp: ${emp.disponibles} días)`;
            if (q === '' || label.toLowerCase().includes(q) || (emp.sucursal || '').toLowerCase().includes(q)) {
                const opt = document.createElement('option');
                opt.value = emp.n_empleado;
                opt.textContent = label;
                select.appendChild(opt);
            }
        });
        if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
            select.value = currentVal;
        }
    }

    function onEmpSelected() {
        const nEmp = document.getElementById('nv-emp-select').value;
        const infoBox = document.getElementById('nv-emp-info');
        const emp = EMPLEADOS_MAP[String(nEmp)];

        if (!emp) {
            infoBox.classList.add('hidden');
            return;
        }

        document.getElementById('nv-info-iniciales').textContent = emp.iniciales;
        document.getElementById('nv-info-disponibles').textContent = emp.disponibles;
        document.getElementById('nv-info-jornada').textContent = emp.etiqueta_dias;
        infoBox.classList.remove('hidden');

        recalcVacationDays();
    }

    function recalcVacationDays() {
        const fi = document.getElementById('nv-fecha-inicial').value;
        const ff = document.getElementById('nv-fecha-final').value;
        const nEmp = document.getElementById('nv-emp-select').value;
        const emp = EMPLEADOS_MAP[String(nEmp)];
        const diasLaborales = emp && Array.isArray(emp.dias_laborales) ? emp.dias_laborales : [1, 2, 3, 4, 5, 6];

        if (fi && ff && ff >= fi) {
            const start = new Date(fi + 'T12:00:00');
            const end = new Date(ff + 'T12:00:00');
            let count = 0;
            let totalCal = 0;

            for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
                totalCal++;
                // JS getDay(): 0=Dom..6=Sab -> ISO: 1=Lun..7=Dom
                const isoDay = d.getDay() === 0 ? 7 : d.getDay();
                if (diasLaborales.includes(isoDay)) {
                    count++;
                }
            }

            document.getElementById('nv-tomadas').value = Math.max(1, count);
            const hint = document.getElementById('nv-calc-hint');
            if (hint) {
                const descansos = totalCal - count;
                hint.textContent = `Calculado automáticamente: ${count} día(s) laboral(es) de ${totalCal} calendario (${descansos} descanso(s) excluido(s)). Puedes editarlo manualmente.`;
            }
        }

        updateProjectedBalance();
    }

    function updateProjectedBalance() {
        const nEmp = document.getElementById('nv-emp-select').value;
        const emp = EMPLEADOS_MAP[String(nEmp)];
        const tomadas = parseInt(document.getElementById('nv-tomadas').value || '0', 10) || 0;
        const resEl = document.getElementById('nv-info-resultante');
        const warnEl = document.getElementById('nv-saldo-warning');

        if (!emp) {
            if (warnEl) warnEl.classList.add('hidden');
            return;
        }

        const resultante = emp.disponibles - tomadas;
        if (resEl) {
            resEl.textContent = resultante;
            resEl.style.color = resultante < 0 ? 'var(--baja)' : 'var(--activo)';
        }
        if (warnEl) {
            warnEl.classList.toggle('hidden', resultante >= 0);
        }
    }

    async function submitNewVacacion(btnEl) {
        const nEmpleado = document.getElementById('nv-emp-select').value;
        const fechaInicial = document.getElementById('nv-fecha-inicial').value;
        const fechaFinal = document.getElementById('nv-fecha-final').value;
        const tomadas = parseInt(document.getElementById('nv-tomadas').value || '0', 10);
        const concepto = document.getElementById('nv-concepto').value.trim();

        if (!nEmpleado) {
            Swal.fire({ icon: 'warning', title: 'Falta empleado', text: 'Selecciona un empleado para crear la solicitud.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!fechaInicial || !fechaFinal || fechaFinal < fechaInicial) {
            Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'Verifica que la fecha final sea igual o posterior a la fecha inicial.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!tomadas || tomadas < 1) {
            Swal.fire({ icon: 'warning', title: 'Días inválidos', text: 'Los días a descontar deben ser al menos 1.', confirmButtonText: 'Entendido' });
            return;
        }
        if (concepto.length < 3) {
            Swal.fire({ icon: 'warning', title: 'Concepto requerido', text: 'Ingresa un concepto o motivo de al menos 3 caracteres.', confirmButtonText: 'Entendido' });
            return;
        }

        btnEl.disabled = true;
        const origText = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        try {
            const resp = await fetch(`{{ route('vacaciones.store') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    n_empleado: parseInt(nEmpleado, 10),
                    fecha_inicial: fechaInicial,
                    fecha_final: fechaFinal,
                    tomadas: tomadas,
                    concepto: concepto
                })
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                const msg = payload.error
                    || (payload.errors ? Object.values(payload.errors).flat()[0] : null)
                    || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }

            closeNewVacacionModal();
            await Swal.fire({
                icon: 'success',
                title: 'Solicitud enviada',
                text: payload.message || 'Queda pendiente de visto bueno por RH o Admin.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'warning',
                title: 'No se pudo registrar',
                text: err.message || 'Error de conexión.',
                confirmButtonText: 'Entendido'
            });
            btnEl.disabled = false;
            btnEl.textContent = origText;
        }
    }

    // --- APROBAR / RECHAZAR (RH / ADMIN) ---
    async function approveVacacion(id, btnEl) {
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: '¿Aprobar vacaciones?',
            text: 'Se descontarán los días del saldo disponible del empleado y se marcarán en la Matriz de Asistencia y el Diario.',
            showCancelButton: true,
            confirmButtonText: 'Sí, aprobar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b'
        });
        if (!confirmRes.isConfirmed) return;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Aprobando...';
        }

        try {
            const resp = await fetch(`/vacaciones/${id}/aprobar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo aprobar la solicitud.');
            }

            await Swal.fire({
                icon: 'success',
                title: 'Vacaciones aprobadas',
                text: payload.message || 'Aprobadas correctamente.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#16a34a'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al aprobar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Aprobar';
            }
        }
    }

    function openRejectVacModal(id) {
        document.getElementById('reject-vac-id').value = id;
        document.getElementById('reject-vac-reason').value = '';
        document.getElementById('reject-vac-error').classList.add('hidden');
        document.getElementById('rejectVacModal').classList.remove('hidden');
    }

    function closeRejectVacModal() {
        document.getElementById('rejectVacModal').classList.add('hidden');
    }

    async function submitRejectVac(btnEl) {
        const id = document.getElementById('reject-vac-id').value;
        const motivo = document.getElementById('reject-vac-reason').value.trim();
        const errEl = document.getElementById('reject-vac-error');

        if (motivo.length < 4) {
            errEl.classList.remove('hidden');
            return;
        }
        errEl.classList.add('hidden');

        btnEl.disabled = true;
        btnEl.textContent = 'Rechazando...';

        try {
            const resp = await fetch(`/vacaciones/${id}/rechazar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ motivo_rechazo: motivo })
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo rechazar la solicitud.');
            }

            closeRejectVacModal();
            await Swal.fire({
                icon: 'info',
                title: 'Solicitud rechazada',
                text: payload.message || 'El saldo del empleado no fue modificado.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al rechazar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            btnEl.disabled = false;
            btnEl.textContent = 'Confirmar Rechazo';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab === 'vac-solicitudes-tab' || urlTab === 'vac-personal-tab') {
            switchVacTab(urlTab);
        }
        applyEmpTableView();
        applyVacFilter();
    });
</script>
@endpush
