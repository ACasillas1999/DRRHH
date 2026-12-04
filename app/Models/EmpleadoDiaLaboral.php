<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpleadoDiaLaboral extends Model
{
    protected $table = 'empleado_dias_laborales';

    protected $guarded = [];

    /**
     * Devuelve los días laborales como arreglo de enteros ISO (1=Lun .. 7=Dom).
     */
    public function diasArray(): array
    {
        $raw = trim((string) $this->dias_laborales);
        if ($raw === '') {
            return [1, 2, 3, 4, 5, 6];
        }

        $dias = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $raw)),
            fn (int $d) => $d >= 1 && $d <= 7
        )));
        sort($dias);

        return $dias;
    }
}

