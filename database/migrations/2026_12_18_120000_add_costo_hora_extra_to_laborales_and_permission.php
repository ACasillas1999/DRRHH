<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('laborales_empleado') && !Schema::hasColumn('laborales_empleado', 'Costo_Hora_Extra')) {
            Schema::table('laborales_empleado', function (Blueprint $table) {
                $table->decimal('Costo_Hora_Extra', 10, 2)->nullable();
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $clave = 'actions.horas_extras_tarifa_empleado';
        $now = now();

        $existente = DB::table('permissions')->where('clave', $clave)->first();
        $permId = $existente
            ? $existente->id
            : DB::table('permissions')->insertGetId([
                'clave'       => $clave,
                'seccion'     => 'actions',
                'label'       => 'Definir tarifa de hora extra por empleado',
                'descripcion' => 'Asignar un monto por hora extra específico a un empleado en lugar del definido por su puesto',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

        // Por defecto solo Admin arranca con este permiso; los demás roles se configuran en /roles
        $admin = DB::table('roles')->where('name', 'Admin')->first();
        if ($admin) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id'       => $admin->id,
                'permission_id' => $permId,
            ]);
        }

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['horas_extras_tarifa_empleado'] = $admin && $rol->id === $admin->id;
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('laborales_empleado') && Schema::hasColumn('laborales_empleado', 'Costo_Hora_Extra')) {
            Schema::table('laborales_empleado', function (Blueprint $table) {
                $table->dropColumn('Costo_Hora_Extra');
            });
        }

        if (!Schema::hasTable('permissions')) {
            return;
        }

        $id = DB::table('permissions')->where('clave', 'actions.horas_extras_tarifa_empleado')->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['horas_extras_tarifa_empleado']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
