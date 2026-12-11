<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('solicitudes_incidencias')) {
            Schema::create('solicitudes_incidencias', function (Blueprint $table) {
                $table->collation('utf8mb4_general_ci');
                $table->id();
                $table->integer('N_Empleado')->index();
                $table->date('Fecha')->index();
                $table->string('Tipo_Anterior', 50)->nullable();
                $table->string('Tipo_Solicitado', 50);
                $table->text('Justificacion');
                $table->string('Estatus', 20)->default('PENDIENTE')->index();
                $table->unsignedInteger('Solicitado_Por')->nullable();
                $table->string('Solicitado_Nombre', 150)->nullable();
                $table->string('Solicitado_Rol', 50)->nullable();
                $table->unsignedInteger('Revisado_Por')->nullable();
                $table->string('Revisado_Nombre', 150)->nullable();
                $table->text('Comentario_Revision')->nullable();
                $table->timestamp('Fecha_Revision')->nullable();
                $table->timestamps();

                $table->index(['N_Empleado', 'Fecha', 'Estatus'], 'idx_sol_inc_emp_fecha_estatus');
            });
        }

        // Registrar los nuevos permisos en el catálogo y asignarlos a los roles correspondientes
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $now = now();

            $nuevosPermisos = [
                'actions.incidencias_solicitar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Solicitar incidencias',
                    'descripcion' => 'Enviar solicitudes para justificar o cambiar el estado de una asistencia',
                ],
                'actions.incidencias_aprobar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Aprobar incidencias',
                    'descripcion' => 'Aprobar o rechazar solicitudes de incidencias (RH / Admin)',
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

            // Conceder actions.incidencias_solicitar a todos los roles que tengan modules.incidencias
            $modIncPermId = DB::table('permissions')->where('clave', 'modules.incidencias')->value('id');
            if ($modIncPermId) {
                $rolesConInc = DB::table('permission_role')
                    ->where('permission_id', $modIncPermId)
                    ->pluck('role_id');

                foreach ($rolesConInc as $roleId) {
                    DB::table('permission_role')->insertOrIgnore([
                        'role_id'       => $roleId,
                        'permission_id' => $permIds['actions.incidencias_solicitar'],
                    ]);
                }
            }

            // Conceder actions.incidencias_aprobar únicamente a Admin y RH
            $rolesAprobadores = DB::table('roles')->whereIn('name', ['Admin', 'RH'])->pluck('id');
            foreach ($rolesAprobadores as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.incidencias_aprobar'],
                ]);
            }

            // Sincronizar también el JSON de respaldo roles.permissions
            $allRoles = DB::table('roles')->get();
            foreach ($allRoles as $role) {
                $permsJson = json_decode($role->permissions ?? '{}', true) ?: [];
                $hasSolicitar = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.incidencias_solicitar'])
                    ->exists();
                $hasAprobar = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.incidencias_aprobar'])
                    ->exists();

                $permsJson['actions']['incidencias_solicitar'] = $hasSolicitar;
                $permsJson['actions']['incidencias_aprobar'] = $hasAprobar;

                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permsJson),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_incidencias');
    }
};
