<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        // Heredar los mismos roles que ya tienen activas las notificaciones de Vacaciones (o defaults Admin/RH y Admin/Nominas)
        $rolesPorNombre = DB::table('roles')->pluck('id', 'name')->all();

        $rolesConPermiso = function (string $claveOrigen, array $fallbackNombres) use ($rolesPorNombre): array {
            $perm = DB::table('permissions')->where('clave', $claveOrigen)->first();
            if ($perm) {
                $ids = DB::table('permission_role')
                    ->where('permission_id', $perm->id)
                    ->pluck('role_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if (!empty($ids)) {
                    return $ids;
                }
            }

            $ids = [];
            foreach ($fallbackNombres as $nombre) {
                if (isset($rolesPorNombre[$nombre])) {
                    $ids[] = (int) $rolesPorNombre[$nombre];
                }
            }

            return $ids;
        };

        $nuevos = [
            'actions.incapacidades_notificar_rh' => [
                'label'       => 'Notif. Incapacidades — Aprobación RH',
                'descripcion' => 'Recibir notificaciones (WhatsApp y sistema) cuando una incapacidad, extensión o solicitud de alta requiere revisión de RH',
                'role_ids'    => $rolesConPermiso('actions.vacaciones_notificar_rh', ['Admin', 'RH']),
            ],
            'actions.incapacidades_notificar_nomina' => [
                'label'       => 'Notif. Incapacidades — Carga en Nómina',
                'descripcion' => 'Recibir notificaciones (WhatsApp y sistema) cuando una incapacidad aprobada queda pendiente de cargar o ajustar en Nómina',
                'role_ids'    => $rolesConPermiso('actions.vacaciones_notificar_nomina', ['Admin', 'Nominas']),
            ],
        ];

        $now = now();

        foreach ($nuevos as $clave => $info) {
            $existente = DB::table('permissions')->where('clave', $clave)->first();
            $permId = $existente
                ? $existente->id
                : DB::table('permissions')->insertGetId([
                    'clave'       => $clave,
                    'seccion'     => 'actions',
                    'label'       => $info['label'],
                    'descripcion' => $info['descripcion'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);

            $idsActivos = $info['role_ids'];
            foreach ($idsActivos as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permId,
                ]);
            }

            $key = str_replace('actions.', '', $clave);
            foreach (DB::table('roles')->get() as $rol) {
                $json = json_decode($rol->permissions ?? '{}', true) ?: [];
                $json['actions'][$key] = in_array((int) $rol->id, $idsActivos, true);
                DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $claves = ['actions.incapacidades_notificar_rh', 'actions.incapacidades_notificar_nomina'];
        $ids = DB::table('permissions')->whereIn('clave', $claves)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['incapacidades_notificar_rh'], $json['actions']['incapacidades_notificar_nomina']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
