<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permiso "Marcar prenómina revisada por nóminas" (12-30).
 * Sustituye la regla fija por rol (Admin/RH/Nominas) en el botón
 * "Marcar como Revisada por Nóminas" del detalle de prenómina para poder
 * asignarlo a cualquier rol desde /roles.
 */
return new class extends Migration
{
    private string $clave = 'actions.prenomina_revisar_nominas';

    private array $rolesIniciales = ['Admin', 'RH', 'Nominas'];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();

        $permId = DB::table('permissions')->where('clave', $this->clave)->value('id')
            ?? DB::table('permissions')->insertGetId([
                'clave'       => $this->clave,
                'seccion'     => 'actions',
                'label'       => 'Marcar prenómina revisada por nóminas',
                'descripcion' => 'Marcar una prenómina cerrada como "Revisada por Nóminas"',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

        $roles = DB::table('roles')->get();
        $idsIniciales = $roles->whereIn('name', $this->rolesIniciales)->pluck('id')->all();

        foreach ($idsIniciales as $rolId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $rolId, 'permission_id' => $permId]);
        }

        foreach ($roles as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['prenomina_revisar_nominas'] = in_array($rol->id, $idsIniciales, true);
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
            unset($json['actions']['prenomina_revisar_nominas']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
