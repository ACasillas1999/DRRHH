@extends('layouts.app')

@section('title', 'Incapacidades')
@section('page_title', 'Control de Incapacidades')

@section('content')
<div class="inc-container">
    <!-- Cabecera -->
    <div class="inc-header-card">
        <div class="inc-header-left">
            <div class="inc-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                </svg>
            </div>
            <div>
                <h1>Solicitudes y Control de Incapacidades</h1>
                <p>Registra incapacidades médicas y gestiona su visto bueno (Jefe Directo → RH). Al aprobarse se reflejan automáticamente en la Matriz de Asistencia, Prenómina y Diario.</p>
                @if(!auth()->user()->veTodoElPersonal())
                    <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #7c3aed; background: rgba(124, 58, 237, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        Mostrando únicamente personal a tu cargo ({{ $empleadosActivos->count() }} empleado(s))
                    </span>
                @endif
            </div>
        </div>
        @can('actions.incapacidades_solicitar')
            <button type="button" class="btn-primary-action" onclick="openNewIncapModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Nueva Incapacidad
            </button>
        @endcan
    </div>

    <!-- Tarjetas KPI -->
    <div class="inc-kpi-grid">
        <div class="inc-kpi-card kpi-team" onclick="switchIncTab('inc-personal-tab')">
            <span class="kpi-label">{{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Empleados a tu Cargo' }}</span>
            <strong class="kpi-value">{{ $empleadosActivos->count() }}</strong>
        </div>
        <div class="inc-kpi-card kpi-pending" onclick="switchIncTab('inc-solicitudes-tab'); setIncGrupoFilter('PENDIENTES')">
            <span class="kpi-label">Pendientes de Aprobar</span>
            <strong class="kpi-value">{{ $kpis['pendientes'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-today" onclick="switchIncTab('inc-solicitudes-tab'); setIncGrupoFilter('HOY')">
            <span class="kpi-label">En Incapacidad Hoy</span>
            <strong class="kpi-value">{{ $kpis['en_incapacidad_hoy'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-approved" onclick="switchIncTab('inc-solicitudes-tab'); setIncGrupoFilter('ALL')">
            <span class="kpi-label">Aprobadas</span>
            <strong class="kpi-value">{{ $kpis['aprobadas'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-rejected" onclick="switchIncTab('inc-solicitudes-tab'); setIncGrupoFilter('RECHAZADAS')">
            <span class="kpi-label">Rechazadas</span>
            <strong class="kpi-value">{{ $kpis['rechazadas'] }}</strong>
        </div>
    </div>

    <!-- Pestañas -->
    <div class="inc-tabs">
        <button type="button" class="inc-tab-btn active" data-tab="inc-personal-tab" onclick="switchIncTab('inc-personal-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            {{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Personal a tu Cargo' }}
            <span class="inc-tab-count">{{ $empleadosActivos->count() }}</span>
        </button>
        <button type="button" class="inc-tab-btn" data-tab="inc-solicitudes-tab" onclick="switchIncTab('inc-solicitudes-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Bandeja de Solicitudes
            @if($kpis['pendientes'] > 0)
                <span class="inc-tab-badge-pending">{{ $kpis['pendientes'] }}</span>
            @endif
        </button>
        {{-- Pestaña Nóminas (12-18): exclusiva de quien palomea "Visto por nóminas" --}}
        @can('actions.nomina_visto')
            @php $nNomPendPeriodos = $nominaCasos->sum('pend'); @endphp
            <button type="button" class="inc-tab-btn" data-tab="inc-nomina-tab" onclick="switchIncTab('inc-nomina-tab')">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
                Nóminas
                <span class="inc-tab-badge-pending {{ $nNomPendPeriodos > 0 ? '' : 'hidden' }}" id="nom-tab-badge">{{ $nNomPendPeriodos }}</span>
            </button>
        @endcan
    </div>

    <!-- PESTAÑA 1: PERSONAL -->
    <div id="inc-personal-tab" class="inc-tab-panel active">
        <div class="table-container-card">
            <div class="table-header-toolbar">
                <div class="flex-between" style="margin-bottom: 0.75rem;">
                    <h3 class="table-toolbar-title">{{ auth()->user()->veTodoElPersonal() ? 'Listado de Empleados e Incapacidades' : 'Empleados a tu Cargo' }}</h3>
                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                        <div class="search-input-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="incEmpSearch" onkeyup="empCurrentPage = 1; applyIncEmpTableView()" placeholder="Buscar por # EMP, nombre, puesto...">
                        </div>
                        <select id="incEmpPageSize" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                            <option value="15">15</option>
                            <option value="30" selected>30</option>
                            <option value="100">100</option>
                            <option value="all">Todos</option>
                        </select>
                        <button type="button" class="btn-excel-export" onclick="exportIncPersonalToExcel()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            Exportar Excel
                        </button>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    @if($sucursalesList->count() > 0)
                        <select id="incEmpSucursalFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                            <option value="">Ubicación Física: Todas</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}">{{ $suc }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select id="incEmpDeptoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Departamento: Todos</option>
                        @foreach($departamentosList as $dep)
                            <option value="{{ $dep }}">{{ $dep }}</option>
                        @endforeach
                    </select>
                    <select id="incEmpSubdeptoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Subdepartamento: Todos</option>
                        @foreach($subdepartamentosList as $sub)
                            <option value="{{ $sub }}">{{ $sub }}</option>
                        @endforeach
                    </select>
                    <select id="incEmpPuestoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Puesto: Todos</option>
                        @foreach($puestosList as $pue)
                            <option value="{{ $pue }}">{{ $pue }}</option>
                        @endforeach
                    </select>
                    {{-- Tipo de pago (12-15): '—' = sin capturar --}}
                    <select id="incEmpTipoPagoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Tipo de Pago: Todos</option>
                        <option value="Quincenal">Quincenal</option>
                        <option value="Semanal">Semanal</option>
                        <option value="—">Sin capturar</option>
                    </select>
                    <button type="button" class="btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.78rem;" onclick="resetIncEmpFilters()">
                        Limpiar filtros
                    </button>
                </div>
            </div>

            <div class="inc-pagination-bar">
                <span id="incEmpPageInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" id="incEmpPrevBtn" onclick="empCurrentPage--; applyIncEmpTableView()">« Anterior</button>
                    <button type="button" class="btn-secondary" id="incEmpNextBtn" onclick="empCurrentPage++; applyIncEmpTableView()">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="incEmpleadosTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortIncEmpTable(0, 'num', this)"># EMP <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(1, 'text', this)">Nombre Completo <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(2, 'text', this)">Puesto / Departamento <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(7, 'text', this)">Razón Social <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(3, 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: center;" onclick="sortIncEmpTable(5, 'num', this)">Días {{ $anioActual }} <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($empleadosActivos as $emp)
                            <tr class="inc-emp-row"
                                data-emp="{{ $emp['n_empleado'] }}"
                                data-nombre="{{ $emp['nombre'] }}"
                                data-razon="{{ $emp['razon_social'] }}"
                                data-sucursal="{{ $emp['sucursal'] }}"
                                data-tipo-pago="{{ $emp['tipo_pago'] }}"
                                data-departamento="{{ $emp['departamento'] }}"
                                data-subdepartamento="{{ $emp['subdepartamento'] }}"
                                data-puesto="{{ $emp['puesto'] }}"
                                data-dias-anio="{{ $emp['dias_anio'] }}"
                                onclick="openIncEmpHistorialModal({{ $emp['n_empleado'] }})"
                                style="cursor: pointer;"
                                title="Clic para ver historial de incapacidades de {{ $emp['nombre'] }}">
                                <td class="font-semibold">{{ $emp['n_empleado'] }}</td>
                                <td>
                                    <div class="font-semibold" style="color: var(--primary); display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                                        <span>{{ $emp['nombre'] }}</span>
                                        @include('partials.badge-tipo-pago', ['tipo' => $emp['tipo_pago'] ?? null])
                                        @if($emp['en_incapacidad_hoy'])
                                            <span class="badge-inc-hoy">En incapacidad hoy</span>
                                        @endif
                                        @if(($emp['pendientes_jefe'] ?? 0) > 0)
                                            <span class="badge-emp-pend-jefe"
                                                  onclick="event.stopPropagation(); irASolicitudesIncEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de visto bueno del Jefe Directo (clic para revisar)">
                                                ⏳ Pend. Jefe{{ $emp['pendientes_jefe'] > 1 ? ' (' . $emp['pendientes_jefe'] . ')' : '' }}
                                            </span>
                                        @endif
                                        @if(($emp['pendientes_rh'] ?? 0) > 0)
                                            <span class="badge-emp-pend-rh"
                                                  onclick="event.stopPropagation(); irASolicitudesIncEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de aprobación final por RH (clic para revisar)">
                                                🛡️ Pend. RH{{ $emp['pendientes_rh'] > 1 ? ' (' . $emp['pendientes_rh'] . ')' : '' }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $emp['razon_social'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $emp['puesto'] }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">
                                        {{ $emp['departamento'] }}{{ $emp['subdepartamento'] && $emp['subdepartamento'] !== '—' ? ' · ' . $emp['subdepartamento'] : '' }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">{{ $emp['razon_social'] }}</td>
                                <td style="white-space: nowrap; font-weight: 600;">{{ $emp['sucursal'] }}</td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <span class="badge-dias-anio {{ $emp['dias_anio'] > 0 ? 'has-days' : '' }}">
                                        {{ $emp['dias_anio'] }} día(s)
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    @can('actions.incapacidades_solicitar')
                                        <button type="button" class="btn-solicitar-row" onclick="event.stopPropagation(); openNewIncapModal({{ $emp['n_empleado'] }})">
                                            + Registrar
                                        </button>
                                    @else
                                        <span style="color: var(--text-muted);">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="no-records-row">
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
    <div id="inc-solicitudes-tab" class="inc-tab-panel">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Bandeja de Solicitudes</h3>
                    {{-- Rediseño A (12-17): pastillas por "a quién le toca". "Me toca" se prende por default si hay algo --}}
                    @php
                        $cuentaGrupo = $casos->countBy(fn ($c) => $c['paso']['grupo']);
                        $nMeToca = (int) ($cuentaGrupo['ME_TOCA'] ?? 0);
                        $nNominaPend = $casos->filter(fn ($c) => $c['nomina_pend'] > 0)->count();
                        // 12-18: la pastilla la ven quien palomea (Nóminas) y quien aprueba (RH). El jefe no
                        $puedeNominaBandeja = auth()->user()->can('actions.nomina_visto') || auth()->user()->can('actions.incapacidades_aprobar');
                    @endphp
                    <button type="button" class="inc-filter-pill inc-pill-yo {{ $nMeToca > 0 ? 'active' : '' }}" data-grupo="ME_TOCA" onclick="setIncGrupoFilter('ME_TOCA')" title="Casos donde tú tienes que hacer algo">
                        ⚡ Me toca <span class="inc-pill-n">{{ $nMeToca }}</span>
                    </button>
                    <button type="button" class="inc-filter-pill" data-grupo="EN_PROCESO" onclick="setIncGrupoFilter('EN_PROCESO')" title="Pendientes de que otra persona dé su VoBo o aprobación">
                        En proceso <span class="inc-pill-n">{{ (int) ($cuentaGrupo['EN_PROCESO'] ?? 0) }}</span>
                    </button>
                    <button type="button" class="inc-filter-pill" data-grupo="ACTIVA" onclick="setIncGrupoFilter('ACTIVA')" title="Aprobadas y en curso: se pueden extender o registrar el alta">
                        Activas <span class="inc-pill-n">{{ (int) ($cuentaGrupo['ACTIVA'] ?? 0) }}</span>
                    </button>
                    <button type="button" class="inc-filter-pill" data-grupo="CERRADA" onclick="setIncGrupoFilter('CERRADA')" title="Con alta, terminadas sin alta registrada o rechazadas">
                        Cerradas <span class="inc-pill-n">{{ (int) ($cuentaGrupo['CERRADA'] ?? 0) }}</span>
                    </button>
                    @if($puedeNominaBandeja)
                        <button type="button" class="inc-filter-pill" data-grupo="PEND_NOMINA" onclick="setIncGrupoFilter('PEND_NOMINA')" title="Casos con periodos aprobados sin subir a nómina (se marca en el detalle del caso)">
                            Pend. nómina <span class="inc-pill-n">{{ $nNominaPend }}</span>
                        </button>
                    @endif
                    <button type="button" class="inc-filter-pill {{ $nMeToca === 0 ? 'active' : '' }}" data-grupo="ALL" onclick="setIncGrupoFilter('ALL')">
                        Todas <span class="inc-pill-n">{{ $casos->count() }}</span>
                    </button>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="search-input-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="incSearch" onkeyup="applyIncFilter()" placeholder="Buscar caso, empleado, puesto, tipo...">
                    </div>
                    <button type="button" class="btn-excel-export" onclick="exportIncSolicitudesToExcel()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        Exportar Excel
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="incapacidadesTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('caso', 'num', this)" title="Número de caso: el inicio y sus extensiones comparten el mismo">Caso <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('empleado', 'text', this)">Empleado <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('tipo', 'text', this)">Tipo <span class="sort-icon">⇅</span></th>
                            <th>Caso</th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('dias', 'num', this)">Días <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('paso', 'num', this)">Siguiente paso <span class="sort-icon">⇅</span></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Rediseño A (12-17): UNA fila por caso. Los datos (línea de tiempo y siguiente paso)
                             vienen calculados de IncapacidadController::armarCasosBandeja() según quién ve --}}
                        @forelse($casos as $caso)
                            @php
                                $inc = $caso['inicio'];
                                $paso = $caso['paso'];
                                $tipoLabel = \App\Models\Incapacidad::etiquetaTipo($inc->Descripcion);
                                $tipoCode  = \App\Models\Incapacidad::codigoPrenomina($inc->Descripcion);
                                $nombreEmp = $inc->personal->Nombre_Completo ?? 'Empleado #' . $inc->N_Empleado;
                                // Icono de cada cuadro de la línea de tiempo según su aprobación
                                $iconoNodo = ['ok' => '✓', 'rh' => 'RH', 'jefe' => 'J', 'rech' => '✕', 'gris' => '?', 'no' => ''];
                                $tipNodo = ['ok' => 'Aprobado', 'rh' => 'Espera aprobación de RH', 'jefe' => 'Espera VoBo del jefe directo', 'rech' => 'Rechazado', 'gris' => 'Sin alta registrada', 'no' => ''];
                            @endphp
                            <tr class="inc-row {{ $paso['grupo'] === 'ME_TOCA' ? 'inc-row-yo' : '' }}"
                                id="inc-caso-{{ $caso['id'] }}"
                                data-caso="{{ $caso['id'] }}"
                                data-grupo="{{ $paso['grupo'] }}"
                                data-nomina-pend="{{ $caso['nomina_pend'] }}"
                                data-hoy="{{ $caso['en_curso_hoy'] ? '1' : '0' }}"
                                data-rech="{{ $caso['estado_alta'] === 'RECHAZADO' ? '1' : '0' }}"
                                data-sort-caso="{{ $caso['id'] }}"
                                data-sort-empleado="{{ $nombreEmp }}"
                                data-sort-tipo="{{ $tipoLabel }}"
                                data-sort-dias="{{ $caso['total_dias'] }}"
                                data-sort-paso="{{ $caso['orden'] }}">
                                {{-- Columna Caso (12-18): mismo número que la pestaña Nóminas y el modal --}}
                                <td><span class="nom-caso" title="Caso #{{ $caso['id'] }}">#{{ $caso['id'] }}</span></td>
                                <td class="nom-emp">
                                    <div class="font-semibold">
                                        #{{ $inc->N_Empleado }} — {{ $nombreEmp }}
                                        @if($caso['en_curso_hoy'])
                                            <span class="badge-inc-hoy">En curso hoy</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $inc->personal->laboral->puesto->Nombre_Puesto ?? '—' }} · {{ $inc->personal->laboral->Fisica ?? '—' }}
                                    </div>
                                </td>
                                {{-- Tipo en dos líneas (12-18) para que quepa la columna Caso sin sacar el botón Ver --}}
                                <td>
                                    <span class="badge-inc-code" title="{{ $tipoLabel }}">{{ $tipoCode }}</span>
                                    <div class="nom-sub">{{ $tipoLabel }}</div>
                                </td>
                                <td>
                                    {{-- Línea de tiempo del caso: el color de cada cuadro = aprobación de esa fase --}}
                                    <div class="inc-tl">
                                        @foreach($caso['linea'] as $k => $nodo)
                                            @if($k > 0)
                                                <span class="inc-tl-l {{ in_array($nodo['clase'], ['ok', 'rh', 'jefe', 'rech'], true) ? 'llena' : '' }}"></span>
                                            @endif
                                            <div class="inc-tl-f tl-{{ $nodo['clase'] }}" title="{{ $nodo['titulo'] }}{{ $tipNodo[$nodo['clase']] ? ' — ' . $tipNodo[$nodo['clase']] : '' }}">
                                                <i>{{ $iconoNodo[$nodo['clase']] }}</i>
                                                <b>{{ $nodo['titulo'] }}</b>
                                                <span>{{ $nodo['sub'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="badge-dias">{{ $caso['total_dias'] }} día(s)</span>
                                </td>
                                <td>
                                    <span class="inc-paso paso-{{ $paso['clase'] }}">{{ $paso['grupo'] === 'ME_TOCA' ? '⚡ ' : ($paso['grupo'] === 'EN_PROCESO' ? '⏳ ' : ($paso['grupo'] === 'ACTIVA' ? '🩺 ' : '')) }}{{ $paso['texto'] }}</span>
                                    @if(!empty($paso['sub']))
                                        <span class="inc-paso-sub">{{ \Illuminate\Support\Str::limit($paso['sub'], 70) }}</span>
                                    @endif
                                </td>
                                <td style="white-space: nowrap; text-align: right;">
                                    {{-- 12-18 (pedido del usuario): "Ver" SIEMPRE visible para revisar el estatus del caso.
                                         Al lado, solo si hay algo que hacer: Dar VoBo / Aprobar / Autorizar alta.
                                         Extender, solicitar/registrar alta, documentos y nómina están dentro del modal. --}}
                                    <button type="button" class="inc-btn-main is-ver" onclick="openIncCasoModal({{ $caso['id'] }})">Ver</button>
                                    @if($paso['accion'] === 'vobo')
                                        <button type="button" class="inc-btn-main is-vobo" onclick="voboJefeInc({{ $paso['fila_id'] }}, this)">{{ $paso['boton'] }}</button>
                                    @elseif($paso['accion'] === 'aprobar')
                                        <button type="button" class="inc-btn-main is-ok" onclick="approveInc({{ $paso['fila_id'] }}, this)">{{ $paso['boton'] }}</button>
                                    @elseif($paso['accion'] === 'alta')
                                        {{-- RH autoriza el alta que solicitó el jefe --}}
                                        <button type="button" class="inc-btn-main is-ok" onclick="autorizarAltaInc({{ $caso['id'] }}, this)">{{ $paso['boton'] }}</button>
                                    @endif
                                    {{-- Menú ⋯: solo Rechazar (se posiciona con JS para que la tabla no lo corte) --}}
                                    @if($paso['puede_rechazar'])
                                        <button type="button" class="inc-mas-btn" onclick="toggleIncMasMenu(this, event)" title="Más acciones">⋯</button>
                                        <div class="inc-mas-menu hidden">
                                            @if($paso['accion'] === 'alta')
                                                <button type="button" class="is-peligro" onclick="cerrarIncMasMenus(); rechazarAltaInc({{ $caso['id'] }})">✕ Rechazar alta</button>
                                            @else
                                                <button type="button" class="is-peligro" onclick="cerrarIncMasMenus(); openRejectIncModal({{ $paso['fila_id'] }})">✕ Rechazar {{ $caso['pendiente'] && $caso['pendiente']->Incapacidad_Origen_ID ? 'extensión' : 'solicitud' }}</button>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="no-records-row">No hay incapacidades registradas.</td>
                            </tr>
                        @endforelse
                        <tr id="inc-empty-filtered" class="hidden">
                            <td colspan="7" class="no-records-row">No hay casos en este filtro. 🎉</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('actions.nomina_visto')
    <!-- PESTAÑA 3: NÓMINAS (12-18). Solo periodos APROBADOS; el check es el mismo que en el modal del caso -->
    <div id="inc-nomina-tab" class="inc-tab-panel">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Visto por nóminas</h3>
                    <button type="button" class="inc-filter-pill active" data-nomfiltro="PEND" onclick="setNomFiltro('PEND')" title="Periodos aprobados que faltan de palomear">
                        ⏳ Pendientes <span class="inc-pill-n" id="nom-n-PEND">0</span>
                    </button>
                    <button type="button" class="inc-filter-pill" data-nomfiltro="VISTOS" onclick="setNomFiltro('VISTOS')" title="Periodos ya palomeados por nóminas">
                        ✓ Vistos <span class="inc-pill-n" id="nom-n-VISTOS">0</span>
                    </button>
                    <button type="button" class="inc-filter-pill" data-nomfiltro="ALL" onclick="setNomFiltro('ALL')">
                        Todos <span class="inc-pill-n" id="nom-n-ALL">0</span>
                    </button>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="search-input-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="nomSearch" oninput="applyNomFilter()" placeholder="Buscar caso, empleado, # o tipo...">
                    </div>
                </div>
            </div>

            {{-- Una fila por periodo (inicio o extensión aprobada). Decisión del usuario 12-18: solo esta vista --}}
            <div class="table-responsive" id="nom-wrap-periodo">
                <table class="premium-table">
                    <thead>
                        <tr><th title="Número de caso: el inicio y sus extensiones comparten el mismo">Caso</th><th>Empleado</th><th>Tipo</th><th>Fase</th><th>Periodo</th><th>Días</th><th>Nómina</th><th></th></tr>
                    </thead>
                    <tbody>
                        @php
                            // Pendientes primero; dentro de cada grupo, lo más reciente arriba
                            $nomPeriodos = $nominaCasos
                                ->flatMap(fn ($c) => $c['periodos']->map(fn ($p) => $p + ['caso' => $c]))
                                ->sortBy([['subido', 'asc'], ['fi_iso', 'desc']])
                                ->values();
                        @endphp
                        @foreach($nomPeriodos as $p)
                            @php $c = $p['caso']; @endphp
                            <tr class="nom-row-periodo" data-periodo="{{ $p['id'] }}" data-caso="{{ $c['id'] }}"
                                data-subido="{{ $p['subido'] ? '1' : '0' }}"
                                data-search="caso #{{ $c['id'] }} #{{ $c['emp'] }} {{ $c['nombre'] }} {{ $c['tipo_label'] }} {{ $c['tipo_code'] }} {{ $c['sucursal'] }}">
                                {{-- Columna Caso (pedido 12-18, opción A): mismo número en el inicio y sus extensiones --}}
                                <td><span class="nom-caso" title="Caso #{{ $c['id'] }}">#{{ $c['id'] }}</span></td>
                                <td class="nom-emp">
                                    <div class="font-semibold">#{{ $c['emp'] }} — {{ $c['nombre'] }}</div>
                                    <div class="nom-sub">{{ $c['sucursal'] }}</div>
                                </td>
                                <td>
                                    <span class="badge-inc-code" title="{{ $c['tipo_label'] }}">{{ $c['tipo_code'] }}</span>
                                    <div class="nom-sub">{{ $c['tipo_label'] }}</div>
                                </td>
                                {{-- El # del periodo va en el tooltip para no confundirlo con el # de caso --}}
                                <td style="white-space: nowrap;" title="Periodo #{{ $p['id'] }}">{{ $p['fase'] }}</td>
                                <td style="white-space: nowrap;">{{ $p['fi'] }} → {{ $p['ff'] }}</td>
                                <td>{{ $p['dias'] }}</td>
                                <td>
                                    @if($c['bloqueo'])
                                        {{-- Candado tipo de pago (12-15): se ve el estatus pero no se puede palomear --}}
                                        <span class="vac-nomina-static {{ $p['subido'] ? 'is-checked' : '' }}" title="{{ $c['bloqueo'] }}">🔒 {{ $p['subido'] ? 'Visto por nóminas' : 'Pendiente de nóminas' }}</span>
                                    @else
                                        <label class="vac-nomina-check {{ $p['subido'] ? 'is-checked' : '' }}" data-nom-id="{{ $p['id'] }}"
                                               title="{{ $p['subido'] ? 'Vista por nóminas: ' . $p['info'] : 'Pendiente de nóminas' }}">
                                            <input type="checkbox" {{ $p['subido'] ? 'checked' : '' }} onchange="toggleNominaTab({{ $p['id'] }}, this)">
                                            <span class="vac-nomina-box"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg></span>
                                            <span class="vac-nomina-label">{{ $p['subido'] ? 'Visto por nóminas' : 'Pendiente de nóminas' }}</span>
                                        </label>
                                    @endif
                                    <div class="nom-sub" data-nom-info="{{ $p['id'] }}">{{ $p['info'] }}</div>
                                </td>
                                <td><button type="button" class="inc-btn-main is-ver" onclick="openIncCasoModal({{ $c['id'] }})">Ver</button></td>
                            </tr>
                        @endforeach
                        <tr class="nom-empty hidden"><td colspan="8" class="no-records-row">No hay periodos en este filtro. 🎉</td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
    @endcan
</div>

@can('actions.incapacidades_solicitar')
<!-- MODAL: NUEVA SOLICITUD DE INCAPACIDAD -->
<div id="newIncapModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Registrar Solicitud de Incapacidad</h4>
            <button type="button" class="btn-close-modal" onclick="closeNewIncapModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="inc-notice-box">
                Flujo de aprobación: <strong>1) VoBo del Jefe Directo</strong> → <strong>2) Aprobación final de RH/Admin</strong>. Al aprobarse se refleja automáticamente en Incidencias y Prenómina.
            </div>

            <div class="form-group-modal">
                <label for="ni-emp-buscar">Buscar y Seleccionar Empleado:</label>
                {{-- 12-18: UN solo campo (escribir + lista). data-combo-empleado = lo arma el JS del layout;
                     este select queda oculto y sigue guardando el empleado elegido --}}
                <select id="ni-emp-select" data-tipo-pago-check data-combo-empleado data-combo-input-id="ni-emp-buscar" class="form-control-modal">
                    <option value="">-- Selecciona un empleado --</option>
                    @foreach($empleadosActivos as $emp)
                        <option value="{{ $emp['n_empleado'] }}" data-tipo-pago="{{ $emp['tipo_pago'] }}">
                            #{{ $emp['n_empleado'] }} — {{ $emp['nombre'] }} ({{ $emp['sucursal'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group-modal">
                <label for="ni-tipo">Tipo de Incapacidad:</label>
                <select id="ni-tipo" class="form-control-modal" onchange="actualizarTipoDocInicialInc()">
                    @foreach($tiposIncapacidad as $clave => $info)
                        <option value="{{ $clave }}">{{ $info['label'] }} ({{ $info['code'] }})</option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div class="form-group-modal">
                    <label for="ni-fecha-inicio">Fecha de Inicio:</label>
                    <input type="date" id="ni-fecha-inicio" class="form-control-modal" onchange="recalcIncDays()">
                </div>
                <div class="form-group-modal">
                    <label for="ni-fecha-fin">Fecha de Fin:</label>
                    <input type="date" id="ni-fecha-fin" class="form-control-modal" onchange="recalcIncDays()">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="ni-total-dias">Total de Días (editable):</label>
                <input type="number" id="ni-total-dias" class="form-control-modal" min="1" max="365" value="1">
                <span style="font-size: 0.74rem; color: var(--text-muted);">
                    Calculado en días calendario (IMSS). Puedes ajustarlo manualmente si aplica.
                </span>
            </div>

            <div class="form-group-modal">
                <label for="ni-archivo">Documento de Incapacidad (opcional — PDF, JPG, PNG, DOC):</label>
                <input type="file" id="ni-archivo" class="form-control-modal" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            </div>

            {{-- Fases (12-17): qué documento es (riesgo de trabajo = ST-7; demás = certificado inicial) --}}
            <div class="form-group-modal">
                <label for="ni-tipo-doc">Tipo de documento (si adjuntas uno):</label>
                <select id="ni-tipo-doc" class="form-control-modal"></select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeNewIncapModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitNewIncap(this)">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: HISTORIAL DE INCAPACIDADES DEL EMPLEADO -->
<div id="incEmpHistorialModal" class="modal-overlay hidden" onclick="if (event.target === this) closeIncEmpHistorialModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 780px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="ieh-nombre">Historial de Incapacidades</h4>
                <div id="ieh-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeIncEmpHistorialModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="inc-emp-summary">
                <div>
                    <span class="inc-mini-label">Total Registros</span>
                    <strong id="ieh-eventos">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Días Aprobados</span>
                    <strong id="ieh-dias" style="color: #7c3aed;">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Jefe Directo</span>
                    <strong id="ieh-jefe" style="font-size: 0.82rem;">—</strong>
                </div>
            </div>

            <div id="ieh-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando historial de incapacidades...
            </div>

            <div id="ieh-table-wrap" class="table-responsive hidden" style="border: 1px solid var(--border-color); border-radius: 10px;">
                <table class="premium-table">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Periodo</th>
                            <th>Días</th>
                            <th>Documento</th>
                            <th>Estatus / Revisión</th>
                        </tr>
                    </thead>
                    <tbody id="ieh-tbody"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <div>
                @can('actions.incapacidades_solicitar')
                    <button type="button" class="btn-primary-action" onclick="registrarIncDesdeHistorial()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        + Registrar Incapacidad
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeIncEmpHistorialModal()">Cerrar</button>
        </div>
    </div>
</div>

<!-- MODAL: RECHAZAR INCAPACIDAD -->
<div id="rejectIncModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Incapacidad</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectIncModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. La incapacidad no se reflejará en Incidencias ni en Prenómina.</p>
            <input type="hidden" id="reject-inc-id">
            <div class="form-group-modal">
                <label for="reject-inc-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-inc-reason" rows="3" class="form-control-modal" placeholder="Ej. Falta certificado oficial del IMSS o fechas incorrectas..."></textarea>
                <span class="error-msg-modal hidden" id="reject-inc-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectIncModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitRejectInc(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>

<!-- MODAL: CASO DE INCAPACIDAD (12-17) — fases INICIO → EXTENSIÓN → ALTA con sus documentos (ST-7 / ST-2 IMSS) -->
<div id="incCasoModal" class="modal-overlay hidden" onclick="if (event.target === this) closeIncCasoModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 720px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="caso-titulo">Caso de incapacidad</h4>
                <div id="caso-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeIncCasoModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="inc-notice-box" id="caso-nota-imss"></div>

            <div class="inc-emp-summary">
                <div>
                    <span class="inc-mini-label">Días aprobados</span>
                    <strong id="caso-dias" style="color: #7c3aed;">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Fases</span>
                    <strong id="caso-nfases">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Estado</span>
                    <strong id="caso-estado" style="font-size: 0.82rem;">—</strong>
                </div>
            </div>

            <div id="caso-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando caso...
            </div>
            <div id="caso-timeline" class="caso-timeline hidden"></div>
            <div id="caso-bloqueo" class="caso-bloqueo hidden"></div>
        </div>
        <div class="modal-footer" style="justify-content: space-between; flex-wrap: wrap;">
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @can('actions.incapacidades_solicitar')
                    {{-- Para el jefe dice "Solicitar extensión" (RH la autoriza); RH la registra directo --}}
                    <button type="button" id="caso-btn-extender" class="btn-primary-action hidden" onclick="extenderIncCaso()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        {{ auth()->user()->can('actions.incapacidades_aprobar') ? '+ Extender' : '+ Solicitar extensión' }}
                    </button>
                    {{-- 12-18: el jefe SOLICITA el alta y RH la autoriza (a RH no se le muestra: él usa Finalizar) --}}
                    <button type="button" id="caso-btn-solicitar-alta" class="btn-finalizar-inc hidden" onclick="solicitarAltaIncCaso()">
                        ✓ Solicitar alta
                    </button>
                @endcan
                {{-- Finalizar (alta) directo y autorizar/rechazar la solicitud de alta: solo RH / Admin --}}
                @can('actions.incapacidades_aprobar')
                    <button type="button" id="caso-btn-finalizar" class="btn-finalizar-inc hidden" onclick="finalizarIncCaso()">
                        ✓ Finalizar (alta)
                    </button>
                    <button type="button" id="caso-btn-autorizar-alta" class="btn-finalizar-inc hidden" onclick="autorizarAltaInc(casoIncActual.caso.id, this)">
                        ✓ Autorizar alta
                    </button>
                    <button type="button" id="caso-btn-rechazar-alta" class="btn-rechazar-alta-inc hidden" onclick="rechazarAltaInc(casoIncActual.caso.id)">
                        ✕ Rechazar alta
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeIncCasoModal()">Cerrar</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .inc-container { display: flex; flex-direction: column; gap: 1.25rem; }

    .inc-header-card {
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

    .inc-header-left { display: flex; align-items: center; gap: 1.15rem; max-width: 780px; }

    .inc-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .inc-header-left h1 { font-size: 1.35rem; font-weight: 700; margin-bottom: 0.2rem; }
    .inc-header-left p { font-size: 0.86rem; color: var(--text-muted); }

    .inc-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 1rem;
    }

    .inc-kpi-card {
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
    .inc-kpi-card:hover { transform: translateY(-2px); border-color: var(--primary); }
    .kpi-label { font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; }
    .kpi-value { font-size: 1.65rem; font-weight: 800; line-height: 1.1; }
    .kpi-team .kpi-value { color: #0f172a; }
    .kpi-pending .kpi-value { color: #d97706; }
    .kpi-today .kpi-value { color: #7c3aed; }
    .kpi-approved .kpi-value { color: #16a34a; }
    .kpi-rejected .kpi-value { color: #dc2626; }

    .inc-tabs { display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1px; }
    .inc-tab-btn {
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
    }
    .inc-tab-btn:hover, .inc-tab-btn.active { color: var(--primary); }
    .inc-tab-btn.active { border-bottom-color: var(--primary); }
    .inc-tab-count {
        font-size: 0.72rem; font-weight: 700; padding: 0.1rem 0.5rem;
        border-radius: 9999px; background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
    }
    .inc-tab-badge-pending {
        display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 6px;
        border-radius: 9999px; background-color: #f59e0b; color: #ffffff; font-size: 0.72rem; font-weight: 700;
    }
    .inc-tab-panel { display: none; }
    .inc-tab-panel.active { display: block; }

    .table-container-card {
        background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden;
    }
    .table-header-toolbar { padding: 1.15rem 1.25rem; border-bottom: 1px solid var(--border-color); }
    .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
    .table-toolbar-title { font-size: 1.02rem; font-weight: 700; }

    .inc-mini-select {
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 8px;
        padding: 0.45rem 0.65rem; font-size: 0.82rem; color: var(--text-main); outline: none;
    }
    .inc-pagination-bar {
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;
        padding: 0.7rem 1.25rem; border-bottom: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);
    }
    .inc-pagination-bar .btn-secondary:disabled { opacity: 0.45; cursor: not-allowed; }

    .inc-filter-pill {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.3rem 0.78rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    }
    .inc-filter-pill:hover { border-color: var(--primary); color: var(--primary); }
    .inc-filter-pill.active { background-color: var(--primary); border-color: var(--primary); color: #ffffff; }
    /* Rediseño A (12-17): contador dentro de la pastilla y "Me toca" en ámbar para que resalte */
    .inc-pill-n { display: inline-block; min-width: 1.2rem; padding: 0 0.3rem; margin-left: 0.2rem; border-radius: 9999px; background: rgba(100, 116, 139, 0.15); font-size: 0.7rem; text-align: center; }
    .inc-filter-pill.active .inc-pill-n { background: rgba(255, 255, 255, 0.25); }
    .inc-pill-yo { border-color: #f59e0b; color: #92400e; background: #fef3c7; }
    .inc-pill-yo.active { background: #f59e0b; border-color: #f59e0b; color: #ffffff; }


    .search-input-box { position: relative; width: 100%; max-width: 300px; }
    .search-icon { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
    .search-input-box input {
        width: 100%; background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 8px; padding: 0.5rem 0.9rem 0.5rem 2.2rem; font-size: 0.85rem; color: var(--text-main); outline: none;
    }

    .table-responsive { width: 100%; overflow-x: auto; }
    .premium-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.86rem; }
    .premium-table th {
        background-color: var(--bg-page); color: var(--text-muted); font-weight: 600;
        padding: 0.8rem 1.1rem; border-bottom: 1px solid var(--border-color); font-size: 0.78rem; text-transform: uppercase;
    }
    .premium-table td { padding: 0.85rem 1.1rem; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
    .premium-table tr:last-child td { border-bottom: none; }
    .premium-table tr:hover td { background-color: var(--bg-card-hover); }
    .font-semibold { font-weight: 600; }
    .no-records-row { text-align: center; padding: 2.5rem !important; color: var(--text-muted); font-style: italic; }

    .th-sortable { cursor: pointer; user-select: none; white-space: nowrap; }
    .th-sortable:hover, .th-sortable.sort-active { color: var(--primary); }
    .sort-icon { font-size: 0.78rem; opacity: 0.55; margin-left: 3px; }
    .th-sortable.sort-active .sort-icon { opacity: 1; }

    .badge-inc-hoy {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.68rem; font-weight: 700; background-color: rgba(124, 58, 237, 0.12); color: #7c3aed;
    }
    .badge-inc-code {
        display: inline-flex; padding: 0.14rem 0.45rem; border-radius: 5px;
        font-size: 0.68rem; font-weight: 800; background-color: #f3e8ff; color: #7c3aed; border: 1px solid rgba(124, 58, 237, 0.25);
    }
    .badge-dias {
        display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 6px;
        font-size: 0.78rem; font-weight: 700; background-color: var(--bg-page); border: 1px solid var(--border-color);
    }
    .badge-dias-anio {
        display: inline-flex; padding: 0.22rem 0.6rem; border-radius: 9999px; font-size: 0.76rem; font-weight: 700;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .badge-dias-anio.has-days { background-color: rgba(124, 58, 237, 0.12); color: #7c3aed; border-color: rgba(124, 58, 237, 0.25); }

    .badge-emp-pend-jefe {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.69rem; font-weight: 700; background-color: rgba(245, 158, 11, 0.16); color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.4); cursor: pointer;
    }
    .badge-emp-pend-rh {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.69rem; font-weight: 700; background-color: rgba(37, 99, 235, 0.12); color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.35); cursor: pointer;
    }

    .status-badge { display: inline-flex; align-items: center; padding: 0.24rem 0.65rem; border-radius: 9999px; font-size: 0.725rem; font-weight: 700; }
    .badge-pending-req { background-color: rgba(245, 158, 11, 0.14); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.35); }
    .badge-step2 { background-color: rgba(37, 99, 235, 0.12); color: #1d4ed8; border: 1px solid rgba(37, 99, 235, 0.3); }
    .badge-ontime { background-color: rgba(22, 163, 74, 0.1); color: var(--activo); }
    .badge-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }

    .btn-primary-action {
        background-color: var(--primary); color: #ffffff; border: none; border-radius: 8px;
        padding: 0.55rem 1.15rem; font-size: 0.875rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }

    .btn-excel-export {
        background-color: #16a34a; color: #ffffff; border: none; border-radius: 8px;
        padding: 0.48rem 0.9rem; font-size: 0.8rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap;
    }
    .btn-excel-export:hover { background-color: #15803d; }

    .btn-solicitar-row {
        background-color: rgba(124, 58, 237, 0.1); color: #7c3aed; border: 1px solid rgba(124, 58, 237, 0.28);
        border-radius: 7px; padding: 0.35rem 0.75rem; font-size: 0.76rem; font-weight: 600; cursor: pointer;
    }
    .btn-solicitar-row:hover { background-color: #7c3aed; color: #ffffff; }


    /* Casilla de nómina (12-17: ahora vive en el modal del caso, una por periodo) */
    .vac-nomina-check {
        display: inline-flex; align-items: center; gap: 0.42rem; padding: 0.3rem 0.72rem; border-radius: 9999px;
        font-size: 0.74rem; font-weight: 600; cursor: pointer; user-select: none;
        background-color: rgba(245, 158, 11, 0.1); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.32);
    }
    .vac-nomina-check input { display: none; }
    .vac-nomina-box {
        width: 15px; height: 15px; border-radius: 4px; border: 1.8px solid #d97706; background-color: var(--bg-card);
        display: inline-flex; align-items: center; justify-content: center; color: transparent;
    }
    .vac-nomina-box svg { width: 10px; height: 10px; }
    .vac-nomina-check.is-checked { background-color: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.35); }
    .vac-nomina-check.is-checked .vac-nomina-box { background-color: #10b981; border-color: #10b981; color: #ffffff; }
    .vac-nomina-static {
        display: inline-flex; align-items: center; padding: 0.26rem 0.65rem; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 600; background-color: rgba(245, 158, 11, 0.1); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.28);
    }
    .vac-nomina-static.is-checked { background-color: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.3); }

    .inc-notice-box {
        background-color: rgba(124, 58, 237, 0.08); border: 1px solid rgba(124, 58, 237, 0.25); color: #5b21b6;
        padding: 0.65rem 0.85rem; border-radius: 8px; font-size: 0.8rem; line-height: 1.35;
    }
    .inc-emp-summary {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem;
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.7rem 0.85rem; text-align: center;
    }
    .inc-mini-label { display: block; font-size: 0.68rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.15rem; }

    /* Modales */
    .modal-overlay {
        position: fixed; inset: 0; background-color: rgba(0, 0, 0, 0.5); /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 1.25rem;
    }
    .modal-content {
        width: 100%; max-width: 480px; background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-lg); overflow: hidden;
    }
    .modal-header { padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; }
    .modal-header h4 { font-size: 1.05rem; font-weight: 700; }
    .btn-close-modal { background: none; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer; line-height: 1; }
    .modal-body { padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.9rem; }
    .modal-desc { font-size: 0.85rem; color: var(--text-muted); }
    .form-group-modal { display: flex; flex-direction: column; gap: 0.35rem; }
    .form-group-modal label { font-size: 0.78rem; font-weight: 600; color: var(--text-muted); }
    .form-control-modal {
        width: 100%; background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 8px; padding: 0.55rem 0.75rem; font-family: inherit; font-size: 0.875rem; color: var(--text-main); outline: none;
    }
    .form-control-modal:focus { border-color: var(--primary); }
    .error-msg-modal { font-size: 0.76rem; color: var(--baja); font-weight: 500; }
    .modal-footer { padding: 0.95rem 1.25rem; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 0.65rem; }
    .btn-secondary {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main);
        padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.825rem; font-weight: 600; cursor: pointer;
    }
    .btn-danger {
        background-color: var(--baja); color: #ffffff; border: none; padding: 0.5rem 1rem;
        border-radius: 8px; font-size: 0.825rem; font-weight: 600; cursor: pointer;
    }
    .hidden { display: none !important; }

    /* ===== FASES DEL CASO (12-17): Inicio / Extensión / Alta ===== */
    /* Rediseño A de la bandeja (12-17): UNA línea de tiempo por caso. El color del cuadro = aprobación de esa fase */
    .inc-tl { display: flex; align-items: flex-start; }
    .inc-tl-f { display: flex; flex-direction: column; align-items: center; width: 70px; text-align: center; font-size: 0.62rem; color: var(--text-muted); line-height: 1.25; }
    .inc-tl-f i {
        font-style: normal; width: 20px; height: 20px; border-radius: 5px; display: flex; align-items: center; justify-content: center;
        font-size: 0.6rem; font-weight: 800; color: #ffffff; margin-bottom: 2px; background: transparent; border: 1.5px dashed #cbd5e1;
    }
    .inc-tl-f b { color: var(--text-main); font-size: 0.66rem; }
    .inc-tl-f span { white-space: nowrap; }
    .inc-tl-f.tl-ok i { background: #10b981; border: none; }                         /* aprobado */
    .inc-tl-f.tl-rh i { background: #fff7ed; border: 2px solid #f59e0b; color: #b45309; }  /* espera RH */
    .inc-tl-f.tl-jefe i { background: #eff6ff; border: 2px solid #3b82f6; color: #1d4ed8; } /* espera VoBo jefe */
    .inc-tl-f.tl-rech i { background: #ef4444; border: none; }                       /* rechazado */
    .inc-tl-f.tl-gris i { background: #e5e7eb; border: none; color: #6b7280; }        /* sin alta registrada */
    .inc-tl-f.tl-no b { color: var(--text-muted); font-weight: 600; }                 /* todavía no pasa / no tuvo */
    .inc-tl-l { width: 16px; margin-top: 10px; border-top: 2px dashed #cbd5e1; flex-shrink: 0; }
    .inc-tl-l.llena { border-top: 2px solid #6ee7b7; }

    /* "Siguiente paso": frase de qué sigue y a quién le toca */
    .inc-paso { display: inline-block; padding: 0.22rem 0.6rem; border-radius: 8px; font-weight: 700; font-size: 0.76rem; line-height: 1.3; }
    .inc-paso.paso-yo { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .inc-paso.paso-esp { background: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color); }
    .inc-paso.paso-act { background: #dbeafe; color: #1e40af; }
    .inc-paso.paso-fin { background: #dcfce7; color: #166534; }
    .inc-paso.paso-rech { background: #fee2e2; color: #991b1b; }
    .inc-paso.paso-sinreg { background: #f3f4f6; color: #6b7280; border: 1px dashed #9ca3af; }
    .inc-paso-sub { display: block; font-size: 0.7rem; color: var(--text-muted); margin-top: 0.2rem; }
    #incapacidadesTable tr.inc-row-yo td { background: rgba(254, 243, 199, 0.35); }

    /* Botón principal (uno por fila) + menú ⋯ */
    .inc-btn-main + .inc-btn-main { margin-left: 0.3rem; } /* Ver + acción lado a lado */
    /* Pestaña Nóminas (12-18) */
    .nom-sub { font-size: 0.72rem; color: var(--text-muted); }
    /* Número de caso: solo texto (pedido 12-18). --text-main = blanco en tema oscuro, oscuro en tema claro */
    .nom-caso { color: var(--text-main); font-size: 0.82rem; font-weight: 800; white-space: nowrap; }
    .nom-emp { min-width: 230px; }
    #inc-nomina-tab .vac-nomina-check, #inc-nomina-tab .vac-nomina-static { white-space: nowrap; }
    .inc-btn-main { border: none; border-radius: 8px; padding: 0.38rem 0.8rem; font-size: 0.76rem; font-weight: 700; cursor: pointer; }
    .inc-btn-main.is-ok { background: #10b981; color: #ffffff; }
    .inc-btn-main.is-ok:hover { background: #059669; }
    .inc-btn-main.is-vobo { background: #2563eb; color: #ffffff; }
    .inc-btn-main.is-vobo:hover { background: #1d4ed8; }
    .inc-btn-main.is-sec { background: var(--bg-card); color: var(--primary); border: 1px solid rgba(37, 99, 235, 0.35); }
    .inc-btn-main.is-sec:hover { background: rgba(37, 99, 235, 0.08); }
    .inc-btn-main.is-ver { background: var(--bg-page); color: var(--text-main); border: 1px solid var(--border-color); }
    .inc-btn-main.is-ver:hover { border-color: var(--primary); color: var(--primary); }
    .inc-mas-btn { background: transparent; border: none; color: var(--text-muted); font-size: 1.15rem; line-height: 1; padding: 0.2rem 0.4rem; border-radius: 6px; cursor: pointer; vertical-align: middle; }
    .inc-mas-btn:hover { background: var(--bg-page); color: var(--text-main); }
    /* fixed: así la tabla (overflow-x) no lo corta; la posición la pone toggleIncMasMenu() */
    .inc-mas-menu {
        position: fixed; z-index: 1200; min-width: 220px; background: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 10px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15); padding: 0.3rem; text-align: left;
    }
    .inc-mas-menu button { display: block; width: 100%; text-align: left; background: none; border: none; padding: 0.5rem 0.7rem; border-radius: 7px; font-size: 0.8rem; color: var(--text-main); cursor: pointer; }
    .inc-mas-menu button:hover { background: var(--bg-page); }
    .inc-mas-menu button.is-peligro { color: #dc2626; }
    .inc-mas-menu button.is-peligro:hover { background: rgba(239, 68, 68, 0.08); }
    .caso-nomina { margin-top: 0.4rem; }

    .caso-timeline { display: flex; flex-direction: column; gap: 0.65rem; }
    .caso-fase-card {
        border: 1px solid var(--border-color); border-left: 4px solid #7c3aed; border-radius: 10px;
        padding: 0.7rem 0.85rem; background: var(--bg-page);
    }
    .caso-fase-card.is-extension { border-left-color: #2563eb; }
    .caso-fase-card.is-fin { border-left-color: var(--activo); }
    .caso-fase-card.is-rechazado { opacity: 0.65; border-left-color: var(--baja); }
    .caso-fase-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.4rem; }
    .caso-fase-title { font-weight: 700; font-size: 0.88rem; }
    .caso-fase-periodo { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem; }
    .caso-docs { display: flex; flex-direction: column; gap: 0.3rem; margin-top: 0.5rem; }
    .caso-doc { font-size: 0.76rem; display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: baseline; }
    .caso-doc a { color: var(--primary); font-weight: 600; text-decoration: none; }
    .caso-doc-meta { color: var(--text-muted); font-size: 0.7rem; }
    .caso-sin-docs { font-size: 0.74rem; color: var(--text-muted); font-style: italic; margin-top: 0.4rem; }
    .caso-subir-btn {
        margin-top: 0.45rem; background: none; border: 1px dashed var(--border-color); color: var(--primary);
        padding: 0.22rem 0.6rem; border-radius: 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;
    }
    .caso-subir-btn:hover { border-color: var(--primary); }
    .caso-bloqueo {
        font-size: 0.78rem; color: #b45309; background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 8px; padding: 0.5rem 0.7rem;
    }
    /* 12-18: rechazar la solicitud de alta del jefe */
    .btn-rechazar-alta-inc {
        background: none; color: var(--baja); border: 1px solid var(--baja); padding: 0.48rem 0.95rem;
        border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer;
    }
    .btn-finalizar-inc {
        background-color: var(--activo); color: #ffffff; border: none; padding: 0.48rem 0.95rem;
        border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer;
    }
    /* Formularios dentro de SweetAlert (extender / finalizar / subir documento) */
    .swal-inc-form { display: flex; flex-direction: column; gap: 0.45rem; text-align: left; font-size: 0.85rem; }
    .swal-inc-form label { font-size: 0.78rem; font-weight: 600; color: #64748b; margin-top: 0.3rem; }
    .swal-inc-hint { font-size: 0.76rem; color: #64748b; }
    /* SweetAlert en tema oscuro (12-19): el popup venía blanco fijo y los campos oscuros (usan variables del tema).
       Solo en esta página; el tema claro no cambia. */
    [data-theme="dark"] .swal2-popup { background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-color); }
    [data-theme="dark"] .swal2-title,
    [data-theme="dark"] .swal2-html-container { color: var(--text-main); }
    [data-theme="dark"] .swal-inc-form label,
    [data-theme="dark"] .swal-inc-hint,
    [data-theme="dark"] .swal2-input-label { color: var(--text-muted); }
    [data-theme="dark"] .swal2-input,
    [data-theme="dark"] .swal2-textarea,
    [data-theme="dark"] .swal2-select { background: var(--bg-page); color: var(--text-main); border-color: var(--border-color); }
    [data-theme="dark"] .swal2-validation-message { background: var(--bg-page); color: var(--text-main); }
    /* El icono ✓ de éxito trae pedazos blancos que tapan el fondo */
    [data-theme="dark"] .swal2-success-circular-line-left,
    [data-theme="dark"] .swal2-success-circular-line-right,
    [data-theme="dark"] .swal2-success-fix { background-color: var(--bg-card) !important; }
    .swal-inc-warn { font-size: 0.78rem; color: #b45309; }

    /* ===== RESPONSIVE MÓVIL (TARJETAS) ===== */
    @media (max-width: 768px) {
        .inc-header-card { padding: 1rem; flex-direction: column; align-items: stretch; }
        .inc-header-left { gap: 0.75rem; }
        .inc-icon-box { width: 42px; height: 42px; }
        .inc-header-left h1 { font-size: 1.1rem; }
        .inc-header-card .btn-primary-action { width: 100%; justify-content: center; }

        .inc-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; }
        .inc-kpi-card { padding: 0.8rem 0.9rem; }
        .kpi-value { font-size: 1.35rem; }

        .inc-tabs { overflow-x: auto; -webkit-overflow-scrolling: touch; gap: 0.25rem; }
        .inc-tab-btn { padding: 0.65rem 0.85rem; font-size: 0.82rem; white-space: nowrap; }

        .table-header-toolbar { padding: 0.85rem; }
        .search-input-box { max-width: 100%; width: 100%; }
        .inc-mini-select { flex: 1 1 46%; min-width: 135px; }
        .inc-pagination-bar { padding: 0.6rem 0.85rem; font-size: 0.75rem; }

        /* Convertir tablas a tarjetas limpias */
        #incEmpleadosTable, #incEmpleadosTable tbody,
        #incapacidadesTable, #incapacidadesTable tbody { display: block; width: 100%; }
        #incEmpleadosTable thead, #incapacidadesTable thead { display: none; }
        #incEmpleadosTable tbody, #incapacidadesTable tbody { padding: 0.65rem; display: flex; flex-direction: column; gap: 0.65rem; }
        #incEmpleadosTable tr.inc-emp-row,
        #incapacidadesTable tr.inc-row {
            display: flex; flex-direction: column; gap: 0.4rem;
            background: var(--bg-page); border: 1px solid var(--border-color);
            border-radius: 12px; padding: 0.8rem 0.9rem;
        }
        #incEmpleadosTable tr.inc-emp-row td,
        #incapacidadesTable tr.inc-row td {
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.35rem;
            padding: 0.2rem 0; border-bottom: none; white-space: normal !important; text-align: left !important;
        }
        #incEmpleadosTable tr.inc-emp-row td:first-child { display: none; }
        #incEmpleadosTable tr.inc-emp-row td:nth-child(4) { display: none; }
        #incEmpleadosTable tr.inc-emp-row td:nth-child(6)::before { content: "Acumulado:"; font-size: 0.73rem; color: var(--text-muted); font-weight: 600; }
        #incEmpleadosTable tr.inc-emp-row td:last-child { padding-top: 0.45rem; border-top: 1px solid var(--border-color); justify-content: flex-end; }

        /* Rediseño A (12-17): en celular la línea de tiempo va centrada y el botón principal a lo ancho */
        #incapacidadesTable tr.inc-row td:nth-child(4) { /* línea de tiempo (col. 4 desde que Caso es la 1ª) */
            justify-content: center; padding: 0.45rem 0; border-top: 1px dashed var(--border-color); border-bottom: 1px dashed var(--border-color);
        }
        #incapacidadesTable tr.inc-row td:nth-child(5) { display: none; } /* días */
        #incapacidadesTable tr.inc-row td:last-child { padding-top: 0.35rem; justify-content: flex-end; flex-wrap: nowrap; }
        #incapacidadesTable tr.inc-row td:last-child .inc-btn-main { flex: 1 1 auto; }
        .inc-tl-f { width: 64px; }
        /* El pie del modal del caso se apila */
        #incCasoModal .modal-footer > div { width: 100%; }
        #incCasoModal .modal-footer button { flex: 1 1 auto; }
    }
</style>
@endpush

@push('scripts')
<script>
    const EMPLEADOS_INC = @json($empleadosActivos);
    const EMPLEADOS_INC_MAP = {};
    EMPLEADOS_INC.forEach(e => { EMPLEADOS_INC_MAP[String(e.n_empleado)] = e; });

    // Rediseño A (12-17): filtro por grupo del caso. "Me toca" por default si hay algo que hacer
    let currentIncGrupo = @json($casos->contains(fn ($c) => $c['paso']['grupo'] === 'ME_TOCA') ? 'ME_TOCA' : 'ALL');
    let empCurrentPage = 1;
    let incSolSortState = { key: null, dir: 'asc' };
    let incEmpSortState = { col: null, dir: 'asc' };
    let currentIncHistEmpId = null;

    function escapeHtmlInc(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function switchIncTab(tabId) {
        document.querySelectorAll('.inc-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.inc-tab-btn').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabId));
        document.getElementById(tabId)?.classList.add('active');
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }

    function irASolicitudesIncEmpleado(nEmpleado) {
        switchIncTab('inc-solicitudes-tab');
        setIncGrupoFilter('ALL');
        const inp = document.getElementById('incSearch');
        if (inp) { inp.value = `#${nEmpleado}`; applyIncFilter(); }
    }

    function resetIncEmpFilters() {
        ['incEmpSearch', 'incEmpSucursalFilter', 'incEmpDeptoFilter', 'incEmpSubdeptoFilter', 'incEmpPuestoFilter', 'incEmpTipoPagoFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        empCurrentPage = 1;
        applyIncEmpTableView();
    }

    function applyIncEmpTableView() {
        const search = (document.getElementById('incEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('incEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('incEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('incEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('incEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('incEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#incEmpleadosTable tbody tr.inc-emp-row'));
        const infoEl = document.getElementById('incEmpPageInfo');
        const prevBtn = document.getElementById('incEmpPrevBtn');
        const nextBtn = document.getElementById('incEmpNextBtn');

        if (rows.length === 0) {
            if (infoEl) infoEl.textContent = 'Sin empleados para mostrar.';
            if (prevBtn) prevBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;
            return;
        }

        const matches = rows.filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (depto && row.getAttribute('data-departamento') !== depto) return false;
            if (subdepto && row.getAttribute('data-subdepartamento') !== subdepto) return false;
            if (puesto && row.getAttribute('data-puesto') !== puesto) return false;
            if (tipoPago && row.getAttribute('data-tipo-pago') !== tipoPago) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });

        const pageSizeVal = document.getElementById('incEmpPageSize')?.value || '30';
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

    // Pastillas de la bandeja. Además de las visibles, las tarjetas KPI usan:
    // PENDIENTES (Me toca + En proceso), HOY (en curso hoy) y RECHAZADAS
    function setIncGrupoFilter(grupo) {
        currentIncGrupo = grupo;
        document.querySelectorAll('.inc-filter-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-grupo') === grupo);
        });
        applyIncFilter();
    }

    function filaPasaGrupoInc(row) {
        const g = row.getAttribute('data-grupo') || '';
        switch (currentIncGrupo) {
            case 'ALL':         return true;
            case 'PENDIENTES':  return g === 'ME_TOCA' || g === 'EN_PROCESO';
            case 'HOY':         return row.getAttribute('data-hoy') === '1';
            case 'RECHAZADAS':  return row.getAttribute('data-rech') === '1';
            case 'PEND_NOMINA': return parseInt(row.getAttribute('data-nomina-pend') || '0', 10) > 0;
            default:            return g === currentIncGrupo;
        }
    }

    function applyIncFilter() {
        const search = (document.getElementById('incSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#incapacidadesTable tbody tr.inc-row');
        let visible = 0;

        rows.forEach(row => {
            const textOk = search === '' || (row.textContent || '').toLowerCase().includes(search);
            const show = filaPasaGrupoInc(row) && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const emptyFiltered = document.getElementById('inc-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visible > 0);
        }
    }

    // --- MENÚ ⋯ DE CADA FILA ---
    // El menú es position: fixed (la tabla tiene overflow-x y lo cortaría), por eso se calcula su lugar aquí
    function toggleIncMasMenu(btn, ev) {
        ev.stopPropagation();
        const menu = btn.nextElementSibling;
        const yaAbierto = !menu.classList.contains('hidden');
        cerrarIncMasMenus();
        if (yaAbierto) return;
        menu.classList.remove('hidden');
        const r = btn.getBoundingClientRect();
        const alto = menu.offsetHeight;
        const ancho = menu.offsetWidth;
        // Si no cabe abajo, se abre hacia arriba
        const top = (r.bottom + alto + 8 > window.innerHeight) ? r.top - alto - 4 : r.bottom + 4;
        menu.style.top = Math.max(8, top) + 'px';
        menu.style.left = Math.max(8, r.right - ancho) + 'px';
    }

    function cerrarIncMasMenus() {
        document.querySelectorAll('.inc-mas-menu').forEach(m => m.classList.add('hidden'));
    }
    document.addEventListener('click', cerrarIncMasMenus);
    window.addEventListener('scroll', cerrarIncMasMenus, true);
    window.addEventListener('resize', cerrarIncMasMenus);

    // --- NUEVA INCAPACIDAD ---
    function openNewIncapModal(preselectEmp = null) {
        document.getElementById('ni-emp-select').value = preselectEmp ? String(preselectEmp) : '';
        syncComboEmpleado('ni-emp-select'); // muestra en el buscador al empleado (o lo deja vacío)
        document.getElementById('ni-fecha-inicio').value = @json($hoyMx);
        document.getElementById('ni-fecha-fin').value = @json($hoyMx);
        document.getElementById('ni-total-dias').value = 1;
        const fileInp = document.getElementById('ni-archivo');
        if (fileInp) fileInp.value = '';
        document.getElementById('newIncapModal').classList.remove('hidden');
    }

    function closeNewIncapModal() {
        document.getElementById('newIncapModal')?.classList.add('hidden');
    }

    function recalcIncDays() {
        const fi = document.getElementById('ni-fecha-inicio').value;
        const ff = document.getElementById('ni-fecha-fin').value;
        if (fi && ff && ff >= fi) {
            const d1 = new Date(fi + 'T12:00:00');
            const d2 = new Date(ff + 'T12:00:00');
            const diff = Math.round((d2 - d1) / 86400000) + 1;
            document.getElementById('ni-total-dias').value = Math.max(1, diff);
        }
    }

    async function submitNewIncap(btnEl) {
        const nEmp = document.getElementById('ni-emp-select').value;
        const desc = document.getElementById('ni-tipo').value;
        const fi = document.getElementById('ni-fecha-inicio').value;
        const ff = document.getElementById('ni-fecha-fin').value;
        const dias = parseInt(document.getElementById('ni-total-dias').value || '0', 10);
        const fileInp = document.getElementById('ni-archivo');

        if (!nEmp) {
            Swal.fire({ icon: 'warning', title: 'Falta empleado', text: 'Selecciona un empleado.', confirmButtonText: 'Entendido' });
            return;
        }
        // Candado por tipo de pago (12-15): avisa y detiene si la persona es de otro grupo
        if (detenerPorTipoPago(document.getElementById('ni-emp-select').selectedOptions[0]?.dataset.tipoPago)) {
            return;
        }
        if (!fi || !ff || ff < fi) {
            Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'La fecha final debe ser igual o posterior a la inicial.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!dias || dias < 1) {
            Swal.fire({ icon: 'warning', title: 'Días inválidos', text: 'Debe ser al menos 1 día.', confirmButtonText: 'Entendido' });
            return;
        }

        const fd = new FormData();
        fd.append('n_empleado', nEmp);
        fd.append('descripcion', desc);
        fd.append('fecha_inicio', fi);
        fd.append('fecha_fin', ff);
        fd.append('total_dias', dias);
        if (fileInp && fileInp.files && fileInp.files[0]) {
            fd.append('archivo', fileInp.files[0]);
            // Fases (12-17): tipo del documento inicial (ST-7 / certificado inicial / otro)
            const tipoDoc = document.getElementById('ni-tipo-doc')?.value;
            if (tipoDoc) fd.append('tipo_documento', tipoDoc);
        }

        btnEl.disabled = true;
        const orig = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        try {
            const resp = await fetch(`{{ route('incapacidades.store') }}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                const msg = payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }

            closeNewIncapModal();
            await Swal.fire({
                icon: 'success', title: 'Solicitud enviada',
                text: payload.message || 'Queda pendiente de visto bueno.',
                confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'warning', title: 'No se pudo registrar', text: err.message || 'Error de conexión.', confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
            btnEl.textContent = orig;
        }
    }

    // --- VOBO JEFE / APROBAR RH / RECHAZAR / CHECK NÓMINA ---
    async function voboJefeInc(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Dar visto bueno de Jefe Directo?',
            text: 'La solicitud pasará a Recursos Humanos para su aprobación final.',
            showCancelButton: true, confirmButtonText: 'Sí, dar VoBo', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/vobo-jefe`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo registrar el VoBo.');
            await Swal.fire({ icon: 'success', title: 'VoBo registrado', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function approveInc(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Aprobar incapacidad?',
            text: 'Al aprobarse se reflejará automáticamente en la Matriz de Asistencia, Prenómina y Diario.',
            showCancelButton: true, confirmButtonText: 'Sí, aprobar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#10b981', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/aprobar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo aprobar.');
            await Swal.fire({ icon: 'success', title: 'Incapacidad aprobada', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#10b981' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    function openRejectIncModal(id) {
        document.getElementById('reject-inc-id').value = id;
        document.getElementById('reject-inc-reason').value = '';
        document.getElementById('reject-inc-error').classList.add('hidden');
        document.getElementById('rejectIncModal').classList.remove('hidden');
    }

    function closeRejectIncModal() {
        document.getElementById('rejectIncModal')?.classList.add('hidden');
    }

    async function submitRejectInc(btnEl) {
        const id = document.getElementById('reject-inc-id').value;
        const motivo = document.getElementById('reject-inc-reason').value.trim();
        const errEl = document.getElementById('reject-inc-error');
        if (motivo.length < 4) { errEl.classList.remove('hidden'); return; }
        errEl.classList.add('hidden');

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/rechazar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ motivo_rechazo: motivo })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo rechazar.');
            closeRejectIncModal();
            await Swal.fire({ icon: 'info', title: 'Solicitud rechazada', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function toggleIncNomina(id, checkboxEl) {
        const subido = Boolean(checkboxEl.checked);
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: subido ? '¿Confirmar subida a Nóminas?' : '¿Regresar a Pendiente de Nóminas?',
            text: subido
                ? 'Confirma que esta incapacidad ya fue capturada en el sistema de nóminas.'
                : 'Se marcará nuevamente como pendiente de subir al sistema de nóminas.',
            showCancelButton: true,
            confirmButtonText: subido ? 'Sí, ya está en Nóminas' : 'Sí, marcar pendiente',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: subido ? '#10b981' : '#d97706',
            cancelButtonColor: '#64748b'
        });

        if (!confirmRes.isConfirmed) {
            checkboxEl.checked = !subido;
            return;
        }

        const wrap = document.getElementById(`inc-nomina-wrap-${id}`);
        const row = document.getElementById(`inc-row-${id}`);
        checkboxEl.disabled = true;

        try {
            const resp = await fetch(`/incapacidades/${id}/nomina`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ subido })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo actualizar.');

            if (wrap) {
                wrap.classList.toggle('is-checked', subido);
                const lbl = wrap.querySelector('.vac-nomina-label');
                if (lbl) lbl.textContent = subido ? 'Visto por nóminas' : 'Pendiente de nóminas';
                wrap.title = subido
                    ? `Vista por nóminas: ${payload.nomina_nombre || 'Usuario'}${payload.nomina_fecha ? ' · ' + payload.nomina_fecha : ''}`
                    : 'Pendiente de subir al sistema de nóminas';
            }
            if (row) row.setAttribute('data-nomina', subido ? '1' : '0');

            Swal.fire({ toast: true, position: 'top-end', icon: subido ? 'success' : 'info', title: payload.message, showConfirmButton: false, timer: 2000 });
            casoNominaCambio = true; // al cerrar el modal se recarga para actualizar la bandeja
        } catch (err) {
            checkboxEl.checked = !subido;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    // --- HISTORIAL DEL EMPLEADO ---
    async function openIncEmpHistorialModal(nEmp) {
        currentIncHistEmpId = nEmp;
        const modal = document.getElementById('incEmpHistorialModal');
        const loader = document.getElementById('ieh-loader');
        const wrap = document.getElementById('ieh-table-wrap');
        const tbody = document.getElementById('ieh-tbody');

        const c = EMPLEADOS_INC_MAP[String(nEmp)];
        document.getElementById('ieh-nombre').textContent = c ? `#${c.n_empleado} — ${c.nombre}` : `Empleado #${nEmp}`;
        document.getElementById('ieh-meta').textContent = c ? `${c.puesto} · ${c.departamento} · ${c.sucursal}` : 'Cargando...';
        tbody.innerHTML = '';
        wrap.classList.add('hidden');
        loader.textContent = 'Cargando historial de incapacidades...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/incapacidades/empleado/${nEmp}/historial`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar el historial.');

            const emp = data.empleado;
            document.getElementById('ieh-nombre').textContent = `#${emp.n_empleado} — ${emp.nombre}`;
            document.getElementById('ieh-meta').textContent = `${emp.puesto} · ${emp.departamento} · ${emp.sucursal}`;
            document.getElementById('ieh-eventos').textContent = emp.total_eventos;
            document.getElementById('ieh-dias').textContent = emp.total_dias_aprobados;
            document.getElementById('ieh-jefe').textContent = emp.jefe_directo;

            const list = Array.isArray(data.historial) ? data.historial : [];
            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="no-records-row">Este empleado no tiene incapacidades registradas.</td></tr>`;
            } else {
                tbody.innerHTML = list.map(item => {
                    const docHtml = item.doc_url
                        ? `<a href="${escapeHtmlInc(item.doc_url)}" target="_blank" rel="noopener" style="color:var(--primary);font-weight:600;text-decoration:none;">📎 Ver</a>`
                        : `<span style="color:var(--text-muted);">—</span>`;

                    let estHtml = '';
                    if (item.estatus === 'APROBADO') {
                        estHtml = `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
                        if (item.revisado_nombre) estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);margin-top:2px;">RH: ${escapeHtmlInc(item.revisado_nombre)}</div>`;
                    } else if (item.estatus === 'RECHAZADO') {
                        estHtml = `<span class="status-badge badge-falta">✕ Rechazado</span>`;
                        if (item.motivo_rechazo) estHtml += `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlInc(item.motivo_rechazo)}"</div>`;
                    } else {
                        estHtml = item.vobo_jefe_fecha
                            ? `<span class="status-badge badge-step2">✓ Jefe OK · ⏳ RH</span>`
                            : `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
                    }

                    return `
                        <tr>
                            <td style="white-space:nowrap;"><span class="badge-inc-code">${escapeHtmlInc(item.tipo_code)}</span> ${escapeHtmlInc(item.tipo_label)}</td>
                            <td style="white-space:nowrap;font-weight:600;">${escapeHtmlInc(item.fecha_inicio)} → ${escapeHtmlInc(item.fecha_fin)}</td>
                            <td><span class="badge-dias">${item.total_dias} día(s)</span></td>
                            <td>${docHtml}</td>
                            <td>${estHtml}</td>
                        </tr>
                    `;
                }).join('');
            }
            loader.classList.add('hidden');
            wrap.classList.remove('hidden');
        } catch (err) {
            loader.textContent = '⚠️ ' + (err.message || 'Error al cargar.');
        }
    }

    function closeIncEmpHistorialModal() {
        document.getElementById('incEmpHistorialModal')?.classList.add('hidden');
    }

    function registrarIncDesdeHistorial() {
        const id = currentIncHistEmpId;
        closeIncEmpHistorialModal();
        if (id) openNewIncapModal(id);
    }

    // =====================================================================
    // FASES DEL CASO (12-17): INICIO → EXTENSIÓN (0..n) → ALTA
    // Basado en IMSS: ST-7 (inicio riesgo de trabajo), certificado subsecuente (extensión), ST-2 (alta).
    // RH (todos) y jefe directo (su gente) extienden, finalizan y suben documentos.
    // =====================================================================
    @php
        // Documentos permitidos al INICIO por tipo de incapacidad (para el select de la solicitud nueva).
        // Se arma aquí porque @json() de Blade separa por comas y no acepta expresiones largas.
        $docsInicioPorTipo = [];
        foreach (array_keys($tiposIncapacidad) as $claveTipo) {
            $docsInicioPorTipo[$claveTipo] = \App\Models\Incapacidad::documentosPermitidos($claveTipo, \App\Models\Incapacidad::FASE_INICIO);
        }
    @endphp
    const PUEDE_GESTIONAR_FASES_INC = @json(auth()->user()->can('actions.incapacidades_solicitar'));
    const PUEDE_FINALIZAR_INC = @json(auth()->user()->can('actions.incapacidades_aprobar')); // solo RH / Admin
    // 12-18: PUEDE = palomea (mismo permiso que IncapacidadController::toggleNomina).
    // VER = solo ve el estatus (RH). Sin ninguno (jefe) no se muestra nada de nómina
    const PUEDE_NOMINA_INC = @json(auth()->user()->can('actions.nomina_visto'));
    const VER_NOMINA_INC = @json(auth()->user()->can('actions.nomina_visto') || auth()->user()->can('actions.incapacidades_aprobar'));
    // Quien palomea y NO aprueba (usuario de Nóminas) abre directo la pestaña Nóminas
    const ABRIR_NOMINA_INC = @json(auth()->user()->can('actions.nomina_visto') && !auth()->user()->can('actions.incapacidades_aprobar'));
    const DOCS_INICIO_INC = @json($docsInicioPorTipo);
    const ACCEPT_DOCS_INC = '.pdf,.jpg,.jpeg,.png,.doc,.docx';
    let casoIncActual = null; // última respuesta de /incapacidades/{id}/caso

    // Fechas: se trabaja con texto ISO (aaaa-mm-dd) para no tener problemas de zona horaria
    const fmtFechaInc = iso => iso ? iso.split('-').reverse().join('/') : '';
    function isoLocalInc(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    function sumarDiasInc(iso, n) {
        const d = new Date(iso + 'T00:00:00');
        d.setDate(d.getDate() + n);
        return isoLocalInc(d);
    }
    // Días naturales contando ambos extremos (igual que el servidor)
    function diasEntreInc(desde, hasta) {
        return Math.round((new Date(hasta + 'T00:00:00') - new Date(desde + 'T00:00:00')) / 86400000) + 1;
    }

    function opcionesDocInc(permitidos) {
        return Object.entries(permitidos || {})
            .map(([clave, label]) => `<option value="${escapeHtmlInc(clave)}">${escapeHtmlInc(label)}</option>`)
            .join('');
    }

    // Solicitud nueva: el select de documento cambia según el tipo (riesgo de trabajo = ST-7)
    function actualizarTipoDocInicialInc() {
        const tipo = document.getElementById('ni-tipo')?.value;
        const sel = document.getElementById('ni-tipo-doc');
        if (!sel) return;
        sel.innerHTML = opcionesDocInc(DOCS_INICIO_INC[tipo]);
    }
    actualizarTipoDocInicialInc(); // el modal ya está en el HTML arriba de este script

    // Candado de tipo de pago en el navegador (el servidor también lo revisa)
    function casoBloqueadoPorTipoPagoInc() {
        const emp = EMPLEADOS_INC_MAP[String(casoIncActual?.caso?.n_empleado)];
        return emp ? detenerPorTipoPago(emp.tipo_pago) : false;
    }

    let casoNominaCambio = false;

    async function openIncCasoModal(id) {
        const modal = document.getElementById('incCasoModal');
        const loader = document.getElementById('caso-loader');
        document.getElementById('caso-timeline').classList.add('hidden');
        document.getElementById('caso-bloqueo').classList.add('hidden');
        document.getElementById('caso-btn-extender')?.classList.add('hidden');
        document.getElementById('caso-btn-finalizar')?.classList.add('hidden'); // ?. = no existe si no es RH
        ['caso-btn-solicitar-alta', 'caso-btn-autorizar-alta', 'caso-btn-rechazar-alta']
            .forEach(id => document.getElementById(id)?.classList.add('hidden'));
        loader.textContent = 'Cargando caso...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/incapacidades/${id}/caso`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar el caso.');
            casoIncActual = data;
            renderIncCaso(data);
            loader.classList.add('hidden');
        } catch (err) {
            loader.textContent = '⚠️ ' + (err.message || 'Error al cargar.');
        }
    }

    function closeIncCasoModal() {
        document.getElementById('incCasoModal')?.classList.add('hidden');
        // Si se marcó nómina dentro del modal, se recarga para que la bandeja (Pend. nómina) quede al día
        if (casoNominaCambio) location.reload();
    }

    function estatusBadgeInc(est) {
        if (est === 'APROBADO') return `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
        if (est === 'RECHAZADO') return `<span class="status-badge badge-falta">✕ Rechazado</span>`;
        return `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
    }

    function docsHtmlInc(docs) {
        if (!docs || docs.length === 0) return `<div class="caso-sin-docs">Sin documentos.</div>`;
        return `<div class="caso-docs">` + docs.map(d => `
            <div class="caso-doc">
                ${d.url ? `<a href="${escapeHtmlInc(d.url)}" target="_blank" rel="noopener">📎 ${escapeHtmlInc(d.tipo_label)}</a>` : `📎 ${escapeHtmlInc(d.tipo_label)}`}
                <span class="caso-doc-meta">${escapeHtmlInc(d.nombre)}${d.fecha ? ' · ' + escapeHtmlInc(d.subido_por) + ' · ' + escapeHtmlInc(d.fecha) : ''}</span>
            </div>`).join('') + `</div>`;
    }

    // Casilla "Subido a nómina" de un periodo aprobado (12-17: se movió de la bandeja al modal)
    function nominaHtmlInc(f) {
        if (f.estatus !== 'APROBADO' || !VER_NOMINA_INC) return '';
        if (!PUEDE_NOMINA_INC) {
            return `<div class="caso-nomina"><span class="vac-nomina-static ${f.subido_nomina ? 'is-checked' : ''}" title="${escapeHtmlInc(f.nomina_info)}">${f.subido_nomina ? '✓ Visto por nóminas' : '⏳ Pendiente de nóminas'}</span></div>`;
        }
        return `<div class="caso-nomina">
            <label class="vac-nomina-check ${f.subido_nomina ? 'is-checked' : ''}" id="inc-nomina-wrap-${f.id}" title="${escapeHtmlInc(f.nomina_info)}">
                <input type="checkbox" ${f.subido_nomina ? 'checked' : ''} onchange="toggleIncNomina(${f.id}, this)">
                <span class="vac-nomina-box"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg></span>
                <span class="vac-nomina-label">${f.subido_nomina ? 'Visto por nóminas' : 'Pendiente de nóminas'}</span>
            </label>
        </div>`;
    }

    function renderIncCaso(data) {
        const c = data.caso;
        const fases = data.fases || [];

        document.getElementById('caso-titulo').textContent = `#${c.n_empleado} — ${c.nombre}`;
        document.getElementById('caso-meta').textContent = `Caso #${c.id} · ${c.tipo_label}${c.riesgo_trabajo ? ' · Riesgo de trabajo' : ''}`;
        document.getElementById('caso-nota-imss').innerHTML = c.riesgo_trabajo
            ? 'Riesgo de trabajo (IMSS): <strong>inicio con ST-7</strong> → extensiones con <strong>certificado subsecuente</strong> → <strong>alta con ST-2</strong>.'
            : 'IMSS: <strong>inicio con certificado inicial</strong> → extensiones con <strong>certificado subsecuente</strong> → <strong>alta</strong> con su certificado o constancia.';
        document.getElementById('caso-dias').textContent = c.total_dias;
        document.getElementById('caso-nfases').textContent = fases.length;
        document.getElementById('caso-estado').textContent = c.finalizado ? `Alta ${c.fecha_alta}` : 'En curso';

        let nExt = 0;
        let html = fases.map(f => {
            const esExt = f.fase === 'EXTENSION';
            const titulo = esExt ? `Extensión ${++nExt}` : 'Inicio';
            const clases = ['caso-fase-card', esExt ? 'is-extension' : '', f.estatus === 'RECHAZADO' ? 'is-rechazado' : ''].join(' ');
            const puedeSubir = PUEDE_GESTIONAR_FASES_INC && f.estatus !== 'RECHAZADO';
            return `
                <div class="${clases}">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">${titulo} <span class="caso-doc-meta">#${f.id}</span></span>
                        ${estatusBadgeInc(f.estatus)}
                    </div>
                    <div class="caso-fase-periodo">${escapeHtmlInc(f.fecha_inicio)} → ${escapeHtmlInc(f.fecha_fin)} · ${f.total_dias} día(s)</div>
                    ${f.motivo_rechazo ? `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlInc(f.motivo_rechazo)}"</div>` : ''}
                    ${docsHtmlInc(f.documentos)}
                    ${nominaHtmlInc(f)}
                    ${puedeSubir ? `<button type="button" class="caso-subir-btn" onclick="subirDocIncCaso(${f.id}, '${f.fase}')">+ Subir documento</button>` : ''}
                </div>`;
        }).join('');

        // 12-18: el jefe solicitó el alta y espera a RH → tarjeta "Alta" en ámbar con lo que pidió
        if (!c.finalizado && c.alta_solicitada) {
            const a = c.alta_solicitada;
            html += `
                <div class="caso-fase-card is-fin">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">Alta <span class="caso-doc-meta">solicitada</span></span>
                        <span class="status-badge badge-pending-req">⏳ Espera RH</span>
                    </div>
                    <div class="caso-fase-periodo">Regresa a trabajar el <strong>${escapeHtmlInc(a.fecha)}</strong> · pidió ${escapeHtmlInc(a.por)}${a.en ? ' · ' + escapeHtmlInc(a.en) : ''}</div>
                    ${docsHtmlInc(c.documentos_fin)}
                    ${PUEDE_GESTIONAR_FASES_INC ? `<button type="button" class="caso-subir-btn" onclick="subirDocIncCaso(${c.id}, 'FIN')">+ Subir documento de alta</button>` : ''}
                </div>`;
        }
        // Si RH rechazó la última solicitud de alta, se muestra el motivo (el jefe puede volver a pedirla)
        if (!c.finalizado && !c.alta_solicitada && c.alta_rechazo_motivo) {
            html += `
                <div class="caso-fase-card is-rechazado">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">Alta <span class="caso-doc-meta">solicitud rechazada</span></span>
                        <span class="status-badge badge-falta">✕ Rechazada</span>
                    </div>
                    <div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlInc(c.alta_rechazo_motivo)}"</div>
                </div>`;
        }

        // Tarjeta de alta (fase FIN): solo existe cuando el caso ya se finalizó
        if (c.finalizado) {
            html += `
                <div class="caso-fase-card is-fin">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">Alta</span>
                        <span class="status-badge badge-ontime">Regresa el ${escapeHtmlInc(c.fecha_alta)}</span>
                    </div>
                    ${docsHtmlInc(c.documentos_fin)}
                    ${PUEDE_GESTIONAR_FASES_INC ? `<button type="button" class="caso-subir-btn" onclick="subirDocIncCaso(${c.id}, 'FIN')">+ Subir documento de alta</button>` : ''}
                </div>`;
        }

        const timeline = document.getElementById('caso-timeline');
        timeline.innerHTML = html;
        timeline.classList.remove('hidden');

        // Botones Extender / Finalizar, o el motivo por el que no se puede
        const bloqueo = document.getElementById('caso-bloqueo');
        // ?. porque cada botón solo existe si el usuario tiene su permiso (Finalizar = solo RH)
        document.getElementById('caso-btn-extender')?.classList.toggle('hidden', !c.puede_extender);
        // RH: con alta solicitada ve Autorizar / Rechazar; si no, su Finalizar directo de siempre
        document.getElementById('caso-btn-finalizar')?.classList.toggle('hidden', !c.puede_finalizar || !!c.alta_solicitada);
        document.getElementById('caso-btn-autorizar-alta')?.classList.toggle('hidden', !c.puede_autorizar_alta);
        document.getElementById('caso-btn-rechazar-alta')?.classList.toggle('hidden', !c.puede_autorizar_alta);
        // Jefe (no RH): Solicitar alta. RH no lo necesita, él da el alta directo
        document.getElementById('caso-btn-solicitar-alta')?.classList.toggle('hidden', !c.puede_solicitar_alta || PUEDE_FINALIZAR_INC);
        if (PUEDE_GESTIONAR_FASES_INC || PUEDE_FINALIZAR_INC) {
            let aviso = c.finalizado ? '' : (c.motivo_bloqueo || '');
            // Jefe directo: solicita extensión o alta, y RH las autoriza (12-18)
            if (!aviso && !c.finalizado && !PUEDE_FINALIZAR_INC) {
                aviso = 'Solicita la extensión o el alta; RH las autoriza. También puedes subir documentos.';
            }
            bloqueo.textContent = aviso;
            bloqueo.classList.toggle('hidden', !aviso);
        }
    }

    // Envía un FormData a extender / finalizar / documentos. recargar = true cuando cambia la bandeja
    async function enviarFaseInc(url, fd, tituloOk, recargar) {
        try {
            const resp = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo guardar.');
            }
            await Swal.fire({ icon: 'success', title: tituloOk, text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            if (recargar) {
                location.reload();
            } else {
                openIncCasoModal(casoIncActual.caso.id);
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Error de conexión.', confirmButtonText: 'Entendido' });
        }
    }

    async function extenderIncCaso() {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const c = casoIncActual.caso;
        const ini = c.siguiente_inicio; // la extensión siempre empieza el día siguiente a lo aprobado

        const res = await Swal.fire({
            title: 'Extender incapacidad',
            html: `
                <div class="swal-inc-form">
                    <div>La extensión inicia el <strong>${fmtFechaInc(ini)}</strong> (día siguiente a lo aprobado).</div>
                    <label for="sw-ext-fin">Nueva fecha de fin</label>
                    <input type="date" id="sw-ext-fin" class="form-control-modal" min="${ini}" value="${ini}">
                    <div id="sw-ext-dias" class="swal-inc-hint">1 día(s)</div>
                    <label for="sw-ext-tipo">Tipo de documento</label>
                    <select id="sw-ext-tipo" class="form-control-modal">${opcionesDocInc(c.documentos_permitidos.EXTENSION)}</select>
                    <label for="sw-ext-archivo">Documento (opcional)</label>
                    <input type="file" id="sw-ext-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                    <div class="swal-inc-hint">Pasa por el mismo flujo: VoBo del Jefe Directo y aprobación de RH.</div>
                </div>`,
            showCancelButton: true, confirmButtonText: 'Enviar extensión', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b', focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('sw-ext-fin');
                inp.addEventListener('change', () => {
                    const ok = inp.value && inp.value >= ini;
                    document.getElementById('sw-ext-dias').textContent = ok ? `${diasEntreInc(ini, inp.value)} día(s)` : '—';
                });
            },
            preConfirm: () => {
                const fin = document.getElementById('sw-ext-fin').value;
                if (!fin || fin < ini) {
                    Swal.showValidationMessage(`La fecha de fin debe ser el ${fmtFechaInc(ini)} o después.`);
                    return false;
                }
                const fd = new FormData();
                fd.append('fecha_fin', fin);
                const file = document.getElementById('sw-ext-archivo').files[0];
                if (file) {
                    fd.append('archivo', file);
                    fd.append('tipo_documento', document.getElementById('sw-ext-tipo').value);
                }
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        await enviarFaseInc(`/incapacidades/${c.id}/extender`, res.value, 'Extensión enviada', true);
    }

    async function finalizarIncCaso() {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const c = casoIncActual.caso;
        const fases = casoIncActual.fases || [];
        const minAlta = sumarDiasInc(fases[0].fecha_inicio_iso, 1); // al menos 1 día de incapacidad
        const maxAlta = c.siguiente_inicio;                          // día siguiente a lo aprobado
        const ultimoAprobado = sumarDiasInc(maxAlta, -1);

        const res = await Swal.fire({
            title: 'Finalizar incapacidad (alta)',
            html: `
                <div class="swal-inc-form">
                    <div>Lo aprobado cubre hasta el <strong>${fmtFechaInc(ultimoAprobado)}</strong>.</div>
                    <label for="sw-fin-alta">Fecha de alta (día en que regresa a trabajar)</label>
                    <input type="date" id="sw-fin-alta" class="form-control-modal" min="${minAlta}" max="${maxAlta}" value="${maxAlta}">
                    <div id="sw-fin-aviso" class="swal-inc-warn"></div>
                    <label for="sw-fin-tipo">Tipo de documento</label>
                    <select id="sw-fin-tipo" class="form-control-modal">${opcionesDocInc(c.documentos_permitidos.FIN)}</select>
                    <label for="sw-fin-archivo">Documento de alta (opcional)</label>
                    <input type="file" id="sw-fin-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                    <div class="swal-inc-hint">Después de finalizar ya no se puede extender este caso.</div>
                </div>`,
            showCancelButton: true, confirmButtonText: 'Finalizar caso', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a', cancelButtonColor: '#64748b', focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('sw-fin-alta');
                inp.addEventListener('change', () => {
                    // Si regresa antes de lo aprobado, avisar cuántos días se recortan
                    const aviso = document.getElementById('sw-fin-aviso');
                    aviso.textContent = (inp.value && inp.value < maxAlta)
                        ? `Regresa antes de lo aprobado: se recortarán ${diasEntreInc(inp.value, ultimoAprobado)} día(s).`
                        : '';
                });
            },
            preConfirm: () => {
                const alta = document.getElementById('sw-fin-alta').value;
                if (!alta || alta < minAlta || alta > maxAlta) {
                    Swal.showValidationMessage(`La fecha de alta debe estar entre el ${fmtFechaInc(minAlta)} y el ${fmtFechaInc(maxAlta)}. Si es después, primero registra una extensión.`);
                    return false;
                }
                const fd = new FormData();
                fd.append('fecha_alta', alta);
                const file = document.getElementById('sw-fin-archivo').files[0];
                if (file) {
                    fd.append('archivo', file);
                    fd.append('tipo_documento', document.getElementById('sw-fin-tipo').value);
                }
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        await enviarFaseInc(`/incapacidades/${c.id}/finalizar`, res.value, 'Caso finalizado', true);
    }

    // ===== Solicitud de alta (12-18): el jefe la pide, RH la autoriza o rechaza =====

    async function solicitarAltaIncCaso() {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const c = casoIncActual.caso;
        const fases = casoIncActual.fases || [];
        const minAlta = sumarDiasInc(fases[0].fecha_inicio_iso, 1); // al menos 1 día de incapacidad
        const maxAlta = c.siguiente_inicio;                          // día siguiente a lo aprobado
        const ultimoAprobado = sumarDiasInc(maxAlta, -1);

        const res = await Swal.fire({
            title: 'Solicitar alta',
            html: `
                <div class="swal-inc-form">
                    <div>Lo aprobado cubre hasta el <strong>${fmtFechaInc(ultimoAprobado)}</strong>.</div>
                    <label for="sw-sol-alta">¿Qué día regresa a trabajar?</label>
                    <input type="date" id="sw-sol-alta" class="form-control-modal" min="${minAlta}" max="${maxAlta}" value="${maxAlta}">
                    <div id="sw-sol-aviso" class="swal-inc-warn"></div>
                    <label for="sw-sol-tipo">Tipo de documento</label>
                    <select id="sw-sol-tipo" class="form-control-modal">${opcionesDocInc(c.documentos_permitidos.FIN)}</select>
                    <label for="sw-sol-archivo">Documento de alta (opcional)</label>
                    <input type="file" id="sw-sol-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                    <div class="swal-inc-hint">RH debe autorizarla para cerrar el caso. Si necesita más días, mejor solicita una extensión.</div>
                </div>`,
            showCancelButton: true, confirmButtonText: 'Enviar solicitud de alta', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a', cancelButtonColor: '#64748b', focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('sw-sol-alta');
                inp.addEventListener('change', () => {
                    const aviso = document.getElementById('sw-sol-aviso');
                    aviso.textContent = (inp.value && inp.value < maxAlta)
                        ? `Regresa antes de lo aprobado: al autorizarla se recortarán ${diasEntreInc(inp.value, ultimoAprobado)} día(s).`
                        : '';
                });
            },
            preConfirm: () => {
                const alta = document.getElementById('sw-sol-alta').value;
                if (!alta || alta < minAlta || alta > maxAlta) {
                    Swal.showValidationMessage(`La fecha debe estar entre el ${fmtFechaInc(minAlta)} y el ${fmtFechaInc(maxAlta)}. Si es después, solicita una extensión.`);
                    return false;
                }
                const fd = new FormData();
                fd.append('fecha_alta', alta);
                const file = document.getElementById('sw-sol-archivo').files[0];
                if (file) {
                    fd.append('archivo', file);
                    fd.append('tipo_documento', document.getElementById('sw-sol-tipo').value);
                }
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        await enviarFaseInc(`/incapacidades/${c.id}/solicitar-alta`, res.value, 'Alta solicitada', true);
    }

    // RH: desde la bandeja (botón de la fila) o desde el modal del caso
    async function autorizarAltaInc(casoId, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Autorizar el alta?',
            text: 'Se cierra el caso con la fecha que pidió el jefe. Si regresa antes de lo aprobado, se recortan los días.',
            showCancelButton: true, confirmButtonText: 'Sí, autorizar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;
        if (btnEl) btnEl.disabled = true;
        await enviarFaseInc(`/incapacidades/${casoId}/autorizar-alta`, new FormData(), 'Alta autorizada', true);
        if (btnEl) btnEl.disabled = false; // si hubo error (si salió bien, la página se recarga)
    }

    async function rechazarAltaInc(casoId) {
        const res = await Swal.fire({
            icon: 'warning', title: 'Rechazar solicitud de alta',
            input: 'textarea', inputLabel: 'Motivo (lo verá el jefe)', inputPlaceholder: 'Ej. falta el ST-2 firmado por el IMSS',
            showCancelButton: true, confirmButtonText: 'Rechazar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626', cancelButtonColor: '#64748b',
            inputValidator: (v) => (!v || v.trim().length < 4) ? 'Escribe un motivo de al menos 4 caracteres.' : undefined
        });
        if (!res.isConfirmed) return;
        const fd = new FormData();
        fd.append('motivo', res.value.trim());
        await enviarFaseInc(`/incapacidades/${casoId}/rechazar-alta`, fd, 'Solicitud de alta rechazada', true);
    }

    async function subirDocIncCaso(id, fase) {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const permitidos = casoIncActual.caso.documentos_permitidos[fase];
        const nombreFase = { INICIO: 'inicio', EXTENSION: 'extensión', FIN: 'alta' }[fase] || fase;

        const res = await Swal.fire({
            title: `Subir documento (${nombreFase})`,
            html: `
                <div class="swal-inc-form">
                    <label for="sw-doc-tipo">Tipo de documento</label>
                    <select id="sw-doc-tipo" class="form-control-modal">${opcionesDocInc(permitidos)}</select>
                    <label for="sw-doc-archivo">Archivo (PDF, JPG, PNG, DOC)</label>
                    <input type="file" id="sw-doc-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                </div>`,
            showCancelButton: true, confirmButtonText: 'Subir', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b', focusConfirm: false,
            preConfirm: () => {
                const file = document.getElementById('sw-doc-archivo').files[0];
                if (!file) {
                    Swal.showValidationMessage('Selecciona el archivo.');
                    return false;
                }
                const fd = new FormData();
                fd.append('fase', fase);
                fd.append('tipo_documento', document.getElementById('sw-doc-tipo').value);
                fd.append('archivo', file);
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        // Subir un documento no cambia la bandeja: solo se refresca el modal
        await enviarFaseInc(`/incapacidades/${id}/documentos`, res.value, 'Documento subido', false);
    }

    // --- ORDENAMIENTO Y EXCEL ---
    function sortIncSolicitudesTable(key, type, thEl) {
        const tbody = document.querySelector('#incapacidadesTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.inc-row'));
        if (!rows.length) return;
        const dir = (incSolSortState.key === key && incSolSortState.dir === 'asc') ? 'desc' : 'asc';
        incSolSortState = { key, dir };

        document.querySelectorAll('#incapacidadesTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon'); if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon'); if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const attr = `data-sort-${key}`;
        rows.sort((a, b) => {
            const va = (a.getAttribute(attr) || '').trim();
            const vb = (b.getAttribute(attr) || '').trim();
            const cmp = type === 'num' ? ((parseFloat(va) || 0) - (parseFloat(vb) || 0)) : va.localeCompare(vb, 'es', { sensitivity: 'base' });
            return dir === 'asc' ? cmp : -cmp;
        });

        const emptyFiltered = document.getElementById('inc-empty-filtered');
        rows.forEach(r => tbody.insertBefore(r, emptyFiltered || null));
        applyIncFilter();
    }

    function sortIncEmpTable(colIdx, type, thEl) {
        const tbody = document.querySelector('#incEmpleadosTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.inc-emp-row'));
        if (!rows.length) return;
        const dir = (incEmpSortState.col === colIdx && incEmpSortState.dir === 'asc') ? 'desc' : 'asc';
        incEmpSortState = { col: colIdx, dir };

        document.querySelectorAll('#incEmpleadosTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon'); if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon'); if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const map = { 0: 'data-emp', 1: 'data-nombre', 2: 'data-puesto', 3: 'data-sucursal', 5: 'data-dias-anio', 7: 'data-razon' };
        const attr = map[colIdx];
        rows.sort((a, b) => {
            const va = (a.getAttribute(attr) || '').trim();
            const vb = (b.getAttribute(attr) || '').trim();
            const cmp = type === 'num' ? ((parseFloat(va) || 0) - (parseFloat(vb) || 0)) : va.localeCompare(vb, 'es', { sensitivity: 'base' });
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(r => tbody.appendChild(r));
        empCurrentPage = 1;
        applyIncEmpTableView();
    }

    function downloadIncExcel(headers, dataRows, filename) {
        let html = '<table border="1"><thead><tr>';
        headers.forEach(h => { html += `<th style="background-color:#f1f5f9;font-weight:bold;">${escapeHtmlInc(h)}</th>`; });
        html += '</tr></thead><tbody>';
        dataRows.forEach(cols => {
            html += '<tr>';
            cols.forEach(v => { html += `<td>${escapeHtmlInc(v)}</td>`; });
            html += '</tr>';
        });
        html += '</tbody></table>';
        const link = document.createElement('a');
        link.href = 'data:application/vnd.ms-excel;charset=utf-8,\uFEFF' + encodeURIComponent(html);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Excel: UNA fila por periodo (inicio y cada extensión) de los casos visibles con el filtro actual.
    // Los datos vienen del servidor ($exportFilas) porque la tabla ahora muestra una fila por caso.
    const EXPORT_FILAS_INC = @json($exportFilas);
    function exportIncSolicitudesToExcel() {
        const visibles = new Set(
            Array.from(document.querySelectorAll('#incapacidadesTable tbody tr.inc-row'))
                .filter(r => r.style.display !== 'none')
                .map(r => parseInt(r.getAttribute('data-caso'), 10))
        );
        const filas = EXPORT_FILAS_INC.filter(f => visibles.has(f.caso));
        if (!filas.length) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay solicitudes visibles para exportar.', confirmButtonText: 'Entendido' });
            return;
        }
        const headers = ['Caso', '# EMP', 'Empleado', 'Puesto', 'Ubicación Física', 'Tipo', 'Fase', 'Fecha Inicio', 'Fecha Fin', 'Días', 'Solicitado Por', 'Estatus', 'VoBo Jefe', 'Revisión RH', 'Subido a Nóminas', 'Fecha Alta'];
        const data = filas.map(f => [
            f.caso, f.emp, f.nombre, f.puesto, f.ubicacion, f.tipo, f.fase, f.fi, f.ff, f.dias,
            f.solicitante, f.estatus, f.vobo, f.rh, f.nomina, f.alta
        ]);
        downloadIncExcel(headers, data, `Incapacidades_Solicitudes_${@json($hoyMx)}.xls`);
    }

    function exportIncPersonalToExcel() {
        const search = (document.getElementById('incEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('incEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('incEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('incEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('incEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('incEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#incEmpleadosTable tbody tr.inc-emp-row')).filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (depto && row.getAttribute('data-departamento') !== depto) return false;
            if (subdepto && row.getAttribute('data-subdepartamento') !== subdepto) return false;
            if (puesto && row.getAttribute('data-puesto') !== puesto) return false;
            if (tipoPago && row.getAttribute('data-tipo-pago') !== tipoPago) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });
        if (!rows.length) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay empleados visibles para exportar.', confirmButtonText: 'Entendido' });
            return;
        }
        const headers = ['# EMP', 'Nombre Completo', 'Razón Social', 'Puesto', 'Departamento', 'Subdepartamento', 'Ubicación Física', `Días Incapacidad ${@json($anioActual)}`];
        const data = rows.map(r => [
            r.getAttribute('data-emp'), r.getAttribute('data-nombre'), r.getAttribute('data-razon'),
            r.getAttribute('data-puesto'), r.getAttribute('data-departamento'), r.getAttribute('data-subdepartamento'),
            r.getAttribute('data-sucursal'), r.getAttribute('data-dias-anio')
        ]);
        downloadIncExcel(headers, data, `Incapacidades_Personal_${@json($hoyMx)}.xls`);
    }

    // ===================== Pestaña Nóminas (12-18) =====================
    // Filtro (Pendientes / Vistos / Todos) + buscador. Una fila por periodo: está vista o pendiente
    let nomFiltro = 'PEND';
    const normNom = (t) => (t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

    function setNomFiltro(filtro) {
        nomFiltro = filtro;
        document.querySelectorAll('[data-nomfiltro]').forEach(b => b.classList.toggle('active', b.dataset.nomfiltro === filtro));
        applyNomFilter();
    }

    function applyNomFilter() {
        const wrap = document.getElementById('nom-wrap-periodo');
        if (!wrap) return; // sin permiso nomina_visto la pestaña no existe
        const q = normNom(document.getElementById('nomSearch')?.value.trim());
        const cuenta = { PEND: 0, VISTOS: 0, ALL: 0 };
        let visibles = 0;

        wrap.querySelectorAll('.nom-row-periodo').forEach(row => {
            const pendiente = row.dataset.subido === '0';
            const pasaBusqueda = !q || normNom(row.dataset.search).includes(q);
            if (pasaBusqueda) {
                cuenta.ALL++;
                cuenta[pendiente ? 'PEND' : 'VISTOS']++;
            }
            const ver = pasaBusqueda && (nomFiltro === 'ALL' || (nomFiltro === 'PEND') === pendiente);
            row.style.display = ver ? '' : 'none';
            if (ver) visibles++;
        });

        Object.entries(cuenta).forEach(([k, n]) => {
            const el = document.getElementById(`nom-n-${k}`);
            if (el) el.textContent = n;
        });
        wrap.querySelector('.nom-empty')?.classList.toggle('hidden', visibles > 0);
    }

    // Palomea / despalomea un periodo desde la pestaña. Mismo endpoint que el check del modal
    async function toggleNominaTab(id, checkboxEl) {
        const subido = Boolean(checkboxEl.checked);
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: subido ? '¿Marcar como visto por nóminas?' : '¿Regresar a pendiente de nóminas?',
            text: subido
                ? 'Confirma que este periodo de incapacidad ya fue capturado en el sistema de nóminas.'
                : 'Se marcará nuevamente como pendiente de nóminas.',
            showCancelButton: true,
            confirmButtonText: subido ? 'Sí, ya está visto' : 'Sí, marcar pendiente',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: subido ? '#10b981' : '#d97706',
            cancelButtonColor: '#64748b'
        });
        if (!confirmRes.isConfirmed) {
            checkboxEl.checked = !subido;
            return;
        }

        checkboxEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/nomina`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ subido })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo actualizar.');

            const info = subido ? `${payload.nomina_nombre || 'Usuario'}${payload.nomina_fecha ? ' · ' + payload.nomina_fecha : ''}` : '';

            document.querySelectorAll(`[data-nom-id="${id}"]`).forEach(w => {
                w.classList.toggle('is-checked', subido);
                const inp = w.querySelector('input');
                if (inp) inp.checked = subido;
                const lbl = w.querySelector('.vac-nomina-label');
                if (lbl) lbl.textContent = subido ? 'Visto por nóminas' : 'Pendiente de nóminas';
                w.title = subido ? `Vista por nóminas: ${info}` : 'Pendiente de nóminas';
            });
            document.querySelectorAll(`[data-nom-info="${id}"]`).forEach(el => { el.textContent = info; });

            const filaPeriodo = document.querySelector(`.nom-row-periodo[data-periodo="${id}"]`);
            if (filaPeriodo) {
                filaPeriodo.dataset.subido = subido ? '1' : '0';
                const casoId = filaPeriodo.dataset.caso;
                const delta = subido ? -1 : 1;
                // La bandeja usa data-nomina-pend para su pastilla "Pend. nómina"
                const filaBandeja = document.getElementById(`inc-caso-${casoId}`);
                if (filaBandeja) filaBandeja.setAttribute('data-nomina-pend', Math.max(0, parseInt(filaBandeja.getAttribute('data-nomina-pend') || '0', 10) + delta));
            }

            const badge = document.getElementById('nom-tab-badge');
            if (badge) {
                const n = document.querySelectorAll('.nom-row-periodo[data-subido="0"]').length;
                badge.textContent = n;
                badge.classList.toggle('hidden', n === 0);
            }

            Swal.fire({ toast: true, position: 'top-end', icon: subido ? 'success' : 'info', title: payload.message, showConfirmButton: false, timer: 2000 });
            applyNomFilter();
        } catch (err) {
            checkboxEl.checked = !subido;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        const tabsValidas = ['inc-solicitudes-tab', 'inc-personal-tab', 'inc-nomina-tab'];
        if (tabsValidas.includes(urlTab) && document.getElementById(urlTab)) {
            switchIncTab(urlTab);
        } else if (ABRIR_NOMINA_INC) {
            switchIncTab('inc-nomina-tab'); // Nóminas (sin aprobar) entra directo a su pestaña
        }
        applyIncEmpTableView();
        applyIncFilter();
        applyNomFilter();
    });
</script>
@endpush

{{-- 12-23: columnas de la tabla ajustables con el puntero (ancho guardado por navegador) --}}
@push('scripts')
<script src="{{ asset('js/columnas-ajustables.js') }}?v=1"></script>
@endpush
