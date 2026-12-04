<?php

namespace App\Support;

use App\Models\EmpleadoDiaLaboral;
use App\Services\HikCentralService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AsistenciaHelper
{
    /**
     * Calendario base de la empresa: Lunes (1) a Sábado (6) laboral; Domingo (7) descanso.
     */
    public const DEFAULT_DIAS_LABORALES = [1, 2, 3, 4, 5, 6];

    private static ?bool $tablaDiasExiste = null;

    public static function tablaDiasDisponible(): bool
    {
        if (self::$tablaDiasExiste === null) {
            try {
                self::$tablaDiasExiste = Schema::hasTable('empleado_dias_laborales');
            } catch (\Throwable) {
                self::$tablaDiasExiste = false;
            }
        }

        return self::$tablaDiasExiste;
    }

    /**
     * Carga en una sola consulta todas las configuraciones personalizadas de días laborales,
     * indexadas por número de empleado canónico. Si la tabla aún no existe en este servidor,
     * regresa arreglo vacío y aplica el default (Lunes a Sábado) sin romper nada.
     */
    public static function cargarMapaDiasLaborales(): array
    {
        if (!self::tablaDiasDisponible()) {
            return [];
        }

        $mapa = [];
        foreach (EmpleadoDiaLaboral::all() as $row) {
            $canon = HikCentralService::canonicalCode((string) $row->N_Empleado);
            $mapa[$canon] = [
                'dias' => $row->diasArray(),
                'hora_entrada_sabado' => $row->hora_entrada_sabado ?: null,
            ];
        }

        return $mapa;
    }

    /**
     * Devuelve los días laborales ISO (1=Lun .. 7=Dom) de un empleado.
     */
    public static function diasLaboralesDe(string|int $nEmpleado, ?array $mapaCustom = null): array
    {
        $canon = HikCentralService::canonicalCode((string) $nEmpleado);
        if ($mapaCustom !== null) {
            return $mapaCustom[$canon]['dias'] ?? self::DEFAULT_DIAS_LABORALES;
        }

        if (self::tablaDiasDisponible()) {
            $row = EmpleadoDiaLaboral::where('N_Empleado', (int) $nEmpleado)->first();
            if ($row) {
                return $row->diasArray();
            }
        }

        return self::DEFAULT_DIAS_LABORALES;
    }

    /**
     * Indica si una fecha corresponde a día de descanso para un empleado específico.
     * Por defecto: solo Domingo (7) es descanso; Lunes a Sábado (1..6) son laborales.
     */
    public static function esDiaDescanso(string|int $nEmpleado, string|Carbon $fecha, ?array $mapaCustom = null): bool
    {
        $carbon = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);
        $dias = self::diasLaboralesDe($nEmpleado, $mapaCustom);

        return !in_array($carbon->dayOfWeekIso, $dias, true);
    }

    /**
     * Extrae la hora de entrada a partir de la columna Horario (ej. "09:00 - 18:00").
     */
    public static function horaEntradaEstablecida(?string $horario): string
    {
        if (!$horario) {
            return '09:00';
        }

        if (preg_match('/^(\d{2}:\d{2})/', trim($horario), $matches)) {
            return $matches[1];
        }

        return '09:00';
    }

    /**
     * Obtiene la hora de entrada aplicable a una fecha (permite hora distinta en sábado si se configuró).
     */
    public static function horaEntradaParaFecha(?string $horario, string|int $nEmpleado, string|Carbon $fecha, ?array $mapaCustom = null): string
    {
        $carbon = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);
        if ($carbon->dayOfWeekIso === 6) {
            $canon = HikCentralService::canonicalCode((string) $nEmpleado);
            $horaSab = null;

            if ($mapaCustom !== null) {
                $horaSab = $mapaCustom[$canon]['hora_entrada_sabado'] ?? null;
            } elseif (self::tablaDiasDisponible()) {
                $horaSab = EmpleadoDiaLaboral::where('N_Empleado', (int) $nEmpleado)->value('hora_entrada_sabado');
            }

            if ($horaSab && preg_match('/^\d{2}:\d{2}$/', $horaSab)) {
                return $horaSab;
            }
        }

        return self::horaEntradaEstablecida($horario);
    }

    /**
     * Determina si una checada (formato H:i o H:i:s) cuenta como Retardo,
     * con 10 minutos de tolerancia sobre la hora de entrada establecida.
     */
    public static function esRetardo(string $horaChecada, ?string $horario, ?string $horaEntradaOverride = null): bool
    {
        $horaEntrada = $horaEntradaOverride ?: self::horaEntradaEstablecida($horario);
        $entradaCarbon = Carbon::createFromFormat('H:i', $horaEntrada)->addMinutes(10);
        $checadaCarbon = Carbon::createFromFormat(strlen($horaChecada) === 5 ? 'H:i' : 'H:i:s', $horaChecada);

        return $checadaCarbon->gt($entradaCarbon);
    }

    /**
     * Formatea el arreglo de días ISO en texto corto legible (ej. "Lun–Sáb", "Lun–Vie").
     */
    public static function etiquetaDias(array $dias): string
    {
        sort($dias);
        if ($dias === [1, 2, 3, 4, 5, 6]) {
            return 'Lun–Sáb';
        }
        if ($dias === [1, 2, 3, 4, 5]) {
            return 'Lun–Vie';
        }
        if ($dias === [1, 2, 3, 4, 5, 6, 7]) {
            return 'Lun–Dom';
        }

        $nombres = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

        return implode(', ', array_map(fn ($d) => $nombres[$d] ?? (string) $d, $dias));
    }
}
