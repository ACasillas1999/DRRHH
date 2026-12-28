<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 12-28: solicitud de vacaciones firmada (formato impreso) que sube el jefe directo o RH.
 * Se guarda la ruta relativa dentro del disco 'local' (storage/app/private), 1 archivo por solicitud.
 * Es obligatoria antes del VoBo del jefe directo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacaciones') && !Schema::hasColumn('vacaciones', 'Archivo_Solicitud')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                $table->string('Archivo_Solicitud', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vacaciones') && Schema::hasColumn('vacaciones', 'Archivo_Solicitud')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                $table->dropColumn('Archivo_Solicitud');
            });
        }
    }
};
