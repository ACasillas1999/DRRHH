<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacaciones')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                if (!Schema::hasColumn('vacaciones', 'Revisado_Por')) {
                    $table->unsignedInteger('Revisado_Por')->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Revisado_Nombre')) {
                    $table->string('Revisado_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Motivo_Rechazo')) {
                    $table->text('Motivo_Rechazo')->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Fecha_Solicitud')) {
                    $table->timestamp('Fecha_Solicitud')->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Fecha_Revision')) {
                    $table->timestamp('Fecha_Revision')->nullable();
                }
            });
        }

        // Registrar permisos del módulo de Vacaciones y asignarlos a los roles existentes
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $now = now();

            $nuevosPermisos = [
                'modules.vacaciones' => [
                    'seccion'     => 'modules',
                    'label'       => 'Vacaciones',
                    'descripcion' => 'Solicitudes y control de vacaciones del personal',
                ],
                'actions.vacaciones_solicitar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Solicitar vacaciones',
                    'descripcion' => 'Crear solicitudes de vacaciones para empleados',
                ],
                'actions.vacaciones_aprobar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Aprobar vacaciones',
                    'descripcion' => 'Aprobar o rechazar solicitudes de vacaciones (RH / Admin)',
                ],
            ];

            $permIds = [];
            foreach ($nuevosPermisos as $clave => $info) {
                $existing = DB::table('permissions')->where('clave', $clave)->first();
                if ($existing) {
                    $permIds[$clave] = $existing->id;
                } else {
                    $permIds[$clave] = DB::table('permissions')->insertGetId([
                        'clave'       => $clave,
                        'seccion'     => $info['seccion'],
                        'label'       => $info['label'],
                        'descripcion' => $info['descripcion'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }

            // Conceder modules.vacaciones y actions.vacaciones_solicitar a los roles con acceso a incidencias (o los 6 roles base)
            $rolesAcceso = DB::table('roles')
                ->whereIn('name', ['Admin', 'RH', 'Nominas', 'Jefe', 'Gerente', 'Encargado'])
                ->pluck('id');

            foreach ($rolesAcceso as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['modules.vacaciones'],
                ]);
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.vacaciones_solicitar'],
                ]);
            }

            // Conceder actions.vacaciones_aprobar únicamente a Admin y RH
            $rolesAprobadores = DB::table('roles')->whereIn('name', ['Admin', 'RH'])->pluck('id');
            foreach ($rolesAprobadores as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.vacaciones_aprobar'],
                ]);
            }

            // Sincronizar también el JSON de respaldo roles.permissions
            $allRoles = DB::table('roles')->get();
            foreach ($allRoles as $role) {
                $permsJson = json_decode($role->permissions ?? '{}', true) ?: [];

                $permsJson['modules']['vacaciones'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['modules.vacaciones'])
                    ->exists();
                $permsJson['actions']['vacaciones_solicitar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.vacaciones_solicitar'])
                    ->exists();
                $permsJson['actions']['vacaciones_aprobar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.vacaciones_aprobar'])
                    ->exists();

                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permsJson),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vacaciones')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                foreach (['Revisado_Por', 'Revisado_Nombre', 'Motivo_Rechazo', 'Fecha_Solicitud', 'Fecha_Revision'] as $col) {
                    if (Schema::hasColumn('vacaciones', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
