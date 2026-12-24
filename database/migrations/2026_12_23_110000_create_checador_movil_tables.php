<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('empleado_credenciales_movil')) {
            Schema::create('empleado_credenciales_movil', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('N_Empleado')->unique();
                $table->string('pin_hash');
                $table->boolean('activo')->default(true);
                $table->timestamp('ultimo_acceso_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('checadas_movil')) {
            Schema::create('checadas_movil', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('N_Empleado')->index();
                $table->date('fecha')->index();
                $table->time('hora');
                $table->string('tipo', 20); // ENTRADA | SALIDA
                $table->string('foto_path');
                $table->decimal('latitud', 10, 7);
                $table->decimal('longitud', 10, 7);
                $table->unsignedInteger('precision_metros')->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();

                $table->index(['N_Empleado', 'fecha'], 'idx_checadas_movil_emp_fecha');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checadas_movil');
        Schema::dropIfExists('empleado_credenciales_movil');
    }
};
