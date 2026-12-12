<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega laborales_empleado.Jefe_Directo_ID: el jefe directo del empleado, elegido de la tabla usuarios.
 * Se captura en Agregar empleado y en Editar datos laborales (opcional) y se ve en el expediente.
 *
 * Llave foránea (pedido del usuario) hacia usuarios.ID para que no se pueda guardar un jefe que no exista.
 * Revisado el 2026-12-11 en .117: las dos tablas son InnoDB (MyISAM ignoraría la FK) y usuarios.ID es
 * int(11) CON signo → la columna debe ser integer() con signo; si el tipo no es idéntico, MySQL rechaza la FK.
 *
 * OJO, las dos tablas son COMPARTIDAS con el legacy RH/:
 *   - NULLABLE a propósito: el legacy inserta en laborales_empleado nombrando columnas (guardar_laborales.php)
 *     y no manda esta; si fuera NOT NULL sin default, su alta tronaría.
 *   - ON DELETE SET NULL: hoy ninguna app borra usuarios, pero si algún día se borra uno que es jefe,
 *     el empleado queda "sin jefe directo" en lugar de que el borrado falle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laborales_empleado', function (Blueprint $table) {
            // after(): solo acomoda la columna junto a Tipo_Pago; no cambia el comportamiento
            $table->integer('Jefe_Directo_ID')->nullable()->after('Tipo_Pago');

            $table->foreign('Jefe_Directo_ID', 'laborales_empleado_jefe_directo_fk')
                ->references('ID')->on('usuarios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('laborales_empleado', function (Blueprint $table) {
            // Primero la FK y luego la columna (MySQL no deja borrar una columna con FK activa)
            $table->dropForeign('laborales_empleado_jefe_directo_fk');
            $table->dropColumn('Jefe_Directo_ID');
        });
    }
};
