<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mueve Tipo_Pago ('Semanal' / 'Quincenal') de puestos a laborales_empleado.
 *
 * El 2026-12-10 se creó puestos.Tipo_Pago (un tipo de pago por puesto). Se pidió cambiarlo:
 * el tipo de pago es de cada EMPLEADO (dos personas del mismo puesto pueden cobrar distinto),
 * así que ahora vive en laborales_empleado, junto a Sueldo/Horario. Se captura en Agregar empleado
 * y en Editar datos laborales.
 *
 * OJO, las dos tablas son COMPARTIDAS con el legacy RH/:
 *   - La columna nueva es NULLABLE a propósito: el legacy inserta en laborales_empleado nombrando
 *     sus columnas (guardar_laborales.php) y no manda esta; si fuera NOT NULL sin default, su alta tronaría.
 *   - Los empleados existentes (y los que cree el legacy) quedan en NULL = "sin definir".
 *   - Borrar puestos.Tipo_Pago no afecta al legacy: nunca la conoció.
 *   - Los valores capturados por puesto NO se copian a los empleados (decisión: se captura por empleado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laborales_empleado', function (Blueprint $table) {
            // after(): solo acomoda la columna junto a Horario; no cambia el comportamiento
            $table->string('Tipo_Pago', 20)->nullable()->after('Horario');
        });

        // hasColumn: por si en algún servidor nunca se corrió la migración del 12-10
        if (Schema::hasColumn('puestos', 'Tipo_Pago')) {
            Schema::table('puestos', function (Blueprint $table) {
                $table->dropColumn('Tipo_Pago');
            });
        }
    }

    public function down(): void
    {
        Schema::table('laborales_empleado', function (Blueprint $table) {
            $table->dropColumn('Tipo_Pago');
        });

        if (!Schema::hasColumn('puestos', 'Tipo_Pago')) {
            Schema::table('puestos', function (Blueprint $table) {
                $table->string('Tipo_Pago', 20)->nullable()->after('Descripcion');
            });
        }
    }
};
