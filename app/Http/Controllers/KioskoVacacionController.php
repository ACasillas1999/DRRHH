<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Models\Usuario;
use App\Models\Vacacion;
use App\Services\WhatsAppService;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KioskoVacacionController extends Controller
{
    /**
     * Pantalla pública del Kiosko de Vacaciones (accesible sin iniciar sesión).
     */
    public function index(): View
    {
        $hoyMx = now('America/Mexico_City')->toDateString();

        return view('kiosko.vacaciones', compact('hoyMx'));
    }

    /**
     * Busca empleados ACTIVOS por número de empleado o nombre para el kiosko.
     * Solo devuelve datos no sensibles necesarios para llenar la solicitud.
     */
    public function buscar(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['empleados' => []]);
        }

        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        $rows = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->leftJoin('usuarios as jefe', 'laborales_empleado.Jefe_Directo_ID', '=', 'jefe.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0)
            ->where(function ($query) use ($q) {
                $query->where('personales.Nombre_Completo', 'like', "%{$q}%");
                if (ctype_digit($q)) {
                    $query->orWhere('personales.N_Empleado', (int) $q)
                        ->orWhere('personales.N_Empleado', 'like', "{$q}%");
                }
            })
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'personales.Fecha_Nacimiento',
                'laborales_empleado.Fisica',
                'laborales_empleado.Dias_Vacaciones_Iniciales',
                'laborales_empleado.Dias_Vacaciones_Disponibles',
                'laborales_empleado.Jefe_Directo_ID',
                'puestos.Nombre_Puesto',
                'jefe.Nombre as Jefe_Nombre',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->limit(12)
            ->get();

        $empleados = $rows->map(function ($emp) use ($diasLaboralesMap) {
            $nEmp = (int) $emp->N_Empleado;
            $diasLab = AsistenciaHelper::diasLaboralesDe($nEmp, $diasLaboralesMap);
            $tieneNac = !empty($emp->Fecha_Nacimiento)
                && !in_array((string) $emp->Fecha_Nacimiento, ['0000-00-00', '1900-01-01'], true);

            return [
                'n_empleado'       => $nEmp,
                'nombre'           => $emp->Nombre_Completo,
                'puesto'           => $emp->Nombre_Puesto ?: '—',
                'sucursal'         => $emp->Fisica ?: '—',
                'iniciales'        => (int) ($emp->Dias_Vacaciones_Iniciales ?? 0),
                'disponibles'      => (int) ($emp->Dias_Vacaciones_Disponibles ?? 0),
                'dias_laborales'   => $diasLab,
                'etiqueta_dias'    => AsistenciaHelper::etiquetaDias($diasLab),
                'jefe_directo'     => $emp->Jefe_Nombre ?: 'Recursos Humanos',
                'tiene_jefe'       => !empty($emp->Jefe_Directo_ID),
                'requiere_fnac'    => $tieneNac,
            ];
        })->values();

        return response()->json(['empleados' => $empleados]);
    }

    /**
     * Registra una solicitud de vacaciones enviada desde el Kiosko (estatus PENDIENTE -> VoBo Jefe Directo -> RH).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'n_empleado'       => ['required', 'integer'],
            'fecha_inicial'    => ['required', 'date'],
            'fecha_final'      => ['required', 'date', 'after_or_equal:fecha_inicial'],
            'concepto'         => ['required', 'string', 'min:3', 'max:500'],
            'fecha_nacimiento' => ['nullable', 'date'],
        ], [
            'n_empleado.required'        => 'Búscate y selecciona tu nombre de la lista.',
            'fecha_inicial.required'     => 'Selecciona la fecha de inicio de tus vacaciones.',
            'fecha_final.required'       => 'Selecciona la fecha final de tus vacaciones.',
            'fecha_final.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'concepto.required'          => 'Escribe un breve motivo o comentario.',
            'concepto.min'               => 'El motivo debe tener al menos 3 caracteres.',
        ]);

        $nEmpleado    = (int) $validated['n_empleado'];
        $fechaInicial = $validated['fecha_inicial'];
        $fechaFinal   = $validated['fecha_final'];

        $laboral = LaboralEmpleado::with(['personal', 'jefeDirecto'])
            ->where('N_Empleado', $nEmpleado)
            ->first();

        if (!$laboral || !$laboral->personal || strtoupper((string) $laboral->Estatus) !== 'ACTIVO') {
            return response()->json([
                'success' => false,
                'error'   => 'No se encontró un empleado activo con ese número.',
            ], 404);
        }

        // Verificación ligera de identidad: si el empleado tiene Fecha_Nacimiento registrada, debe coincidir
        $fnacDb = $laboral->personal->Fecha_Nacimiento;
        if (!empty($fnacDb) && !in_array((string) $fnacDb, ['0000-00-00', '1900-01-01'], true)) {
            $fnacIngresada = $validated['fecha_nacimiento'] ?? null;
            if (!$fnacIngresada) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Ingresa tu fecha de nacimiento para confirmar tu identidad.',
                ], 422);
            }
            $dbIso = Carbon::parse($fnacDb)->toDateString();
            $inIso = Carbon::parse($fnacIngresada)->toDateString();
            if ($dbIso !== $inIso) {
                return response()->json([
                    'success' => false,
                    'error'   => 'La fecha de nacimiento no coincide con tu expediente. Verifica el dato o acude a RH.',
                ], 422);
            }
        }

        // Calcular días hábiles según la jornada real del empleado (nunca confiar en el cliente)
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();
        $diasLab = AsistenciaHelper::diasLaboralesDe($nEmpleado, $diasLaboralesMap);
        $tomadas = 0;
        $cursor = Carbon::parse($fechaInicial);
        $fin = Carbon::parse($fechaFinal);
        while ($cursor->lte($fin)) {
            if (in_array((int) $cursor->dayOfWeekIso, $diasLab, true)) {
                $tomadas++;
            }
            $cursor->addDay();
        }

        if ($tomadas < 1) {
            return response()->json([
                'success' => false,
                'error'   => 'El rango seleccionado solo incluye días de descanso según tu jornada. Elige al menos 1 día laboral.',
            ], 422);
        }

        // Evitar traslapes con vacaciones ya aprobadas o pendientes
        $traslape = Vacacion::where('N_Empleado', $nEmpleado)
            ->whereIn('Estatus', [Vacacion::ESTATUS_PENDIENTE, Vacacion::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$fechaInicial, $fechaFinal])
            ->first();

        if ($traslape) {
            $fi = Carbon::parse($traslape->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($traslape->Fecha_Final)->format('d/m/Y');

            return response()->json([
                'success' => false,
                'error'   => "Ya tienes una solicitud {$traslape->Estatus} que se empalma con esas fechas ({$fi} al {$ff}).",
            ], 422);
        }

        $disponibles = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $saldoProyectado = $disponibles - $tomadas;
        $ahoraMx = now('America/Mexico_City');
        $jefeDirectoId = $laboral->Jefe_Directo_ID ? (int) $laboral->Jefe_Directo_ID : null;

        $vacacion = Vacacion::create([
            'N_Empleado'       => $nEmpleado,
            'Concepto'         => trim($validated['concepto']),
            'Estatus'          => Vacacion::ESTATUS_PENDIENTE,
            'Fecha_Inicial'    => $fechaInicial,
            'Fecha_Final'      => $fechaFinal,
            'Tomadas'          => $tomadas,
            'Saldo'            => $saldoProyectado,
            'Solicitante'      => 'Kiosko',
            'Fecha_Solicitud'  => $ahoraMx,
            'VoBo_Jefe_Por'    => null,
            'VoBo_Jefe_Nombre' => null,
            'VoBo_Jefe_Fecha'  => null,
        ]);

        $fiFmt = Carbon::parse($fechaInicial)->format('d/m/Y');
        $ffFmt = Carbon::parse($fechaFinal)->format('d/m/Y');
        $nombreEmp = $laboral->personal->Nombre_Completo ?: "Empleado #{$nEmpleado}";
        $periodoTxt = "{$fiFmt} al {$ffFmt} ({$tomadas} día(s))";

        HistorialCambio::create([
            'Usuario_ID' => 0,
            'N_Empleado' => $nEmpleado,
            'Cambio'     => "Solicitud de vacaciones desde Kiosko ({$fiFmt} al {$ffFmt}, {$tomadas} día(s)). Folio #{$vacacion->ID}.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        // Notificaciones WhatsApp: 1) Jefe Directo (o RH si no tiene jefe), 2) Confirmación al empleado
        $wa = app(WhatsAppService::class);
        if ($jefeDirectoId !== null) {
            $jefeUser = $laboral->jefeDirecto ?: Usuario::find($jefeDirectoId);
            $wa->notifySolicitudToUser(
                $jefeUser,
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$nEmpleado})",
                $periodoTxt,
                'Solicitada desde Kiosko — Pendiente de visto bueno del jefe directo'
            );
        } else {
            $wa->notifySolicitudToPermission(
                'actions.vacaciones_notificar_rh',
                'Vacaciones',
                $vacacion->ID,
                "{$nombreEmp} (#{$nEmpleado})",
                $periodoTxt,
                'Solicitada desde Kiosko — Pendiente de aprobación final de RH',
                $laboral->Tipo_Pago
            );
        }

        $wa->notifySolicitudToEmpleado(
            $laboral->personal,
            'Vacaciones',
            $vacacion->ID,
            $periodoTxt,
            $jefeDirectoId !== null
                ? 'Solicitud enviada desde Kiosko — En espera de VoBo de tu jefe directo'
                : 'Solicitud enviada desde Kiosko — En espera de aprobación de RH'
        );

        $jefeNombre = $laboral->jefeDirecto?->Nombre ?: 'Recursos Humanos';

        return response()->json([
            'success'      => true,
            'folio'        => $vacacion->ID,
            'tomadas'      => $tomadas,
            'periodo'      => $periodoTxt,
            'jefe_directo' => $jefeNombre,
            'message'      => $jefeDirectoId !== null
                ? "Tu solicitud (#{$vacacion->ID}) fue enviada a {$jefeNombre} para su visto bueno y después pasará a RH."
                : "Tu solicitud (#{$vacacion->ID}) fue enviada a Recursos Humanos para su aprobación.",
        ]);
    }
}
