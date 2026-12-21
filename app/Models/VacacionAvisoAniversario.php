<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bitácora de avisos de vacaciones por aniversario (12-21). Ver comando vacaciones:aviso-aniversario.
 */
class VacacionAvisoAniversario extends Model
{
    protected $table = 'vacaciones_avisos_aniversario';
    protected $guarded = [];

    protected $casts = [
        'Fecha_Aniversario' => 'date',
        'Fecha_Limite'      => 'date',
        'Enviado_En'        => 'datetime',
    ];

    public const TIPO_AVISO_90 = 'AVISO_90';

    public const ESTATUS_ENVIADO      = 'ENVIADO';
    public const ESTATUS_FALLIDO      = 'FALLIDO';
    public const ESTATUS_SIN_TELEFONO = 'SIN_TELEFONO';
}
