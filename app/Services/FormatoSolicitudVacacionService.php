<?php

namespace App\Services;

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
