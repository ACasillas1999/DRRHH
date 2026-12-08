<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega usuarios.SubDepartamento: el subdepartamento al que pertenece el usuario, escrito directo
 * (mismo texto que puestos.SubDepartamento). Lo usa el Organigrama de DRRHH.
 *
 * Antes el subdepartamento solo se sabía por usuarios.Responsable (ID de la tabla responsables), así
 * que no se podía asignar a nadie a un subdepartamento que no tuviera responsable dado de alta.
 *
 * OJO, la tabla usuarios es COMPARTIDA con el legacy RH/:
 *   - La columna es NULLABLE a propósito: el legacy inserta usuarios nombrando sus columnas
 *     (Funcion_Agregar_Usuario.php) y no manda esta; si fuera NOT NULL sin default, su alta tronaría.
 *   - El legacy no la lee: sigue usando usuarios.Responsable (Incidencias, Vacaciones, su organigrama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // after(): solo acomoda la columna junto a Responsable; no cambia el comportamiento
            $table->string('SubDepartamento', 255)->nullable()->after('Responsable');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('SubDepartamento');
        });
    }
};
