<?php

namespace App\Services;

use App\Models\LaboralEmpleado;
use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

/**
 * 12-29: llena los formatos de permiso con goce (PCS) y sin goce (PSS) de sueldo
 * (resources/plantillas/Formato_Permiso_PCS.xlsx / Formato_Permiso_PSS.xlsx).
 *
 * Mismo método que FormatoSolicitudVacacionService: se edita directo el XML de la hoja
 * para conservar logos, bordes y formatos de la plantilla.
 * Todos los valores se escriben como TEXTO (fechas en dd/mm/aaaa) porque algunas celdas
 * de la plantilla no tienen formato de fecha y un número saldría como "46385".
 */
class FormatoPermisoService
{
    /** Tipos de permiso que tienen formato => archivo de la plantilla */
    public const PLANTILLAS = [
        'PCS' => 'Formato_Permiso_PCS.xlsx',
        'PSS' => 'Formato_Permiso_PSS.xlsx',
    ];

    /** Celda del formato => qué dato lleva (las dos plantillas usan las mismas celdas) */
    public const CELDAS = [
        'empresa'         => 'C12',
        'nombre'          => 'C13',
        'fecha_solicitud' => 'C14',
        'puesto'          => 'E14',
        'dias'            => 'D15', // "Por medio del presente formato solicito, ___ de permiso..."
        'fecha_inicial'   => 'C17',
        'fecha_final'     => 'F17',
        'fecha_regreso'   => 'C18',
        'motivo'          => 'C20',
        'firma_nombre'    => 'A27', // nombre debajo de "Firma de quien solicita"
    ];

    /** Ruta de la plantilla de un tipo (PCS / PSS) */
    public static function rutaPlantilla(string $tipo): string
    {
        if (!isset(self::PLANTILLAS[$tipo])) {
            throw new RuntimeException('Tipo de permiso sin formato.');
        }

        return resource_path('plantillas/' . self::PLANTILLAS[$tipo]);
    }

    /**
     * Arma los datos del formato para un empleado y UN día de permiso (el de la celda de la matriz).
     *
     * @param  array<int>  $diasLab  días de la semana de su jornada (1 = lunes ... 7 = domingo)
     */
    public function datosEmpleado(LaboralEmpleado $laboral, Carbon $fecha, array $diasLab, string $motivo = ''): array
    {
        $nombre = (string) ($laboral->personal?->Nombre_Completo ?? '');

        // Regreso = siguiente día laboral después del permiso, según su jornada (igual que vacaciones)
        $regreso = $fecha->copy()->addDay();
        for ($i = 0; $i < 7 && $diasLab && !in_array((int) $regreso->dayOfWeekIso, $diasLab, true); $i++) {
            $regreso->addDay();
        }

        return [
            // nombre completo de la razón social (algunos traen doble espacio en BD)
            'empresa'         => preg_replace('/\s+/', ' ', trim((string) ($laboral->razonSocial?->Razon_Social_IMSS ?: $laboral->Nomeclatura))),
            'nombre'          => $nombre,
            'fecha_solicitud' => now('America/Mexico_City')->format('d/m/Y'),
            'puesto'          => trim((string) ($laboral->puesto?->Nombre_Puesto ?? '')),
            'dias'            => '1 día',
            'fecha_inicial'   => $fecha->format('d/m/Y'),
            'fecha_final'     => $fecha->format('d/m/Y'),
            'fecha_regreso'   => $regreso->format('d/m/Y'),
            'motivo'          => trim($motivo),
            'firma_nombre'    => $nombre,
        ];
    }

    /**
     * Genera una copia llenada en storage/app/temp y regresa su ruta (el llamador la borra después de enviarla).
     *
     * @param  array<string, string>  $datos  claves de self::CELDAS
     */
    public function generar(string $tipo, array $datos): string
    {
        $plantilla = self::rutaPlantilla($tipo);
        if (!file_exists($plantilla)) {
            throw new RuntimeException('No se encontró el formato de permiso.');
        }

        $dirTemporal = storage_path('app/temp');
        if (!is_dir($dirTemporal)) {
            mkdir($dirTemporal, 0775, true);
        }
        $destino = $dirTemporal . '/permiso_' . $tipo . '_' . uniqid() . '.xlsx';
        copy($plantilla, $destino);

        $zip = new ZipArchive();
        if ($zip->open($destino) !== true) {
            throw new RuntimeException('No se pudo abrir el formato de permiso.');
        }

        $hoja = 'xl/worksheets/sheet1.xml';
        $xml = $zip->getFromName($hoja);
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('El formato de permiso no tiene la hoja esperada.');
        }

        foreach (self::CELDAS as $clave => $celda) {
            $valor = (string) ($datos[$clave] ?? '');
            if ($valor === '') {
                continue; // sin dato: la celda se queda en blanco
            }
            $xml = $this->ponerTexto($xml, $celda, $valor);
        }

        $zip->addFromString($hoja, $xml);
        $zip->close();

        return $destino;
    }

    /**
     * Pone texto en una celda (<c r="C12" s="16"/>) conservando su estilo (s="...").
     */
    private function ponerTexto(string $xml, string $celda, string $valor): string
    {
        $texto = htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $contenido = '<is><t xml:space="preserve">' . $texto . '</t></is>';

        // $m[1] = todos los atributos de la celda (r, s, t...); [^>] no puede salirse de la etiqueta
        $patron = '/<c\s([^>]*?\br="' . $celda . '"[^>\/]*)(?:\/>|>.*?<\/c>)/s';

        return preg_replace_callback($patron, function ($m) use ($contenido) {
            // conservar atributos (sobre todo el estilo) pero quitar el tipo anterior
            $attrs = trim(preg_replace('/\s+t="[^"]*"/', '', ' ' . $m[1]));

            return '<c ' . $attrs . ' t="inlineStr">' . $contenido . '</c>';
        }, $xml, 1);
    }
}
