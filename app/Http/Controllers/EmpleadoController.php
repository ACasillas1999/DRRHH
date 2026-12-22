<?php

namespace App\Http\Controllers;

use App\Models\AsignacionProducto;
use App\Models\DocumentoBaja;
use App\Models\DocumentoGenerado;
use App\Models\DocumentoImss;
use App\Models\EmpleadoReingreso;
use App\Models\FechaLaboral;
use App\Models\HoraExtra;
use App\Models\Incapacidad;
use App\Models\LaboralEmpleado;
use App\Models\NotificacionUsuario;
use App\Models\PagoMensual;
use App\Models\Personal;
use App\Models\Puesto;
use App\Models\Responsable;
use App\Models\RutaDocumento;
use App\Models\Vacacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmpleadoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->only(['sucursal', 'sucursalFisica', 'estado', 'puesto', 'departamento', 'reingreso', 'busqueda', 'jefe', 'tipoPago']);

        $sucursales = LaboralEmpleado::query()->whereNotNull('Nomeclatura')->where('Nomeclatura', '!=', '')->distinct()->orderBy('Nomeclatura')->pluck('Nomeclatura');
        $sucursalesFisicas = LaboralEmpleado::query()->whereNotNull('Fisica')->where('Fisica', '!=', '')->distinct()->orderBy('Fisica')->pluck('Fisica');
        $estados = LaboralEmpleado::query()->whereNotNull('Estatus')->where('Estatus', '!=', '')->distinct()->orderBy('Estatus')->pluck('Estatus');
        $puestos = Puesto::query()->whereNotNull('Nombre_Puesto')->where('Nombre_Puesto', '!=', '')->distinct()->orderBy('Nombre_Puesto')->pluck('Nombre_Puesto');
        $departamentos = Puesto::query()->whereNotNull('Departamento')->where('Departamento', '!=', '')->distinct()->orderBy('Departamento')->pluck('Departamento');
        // 12-22: filtros de jefe directo (usuarios asignados como Jefe_Directo_ID) y tipo de pago
        $jefes = DB::table('laborales_empleado as le')
            ->join('usuarios as u', 'u.ID', '=', 'le.Jefe_Directo_ID')
            ->select('u.ID', 'u.Nombre')
            ->distinct()
            ->orderBy('u.Nombre')
            ->pluck('u.Nombre', 'u.ID');
        $tiposPago = LaboralEmpleado::query()->whereNotNull('Tipo_Pago')->where('Tipo_Pago', '!=', '')->distinct()->orderBy('Tipo_Pago')->pluck('Tipo_Pago');

        // Igual que el legacy (empleados.php): solo revisa el PRIMER documento de baja de cada empleado,
        // porque hace un solo fetch_assoc() sin ORDER BY (MySQL regresa primero el de menor ID).
        // Si ese primero está vacío, el estatus sale en amarillo.
        $primerDocBaja = DocumentoBaja::query()->selectRaw('MIN(ID)')->groupBy('N_Empleado');
        $pendientes = DocumentoBaja::query()
            ->whereIn('ID', $primerDocBaja)
            ->where(function ($q) {
                $q->whereNull('Ruta_Documento')->orWhere('Ruta_Documento', '');
            })
            ->pluck('N_Empleado')
            ->all();

        // Tomar únicamente la fila más reciente de fechas_laborales por empleado (evita duplicados cuando hay reingresos)
        $ultimasFechasSub = DB::table('fechas_laborales')
            ->selectRaw('N_Empleado, MAX(ID) as max_id, COUNT(*) as periodos_count')
            ->groupBy('N_Empleado');

        $query = Personal::query()
            ->join('laborales_empleado', 'laborales_empleado.N_Empleado', '=', 'personales.N_Empleado')
            ->join('puestos', 'puestos.ID', '=', 'laborales_empleado.ID_Puesto')
            ->joinSub($ultimasFechasSub, 'fl_latest', function ($join) {
                $join->on('fl_latest.N_Empleado', '=', 'personales.N_Empleado');
            })
            ->join('fechas_laborales', 'fechas_laborales.ID', '=', 'fl_latest.max_id')
            ->leftJoin('usuarios as jefe', 'jefe.ID', '=', 'laborales_empleado.Jefe_Directo_ID')
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Fisica',
                'laborales_empleado.Estatus',
                'fechas_laborales.Fecha_Ingreso',
                'fl_latest.periodos_count',
                'laborales_empleado.Tipo_Pago',
                'jefe.Nombre as Jefe_Nombre',
            ]);

        // Mapa de reingresos registrados para mostrar badge y filtrar "Solo reactivados"
        $reingresosMap = [];
        if (Schema::hasTable('empleado_reingresos')) {
            $reingresosRows = EmpleadoReingreso::query()
                ->orderByDesc('Fecha_Reingreso')
                ->orderByDesc('id')
                ->get(['N_Empleado', 'Fecha_Reingreso', 'Tipo_Reingreso', 'Usuario_Nombre']);

            foreach ($reingresosRows as $r) {
                $empId = (int) $r->N_Empleado;
                if (!isset($reingresosMap[$empId])) {
                    $reingresosMap[$empId] = [
                        'count'         => 0,
                        'ultima_fecha'  => $r->Fecha_Reingreso ? $r->Fecha_Reingreso->format('d/m/Y') : null,
                        'ultimo_tipo'   => $r->Tipo_Reingreso,
                        'usuario'       => $r->Usuario_Nombre,
                    ];
                }
                $reingresosMap[$empId]['count']++;
            }
        }

        if (!empty($filtros['sucursal'])) {
            $query->where('laborales_empleado.Nomeclatura', $filtros['sucursal']);
        }
        if (!empty($filtros['sucursalFisica'])) {
            $query->where('laborales_empleado.Fisica', $filtros['sucursalFisica']);
        }
        if (!empty($filtros['estado'])) {
            $query->where('laborales_empleado.Estatus', $filtros['estado']);
        }
        if (!empty($filtros['puesto'])) {
            $query->where('puestos.Nombre_Puesto', $filtros['puesto']);
        }
        if (!empty($filtros['departamento'])) {
            $query->where('puestos.Departamento', $filtros['departamento']);
        }
        // 'sin' = sin jefe asignado / sin tipo de pago capturado
        if (($filtros['jefe'] ?? '') === 'sin') {
            $query->whereNull('jefe.ID');
        } elseif (ctype_digit((string) ($filtros['jefe'] ?? ''))) {
            $query->where('laborales_empleado.Jefe_Directo_ID', (int) $filtros['jefe']);
        }
        if (($filtros['tipoPago'] ?? '') === 'sin') {
            $query->where(fn ($q) => $q->whereNull('laborales_empleado.Tipo_Pago')->orWhere('laborales_empleado.Tipo_Pago', ''));
        } elseif (!empty($filtros['tipoPago'])) {
            $query->where('laborales_empleado.Tipo_Pago', $filtros['tipoPago']);
        }
        if (($filtros['reingreso'] ?? '') === '1') {
            $empConReingreso = array_keys($reingresosMap);
            $query->where(function ($q) use ($empConReingreso) {
                $q->where('fl_latest.periodos_count', '>', 1);
                if (!empty($empConReingreso)) {
                    $q->orWhereIn('personales.N_Empleado', $empConReingreso);
                }
            });
        }
        if (!empty($filtros['busqueda'])) {
            $busqueda = $filtros['busqueda'];
            $query->where(function ($q) use ($busqueda) {
                $q->where('personales.N_Empleado', 'like', "%{$busqueda}%")
                    ->orWhere('personales.Nombre_Completo', 'like', "%{$busqueda}%");
            });
        }

        $empleados = $query
            ->orderBy('laborales_empleado.Estatus')
            ->orderByDesc('personales.N_Empleado')
            // Sin paginación, como el legacy: todos en una página para que ordenar y buscar abarquen a todos
            ->get();

        return view('empleados.index', compact(
            'empleados',
            'filtros',
            'sucursales',
            'sucursalesFisicas',
            'estados',
            'puestos',
            'departamentos',
            'jefes',
            'tiposPago',
            'pendientes',
            'reingresosMap'
        ));
    }

    public function show(string $n_empleado)
    {
        $empleado = Personal::where('N_Empleado', $n_empleado)->firstOrFail();
        $laboral = LaboralEmpleado::with('puesto', 'razonSocial')->where('N_Empleado', $n_empleado)->first();
        abort_if(!$laboral, 404);

        $rutaDocumento = RutaDocumento::where('N_Empleado', $n_empleado)->first();
        $fechasLaborales = FechaLaboral::where('N_Empleado', $n_empleado)->orderByDesc('Fecha_Ingreso')->get();
        // Orden por id: el legacy no usa ORDER BY y MySQL regresa los documentos en orden de inserción (ACTIVO, BAJA)
        $documentosImss = DocumentoImss::where('n_empleado', $n_empleado)->orderBy('id')->get();
        // Igual que el legacy: JOIN con productos (has) para excluir asignaciones sin producto, y orden por ID (el legacy no usa ORDER BY)
        $asignaciones = AsignacionProducto::with('producto')->has('producto')->where('N_Empleado', $n_empleado)->orderBy('ID')->get();
        // Orden por ID: el legacy no usa ORDER BY y MySQL regresa los pagos en orden de inserción (pago 1, 2, 3...)
        $pagos = PagoMensual::with('producto')->where('N_Empleado', $n_empleado)->orderBy('ID')->get();
        $vacacionesHistorial = Vacacion::where('N_Empleado', $n_empleado)->get();
        // Orden por ID: el legacy (Resumen_incapacidad.php) no usa ORDER BY y MySQL regresa en orden de inserción
        $incapacidades = Incapacidad::where('N_Empleado', $n_empleado)->orderBy('ID')->get();
        $documentosGenerados = DocumentoGenerado::where('N_Empleado', $n_empleado)->orderByDesc('Fecha_Subida')->get();

        // Horas extras del empleado (12-15): mismo contenido que el modal de historial del panel Horas Extras.
        // Solo con el permiso del módulo y con la MISMA regla que HoraExtraController::historialEmpleado:
        // quien no ve a todo el personal (p. ej. un jefe) solo ve las de su gente. null = no se muestra la tarjeta.
        $horasExtras = null;
        $usuario = auth()->user();
        if ($usuario?->can('modules.horas_extras')) {
            $permitidos = $usuario->empleadosACargoIds();
            if ($permitidos === null || in_array((int) $n_empleado, $permitidos, true)) {
                $horasExtras = HoraExtra::where('N_Empleado', $n_empleado)
                    ->orderByDesc('Fecha')
                    ->orderByDesc('id')
                    ->get();
            }
        }
        $historial = $empleado->historialCambios()->orderByDesc('Fecha_Hora')->get();
        // Orden por ID: el legacy (Manejo_De_Documentos.php) no usa ORDER BY y MySQL los regresa en orden de inserción
        $contratos = \App\Models\Contrato::where('N_Empleado', $n_empleado)->orderBy('ID')->get();
        $documentosEmpleado = $empleado->documentosEmpleado()->orderBy('Tipo_Documento')->get();
        // Igual que Doc_Laborales/index.php: LEFT JOIN con machotes para traer la ruta del machote de cada documento.
        // Solo se agrega machote_ruta; "documentos_laborales.*" evita que el ID de machotes pise el ID del documento.
        $documentosLaborales = $empleado->documentosLaborales()
            ->leftJoin('machotes', 'documentos_laborales.Tipo_Documento', '=', 'machotes.Nombre_Machote')
            ->select('documentos_laborales.*', 'machotes.Ruta_Archivo as machote_ruta')
            ->orderBy('documentos_laborales.Tipo_Documento')
            ->get();
        // Igual que Doc_BAJA/index.php: LEFT JOIN con machotes por Nombre_Documento (solo se muestran si el empleado está de BAJA)
        // Orden por ID = orden en que se insertaron al dar de baja (RENUNCIA, ENCUESTA, RATIFICACIÓN, FINIQUITO, FOLIO_BAJA)
        $documentosBaja = $empleado->documentosBaja()
            ->leftJoin('machotes', 'Documento_Baja.Nombre_Documento', '=', 'machotes.Nombre_Machote')
            ->select('Documento_Baja.*', 'machotes.Ruta_Archivo as machote_ruta')
            ->orderBy('Documento_Baja.ID')
            ->get();

        $responsable = null;
        if ($laboral->puesto) {
            $responsable = Responsable::where('Departamento', $laboral->puesto->Departamento)
                ->where('SubDepartamento', $laboral->puesto->SubDepartamento)
                ->value('Responsable');
        }

        $reingresos = Schema::hasTable('empleado_reingresos')
            ? EmpleadoReingreso::where('N_Empleado', $n_empleado)
                ->orderByDesc('Fecha_Reingreso')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('empleados.show', compact(
            'empleado',
            'laboral',
            'rutaDocumento',
            'fechasLaborales',
            'reingresos',
            'documentosImss',
            'asignaciones',
            'pagos',
            'vacacionesHistorial',
            'incapacidades',
            'horasExtras',
            'responsable',
            'documentosGenerados',
            'historial',
            'contratos',
            'documentosEmpleado',
            'documentosLaborales',
            'documentosBaja'
        ));
    }

    public function notificaciones()
    {
        $hoy = now();
        $cumpleanos = Personal::whereMonth('Fecha_Nacimiento', $hoy->month)
            ->whereDay('Fecha_Nacimiento', $hoy->day)
            ->whereHas('laboral', function($q) {
                $q->where('Estatus', 'ACTIVO');
            })
            ->select(['N_Empleado', 'Nombre_Completo', 'Fecha_Nacimiento'])
            ->get();

        $limite = now()->addDays(15);
        $contratosVencer = \App\Models\Contrato::where('F_Vence', '>=', now()->toDateString())
            ->where('F_Vence', '<=', $limite->toDateString())
            ->whereHas('personal.laboral', function($q) {
                $q->where('Estatus', 'ACTIVO');
            })
            ->with(['personal' => function($q) {
                $q->select(['N_Empleado', 'Nombre_Completo']);
            }])
            ->select(['ID', 'N_Empleado', 'Tipo_de_Contrato', 'F_Vence'])
            ->get();

        $prenominaAlertas = [];
        $user = auth()->user();
        if ($user && $user->can('modules.prenomina') && \Illuminate\Support\Facades\Schema::hasTable('prenominas')) {
            $conCorreccion = \App\Models\Prenomina::where('Estatus', \App\Models\Prenomina::ESTATUS_CORRECCION)
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get(['id', 'Titulo', 'Tipo_Pago', 'Fecha_Cierre']);
            foreach ($conCorreccion as $p) {
                $prenominaAlertas[] = [
                    'id'     => $p->id,
                    'tipo'   => 'CORRECCION',
                    'titulo' => $p->Titulo,
                    'sub'    => 'Corrección pendiente · ' . \Carbon\Carbon::parse($p->Fecha_Cierre)->format('d/m/Y'),
                    'url'    => route('prenomina.detalle', $p->id),
                ];
            }

            if (in_array($user->Rol, ['Admin', 'Nominas', 'RH'], true)) {
                $listasNomina = \App\Models\Prenomina::whereNotNull('VoBo_RH_Fecha')
                    ->whereNull('VoBo_Nomina_Fecha')
                    ->where('Estatus', '!=', \App\Models\Prenomina::ESTATUS_CERRADA)
                    ->orderByDesc('VoBo_RH_Fecha')
                    ->limit(10)
                    ->get(['id', 'Titulo', 'Tipo_Pago', 'Fecha_Cierre']);
                foreach ($listasNomina as $p) {
                    $prenominaAlertas[] = [
                        'id'     => $p->id,
                        'tipo'   => 'LISTA_NOMINA',
                        'titulo' => $p->Titulo,
                        'sub'    => 'Lista para Nóminas · ' . \Carbon\Carbon::parse($p->Fecha_Cierre)->format('d/m/Y'),
                        'url'    => route('prenomina.detalle', $p->id),
                    ];
                }
            }
        }

        // --- Alertas de Vacaciones en cadena: Jefe Directo -> RH -> Nóminas ---
        $vacacionesAlertas = [];
        if ($user) {
            $vacUrl = route('vacaciones.index', ['tab' => 'vac-solicitudes-tab']);
            $puedeTipoPago = function (?string $tipoPago) use ($user): bool {
                // Si el método existe en Usuario, respetamos su filtro Quincenal/Semanal
                if (method_exists($user, 'avisoParaTipoPago')) {
                    return $user->avisoParaTipoPago($tipoPago) === null;
                }
                return true;
            };

            // 1. Jefe Directo: solicitudes PENDIENTE de su gente sin VoBo_Jefe_Fecha
            $vacJefe = Vacacion::with(['personal.laboral'])
                ->where('Estatus', Vacacion::ESTATUS_PENDIENTE)
                ->whereNull('VoBo_Jefe_Fecha')
                ->whereHas('personal.laboral', fn ($q) => $q->where('Jefe_Directo_ID', (int) $user->ID))
                ->orderByDesc('ID')
                ->limit(15)
                ->get();

            foreach ($vacJefe as $v) {
                $tipoPago = $v->personal?->laboral?->Tipo_Pago;
                if (!$puedeTipoPago($tipoPago)) continue;
                $fi = \Carbon\Carbon::parse($v->Fecha_Inicial)->format('d/m/Y');
                $ff = \Carbon\Carbon::parse($v->Fecha_Final)->format('d/m/Y');
                $vacacionesAlertas[] = [
                    'id'     => $v->ID,
                    'etapa'  => 'JEFE',
                    'tag'    => 'VoBo Jefe',
                    'titulo' => $v->personal?->Nombre_Completo ?: 'Empleado #' . $v->N_Empleado,
                    'sub'    => "{$fi} al {$ff} ({$v->Tomadas} día(s)) · Requiere tu visto bueno",
                    'url'    => $vacUrl,
                ];
            }

            // 2. RH: roles con permiso actions.vacaciones_notificar_rh (ya tienen VoBo de Jefe o empleado sin jefe)
            if ($user->can('actions.vacaciones_notificar_rh')) {
                $vacRh = Vacacion::with(['personal.laboral'])
                    ->where('Estatus', Vacacion::ESTATUS_PENDIENTE)
                    ->where(function ($q) {
                        $q->whereNotNull('VoBo_Jefe_Fecha')
                            ->orWhereHas('personal.laboral', fn ($lq) => $lq->whereNull('Jefe_Directo_ID'));
                    })
                    ->orderByDesc('ID')
                    ->limit(15)
                    ->get();

                foreach ($vacRh as $v) {
                    $tipoPago = $v->personal?->laboral?->Tipo_Pago;
                    if (!$puedeTipoPago($tipoPago)) continue;
                    $fi = \Carbon\Carbon::parse($v->Fecha_Inicial)->format('d/m/Y');
                    $ff = \Carbon\Carbon::parse($v->Fecha_Final)->format('d/m/Y');
                    $vacacionesAlertas[] = [
                        'id'     => $v->ID,
                        'etapa'  => 'RH',
                        'tag'    => 'Aprobar RH',
                        'titulo' => $v->personal?->Nombre_Completo ?: 'Empleado #' . $v->N_Empleado,
                        'sub'    => "{$fi} al {$ff} ({$v->Tomadas} día(s)) · Lista para aprobación final de RH",
                        'url'    => $vacUrl,
                    ];
                }
            }

            // 3. Nóminas: roles con permiso actions.vacaciones_notificar_nomina (APROBADO y pendiente de subir a nómina)
            if ($user->can('actions.vacaciones_notificar_nomina')) {
                $vacNomina = Vacacion::with(['personal.laboral'])
                    ->where('Estatus', Vacacion::ESTATUS_APROBADO)
                    ->where(fn ($q) => $q->whereNull('Subido_Nomina')->orWhere('Subido_Nomina', 0))
                    ->orderByDesc('Fecha_Revision')
                    ->orderByDesc('ID')
                    ->limit(15)
                    ->get();

                foreach ($vacNomina as $v) {
                    $tipoPago = $v->personal?->laboral?->Tipo_Pago;
                    if (!$puedeTipoPago($tipoPago)) continue;
                    $fi = \Carbon\Carbon::parse($v->Fecha_Inicial)->format('d/m/Y');
                    $ff = \Carbon\Carbon::parse($v->Fecha_Final)->format('d/m/Y');
                    $vacacionesAlertas[] = [
                        'id'     => $v->ID,
                        'etapa'  => 'NOMINA',
                        'tag'    => 'Subir Nómina',
                        'titulo' => $v->personal?->Nombre_Completo ?: 'Empleado #' . $v->N_Empleado,
                        'sub'    => "{$fi} al {$ff} ({$v->Tomadas} día(s)) · Aprobada, pendiente de cargar en nómina",
                        'url'    => $vacUrl,
                    ];
                }
            }
        }

        // --- Notificaciones de seguimiento al solicitante (no leídas) ---
        $notificacionesUsuario = [];
        if ($user && Schema::hasTable('notificaciones_usuario')) {
            $notificacionesUsuario = NotificacionUsuario::where('Usuario_ID', (int) $user->ID)
                ->whereNull('Leida_At')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
                ->map(fn ($n) => [
                    'id'      => $n->id,
                    'modulo'  => $n->Modulo,
                    'tipo'    => $n->Tipo,
                    'titulo'  => $n->Titulo,
                    'mensaje' => $n->Mensaje,
                    'url'     => $n->Url ?: route('vacaciones.index', ['tab' => 'vac-solicitudes-tab']),
                    'fecha'   => $n->created_at ? $n->created_at->timezone('America/Mexico_City')->format('d/m H:i') : '',
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'cumpleanos'            => $cumpleanos,
            'contratosVencer'       => $contratosVencer,
            'prenominaAlertas'      => $prenominaAlertas,
            'vacacionesAlertas'     => $vacacionesAlertas,
            'notificacionesUsuario' => $notificacionesUsuario,
            'total'                 => $cumpleanos->count()
                + $contratosVencer->count()
                + count($prenominaAlertas)
                + count($vacacionesAlertas)
                + count($notificacionesUsuario),
        ]);
    }

    public function marcarNotificacionLeida(int $id)
    {
        if (Schema::hasTable('notificaciones_usuario')) {
            NotificacionUsuario::where('id', $id)
                ->where('Usuario_ID', (int) auth()->id())
                ->whereNull('Leida_At')
                ->update(['Leida_At' => now()]);
        }

        return response()->json(['success' => true]);
    }

    public function marcarTodasNotificacionesLeidas()
    {
        if (Schema::hasTable('notificaciones_usuario')) {
            NotificacionUsuario::where('Usuario_ID', (int) auth()->id())
                ->whereNull('Leida_At')
                ->update(['Leida_At' => now()]);
        }

        return response()->json(['success' => true]);
    }
}
