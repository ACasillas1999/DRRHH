<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega puestos.Tipo_Pago: cada cuánto se paga el puesto ('Semanal' o 'Quincenal').
 * Se elige en el modal Registrar/Editar Puesto de DRRHH (Puestos -> Lista de puestos).
 *
 * OJO, la tabla puestos es COMPARTIDA con el legacy RH/:
 *   - La columna es NULLABLE a propósito: el legacy inserta puestos nombrando sus columnas
 *     (process_puesto.php) y no manda esta; si fuera NOT NULL sin default, su alta tronaría.
 *   - Los puestos que ya existen (y los que cree el legacy) quedan en NULL = "sin definir"
 *     hasta que alguien los edite en DRRHH (ahí el campo es obligatorio).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('puestos', function (Blueprint $table) {
            // after(): solo acomoda la columna junto a Descripcion; no cambia el comportamiento
            $table->string('Tipo_Pago', 20)->nullable()->after('Descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('puestos', function (Blueprint $table) {
            $table->dropColumn('Tipo_Pago');
        });
    }
};
