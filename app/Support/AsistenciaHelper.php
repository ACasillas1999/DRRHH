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
     * 12-21: hora de SALIDA del horario ("09:00 - 19:00" → "19:00"). null si no se puede leer
     * o si es turno nocturno (salida antes que la entrada, ej. "18:00 - 8:00").
     */
    public static function horaSalidaEstablecida(?string $horario): ?string
    {
        if (!$horario || !preg_match('/^\s*(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})/', $horario, $m)) {
            return null;
        }
        $entrada = sprintf('%02d:%s', (int) $m[1], $m[2]);
        $salida  = sprintf('%02d:%s', (int) $m[3], $m[4]);

        return $salida > $entrada ? $salida : null;
    }

    /**
     * 12-21: mitad del turno ("09:00 - 19:00" → "14:00"). Si la primera checada del día es a esta hora
     * o después, se considera que NO checó al entrar (la checada es de salida). null si no hay salida legible.
     */
    public static function horaMitadTurno(?string $horario): ?string
    {
        $salida = self::horaSalidaEstablecida($horario);
        if ($salida === null) {
            return null;
        }
        $ini = Carbon::createFromFormat('H:i', self::horaEntradaEstablecida($horario));
        $fin = Carbon::createFromFormat('H:i', $salida);

        return $ini->copy()->addMinutes(intdiv($ini->diffInMinutes($fin), 2))->format('H:i');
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
     * Calcula los minutos de retraso respecto a la hora de entrada establecida (ej. 09:00).
     * Devuelve 0 si entró a tiempo o si no hay marca válida.
     */
    public static function minutosTarde(?string $horaChecada, ?string $horario, ?string $horaEntradaOverride = null): int
    {
        if (!$horaChecada || $horaChecada === '—') {
            return 0;
        }

        $horaChecada = trim($horaChecada);
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horaChecada)) {
            return 0;
        }

        $horaEntrada = $horaEntradaOverride ?: self::horaEntradaEstablecida($horario);
        $entradaCarbon = Carbon::createFromFormat('H:i', $horaEntrada);
        $checadaCarbon = Carbon::createFromFormat(strlen($horaChecada) === 5 ? 'H:i' : 'H:i:s', $horaChecada);

        if ($checadaCarbon->lte($entradaCarbon)) {
            return 0;
        }

        return (int) floor($entradaCarbon->diffInSeconds($checadaCarbon) / 60);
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

        return implode(', ', array_map(fn($d) => $nombres[$d] ?? (string) $d, $dias));
    }

    /**
     * Clasifica cronológicamente las checadas de un empleado en un mismo día en:
     * Entrada, Salida a comer, Regreso de comer y Salida laboral.
     *
     * Descarta rebotes accidentales (marcas consecutivas con menos de $debounceSeconds de diferencia).
     *
     * @param  array<int, array{hora:string, ts:int, key?:mixed}>  $marcas
     * @return array{
     *   entrada: ?string,
     *   salida_comida: ?string,
     *   regreso_comida: ?string,
     *   salida: ?string,
     *   minutos_comida: ?int,
     *   tiempo_comida_texto: ?string,
     *   etiquetas: array<int|string, string>
     * }
     */
    public static function clasificarChecadasDelDia(array $marcas, int $debounceSeconds = 180): array
    {
        if (empty($marcas)) {
            return [
                'entrada'             => null,
                'salida_comida'       => null,
                'regreso_comida'      => null,
                'salida'              => null,
                'minutos_comida'      => null,
                'tiempo_comida_texto' => null,
                'etiquetas'           => [],
            ];
        }

        // Ordenar cronológicamente preservando el índice/clave original
        $indexed = [];
        foreach ($marcas as $idx => $m) {
            $indexed[] = [
                'key'  => $m['key'] ?? $idx,
                'hora' => (string) ($m['hora'] ?? ''),
                'ts'   => (int) ($m['ts'] ?? 0),
            ];
        }
        usort($indexed, fn ($a, $b) => $a['ts'] <=> $b['ts']);

        $valid = [];
        $etiquetas = [];
        $lastTs = null;

        foreach ($indexed as $item) {
            if ($lastTs !== null && ($item['ts'] - $lastTs) < $debounceSeconds) {
                $etiquetas[$item['key']] = 'Rebote';
                continue;
            }
            $valid[] = $item;
            $lastTs = $item['ts'];
        }

        $count = count($valid);
        $entrada = null;
        $salidaComida = null;
        $regresoComida = null;
        $salida = null;
        $minutosComida = null;

        if ($count === 1) {
            $entrada = $valid[0]['hora'];
            $etiquetas[$valid[0]['key']] = 'Entrada';
        } elseif ($count === 2) {
            $entrada = $valid[0]['hora'];
            $salida = $valid[1]['hora'];
            $etiquetas[$valid[0]['key']] = 'Entrada';
            $etiquetas[$valid[1]['key']] = 'Salida';
        } elseif ($count === 3) {
            $entrada = $valid[0]['hora'];
            $etiquetas[$valid[0]['key']] = 'Entrada';

            $gapMin = (int) round(($valid[2]['ts'] - $valid[1]['ts']) / 60);
            if ($gapMin <= 150) {
                // 2ª y 3ª marca dentro de ventana de comida (<= 2.5 h): aún no checa salida final
                $salidaComida = $valid[1]['hora'];
                $regresoComida = $valid[2]['hora'];
                $minutosComida = max(0, $gapMin);
                $etiquetas[$valid[1]['key']] = 'Salida a comer';
                $etiquetas[$valid[2]['key']] = 'Regreso de comer';
            } else {
                // Brecha grande: probablemente olvidó una marca de comida y la 3ª es su salida
                $salidaComida = $valid[1]['hora'];
                $salida = $valid[2]['hora'];
                $etiquetas[$valid[1]['key']] = 'Salida a comer';
                $etiquetas[$valid[2]['key']] = 'Salida';
            }
        } elseif ($count >= 4) {
            $entrada = $valid[0]['hora'];
            $salidaComida = $valid[1]['hora'];
            $regresoComida = $valid[2]['hora'];
            $salida = $valid[$count - 1]['hora'];
            $minutosComida = max(0, (int) round(($valid[2]['ts'] - $valid[1]['ts']) / 60));

            $etiquetas[$valid[0]['key']] = 'Entrada';
            $etiquetas[$valid[1]['key']] = 'Salida a comer';
            $etiquetas[$valid[2]['key']] = 'Regreso de comer';
            for ($i = 3; $i < $count - 1; $i++) {
                $etiquetas[$valid[$i]['key']] = 'Intermedia';
            }
            $etiquetas[$valid[$count - 1]['key']] = 'Salida';
        }

        $tiempoTexto = null;
        if ($minutosComida !== null) {
            $h = intdiv($minutosComida, 60);
            $m = $minutosComida % 60;
            $tiempoTexto = $h > 0
                ? sprintf('%dh %02dm', $h, $m)
                : sprintf('%d min', $m);
        }

        return [
            'entrada'             => $entrada,
            'salida_comida'       => $salidaComida,
            'regreso_comida'      => $regresoComida,
            'salida'              => $salida,
            'minutos_comida'      => $minutosComida,
            'tiempo_comida_texto' => $tiempoTexto,
            'etiquetas'           => $etiquetas,
        ];
    }
}
