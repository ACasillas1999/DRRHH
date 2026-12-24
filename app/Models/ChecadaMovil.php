<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecadaMovil extends Model
{
    protected $table = 'checadas_movil';

    protected $fillable = [
        'N_Empleado',
        'fecha',
        'hora',
        'tipo',
        'foto_path',
        'latitud',
        'longitud',
        'precision_metros',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'fecha' => 'date',
        'latitud' => 'float',
        'longitud' => 'float',
        'precision_metros' => 'integer',
    ];

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }
}
