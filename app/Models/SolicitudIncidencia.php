<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudIncidencia extends Model
{
    protected $table = 'solicitudes_incidencias';

    protected $guarded = [];

    protected $casts = [
        'Fecha_Revision' => 'datetime',
    ];

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_APROBADA  = 'APROBADA';
    public const ESTATUS_RECHAZADA = 'RECHAZADA';

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Solicitado_Por', 'ID');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Revisado_Por', 'ID');
    }
}
