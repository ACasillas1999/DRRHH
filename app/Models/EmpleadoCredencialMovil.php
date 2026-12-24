<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpleadoCredencialMovil extends Model
{
    protected $table = 'empleado_credenciales_movil';

    protected $fillable = [
        'N_Empleado',
        'pin_hash',
        'remember_token_hash',
        'activo',
        'ultimo_acceso_at',
    ];

    protected $hidden = [
        'pin_hash',
        'remember_token_hash',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'ultimo_acceso_at' => 'datetime',
    ];

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }
}
