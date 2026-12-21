<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 12-21: bitácora de avisos de vacaciones por aniversario (WhatsApp al empleado).
 * Sirve para no repetir el aviso, reintentar los fallidos y mandar los atrasados si el servidor estuvo apagado.
 * Una fila por empleado + tipo + aniversario (índice único).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacaciones_avisos_aniversario')) {
            return;
        }

        Schema::create('vacaciones_avisos_aniversario', function (Blueprint $table) {
            $table->id();
            $table->integer('N_Empleado')->index();
            $table->string('Tipo', 30)->default('AVISO_90');   // AVISO_90 = "te quedan 90 días" (después puede haber otros)
            $table->date('Fecha_Aniversario');                  // aniversario al que corresponde el aviso
            $table->date('Fecha_Limite');                       // aniversario + 180 días
            $table->integer('Saldo')->default(0);               // días disponibles al momento del aviso
            $table->string('Telefono', 20)->nullable();         // número al que se mandó (normalizado)
            $table->string('Estatus', 20);                      // ENVIADO | FALLIDO | SIN_TELEFONO (texto, decisión 12-21)
            $table->string('Error', 300)->nullable();
            $table->unsignedInteger('Intentos')->default(1);
            $table->dateTime('Enviado_En')->nullable();
            $table->timestamps();

            $table->unique(['N_Empleado', 'Tipo', 'Fecha_Aniversario'], 'vac_aviso_emp_tipo_aniv_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacaciones_avisos_aniversario');
    }
};
