<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 12-21: se elimina "Justificado" / FJ (Falta justificada) en Incidencias.
 * Decisión del usuario: lo que ya existe pasa a PSS (Permiso sin goce de sueldo),
 * tanto en las incidencias como en el historial de solicitudes.
 * Los códigos numéricos viejos del legacy NO se tocan (el '3' se lee como PCS en el código).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Incidencias aplicadas
        DB::table('incidencias')
            ->whereIn('Tipo_Incidencia', ['Justificado', 'FJ'])
            ->update(['Tipo_Incidencia' => 'PSS']);

        // Historial de solicitudes (lo que se pidió y lo que había antes)
        DB::table('solicitudes_incidencias')
            ->whereIn('Tipo_Solicitado', ['Justificado', 'FJ'])
            ->update(['Tipo_Solicitado' => 'PSS']);

        DB::table('solicitudes_incidencias')
            ->whereIn('Tipo_Anterior', ['Justificado', 'FJ'])
            ->update(['Tipo_Anterior' => 'PSS']);
    }

    public function down(): void
    {
        // Sin vuelta atrás: después de convertir ya no se distingue qué PSS era "Justificado".
    }
};
