<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboralEmpleado extends Model
{
    // Mapear a la tabla existente
    protected $table = 'laborales_empleado';

    // Llave primaria personalizada
    protected $primaryKey = 'ID';

    // Desactivar timestamps automáticos (created_at, updated_at)
    public $timestamps = false;

    // Permitir asignación masiva de campos
    protected $guarded = [];

    // Valores permitidos de laborales_empleado.Tipo_Pago (columna solo de DRRHH; NULL = sin definir).
    // Una sola lista para la validación (Agregar empleado / Editar laborales) y los radio buttons.
    public const TIPOS_PAGO = ['Semanal', 'Quincenal'];

    // Mensajes en español para la regla de Tipo_Pago (los usan EmpleadoCrearController y EmpleadoLaboralesController)
    public static function mensajesTipoPago(): array
    {
        return [
            'Tipo_Pago.required' => 'Selecciona el tipo de pago del empleado (Semanal o Quincenal).',
            'Tipo_Pago.in' => 'El tipo de pago debe ser Semanal o Quincenal.',
        ];
    }

    /**
     * Relación inversa con los datos personales
     */
    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class, 'ID_Puesto', 'ID');
    }

    public function razonSocial(): BelongsTo
    {
        // ojo: laborales_empleado.Nomeclatura vs razones_sociales.Nomenclatura (ortografía distinta en cada tabla)
        return $this->belongsTo(RazonSocial::class, 'Nomeclatura', 'Nomenclatura');
    }
}
