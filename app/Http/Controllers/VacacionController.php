<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Incidencia;
use App\Models\LaboralEmpleado;
use App\Models\NotificacionUsuario;
use App\Models\Personal;
use App\Models\Usuario;
use App\Models\Vacacion;
use App\Services\FormatoSolicitudVacacionService;
use App\Services\WhatsAppService;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VacacionController extends Controller
{
    use ValidaTipoPago;

    /**
     * Bandeja principal de solicitudes de vacaciones y creación de nuevas solicitudes.
     */
    public function index(): View
    {
        $hoyMx = now('America/Mexico_City')->toDateString();
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        // Empleados activos con sus días disponibles y días laborales (para cálculo automático en el modal)
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        $empleadosQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            // 12-23: nombre del jefe directo para el filtro (si el ID ya no existe en usuarios cuenta como "sin jefe")
            ->leftJoin('usuarios as jefe_dir', 'laborales_empleado.Jefe_Directo_ID', '=', 'jefe_dir.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        if ($empleadosPermitidos !== null) {
            $empleadosQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        $enVacacionesHoySet = Vacacion::where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$hoyMx])
            ->pluck('N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->flip();

        $pendientesPorEmp = Vacacion::where('Estatus', Vacacion::ESTATUS_PENDIENTE)
            ->get(['N_Empleado', 'VoBo_Jefe_Fecha'])
            ->groupBy(fn ($v) => (int) $v->N_Empleado);

        $empleadosActivos = $empleadosQuery->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Tipo_Pago', // filtro y candado por tipo de pago (12-15)
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Jefe_Directo_ID',
                'laborales_empleado.Dias_Vacaciones_Iniciales',
                'laborales_empleado.Dias_Vacaciones_Disponibles',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
                'puestos.SubDepartamento',
                'jefe_dir.ID as Jefe_Usuario_ID',
                'jefe_dir.Nombre as Jefe_Nombre',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->get()
            ->map(function ($emp) use ($diasLaboralesMap, $enVacacionesHoySet, $pendientesPorEmp) {
                $dias = AsistenciaHelper::diasLaboralesDe($emp->N_Empleado, $diasLaboralesMap);
                $nEmp = (int) $emp->N_Empleado;
                $tieneJefe = !empty($emp->Jefe_Directo_ID);

                $pendJefe = 0;
                $pendRh = 0;
                foreach (($pendientesPorEmp->get($nEmp) ?? []) as $p) {
                    if ($tieneJefe && $p->VoBo_Jefe_Fecha === null) {
                        $pendJefe++;
                    } else {
                        $pendRh++;
                    }
                }

                return [
                    'n_empleado'        => $nEmp,
                    'nombre'            => $emp->Nombre_Completo,
                    'puesto'            => $emp->Nombre_Puesto ?: '—',
                    'departamento'      => $emp->Departamento ?: '—',
                    'subdepartamento'   => $emp->SubDepartamento ?: '—',
                    'sucursal'          => $emp->Fisica ?: '—',
                    'tipo_pago'         => $emp->Tipo_Pago ?: '—', // '—' = sin capturar
                    'razon_social'      => $emp->Nomeclatura ?: '—',
                    'iniciales'         => (int) ($emp->Dias_Vacaciones_Iniciales ?? 0),
                    'disponibles'       => (int) ($emp->Dias_Vacaciones_Disponibles ?? 0),
                    'dias_laborales'    => $dias,
                    'etiqueta_dias'     => AsistenciaHelper::etiquetaDias($dias),
                    'en_vacaciones_hoy' => isset($enVacacionesHoySet[$nEmp]),
                    'pendientes_jefe'   => $pendJefe,
                    'pendientes_rh'     => $pendRh,
                    'jefe_id'           => $emp->Jefe_Usuario_ID ? (string) $emp->Jefe_Usuario_ID : 'sin', // 12-23: filtro jefe
                    'jefe_nombre'       => $emp->Jefe_Usuario_ID ? (trim((string) $emp->Jefe_Nombre) ?: "Usuario #{$emp->Jefe_Usuario_ID}") : null,
                ];
            })
            ->values();

        $sucursalesList = $empleadosActivos->pluck('sucursal')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $departamentosList = $empleadosActivos->pluck('departamento')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $subdepartamentosList = $empleadosActivos->pluck('subdepartamento')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $puestosList = $empleadosActivos->pluck('puesto')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        // Solicitudes ordenadas: PENDIENTE primero, luego más recientes por ID
        $solicitudesQuery = Vacacion::with(['personal.laboral.puesto', 'personal.laboral.jefeDirecto', 'solicitanteUsuario']);
        if ($empleadosPermitidos !== null) {
            $solicitudesQuery->whereIn('N_Empleado', $empleadosPermitidos);
        }
        $solicitudes = $solicitudesQuery
            ->orderByRaw("CASE WHEN Estatus = 'PENDIENTE' THEN 0 WHEN Estatus = 'APROBADO' THEN 1 ELSE 2 END")
            ->orderByDesc('ID')
            ->limit(500)
            ->get();

        // 12-23: lista de jefes para los filtros (Personal y Bandeja): jefes de los activos + de las solicitudes
        $jefesList = $empleadosActivos->filter(fn ($e) => $e['jefe_id'] !== 'sin')
            ->mapWithKeys(fn ($e) => [$e['jefe_id'] => $e['jefe_nombre']]);
        foreach ($solicitudes as $sol) {
            $jefeSol = $sol->personal?->laboral?->jefeDirecto;
            if ($jefeSol && !$jefesList->has((string) $jefeSol->ID)) {
                $jefesList->put((string) $jefeSol->ID, trim((string) $jefeSol->Nombre) ?: "Usuario #{$jefeSol->ID}");
            }
        }
        $jefesList = $jefesList->sort(fn ($a, $b) => strnatcasecmp($a, $b));

        $baseKpi = fn () => Vacacion::when(
            $empleadosPermitidos !== null,
            fn ($q) => $q->whereIn('N_Empleado', $empleadosPermitidos)
        );

        $kpis = [
            'pendientes'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_PENDIENTE)->count(),
            'aprobadas'         => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)->count(),
            'rechazadas'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_RECHAZADO)->count(),
            'pendientes_nomina' => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)
                ->where(fn ($q) => $q->whereNull('Subido_Nomina')->orWhere('Subido_Nomina', 0))
                ->count(),
            'en_vacaciones_hoy' => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)
                ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$hoyMx])
                ->count(),
        ];

        return view('vacaciones.index', compact(
            'empleadosActivos',
            'sucursalesList',
            'departamentosList',
            'subdepartamentosList',
            'puestosList',
            'jefesList',
            'solicitudes',
            'kpis',
            'hoyMx'
        ));
    }

    /**
     * Crea una nueva solicitud de vacaciones en estatus PENDIENTE (mismo flujo para todos los roles).
     * El saldo real del empleado NO se descuenta hasta que RH o Admin la apruebe.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'n_empleado'    => ['required', 'integer'],
            'fecha_inicial' => ['required', 'date'],
            'fecha_final'   => ['required', 'date', 'after_or_equal:fecha_inicial'],
            'tomadas'       => ['required', 'integer', 'min:1', 'max:365'],
            'concepto'      => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'n_empleado.required'        => 'Selecciona un empleado.',
            'fecha_inicial.required'     => 'Selecciona la fecha inicial.',
            'fecha_final.required'       => 'Selecciona la fecha final.',
            'fecha_final.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'tomadas.min'                => 'Debe descontar al menos 1 día de vacaciones.',
            'concepto.required'          => 'Ingresa un concepto o motivo para la solicitud.',
            'concepto.min'               => 'El concepto debe tener al menos 3 caracteres.',
        ]);

        $nEmpleado    = (int) $validated['n_empleado'];

        // Candado por tipo de pago (12-15): no se solicita para empleados de otro grupo
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }
        $fechaInicial = $validated['fecha_inicial'];
        $fechaFinal   = $validated['fecha_final'];
        $tomadas      = (int) $validated['tomadas'];

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes solicitar vacaciones para empleados de los cuales eres jefe directo.',
            ], 403);
        }

        $laboral = LaboralEmpleado::with(['personal', 'jefeDirecto'])->where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        // Evitar traslapes con vacaciones ya aprobadas o pendientes del mismo empleado
        $traslape = Vacacion::where('N_Empleado', $nEmpleado)
            ->whereIn('Estatus', [Vacacion::ESTATUS_PENDIENTE, Vacacion::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$fechaInicial, $fechaFinal])
            ->first();

        if ($traslape) {
            $fi = Carbon::parse($traslape->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($traslape->Fecha_Final)->format('d/m/Y');

            return response()->json([
                'success' => false,
                'error'   => "El empleado ya tiene una solicitud {$traslape->Estatus} que se empalma con esas fechas ({$fi} al {$ff}).",
            ], 422);
        }

        $disponibles = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $saldoProyectado = $disponibles - $tomadas;
        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        // Todas las solicitudes inician en Paso 1 sin VoBo previo (el Jefe Directo debe aprobar explícitamente igual que RH)
        $jefeDirectoId = $laboral->Jefe_Directo_ID ? (int) $laboral->Jefe_Directo_ID : null;

        $vacacion = Vacacion::create([
            'N_Empleado'       => $nEmpleado,
            'Concepto'         => trim($validated['concepto']),
            'Estatus'          => Vacacion::ESTATUS_PENDIENTE,
            'Fecha_Inicial'    => $fechaInicial,
            'Fecha_Final'      => $fechaFinal,
            'Tomadas'          => $tomadas,
            'Saldo'            => $saldoProyectado,
            'Solicitante'      => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud'  => $ahoraMx,
            'VoBo_Jefe_Por'    => null,
            'VoBo_Jefe_Nombre' => null,
            'VoBo_Jefe_Fecha'  => null,
        ]);

        // Notificación por WhatsApp (plantilla notificacion_rh_sistema: Paso 1 Jefe Directo, o directo a RH si no tiene jefe)
        $wa = app(WhatsAppService::class);
        $fiFmt = Carbon::parse($fechaInicial)->format('d/m/Y');
        $ffFmt = Carbon::parse($fechaFinal)->format('d/m/Y');
        $nombreEmp = $laboral->personal?->Nombre_Completo ?: "Empleado #{$nEmpleado}";
        $nombreSol = $user?->Nombre ?: ($user?->Username ?: 'tu jefe directo');
        $periodoTxt = "{$fiFmt} al {$ffFmt} ({$tomadas} día(s))";

        if ($jefeDirectoId !== null) {
            $jefeUser = $laboral->jefeDirecto ?: Usuario::find($jefeDirectoId);
            $wa->notifySolicitudToUser(
                $jefeUser,
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$nEmpleado})",
                $periodoTxt,
                'Pendiente de visto bueno del jefe directo',
                $user ? (int) $user->ID : null
            );
        } else {
            $wa->notifySolicitudToPermission(
                'actions.vacaciones_notificar_rh',
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$nEmpleado})",
                $periodoTxt,
                'Pendiente de aprobación final de RH',
                $laboral->Tipo_Pago,
                $user ? (int) $user->ID : null
            );
        }

        // Notificar también al empleado (Celular/Teléfono en personales) que se registró su solicitud
        $wa->notifySolicitudToEmpleado(
            $laboral->personal,
            'Vacaciones',
            $vacacion->ID,
            $periodoTxt,
            "Solicitud registrada por {$nombreSol} — En espera de autorización",
            [$user?->Telefono]
        );

        $mensaje = $jefeDirectoId !== null
            ? 'Solicitud enviada. Primero requiere el visto bueno del Jefe Directo y después la aprobación final de RH.'
            : 'Solicitud enviada. Queda pendiente de visto bueno por RH.';

        return response()->json([
            'success'  => true,
            'message'  => $mensaje,
            'vacacion' => $vacacion,
        ]);
    }

    /**
     * Paso 1: Visto bueno del Jefe Directo del empleado (pasa la solicitud a revisión de RH).
     */
    public function voboJefe(Request $request, int $id): JsonResponse
    {
        $vacacion = Vacacion::with('personal.laboral.jefeDirecto')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        if ($vacacion->VoBo_Jefe_Fecha !== null) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya cuenta con el visto bueno del Jefe Directo.'], 422);
        }

        $user = auth()->user();
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;

        if ($jefeDirectoId === null || !$user || (int) $user->ID !== $jefeDirectoId) {
            $nombreJefe = $vacacion->personal?->laboral?->jefeDirecto?->Nombre ?: 'el jefe directo asignado';

            return response()->json([
                'success' => false,
                'error'   => "Solo {$nombreJefe} puede otorgar el visto bueno de Jefe Directo para este empleado.",
            ], 403);
        }

        // 12-28: sin solicitud firmada se permite, pero el jefe debe confirmarlo (la pantalla manda sin_formato)
        $sinFormato = empty($vacacion->Archivo_Solicitud);
        if ($sinFormato && !$request->boolean('sin_formato')) {
            return response()->json([
                'success' => false,
                'error'   => 'No se ha subido la solicitud firmada. Confirma que deseas continuar sin el formato.',
            ], 422);
        }

        $ahoraMx = now('America/Mexico_City');
        $nombreRevisor = $user->Nombre ?: ($user->Username ?: 'Jefe Directo');

        $vacacion->update([
            'VoBo_Jefe_Por'    => $user->ID,
            'VoBo_Jefe_Nombre' => $nombreRevisor,
            'VoBo_Jefe_Fecha'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => "VoBo de Jefe Directo otorgado para vacaciones ({$fi} al {$ff}, {$vacacion->Tomadas} día(s))" . ($sinFormato ? ' SIN formato firmado' : '') . '. Pendiente de aprobación final de RH.',
            'Fecha_Hora' => $ahoraMx,
        ]);

        // Notificar al solicitante el avance a aprobación de RH
        $nombreEmp = $vacacion->personal?->Nombre_Completo ?: 'Empleado #' . $vacacion->N_Empleado;
        NotificacionUsuario::notificar(
            $vacacion->Solicitante ? (int) $vacacion->Solicitante : null,
            'vacaciones',
            'VOBO_JEFE',
            "VoBo de Jefe Directo — {$nombreEmp}",
            "Tu solicitud ({$fi} al {$ff}, {$vacacion->Tomadas} día(s)) recibió VoBo de {$nombreRevisor}. Pasa a aprobación de RH.",
            route('vacaciones.index', ['tab' => 'vac-solicitudes-tab']),
            (int) $vacacion->ID,
            (int) $user->ID
        );

        // WhatsApp: 1) roles de RH configurados, 2) solicitante
        $wa = app(WhatsAppService::class);
        $periodoTxt = "{$fi} al {$ff} ({$vacacion->Tomadas} día(s))";
        $wa->notifySolicitudToPermission(
            'actions.vacaciones_notificar_rh',
            'Vacaciones',
            $vacacion->ID,
            "{$nombreEmp} (#{$vacacion->N_Empleado})",
            $periodoTxt,
            "VoBo de {$nombreRevisor} listo — Pendiente de aprobación de RH",
            $vacacion->personal?->laboral?->Tipo_Pago,
            (int) $user->ID
        );
        $solUserVobo = $vacacion->Solicitante ? Usuario::find((int) $vacacion->Solicitante) : null;
        if ($solUserVobo) {
            $wa->notifySolicitudToUser(
                $solUserVobo,
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$vacacion->N_Empleado})",
                $periodoTxt,
                "Recibió VoBo de {$nombreRevisor} — Pasa a aprobación de RH",
                (int) $user->ID
            );
        }
        $wa->notifySolicitudToEmpleado(
            $vacacion->personal,
            'Vacaciones',
            $vacacion->ID,
            $periodoTxt,
            "Recibió VoBo de {$nombreRevisor} — Pasa a aprobación de RH",
            [$solUserVobo?->Telefono, $user->Telefono]
        );

        return response()->json([
            'success' => true,
            'message' => 'Visto bueno de Jefe Directo registrado. Ahora queda lista para aprobación final de RH.',
        ]);
    }

    /**
     * 12-28: descarga el formato de solicitud de vacaciones en blanco (Excel) para imprimir y firmar.
     */
    public function descargarFormato(): BinaryFileResponse
    {
        $ruta = resource_path('plantillas/Formato_Solicitud_Vacaciones.xlsx');
        abort_unless(file_exists($ruta), 404, 'No se encontró el formato de solicitud de vacaciones.');

        return response()->download($ruta, 'Formato_Solicitud_Vacaciones.xlsx');
    }

    /**
     * 12-28: formato de solicitud llenado con los datos de ESTA solicitud (mismo llenado que el kiosko).
     * Saldo antes = saldo guardado en la solicitud + sus días (Saldo es el proyectado después de tomarlas).
     */
    public function descargarSolicitudLlenada(int $id, FormatoSolicitudVacacionService $formato): BinaryFileResponse|JsonResponse
    {
        $vacacion = Vacacion::with('personal.laboral.razonSocial')->find($id);
        abort_unless($vacacion && $vacacion->personal?->laboral, 404, 'Solicitud no encontrada.');

        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }
        // Solo quien ve a ese empleado (jefe de su gente; RH/Admin ven a todos)
        $permitidos = auth()->user()?->empleadosACargoIds();
        abort_if($permitidos !== null && !in_array((int) $vacacion->N_Empleado, $permitidos, true), 403, 'No tienes acceso a este empleado.');

        $laboral = $vacacion->personal->laboral;
        $tomadas = (int) $vacacion->Tomadas;
        $diasLab = AsistenciaHelper::diasLaboralesDe((int) $vacacion->N_Empleado, AsistenciaHelper::cargarMapaDiasLaborales());
        $fechaSolicitud = $vacacion->Fecha_Solicitud
            ? Carbon::parse($vacacion->Fecha_Solicitud)
            : now('America/Mexico_City');

        $ruta = $formato->generar($formato->datosEmpleado(
            $laboral,
            Carbon::parse($vacacion->Fecha_Inicial),
            Carbon::parse($vacacion->Fecha_Final),
            $tomadas,
            (int) $vacacion->Saldo + $tomadas,
            $diasLab,
            $fechaSolicitud,
            (int) $vacacion->ID
        ));

        $nombreDescarga = 'Solicitud_Vacaciones_' . $vacacion->N_Empleado . '_' . Carbon::parse($vacacion->Fecha_Inicial)->format('Ymd') . '.xlsx';

        return response()->download($ruta, $nombreDescarga)->deleteFileAfterSend(true);
    }

    /**
     * 12-28: sube (o reemplaza) la solicitud firmada de una solicitud de vacaciones.
     * Solo el jefe directo del empleado o RH (permiso de aprobar), y solo mientras esté PENDIENTE.
     */
    public function subirSolicitud(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls', 'max:10240'],
        ], [
            'archivo.required' => 'Selecciona el archivo de la solicitud firmada.',
            'archivo.mimes'    => 'El archivo debe ser PDF, imagen (JPG/PNG) o Excel.',
            'archivo.max'      => 'El archivo no debe pesar más de 10 MB.',
        ]);

        $vacacion = Vacacion::with('personal.laboral')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Solo se puede subir el archivo mientras la solicitud está pendiente.'], 422);
        }

        $user = auth()->user();
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;
        $esSuJefe = $jefeDirectoId !== null && (int) $user->ID === $jefeDirectoId;
        if (!$esSuJefe && !$user->can('actions.vacaciones_aprobar')) {
            return response()->json(['success' => false, 'error' => 'Solo el jefe directo del empleado o RH pueden subir la solicitud firmada.'], 403);
        }

        // Nombre propio para no depender del nombre original (evita caracteres raros y choques)
        $archivo = $request->file('archivo');
        $nombre = 'solicitud_' . $vacacion->ID . '_' . now('America/Mexico_City')->format('Ymd_His') . '.' . strtolower($archivo->getClientOriginalExtension());
        $ruta = $archivo->storeAs("vacaciones/{$vacacion->ID}", $nombre, 'local');

        // Si ya había uno, se reemplaza: borrar el anterior del disco
        $anterior = $vacacion->Archivo_Solicitud;
        $vacacion->update(['Archivo_Solicitud' => $ruta]);
        if ($anterior && $anterior !== $ruta) {
            Storage::disk('local')->delete($anterior);
        }

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => ($anterior ? 'Reemplazó' : 'Subió') . " la solicitud de vacaciones firmada. Folio #{$vacacion->ID}.",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud firmada guardada.',
            'url'     => route('vacaciones.solicitud.ver', $vacacion->ID),
        ]);
    }

    /**
     * 12-28: abre / descarga la solicitud firmada que se subió.
     */
    public function verSolicitud(int $id): StreamedResponse
    {
        $vacacion = Vacacion::find($id);
        abort_unless($vacacion && $vacacion->Archivo_Solicitud, 404, 'Esta solicitud no tiene archivo.');
        abort_unless(Storage::disk('local')->exists($vacacion->Archivo_Solicitud), 404, 'No se encontró el archivo en el servidor.');

        // inline: PDF e imágenes se abren en el navegador; Excel se descarga
        return Storage::disk('local')->response($vacacion->Archivo_Solicitud, basename($vacacion->Archivo_Solicitud));
    }

    /**
     * Paso 2: Aprueba finalmente una solicitud pendiente, descuenta los días disponibles y registra en bitácora (solo RH / Admin).
     */
    public function aprobar(Request $request, int $id): JsonResponse
    {
        $vacacion = Vacacion::with('personal.laboral.jefeDirecto')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        // Si el empleado tiene Jefe Directo asignado, primero debe existir su VoBo
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;
        if ($jefeDirectoId !== null && $vacacion->VoBo_Jefe_Fecha === null) {
            $nombreJefe = $vacacion->personal?->laboral?->jefeDirecto?->Nombre ?: 'el Jefe Directo';

            return response()->json([
                'success' => false,
                'error'   => "Primero se requiere el visto bueno de {$nombreJefe} (Jefe Directo) antes de que RH pueda aprobar esta solicitud.",
            ], 422);
        }

        // 12-28: sin solicitud firmada se permite, pero RH debe confirmarlo (la pantalla manda sin_formato)
        $sinFormato = empty($vacacion->Archivo_Solicitud);
        if ($sinFormato && !$request->boolean('sin_formato')) {
            return response()->json([
                'success' => false,
                'error'   => 'No se ha subido la solicitud firmada. Confirma que deseas aprobar sin el formato.',
            ], 422);
        }

        // Verificar que no exista otra solicitud APROBADA traslapada
        $traslape = Vacacion::where('N_Empleado', $vacacion->N_Empleado)
            ->where('ID', '!=', $vacacion->ID)
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$vacacion->Fecha_Inicial, $vacacion->Fecha_Final])
            ->exists();

        if ($traslape) {
            return response()->json([
                'success' => false,
                'error'   => 'No se puede aprobar porque el empleado ya tiene vacaciones aprobadas en esas fechas.',
            ], 422);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');
        $nuevoSaldo = 0;

        DB::transaction(function () use ($vacacion, $user, $ahoraMx, $sinFormato, &$nuevoSaldo) {
            $laboral = LaboralEmpleado::where('N_Empleado', $vacacion->N_Empleado)
                ->lockForUpdate()
                ->first();

            $disponiblesActual = (int) ($laboral?->Dias_Vacaciones_Disponibles ?? 0);
            $nuevoSaldo = $disponiblesActual - (int) $vacacion->Tomadas;

            if ($laboral) {
                $laboral->update([
                    'Dias_Vacaciones_Disponibles' => $nuevoSaldo,
                ]);
            }

            $vacacion->update([
                'Estatus'         => Vacacion::ESTATUS_APROBADO,
                'Saldo'           => $nuevoSaldo,
                'Revisado_Por'    => $user?->ID,
                'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
                'Fecha_Revision'  => $ahoraMx,
            ]);

            // Desactivar faltas automáticas previas en ese rango para que no contaminen Historial/Reportes
            Incidencia::where('N_Empleado', $vacacion->N_Empleado)
                ->whereBetween('Fecha', [$vacacion->Fecha_Inicial, $vacacion->Fecha_Final])
                ->where('Incidencia_Activa', 1)
                ->where('Tipo_Incidencia', 'Falta')
                ->update(['Incidencia_Activa' => 0]);

            $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

            HistorialCambio::create([
                'Usuario_ID' => $user?->ID,
                'N_Empleado' => $vacacion->N_Empleado,
                'Cambio'     => "Vacaciones aprobadas ({$fi} al {$ff}, {$vacacion->Tomadas} día(s))" . ($sinFormato ? ' SIN formato firmado' : '') . ". Saldo restante: {$nuevoSaldo}.",
                'Fecha_Hora' => $ahoraMx,
            ]);
        });

        // Notificar al solicitante que sus vacaciones fueron aprobadas por RH
        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');
        $nombreEmp = $vacacion->personal?->Nombre_Completo ?: 'Empleado #' . $vacacion->N_Empleado;
        $nombreRh = $user?->Nombre ?: ($user?->Username ?: 'RH');
        NotificacionUsuario::notificar(
            $vacacion->Solicitante ? (int) $vacacion->Solicitante : null,
            'vacaciones',
            'APROBADO',
            "Vacaciones aprobadas — {$nombreEmp}",
            "Tu solicitud ({$fi} al {$ff}, {$vacacion->Tomadas} día(s)) fue aprobada por {$nombreRh}.",
            route('vacaciones.index', ['tab' => 'vac-solicitudes-tab']),
            (int) $vacacion->ID,
            $user ? (int) $user->ID : null
        );

        // WhatsApp: 1) roles de Nóminas configurados, 2) solicitante
        $wa = app(WhatsAppService::class);
        $periodoTxt = "{$fi} al {$ff} ({$vacacion->Tomadas} día(s))";
        $wa->notifySolicitudToPermission(
            'actions.vacaciones_notificar_nomina',
            'Vacaciones',
            $vacacion->ID,
            "{$nombreEmp} (#{$vacacion->N_Empleado})",
            $periodoTxt,
            "Aprobada por {$nombreRh} — Pendiente de cargar en Nómina",
            $vacacion->personal?->laboral?->Tipo_Pago,
            $user ? (int) $user->ID : null
        );
        $solUserAprob = $vacacion->Solicitante ? Usuario::find((int) $vacacion->Solicitante) : null;
        if ($solUserAprob) {
            $wa->notifySolicitudToUser(
                $solUserAprob,
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$vacacion->N_Empleado})",
                $periodoTxt,
                "Aprobada por {$nombreRh}",
                $user ? (int) $user->ID : null
            );
        }
        $wa->notifySolicitudToEmpleado(
            $vacacion->personal,
            'Vacaciones',
            $vacacion->ID,
            $periodoTxt,
            "Aprobada por {$nombreRh}",
            [$solUserAprob?->Telefono, $user?->Telefono]
        );

        return response()->json([
            'success'     => true,
            'message'     => "Vacaciones aprobadas y aplicadas. Saldo disponible actualizado a {$nuevoSaldo} día(s).",
            'nuevo_saldo' => $nuevoSaldo,
        ]);
    }

    /**
     * Rechaza una solicitud pendiente sin descontar días del saldo (Jefe Directo en Paso 1 o RH / Admin).
     */
    public function rechazar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motivo_rechazo' => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'motivo_rechazo.required' => 'Ingresa el motivo del rechazo.',
            'motivo_rechazo.min'      => 'El motivo del rechazo debe tener al menos 4 caracteres.',
        ]);

        $vacacion = Vacacion::with('personal.laboral')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
        $puedeAprobarRh = (bool) $user?->can('actions.vacaciones_aprobar');
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;
        $esSuJefeEnPaso1 = $jefeDirectoId !== null && $user && (int) $user->ID === $jefeDirectoId && $vacacion->VoBo_Jefe_Fecha === null;

        if (!$puedeAprobarRh && !$esSuJefeEnPaso1) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para rechazar esta solicitud en su etapa actual.',
            ], 403);
        }
        $ahoraMx = now('America/Mexico_City');
        $motivo = trim($validated['motivo_rechazo']);

        $vacacion->update([
            'Estatus'         => Vacacion::ESTATUS_RECHAZADO,
            'Motivo_Rechazo'  => $motivo,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => "Solicitud de vacaciones rechazada ({$fi} al {$ff}). Motivo: {$motivo}",
            'Fecha_Hora' => $ahoraMx,
        ]);

        // Notificar al solicitante el rechazo y motivo
        $nombreEmp = $vacacion->personal?->Nombre_Completo ?: 'Empleado #' . $vacacion->N_Empleado;
        $nombreRevisor = $user?->Nombre ?: ($user?->Username ?: 'Revisor');
        NotificacionUsuario::notificar(
            $vacacion->Solicitante ? (int) $vacacion->Solicitante : null,
            'vacaciones',
            'RECHAZADO',
            "Vacaciones rechazadas — {$nombreEmp}",
            "Tu solicitud ({$fi} al {$ff}) fue rechazada por {$nombreRevisor}. Motivo: {$motivo}",
            route('vacaciones.index', ['tab' => 'vac-solicitudes-tab']),
            (int) $vacacion->ID,
            $user ? (int) $user->ID : null
        );

        // WhatsApp al solicitante y al empleado
        $waRech = app(WhatsAppService::class);
        $periodoRech = "{$fi} al {$ff} ({$vacacion->Tomadas} día(s))";
        $solUserRech = $vacacion->Solicitante ? Usuario::find((int) $vacacion->Solicitante) : null;
        if ($solUserRech) {
            $waRech->notifySolicitudToUser(
                $solUserRech,
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$vacacion->N_Empleado})",
                $periodoRech,
                "Rechazada por {$nombreRevisor} — Motivo: {$motivo}",
                $user ? (int) $user->ID : null
            );
        }
        $waRech->notifySolicitudToEmpleado(
            $vacacion->personal,
            'Vacaciones',
            $vacacion->ID,
            $periodoRech,
            "Rechazada por {$nombreRevisor} — Motivo: {$motivo}",
            [$solUserRech?->Telefono, $user?->Telefono]
        );

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones rechazada. El saldo del empleado no fue modificado.',
        ]);
    }

    /**
     * Marca o desmarca si una solicitud APROBADA ya fue capturada en el sistema de nóminas (Admin / RH / Nóminas).
     */
    public function toggleNomina(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'subido' => ['required', 'boolean'],
        ]);

        $user = auth()->user();
        // 12-18: solo quien tenga el permiso de nómina (antes rol fijo Admin/RH/Nominas o quien aprueba)
        $puedeGestionarNomina = $user && $user->can('actions.nomina_visto');

        if (!$puedeGestionarNomina) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para marcar el visto de nóminas.',
            ], 403);
        }

        $vacacion = Vacacion::find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_APROBADO) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo las vacaciones aprobadas por Jefe Directo y RH pueden marcarse como subidas a nóminas.',
            ], 422);
        }

        $subido = (bool) $validated['subido'];
        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user->Nombre ?: ($user->Username ?: 'Usuario');

        $vacacion->update([
            'Subido_Nomina' => $subido,
            'Nomina_Por'    => $subido ? $user->ID : null,
            'Nomina_Nombre' => $subido ? $nombreUsuario : null,
            'Nomina_Fecha'  => $subido ? $ahoraMx : null,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => $subido
                ? "Vacaciones ({$fi} al {$ff}) marcadas como subidas al sistema de nóminas."
                : "Vacaciones ({$fi} al {$ff}) marcadas como pendientes de subir al sistema de nóminas.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success'       => true,
            'subido_nomina' => $subido,
            'nomina_nombre' => $subido ? $nombreUsuario : null,
            'nomina_fecha'  => $subido ? $ahoraMx->format('d/m/Y H:i') : null,
            'message'       => $subido
                ? 'Marcado como subido al sistema de nóminas.'
                : 'Marcado como pendiente en nóminas.',
        ]);
    }

    /**
     * Devuelve el historial completo de vacaciones de un empleado (para el modal al hacer clic en su fila).
     */
    public function historialEmpleado(int $nEmpleado): JsonResponse
    {
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para ver el historial de este empleado.',
            ], 403);
        }

        $personal = Personal::with(['laboral.puesto', 'laboral.jefeDirecto'])
            ->where('N_Empleado', $nEmpleado)
            ->first();

        if (!$personal) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontró el empleado #{$nEmpleado}.",
            ], 404);
        }

        $registros = Vacacion::with('solicitanteUsuario')
            ->where('N_Empleado', $nEmpleado)
            ->orderByDesc('Fecha_Inicial')
            ->orderByDesc('ID')
            ->get();

        $totalTomadasAprobadas = (int) $registros
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->sum('Tomadas');

        $historial = $registros->map(function (Vacacion $vac) {
            return [
                'id'               => $vac->ID,
                'fecha_inicial'    => $vac->Fecha_Inicial ? Carbon::parse($vac->Fecha_Inicial)->format('d/m/Y') : '—',
                'fecha_final'      => $vac->Fecha_Final ? Carbon::parse($vac->Fecha_Final)->format('d/m/Y') : '—',
                'tomadas'          => (int) $vac->Tomadas,
                'saldo'            => (int) $vac->Saldo,
                'concepto'         => $vac->Concepto ?: '—',
                'estatus'          => strtoupper((string) ($vac->Estatus ?: 'PENDIENTE')),
                'solicitante'      => $vac->solicitanteUsuario?->Nombre ?: ($vac->solicitanteUsuario?->Username ?: ($vac->Solicitante ? 'Usuario #' . $vac->Solicitante : '—')),
                'fecha_solicitud'  => $vac->Fecha_Solicitud ? $vac->Fecha_Solicitud->format('d/m/Y H:i') : '',
                'vobo_jefe_nombre' => $vac->VoBo_Jefe_Nombre ?: '',
                'vobo_jefe_fecha'  => $vac->VoBo_Jefe_Fecha ? $vac->VoBo_Jefe_Fecha->format('d/m/Y H:i') : '',
                'revisado_nombre'  => $vac->Revisado_Nombre ?: '',
                'fecha_revision'   => $vac->Fecha_Revision ? $vac->Fecha_Revision->format('d/m/Y H:i') : '',
                'motivo_rechazo'   => $vac->Motivo_Rechazo ?: '',
            ];
        })->values();

        return response()->json([
            'success'  => true,
            'empleado' => [
                'n_empleado'              => (int) $personal->N_Empleado,
                'nombre'                  => $personal->Nombre_Completo,
                'puesto'                  => $personal->laboral?->puesto?->Nombre_Puesto ?: '—',
                'departamento'            => $personal->laboral?->puesto?->Departamento ?: '—',
                'sucursal'                => $personal->laboral?->Fisica ?: '—',
                'jefe_directo'            => $personal->laboral?->jefeDirecto?->Nombre ?: 'Sin asignar',
                'iniciales'               => (int) ($personal->laboral?->Dias_Vacaciones_Iniciales ?? 0),
                'disponibles'             => (int) ($personal->laboral?->Dias_Vacaciones_Disponibles ?? 0),
                'total_tomadas_aprobadas' => $totalTomadasAprobadas,
            ],
            'historial' => $historial,
        ]);
    }

    /**
     * Permite a RH / Admin ajustar manualmente los Días Iniciales y Días Disponibles de vacaciones de un empleado,
     * dejando registro auditable en el Historial de Cambios.
     */
    public function ajustarDias(Request $request, int $nEmpleado): JsonResponse
    {
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'dias_iniciales'   => ['required', 'integer', 'min:0', 'max:365'],
            'dias_disponibles' => ['required', 'integer', 'min:-365', 'max:365'],
            'motivo'           => ['required', 'string', 'min:4', 'max:500'],
        ], [
            'dias_iniciales.required'   => 'Ingresa los días iniciales.',
            'dias_iniciales.min'        => 'Los días iniciales no pueden ser negativos.',
            'dias_disponibles.required' => 'Ingresa los días disponibles.',
            'motivo.required'           => 'Indica el motivo del ajuste.',
            'motivo.min'                => 'El motivo debe tener al menos 4 caracteres.',
        ]);

        $laboral = LaboralEmpleado::with(['personal', 'jefeDirecto'])->where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        $iniAntes  = (int) ($laboral->Dias_Vacaciones_Iniciales ?? 0);
        $dispAntes = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $iniNuevo  = (int) $validated['dias_iniciales'];
        $dispNuevo = (int) $validated['dias_disponibles'];
        $motivo    = trim($validated['motivo']);

        if ($iniAntes === $iniNuevo && $dispAntes === $dispNuevo) {
            return response()->json([
                'success' => false,
                'error'   => 'No hay cambios en los días capturados respecto al saldo actual.',
            ], 422);
        }

        $laboral->update([
            'Dias_Vacaciones_Iniciales'   => $iniNuevo,
            'Dias_Vacaciones_Disponibles' => $dispNuevo,
        ]);

        $user = auth()->user();
        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $nEmpleado,
            'Cambio'     => "Ajuste manual de vacaciones: Iniciales {$iniAntes} → {$iniNuevo}, Disponibles {$dispAntes} → {$dispNuevo}. Motivo: {$motivo}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'          => true,
            'dias_iniciales'   => $iniNuevo,
            'dias_disponibles' => $dispNuevo,
            'message'          => "Días de vacaciones actualizados (Iniciales: {$iniNuevo}, Disponibles: {$dispNuevo}).",
        ]);
    }

    /**
     * Vacaciones globales (12-21, migrado de legacy Restar_Vacaciones_Globales.php / Aplicar_Cambios_VG.php).
     * Aplica el MISMO periodo a varios empleados a la vez: queda APROBADO directo (sin VoBo) y se descuenta del saldo.
     * Decisiones del usuario: días = todos menos domingos, igual para todos (como legacy); si el empleado ya tiene
     * vacaciones PENDIENTES/APROBADAS que se empalman se SALTA y se avisa; el saldo negativo se permite.
     * Con `simular` = true solo regresa la vista previa (mismas reglas, sin guardar nada).
     */
    public function aplicarGlobales(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empleados'     => ['required', 'array', 'min:1', 'max:2000'],
            'empleados.*'   => ['integer'],
            'concepto'      => ['required', 'string', 'min:3', 'max:500'],
            'fecha_inicial' => ['required', 'date'],
            'fecha_final'   => ['required', 'date', 'after_or_equal:fecha_inicial'],
            'simular'       => ['nullable', 'boolean'],
        ], [
            'empleados.required'         => 'Selecciona al menos un empleado.',
            'concepto.required'          => 'Ingresa un concepto.',
            'concepto.min'               => 'El concepto debe tener al menos 3 caracteres.',
            'fecha_inicial.required'     => 'Selecciona la fecha inicial.',
            'fecha_final.required'       => 'Selecciona la fecha final.',
            'fecha_final.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
        ]);

        $fechaInicial = Carbon::parse($validated['fecha_inicial'])->toDateString();
        $fechaFinal   = Carbon::parse($validated['fecha_final'])->toDateString();
        $simular      = (bool) ($validated['simular'] ?? false);

        // Días a descontar: todos los días del rango menos domingos (igual que el legacy), mismo número para todos
        $tomadas = 0;
        for ($d = Carbon::parse($fechaInicial); $d->lte(Carbon::parse($fechaFinal)); $d->addDay()) {
            if (!$d->isSunday()) {
                $tomadas++;
            }
        }
        if ($tomadas < 1) {
            return response()->json(['success' => false, 'error' => 'El periodo no tiene días a descontar (solo domingo).'], 422);
        }

        $user = auth()->user();
        $empleadosPermitidos = $user?->empleadosACargoIds();
        $nums = collect($validated['empleados'])->map(fn ($n) => (int) $n)->unique()->values();

        $laborales = LaboralEmpleado::with('personal')->whereIn('N_Empleado', $nums)->get()->keyBy(fn ($l) => (int) $l->N_Empleado);

        // Empleados que ya tienen vacaciones PENDIENTES o APROBADAS que se empalman con el periodo
        $traslapes = Vacacion::whereIn('N_Empleado', $nums)
            ->whereIn('Estatus', [Vacacion::ESTATUS_PENDIENTE, Vacacion::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$fechaInicial, $fechaFinal])
            ->get()
            ->groupBy(fn ($v) => (int) $v->N_Empleado);

        $aplicar = [];
        $saltados = [];
        foreach ($nums as $nEmp) {
            $laboral = $laborales->get($nEmp);
            $nombre = $laboral?->personal?->Nombre_Completo ?: "Empleado #{$nEmp}";

            if (!$laboral || strtoupper((string) $laboral->Estatus) !== 'ACTIVO') {
                $saltados[] = ['n_empleado' => $nEmp, 'nombre' => $nombre, 'motivo' => 'No está activo.'];
                continue;
            }
            if ($empleadosPermitidos !== null && !in_array($nEmp, $empleadosPermitidos, true)) {
                $saltados[] = ['n_empleado' => $nEmp, 'nombre' => $nombre, 'motivo' => 'No está a tu cargo.'];
                continue;
            }
            // Candado por tipo de pago (12-15)
            if ($aviso = $user?->avisoParaTipoPago($laboral->Tipo_Pago)) {
                $saltados[] = ['n_empleado' => $nEmp, 'nombre' => $nombre, 'motivo' => $aviso];
                continue;
            }
            if ($t = $traslapes->get($nEmp)?->first()) {
                $saltados[] = [
                    'n_empleado' => $nEmp,
                    'nombre'     => $nombre,
                    'motivo'     => 'Ya tiene vacaciones ' . $t->Estatus . ' del '
                        . Carbon::parse($t->Fecha_Inicial)->format('d/m/Y') . ' al ' . Carbon::parse($t->Fecha_Final)->format('d/m/Y') . '.',
                ];
                continue;
            }

            $disp = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
            $aplicar[] = ['n_empleado' => $nEmp, 'nombre' => $nombre, 'disponibles' => $disp, 'saldo' => $disp - $tomadas];
        }

        if ($simular) {
            return response()->json([
                'success'  => true,
                'tomadas'  => $tomadas,
                'aplicar'  => $aplicar,
                'saltados' => $saltados,
            ]);
        }

        if (empty($aplicar)) {
            return response()->json([
                'success'  => false,
                'error'    => 'Ningún empleado seleccionado se puede aplicar.',
                'saltados' => $saltados,
            ], 422);
        }

        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');
        $concepto = trim($validated['concepto']);
        $fi = Carbon::parse($fechaInicial)->format('d/m/Y');
        $ff = Carbon::parse($fechaFinal)->format('d/m/Y');
        $aplicados = [];

        // Todo o nada: si algo falla, no se aplica a nadie
        DB::transaction(function () use ($aplicar, $tomadas, $concepto, $fechaInicial, $fechaFinal, $fi, $ff, $user, $nombreUsuario, $ahoraMx, &$aplicados) {
            foreach ($aplicar as $item) {
                $nEmp = $item['n_empleado'];
                // Se relee el saldo con candado por si cambió entre la vista previa y el aplicar
                $laboral = LaboralEmpleado::where('N_Empleado', $nEmp)->lockForUpdate()->first();
                $nuevoSaldo = (int) ($laboral?->Dias_Vacaciones_Disponibles ?? 0) - $tomadas;

                $laboral?->update(['Dias_Vacaciones_Disponibles' => $nuevoSaldo]);

                Vacacion::create([
                    'N_Empleado'      => $nEmp,
                    'Concepto'        => $concepto,
                    'Estatus'         => Vacacion::ESTATUS_APROBADO,
                    'Fecha_Inicial'   => $fechaInicial,
                    'Fecha_Final'     => $fechaFinal,
                    'Tomadas'         => $tomadas,
                    'Saldo'           => $nuevoSaldo,
                    'Solicitante'     => (string) ($user?->ID ?? '0'),
                    'Fecha_Solicitud' => $ahoraMx,
                    'Revisado_Por'    => $user?->ID,
                    'Revisado_Nombre' => $nombreUsuario,
                    'Fecha_Revision'  => $ahoraMx,
                ]);

                // Igual que aprobar(): desactivar faltas automáticas previas en ese rango
                Incidencia::where('N_Empleado', $nEmp)
                    ->whereBetween('Fecha', [$fechaInicial, $fechaFinal])
                    ->where('Incidencia_Activa', 1)
                    ->where('Tipo_Incidencia', 'Falta')
                    ->update(['Incidencia_Activa' => 0]);

                HistorialCambio::create([
                    'Usuario_ID' => $user?->ID,
                    'N_Empleado' => $nEmp,
                    'Cambio'     => "Vacaciones globales aplicadas por {$nombreUsuario}: {$concepto} ({$fi} al {$ff}, {$tomadas} día(s)). Saldo restante: {$nuevoSaldo}.",
                    'Fecha_Hora' => $ahoraMx,
                ]);

                $aplicados[] = ['n_empleado' => $nEmp, 'nombre' => $item['nombre'], 'saldo' => $nuevoSaldo];
            }
        });

        return response()->json([
            'success'   => true,
            'tomadas'   => $tomadas,
            'aplicados' => $aplicados,
            'saltados'  => $saltados,
            'message'   => count($aplicados) . " empleado(s) con vacaciones aplicadas ({$fi} al {$ff}, {$tomadas} día(s))"
                . (count($saltados) ? '; ' . count($saltados) . ' saltado(s).' : '.'),
        ]);
    }
}
