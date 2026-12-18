<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla de trazabilidad de reactivaciones / reingresos (temporadas, recontrataciones)
        if (!Schema::hasTable('empleado_reingresos')) {
            Schema::create('empleado_reingresos', function (Blueprint $table) {
                $table->id();
                $table->integer('N_Empleado')->index();
                $table->date('Fecha_Reingreso');
                $table->date('Fecha_Baja_Anterior')->nullable();
                $table->string('Motivo_Baja_Anterior', 255)->nullable();
                $table->string('Tipo_Reingreso', 80)->default('Temporada vacacional');
                $table->text('Motivo');
                $table->unsignedBigInteger('Usuario_ID')->nullable();
                $table->string('Usuario_Nombre', 150)->nullable();
                $table->integer('Fecha_Laboral_ID')->nullable();
                $table->timestamps();
            });
        }

        // 2. Permiso configurable por rol: actions.empleados_reactivar (por defecto activo en Admin y RH)
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $clave = 'actions.empleados_reactivar';
        $now = now();

        $existente = DB::table('permissions')->where('clave', $clave)->first();
        $permId = $existente
            ? $existente->id
            : DB::table('permissions')->insertGetId([
                'clave'       => $clave,
                'seccion'     => 'actions',
                'label'       => 'Reactivar empleados',
                'descripcion' => 'Reactivar empleados dados de baja (reingresos y personal de temporada)',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

        $rolesPorDefecto = DB::table('roles')
            ->whereIn('name', ['Admin', 'RH'])
            ->pluck('id')
            ->all();

        foreach ($rolesPorDefecto as $roleId) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id'       => $roleId,
                'permission_id' => $permId,
            ]);
        }

        // Mantener sincronizado el JSON de respaldo en roles.permissions
        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['empleados_reactivar'] = in_array($rol->id, $rolesPorDefecto, true);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_reingresos');

        if (!Schema::hasTable('permissions')) {
            return;
        }

        $id = DB::table('permissions')->where('clave', 'actions.empleados_reactivar')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['empleados_reactivar']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
