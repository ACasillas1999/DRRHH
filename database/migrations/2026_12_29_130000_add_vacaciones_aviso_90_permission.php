<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 12-29: permiso actions.vacaciones_aviso_90 = interruptor GENERAL del WhatsApp "te quedan 90 días".
 * Activo en al menos un rol → el comando vacaciones:aviso-aniversario envía; apagado en todos → no envía.
 *
 * NACE APAGADO EN TODOS LOS ROLES (no se inserta nada en permission_role): así migrar nunca dispara
 * avisos. Lo prende un Admin desde /roles cuando RH termine de capturar los saldos.
 */
return new class extends Migration
{
    private const CLAVE = 'actions.vacaciones_aviso_90';

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        $now = now();

        // 1. Registrar el permiso en el catálogo (sin él, /roles no puede prenderlo: RolController lo exige)
        if (!DB::table('permissions')->where('clave', self::CLAVE)->exists()) {
            DB::table('permissions')->insert([
                'clave'       => self::CLAVE,
                'seccion'     => 'actions',
                'label'       => 'Notif. Vacaciones — Aviso 90 días al empleado',
                'descripcion' => 'Interruptor general: activo en cualquier rol = se envía por WhatsApp el aviso "te quedan 90 días para tomar tus vacaciones" a todos los empleados que les toque',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        // 2. Copia JSON de cada rol (roles.permissions) en false, igual que las otras migraciones de permisos
        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['vacaciones_aviso_90'] = false;
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->where('clave', self::CLAVE)->pluck('id');
        if (Schema::hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('id', $ids)->delete();

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['vacaciones_aviso_90']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
