<?php

namespace App\Http\Controllers;

use App\Models\FechaLaboral;
use App\Models\HistorialCambio;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Models\Usuario;
use App\Models\Vacacion;
use App\Services\FormatoSolicitudVacacionService;
use App\Services\WhatsAppService;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            // 12-28: solicitud firmada opcional (si no la sube, el jefe verá el VoBo en gris)
            'archivo'          => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls', 'max:10240'],
        ], [
            'archivo.mimes'              => 'La solicitud firmada debe ser PDF, imagen (JPG/PNG) o Excel.',
            'archivo.max'                => 'La solicitud firmada no debe pesar más de 10 MB.',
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
        if ($errorIdentidad = $this->errorIdentidad($laboral, $validated['fecha_nacimiento'] ?? null)) {
            return $errorIdentidad;
        }

        // Calcular días hábiles según la jornada real del empleado (nunca confiar en el cliente)
        $diasLab = AsistenciaHelper::diasLaboralesDe($nEmpleado, AsistenciaHelper::cargarMapaDiasLaborales());
        $tomadas = $this->contarDiasLaborales($fechaInicial, $fechaFinal, $diasLab);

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

        // 12-28: si subió la solicitud firmada, se guarda igual que desde la bandeja (disco local, vacaciones/{ID})
        if ($request->hasFile('archivo')) {
            $archivo = $request->file('archivo');
            $nombreArchivo = 'solicitud_' . $vacacion->ID . '_' . $ahoraMx->format('Ymd_His') . '.' . strtolower($archivo->getClientOriginalExtension());
            $vacacion->update(['Archivo_Solicitud' => $archivo->storeAs("vacaciones/{$vacacion->ID}", $nombreArchivo, 'local')]);
        }

        $fiFmt = Carbon::parse($fechaInicial)->format('d/m/Y');
        $ffFmt = Carbon::parse($fechaFinal)->format('d/m/Y');
        $nombreEmp = $laboral->personal->Nombre_Completo ?: "Empleado #{$nEmpleado}";
        $periodoTxt = "{$fiFmt} al {$ffFmt} ({$tomadas} día(s))";

        HistorialCambio::create([
            'Usuario_ID' => 0,
            'N_Empleado' => $nEmpleado,
            'Cambio'     => "Solicitud de vacaciones desde Kiosko ({$fiFmt} al {$ffFmt}, {$tomadas} día(s))" . ($vacacion->Archivo_Solicitud ? ' con solicitud firmada' : ' sin solicitud firmada') . ". Folio #{$vacacion->ID}.",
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

    /**
     * 12-28: formato de solicitud en blanco (el mismo que se descarga en la bandeja).
     */
    public function formatoBlanco(): BinaryFileResponse
    {
        $ruta = FormatoSolicitudVacacionService::rutaPlantilla();
        abort_unless(file_exists($ruta), 404, 'No se encontró el formato de solicitud de vacaciones.');

        return response()->download($ruta, 'Formato_Solicitud_Vacaciones.xlsx');
    }

    /**
     * 12-28: formato de solicitud llenado con los datos del empleado y las fechas elegidas en el kiosko.
     * Pide la misma verificación de identidad que al enviar, porque el kiosko es público.
     */
    public function formatoLlenado(Request $request, FormatoSolicitudVacacionService $formato): BinaryFileResponse|JsonResponse
    {
        $validated = $request->validate([
            'n_empleado'       => ['required', 'integer'],
            'fecha_inicial'    => ['required', 'date'],
            'fecha_final'      => ['required', 'date', 'after_or_equal:fecha_inicial'],
            'fecha_nacimiento' => ['nullable', 'date'],
        ], [
            'fecha_final.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
        ]);

        $nEmpleado = (int) $validated['n_empleado'];
        $laboral = LaboralEmpleado::with(['personal', 'razonSocial'])->where('N_Empleado', $nEmpleado)->first();
        if (!$laboral || !$laboral->personal || strtoupper((string) $laboral->Estatus) !== 'ACTIVO') {
            return response()->json(['success' => false, 'error' => 'No se encontró un empleado activo con ese número.'], 404);
        }
        if ($errorIdentidad = $this->errorIdentidad($laboral, $validated['fecha_nacimiento'] ?? null)) {
            return $errorIdentidad;
        }

        $inicio = Carbon::parse($validated['fecha_inicial'])->startOfDay();
        $fin = Carbon::parse($validated['fecha_final'])->startOfDay();
        $diasLab = AsistenciaHelper::diasLaboralesDe($nEmpleado, AsistenciaHelper::cargarMapaDiasLaborales());
        $tomadas = $this->contarDiasLaborales($inicio->toDateString(), $fin->toDateString(), $diasLab);
        $disponibles = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $hoy = now('America/Mexico_City')->startOfDay();

        // Fecha de ingreso (se ignoran las de relleno del legacy)
        $ingresoRaw = FechaLaboral::where('N_Empleado', $nEmpleado)->value('Fecha_Ingreso');
        $ingreso = $this->fechaValida($ingresoRaw);

        // Regreso = siguiente día laboral después de la fecha final, según su jornada
        $regreso = $fin->copy()->addDay();
        for ($i = 0; $i < 7 && !in_array((int) $regreso->dayOfWeekIso, $diasLab, true); $i++) {
            $regreso->addDay();
        }

        $nombre = (string) $laboral->personal->Nombre_Completo;
        $ruta = $formato->generar([
            // nombre completo de la razón social (algunos traen doble espacio en BD)
            'empresa'          => preg_replace('/\s+/', ' ', trim((string) ($laboral->razonSocial?->Razon_Social_IMSS ?: $laboral->Nomeclatura))),
            'fecha_solicitud'  => $hoy,
            'nombre'           => $nombre,
            'fecha_ingreso'    => $ingreso,
            'disfrutados'      => $ingreso ? $this->diasDisfrutadosPeriodo($nEmpleado, $ingreso, $hoy) : null,
            'saldo'            => $disponibles,
            'dias_solicitados' => $tomadas,
            'fecha_inicial'    => $inicio,
            'fecha_final'      => $fin,
            'fecha_regreso'    => $regreso,
            'firma_nombre'     => $nombre,
            'saldo_despues'    => $disponibles - $tomadas,
        ]);

        $nombreDescarga = 'Solicitud_Vacaciones_' . $nEmpleado . '_' . $inicio->format('Ymd') . '.xlsx';

        return response()->download($ruta, $nombreDescarga)->deleteFileAfterSend(true);
    }

    /**
     * Si el empleado tiene Fecha_Nacimiento registrada, la ingresada debe coincidir. Regresa la respuesta de error o null.
     */
    private function errorIdentidad(LaboralEmpleado $laboral, ?string $fnacIngresada): ?JsonResponse
    {
        $fnacDb = $laboral->personal->Fecha_Nacimiento;
        if (empty($fnacDb) || in_array((string) $fnacDb, ['0000-00-00', '1900-01-01'], true)) {
            return null;
        }
        if (!$fnacIngresada) {
            return response()->json([
                'success' => false,
                'error'   => 'Ingresa tu fecha de nacimiento para confirmar tu identidad.',
            ], 422);
        }
        if (Carbon::parse($fnacDb)->toDateString() !== Carbon::parse($fnacIngresada)->toDateString()) {
            return response()->json([
                'success' => false,
                'error'   => 'La fecha de nacimiento no coincide con tu expediente. Verifica el dato o acude a RH.',
            ], 422);
        }

        return null;
    }

    /** Días del rango que caen en la jornada del empleado */
    private function contarDiasLaborales(string $fechaInicial, string $fechaFinal, array $diasLab): int
    {
        $tomadas = 0;
        $cursor = Carbon::parse($fechaInicial);
        $fin = Carbon::parse($fechaFinal);
        while ($cursor->lte($fin)) {
            if (in_array((int) $cursor->dayOfWeekIso, $diasLab, true)) {
                $tomadas++;
            }
            $cursor->addDay();
        }

        return $tomadas;
    }

    /**
     * 12-28: días de vacaciones APROBADAS desde su último aniversario de ingreso (periodo vigente).
     * No se usa "iniciales - disponibles" porque hay empleados con días acumulados de años anteriores.
     */
    private function diasDisfrutadosPeriodo(int $nEmpleado, Carbon $ingreso, Carbon $hoy): int
    {
        $aniversario = $ingreso->copy()->year($hoy->year);
        if ($aniversario->gt($hoy)) {
            $aniversario->subYear();
        }

        return (int) Vacacion::where('N_Empleado', $nEmpleado)
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->where('Fecha_Inicial', '>=', $aniversario->toDateString())
            ->sum('Tomadas');
    }

    /** Fecha real o null si viene vacía / de relleno (0000-00-00, 1900-01-01) */
    private function fechaValida($valor): ?Carbon
    {
        if (empty($valor)) {
            return null;
        }
        $iso = substr((string) $valor, 0, 10);
        if ($iso < '1950-01-01') {
            return null;
        }

        return Carbon::parse($iso)->startOfDay();
    }
}
