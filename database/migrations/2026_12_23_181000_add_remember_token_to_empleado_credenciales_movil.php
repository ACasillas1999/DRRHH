<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('empleado_credenciales_movil') && !Schema::hasColumn('empleado_credenciales_movil', 'remember_token_hash')) {
            Schema::table('empleado_credenciales_movil', function (Blueprint $table) {
                $table->string('remember_token_hash', 64)->nullable()->index()->after('pin_hash');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('empleado_credenciales_movil') && Schema::hasColumn('empleado_credenciales_movil', 'remember_token_hash')) {
            Schema::table('empleado_credenciales_movil', function (Blueprint $table) {
                $table->dropColumn('remember_token_hash');
            });
        }
    }
};
