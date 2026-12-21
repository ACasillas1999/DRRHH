<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuarios') && !Schema::hasColumn('usuarios', 'Ultima_Conexion')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dateTime('Ultima_Conexion')->nullable()->after('Activo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('usuarios') && Schema::hasColumn('usuarios', 'Ultima_Conexion')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dropColumn('Ultima_Conexion');
            });
        }
    }
};
