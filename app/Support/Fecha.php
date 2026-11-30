<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Fecha
{
    /**
     * ¿La fecha viene vacía? El legacy (MySQL no estricto) guarda '0000-00-00' o
     * '0000-00-00 00:00:00' cuando no hay fecha; Carbon las convierte en "30/11/-0001".
     */
    public static function vacia(?string $fecha): bool
    {
        return $fecha === null || trim($fecha) === '' || str_starts_with(trim($fecha), '0000-00-00');
    }

    /**
     * Formatea una fecha de la BD; si está vacía (o es fecha cero) devuelve $siVacia.
     */
    public static function formato(?string $fecha, string $formato = 'd/m/Y', string $siVacia = '—'): string
    {
        return self::vacia($fecha) ? $siVacia : Carbon::parse($fecha)->format($formato);
    }
}
