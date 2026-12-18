<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOLICITUD DE ALTA (12-18, pedido del usuario): el jefe directo SOLICITA el alta y RH la AUTORIZA
 * (igual que la extensión). RH también puede seguir dando el alta directo ("Finalizar").
 *
 * Se guarda en la fila INICIO del caso (la misma donde vive Fecha_Alta), NO como fila nueva:
 * cada fila de incapacidades cuenta como un periodo de incapacidad en Prenómina, Incidencias y el legacy.
 *
 *   Alta_Solicitada_Fecha   día en que REGRESA a trabajar según el jefe (igual que Fecha_Alta)
 *   Alta_Solicitada_Por     usuarios.ID de quien la pidió (mismo patrón que VoBo_Jefe_Por)
 *   Alta_Solicitada_Nombre  su nombre, para no hacer JOIN al pintar
 *   Alta_Solicitada_En      cuándo la pidió (hora de México)
 *   Alta_Rechazo_Motivo     si RH la rechaza: el motivo (se borra la solicitud y el jefe puede pedirla otra vez)
 *
 * Solicitud PENDIENTE = Alta_Solicitada_Fecha con valor y Fecha_Alta vacía.
 * Todas NULLABLE: el legacy inserta nombrando columnas y no las manda.
 */
return new class extends Migration
{
    private array $columnas = [
        'Alta_Solicitada_Fecha', 'Alta_Solicitada_Por', 'Alta_Solicitada_Nombre', 'Alta_Solicitada_En', 'Alta_Rechazo_Motivo',
    ];

    public function up(): void
    {
        if (Schema::hasColumn('incapacidades', 'Alta_Solicitada_Fecha')) {
            return;
        }

        Schema::table('incapacidades', function (Blueprint $table) {
            // after(): solo acomoda las columnas junto a Fecha_Alta; no cambia el comportamiento
            $table->date('Alta_Solicitada_Fecha')->nullable()->after('Fecha_Alta');
            $table->unsignedInteger('Alta_Solicitada_Por')->nullable()->after('Alta_Solicitada_Fecha');
            $table->string('Alta_Solicitada_Nombre', 150)->nullable()->after('Alta_Solicitada_Por');
            $table->dateTime('Alta_Solicitada_En')->nullable()->after('Alta_Solicitada_Nombre');
            $table->string('Alta_Rechazo_Motivo', 255)->nullable()->after('Alta_Solicitada_En');
        });
    }

    public function down(): void
    {
        Schema::table('incapacidades', function (Blueprint $table) {
            foreach ($this->columnas as $col) {
                if (Schema::hasColumn('incapacidades', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
