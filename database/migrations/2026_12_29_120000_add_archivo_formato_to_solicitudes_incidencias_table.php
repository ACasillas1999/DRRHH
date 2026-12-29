<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 12-29: formato de permiso firmado (PCS / PSS) de una solicitud de incidencia.
 * Se guarda la ruta relativa dentro del disco 'local' (storage/app/private), 1 archivo por solicitud.
 * Es OPCIONAL: se puede subir al enviar la solicitud o después, mientras siga PENDIENTE.
 * Mismo esquema que vacaciones.Archivo_Solicitud (12-28).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('solicitudes_incidencias') && !Schema::hasColumn('solicitudes_incidencias', 'Archivo_Formato')) {
            Schema::table('solicitudes_incidencias', function (Blueprint $table) {
                $table->string('Archivo_Formato', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('solicitudes_incidencias') && Schema::hasColumn('solicitudes_incidencias', 'Archivo_Formato')) {
            Schema::table('solicitudes_incidencias', function (Blueprint $table) {
                $table->dropColumn('Archivo_Formato');
            });
        }
    }
};
