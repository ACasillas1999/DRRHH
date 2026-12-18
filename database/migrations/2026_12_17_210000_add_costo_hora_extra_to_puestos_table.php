<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('puestos') && !Schema::hasColumn('puestos', 'Costo_Hora_Extra')) {
            Schema::table('puestos', function (Blueprint $table) {
                $table->decimal('Costo_Hora_Extra', 10, 2)->nullable()->after('Descripcion');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('puestos') && Schema::hasColumn('puestos', 'Costo_Hora_Extra')) {
            Schema::table('puestos', function (Blueprint $table) {
                $table->dropColumn('Costo_Hora_Extra');
            });
        }
    }
};
