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

    // Mensajes en español para la regla de Jefe_Directo_ID
    public static function mensajesJefeDirecto(): array
    {
        return [
            'Jefe_Directo_ID.integer' => 'El jefe directo elegido no es válido.',
            'Jefe_Directo_ID.exists' => 'El jefe directo elegido no existe en Usuarios.',
        ];
    }

    /**
     * Opciones del campo "Jefe directo": todos los usuarios menos los de rol BAJA, ordenados por nombre.
     * Texto: "NOMBRE — Rol (DEPARTAMENTO)". Si el empleado ya tiene un jefe que no está en la lista
     * (p. ej. un usuario que pasó a BAJA), se agrega para no borrarlo al guardar.
     *
     * @return array<int, string>  [ID de usuario => texto]
     */
    public static function opcionesJefeDirecto(?int $jefeActualId = null): array
    {
        $etiqueta = fn ($u) => trim($u->Nombre) . ' — ' . ($u->Rol ?: 'Sin rol')
            . (trim((string) $u->Departamento) !== '' ? ' (' . trim($u->Departamento) . ')' : '');

        $opciones = Usuario::query()
            ->where(fn ($q) => $q->whereNull('Rol')->orWhere('Rol', '!=', 'BAJA'))
            ->orderBy('Nombre')
            ->get(['ID', 'Nombre', 'Rol', 'Departamento'])
            ->mapWithKeys(fn ($u) => [$u->ID => $etiqueta($u)])
            ->all();

        if ($jefeActualId && !isset($opciones[$jefeActualId])) {
            $actual = Usuario::find($jefeActualId, ['ID', 'Nombre', 'Rol', 'Departamento']);
            if ($actual) {
                $opciones[$actual->ID] = $etiqueta($actual) . ' (valor actual)';
            }
        }

        return $opciones;
    }

    // Jefe directo del empleado (usuarios.ID). NULL = sin jefe directo
    public function jefeDirecto(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Jefe_Directo_ID', 'ID');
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
