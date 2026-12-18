<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permiso "Visto por nóminas" (12-18). UNO solo para Incapacidades, Vacaciones y Horas Extras
 * (decisión del usuario). Antes la regla estaba fija en código: rol Admin/RH/Nominas o quien aprueba
 * podía palomear. Ahora solo quien tenga el permiso. Arrancan con él Admin y Nominas (los que hoy
 * lo hacen); RH ya no palomea, solo ve el estatus. Se ajusta después en /roles.
 */
return new class extends Migration
{
    private string $clave = 'actions.nomina_visto';

    private array $rolesIniciales = ['Admin', 'Nominas'];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();

        // Si ya existe (migración corrida a medias) se reutiliza
        $permId = DB::table('permissions')->where('clave', $this->clave)->value('id')
            ?? DB::table('permissions')->insertGetId([
                'clave'       => $this->clave,
                'seccion'     => 'actions',
                'label'       => 'Marcar visto por nóminas',
                'descripcion' => 'Palomear "Visto por nóminas" en incapacidades, vacaciones y horas extras aprobadas',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

        $roles = DB::table('roles')->get();
        $idsIniciales = $roles->whereIn('name', $this->rolesIniciales)->pluck('id')->all();

        foreach ($idsIniciales as $rolId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permId]);
        }

        // Copia JSON en roles.permissions (la usa la pantalla /roles), igual que la migración de tarifa
        foreach ($roles as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['nomina_visto'] = in_array($rol->id, $idsIniciales, true);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $id = DB::table('permissions')->where('clave', $this->clave)->value('id');
        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['nomina_visto']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
