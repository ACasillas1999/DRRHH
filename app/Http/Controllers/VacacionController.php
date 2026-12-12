<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Models\Vacacion;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VacacionController extends Controller
{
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

        $empleadosActivos = $empleadosQuery->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Dias_Vacaciones_Iniciales',
                'laborales_empleado.Dias_Vacaciones_Disponibles',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->get()
            ->map(function ($emp) use ($diasLaboralesMap, $enVacacionesHoySet) {
                $dias = AsistenciaHelper::diasLaboralesDe($emp->N_Empleado, $diasLaboralesMap);
                $nEmp = (int) $emp->N_Empleado;

                return [
                    'n_empleado'        => $nEmp,
                    'nombre'            => $emp->Nombre_Completo,
                    'puesto'            => $emp->Nombre_Puesto ?: '—',
                    'departamento'      => $emp->Departamento ?: '—',
                    'sucursal'          => $emp->Fisica ?: '—',
                    'razon_social'      => $emp->Nomeclatura ?: '—',
                    'iniciales'         => (int) ($emp->Dias_Vacaciones_Iniciales ?? 0),
                    'disponibles'       => (int) ($emp->Dias_Vacaciones_Disponibles ?? 0),
                    'dias_laborales'    => $dias,
                    'etiqueta_dias'     => AsistenciaHelper::etiquetaDias($dias),
                    'en_vacaciones_hoy' => isset($enVacacionesHoySet[$nEmp]),
                ];
            })
            ->values();

        $sucursalesList = $empleadosActivos->pluck('sucursal')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()
            ->sort()
            ->values();

        // Solicitudes ordenadas: PENDIENTE primero, luego más recientes por ID
        $solicitudesQuery = Vacacion::with(['personal.laboral.puesto', 'solicitanteUsuario']);
        if ($empleadosPermitidos !== null) {
            $solicitudesQuery->whereIn('N_Empleado', $empleadosPermitidos);
        }
        $solicitudes = $solicitudesQuery
            ->orderByRaw("CASE WHEN Estatus = 'PENDIENTE' THEN 0 WHEN Estatus = 'APROBADO' THEN 1 ELSE 2 END")
            ->orderByDesc('ID')
            ->limit(500)
            ->get();

        $baseKpi = fn () => Vacacion::when(
            $empleadosPermitidos !== null,
            fn ($q) => $q->whereIn('N_Empleado', $empleadosPermitidos)
        );

        $kpis = [
            'pendientes'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_PENDIENTE)->count(),
            'aprobadas'         => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)->count(),
            'rechazadas'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_RECHAZADO)->count(),
            'en_vacaciones_hoy' => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)
                ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$hoyMx])
                ->count(),
        ];

        return view('vacaciones.index', compact('empleadosActivos', 'sucursalesList', 'solicitudes', 'kpis', 'hoyMx'));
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

        $laboral = LaboralEmpleado::where('N_Empleado', $nEmpleado)->first();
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

        $vacacion = Vacacion::create([
            'N_Empleado'      => $nEmpleado,
            'Concepto'        => trim($validated['concepto']),
            'Estatus'         => Vacacion::ESTATUS_PENDIENTE,
            'Fecha_Inicial'   => $fechaInicial,
            'Fecha_Final'     => $fechaFinal,
            'Tomadas'         => $tomadas,
            'Saldo'           => $saldoProyectado,
            'Solicitante'     => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Solicitud de vacaciones enviada. Queda pendiente de visto bueno por RH o Admin.',
            'vacacion' => $vacacion,
        ]);
    }

    /**
     * Aprueba una solicitud pendiente, descuenta los días disponibles y registra en bitácora (solo RH / Admin).
     */
    public function aprobar(Request $request, int $id): JsonResponse
    {
        $vacacion = Vacacion::find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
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

        DB::transaction(function () use ($vacacion, $user, $ahoraMx, &$nuevoSaldo) {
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

            $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

            HistorialCambio::create([
                'Usuario_ID' => $user?->ID,
                'N_Empleado' => $vacacion->N_Empleado,
                'Cambio'     => "Vacaciones aprobadas ({$fi} al {$ff}, {$vacacion->Tomadas} día(s)). Saldo restante: {$nuevoSaldo}.",
                'Fecha_Hora' => $ahoraMx,
            ]);
        });

        return response()->json([
            'success'     => true,
            'message'     => "Vacaciones aprobadas y aplicadas. Saldo disponible actualizado a {$nuevoSaldo} día(s).",
            'nuevo_saldo' => $nuevoSaldo,
        ]);
    }

    /**
     * Rechaza una solicitud pendiente sin descontar días del saldo (solo RH / Admin).
     */
    public function rechazar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motivo_rechazo' => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'motivo_rechazo.required' => 'Ingresa el motivo del rechazo.',
            'motivo_rechazo.min'      => 'El motivo del rechazo debe tener al menos 4 caracteres.',
        ]);

        $vacacion = Vacacion::find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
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

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones rechazada. El saldo del empleado no fue modificado.',
        ]);
    }
}
