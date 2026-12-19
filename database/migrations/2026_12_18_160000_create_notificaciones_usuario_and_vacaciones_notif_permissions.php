<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla genérica de notificaciones de seguimiento por usuario (solicitantes)
        if (!Schema::hasTable('notificaciones_usuario')) {
            Schema::create('notificaciones_usuario', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('Usuario_ID')->index();
                $table->string('Modulo', 40)->default('vacaciones');
                $table->string('Tipo', 40); // VOBO_JEFE | APROBADO | RECHAZADO
                $table->string('Titulo', 180);
                $table->string('Mensaje', 450);
                $table->string('Url', 255)->nullable();
                $table->unsignedBigInteger('Referencia_ID')->nullable();
                $table->timestamp('Leida_At')->nullable()->index();
                $table->timestamps();
            });
        }

        // 2. Permisos configurables por rol para notificaciones de Vacaciones (RH y Nóminas)
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $nuevos = [
            'actions.vacaciones_notificar_rh' => [
                'label'       => 'Notif. Vacaciones — Aprobación RH',
                'descripcion' => 'Recibir alertas en la campanita cuando una solicitud de vacaciones está lista para aprobación de RH',
                'roles'       => ['Admin', 'RH'],
            ],
            'actions.vacaciones_notificar_nomina' => [
                'label'       => 'Notif. Vacaciones — Carga en Nómina',
                'descripcion' => 'Recibir alertas en la campanita cuando unas vacaciones aprobadas están pendientes de subir a Nómina',
                'roles'       => ['Admin', 'Nominas'],
            ],
        ];

        $now = now();
        $rolesPorNombre = DB::table('roles')->pluck('id', 'name')->all();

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

            $idsActivos = [];
            foreach ($info['roles'] as $rolNombre) {
                if (isset($rolesPorNombre[$rolNombre])) {
                    $idsActivos[] = $rolesPorNombre[$rolNombre];
                    DB::table('permission_role')->insertOrIgnore([
                        'role_id'       => $rolesPorNombre[$rolNombre],
                        'permission_id' => $permId,
                    ]);
                }
            }

            $key = str_replace('actions.', '', $clave);
            foreach (DB::table('roles')->get() as $rol) {
                $json = json_decode($rol->permissions ?? '{}', true) ?: [];
                $json['actions'][$key] = in_array($rol->id, $idsActivos, true);
                DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_usuario');

        if (!Schema::hasTable('permissions')) {
            return;
        }

        $claves = ['actions.vacaciones_notificar_rh', 'actions.vacaciones_notificar_nomina'];
        $ids = DB::table('permissions')->whereIn('clave', $claves)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['vacaciones_notificar_rh'], $json['actions']['vacaciones_notificar_nomina']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
