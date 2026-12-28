<?php

namespace App\Services;

use App\Models\FechaLaboral;
use App\Models\LaboralEmpleado;
use App\Models\Vacacion;
use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

/**
 * 12-28: llena el formato de solicitud de vacaciones (resources/plantillas/Formato_Solicitud_Vacaciones.xlsx)
 * con los datos del empleado y del periodo solicitado.
 *
 * Se edita directo el XML de la hoja (no PhpSpreadsheet) para conservar tal cual logos, bordes y formatos.
 * Las celdas vacías de la plantilla ya traen su estilo (fecha, número, etc.); aquí solo se les pone el valor.
 */
class FormatoSolicitudVacacionService
{
    /** Celda del formato => qué dato lleva */
    public const CELDAS = [
        'empresa'          => 'B12',
        'fecha_solicitud'  => 'C13',
        'nombre'           => 'B14',
        'fecha_ingreso'    => 'C15',
        'disfrutados'      => 'D30',
        'saldo'            => 'G30',
        'dias_solicitados' => 'C33',
        'fecha_inicial'    => 'C34',
        'fecha_final'      => 'F34',
        'fecha_regreso'    => 'C35',
        'firma_nombre'     => 'B42',
        'saldo_despues'    => 'E45',
    ];

    /**
     * Arma los datos del formato para un empleado y un periodo (lo usan el kiosko y la bandeja).
     *
     * @param  int  $saldoAntes  días disponibles ANTES de este periodo
     * @param  array<int>  $diasLab  días de la semana de su jornada (1 = lunes ... 7 = domingo)
     * @param  int|null  $excluirVacacionId  la propia solicitud, para no contarla como "disfrutada"
     */
    public function datosEmpleado(
        LaboralEmpleado $laboral,
        Carbon $inicio,
        Carbon $fin,
        int $tomadas,
        int $saldoAntes,
        array $diasLab,
        Carbon $fechaSolicitud,
        ?int $excluirVacacionId = null
    ): array {
        $nEmpleado = (int) $laboral->N_Empleado;
        $nombre = (string) ($laboral->personal?->Nombre_Completo ?? '');

        // Fecha de ingreso (se ignoran las de relleno del legacy)
        $ingreso = $this->fechaValida(FechaLaboral::where('N_Empleado', $nEmpleado)->value('Fecha_Ingreso'));

        // Regreso = siguiente día laboral después de la fecha final, según su jornada
        $regreso = $fin->copy()->addDay();
        for ($i = 0; $i < 7 && !in_array((int) $regreso->dayOfWeekIso, $diasLab, true); $i++) {
            $regreso->addDay();
        }

        return [
            // nombre completo de la razón social (algunos traen doble espacio en BD)
            'empresa'          => preg_replace('/\s+/', ' ', trim((string) ($laboral->razonSocial?->Razon_Social_IMSS ?: $laboral->Nomeclatura))),
            'fecha_solicitud'  => $fechaSolicitud->copy()->startOfDay(),
            'nombre'           => $nombre,
            'fecha_ingreso'    => $ingreso,
            'disfrutados'      => $ingreso ? $this->diasDisfrutadosPeriodo($nEmpleado, $ingreso, $fechaSolicitud, $excluirVacacionId) : null,
            'saldo'            => $saldoAntes,
            'dias_solicitados' => $tomadas,
            'fecha_inicial'    => $inicio->copy()->startOfDay(),
            'fecha_final'      => $fin->copy()->startOfDay(),
            'fecha_regreso'    => $regreso->startOfDay(),
            'firma_nombre'     => $nombre,
            'saldo_despues'    => $saldoAntes - $tomadas,
        ];
    }

    /**
     * Días de vacaciones APROBADAS desde su último aniversario de ingreso (periodo vigente).
     * No se usa "iniciales - disponibles" porque hay empleados con días acumulados de años anteriores.
     */
    private function diasDisfrutadosPeriodo(int $nEmpleado, Carbon $ingreso, Carbon $referencia, ?int $excluirVacacionId): int
    {
        $ref = $referencia->copy()->startOfDay();
        $aniversario = $ingreso->copy()->year($ref->year);
        if ($aniversario->gt($ref)) {
            $aniversario->subYear();
        }

        return (int) Vacacion::where('N_Empleado', $nEmpleado)
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->where('Fecha_Inicial', '>=', $aniversario->toDateString())
            ->when($excluirVacacionId, fn ($q) => $q->where('ID', '!=', $excluirVacacionId))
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

    public static function rutaPlantilla(): string
    {
        return resource_path('plantillas/Formato_Solicitud_Vacaciones.xlsx');
    }

    /**
     * Genera una copia llenada en storage/app/temp y regresa su ruta (el llamador la borra después de enviarla).
     *
     * @param  array<string, string|int|Carbon|null>  $datos  claves de self::CELDAS; Carbon = fecha, int = número, string = texto
     */
    public function generar(array $datos): string
    {
        $plantilla = self::rutaPlantilla();
        if (!file_exists($plantilla)) {
            throw new RuntimeException('No se encontró el formato de solicitud de vacaciones.');
        }

        $dirTemporal = storage_path('app/temp');
        if (!is_dir($dirTemporal)) {
            mkdir($dirTemporal, 0775, true);
        }
        $destino = $dirTemporal . '/solicitud_vac_' . uniqid() . '.xlsx';
        copy($plantilla, $destino);

        $zip = new ZipArchive();
        if ($zip->open($destino) !== true) {
            throw new RuntimeException('No se pudo abrir el formato de solicitud.');
        }

        $hoja = 'xl/worksheets/sheet1.xml';
        $xml = $zip->getFromName($hoja);
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('El formato de solicitud no tiene la hoja esperada.');
        }

        foreach (self::CELDAS as $clave => $celda) {
            if (!array_key_exists($clave, $datos) || $datos[$clave] === null || $datos[$clave] === '') {
                continue; // sin dato: la celda se queda en blanco
            }
            $xml = $this->ponerValor($xml, $celda, $datos[$clave]);
        }

        $zip->addFromString($hoja, $xml);
        $zip->close();

        return $destino;
    }

    /**
     * Cambia el contenido de una celda (<c r="B12" s="5"/>) conservando su estilo.
     */
    private function ponerValor(string $xml, string $celda, string|int|Carbon $valor): string
    {
        if ($valor instanceof Carbon) {
            // Excel guarda las fechas como número de días desde 1899-12-30
            $contenido = '<v>' . (int) Carbon::parse('1899-12-30')->diffInDays($valor->copy()->startOfDay()) . '</v>';
            $tipo = '';
        } elseif (is_int($valor)) {
            $contenido = '<v>' . $valor . '</v>';
            $tipo = '';
        } else {
            $texto = htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $contenido = '<is><t xml:space="preserve">' . $texto . '</t></is>';
            $tipo = ' t="inlineStr"';
        }

        // $m[1] = todos los atributos de la celda (r, s, t...); [^>] no puede salirse de la etiqueta
        $patron = '/<c\s([^>]*?\br="' . $celda . '"[^>\/]*)(?:\/>|>.*?<\/c>)/s';

        return preg_replace_callback($patron, function ($m) use ($contenido, $tipo) {
            // conservar atributos (sobre todo s="estilo") pero quitar el tipo anterior
            $attrs = trim(preg_replace('/\s+t="[^"]*"/', '', ' ' . $m[1]));

            return '<c ' . $attrs . $tipo . '>' . $contenido . '</c>';
        }, $xml, 1);
    }
}
