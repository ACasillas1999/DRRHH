<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NotificacionUsuario extends Model
{
    protected $table = 'notificaciones_usuario';

    protected $guarded = [];

    protected $casts = [
        'Leida_At' => 'datetime',
    ];

    /**
     * Registra una notificación de seguimiento para un usuario específico (si es distinto al actor).
     */
    public static function notificar(
        ?int $destinatarioId,
        string $modulo,
        string $tipo,
        string $titulo,
        string $mensaje,
        ?string $url = null,
        ?int $referenciaId = null,
        ?int $actorId = null
    ): void {
        if (!$destinatarioId || $destinatarioId <= 0) {
            return;
        }
        if ($actorId && $destinatarioId === $actorId) {
            return;
        }
        if (!Schema::hasTable('notificaciones_usuario')) {
            return;
        }

        static::create([
            'Usuario_ID'    => $destinatarioId,
            'Modulo'        => $modulo,
            'Tipo'          => $tipo,
            'Titulo'        => mb_substr($titulo, 0, 180),
            'Mensaje'       => mb_substr($mensaje, 0, 450),
            'Url'           => $url,
            'Referencia_ID' => $referenciaId,
        ]);
    }
}
