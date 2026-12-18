<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega usuarios.Activo (12-18): 1 = la cuenta puede entrar a DRRHH, 0 = desactivada.
 * Se cambia con el botón Desactivar/Activar del módulo Usuarios.
 *
 * OJO, la tabla usuarios es COMPARTIDA con el legacy RH/:
 *   - default(1): todas las cuentas que ya existen quedan ACTIVAS, y las que cree el legacy
 *     (Funcion_Agregar_Usuario.php nombra sus columnas y no manda esta) también nacen activas.
 *   - El legacy NO lee esta columna: una cuenta desactivada aún puede entrar al legacy
 *     (decisión del usuario 12-18: solo se bloquea DRRHH).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('usuarios', 'Activo')) {
            Schema::table('usuarios', function (Blueprint $table) {
                // tinyInteger = número chico (0/1). after(): solo acomoda la columna junto a Telefono
                $table->tinyInteger('Activo')->default(1)->after('Telefono');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuarios', 'Activo')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dropColumn('Activo');
            });
        }
    }
};
