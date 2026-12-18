<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpleadoReingreso extends Model
{
    protected $table = 'empleado_reingresos';

    protected $guarded = [];

    protected $casts = [
        'Fecha_Reingreso' => 'date',
        'Fecha_Baja_Anterior' => 'date',
    ];

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Usuario_ID', 'ID');
    }
}
