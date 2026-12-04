<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla propia de DRRHH (sin tocar laborales_empleado del legacy) para guardar
     * excepciones de días laborales por empleado. Quien no tenga fila aquí usa el
     * calendario general de la empresa: Lunes a Sábado (1,2,3,4,5,6), descanso Domingo (7).
     */
    public function up(): void
    {
        if (Schema::hasTable('empleado_dias_laborales')) {
            return;
        }

        Schema::create('empleado_dias_laborales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('N_Empleado')->unique();
            // Días ISO (1=Lun, 2=Mar, 3=Mié, 4=Jue, 5=Vie, 6=Sáb, 7=Dom) separados por coma
            $table->string('dias_laborales', 20)->default('1,2,3,4,5,6');
            // Opcional: si el sábado el empleado tiene otra hora de entrada (ej. "09:00")
            $table->string('hora_entrada_sabado', 5)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_dias_laborales');
    }
};

