<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 12-22: número de quincena del año (1–24) para prenóminas Quincenales.
 * Corte de nóminas: quincena impar = día 23 del mes anterior → día 7; quincena par = día 8 → día 22.
 * Las Semanales siguen usando Numero_Semana.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prenominas') && !Schema::hasColumn('prenominas', 'Numero_Quincena')) {
            Schema::table('prenominas', function (Blueprint $table) {
                $table->unsignedTinyInteger('Numero_Quincena')->nullable()->after('Numero_Semana');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prenominas') && Schema::hasColumn('prenominas', 'Numero_Quincena')) {
            Schema::table('prenominas', function (Blueprint $table) {
                $table->dropColumn('Numero_Quincena');
            });
        }
    }
};
