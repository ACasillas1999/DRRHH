<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Puesto extends Model
{
    protected $table = 'puestos';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];

    // Valores permitidos de puestos.Tipo_Pago (columna solo de DRRHH; NULL = sin definir).
    // Una sola lista para la validación del controlador y los radio buttons del modal.
    public const TIPOS_PAGO = ['Semanal', 'Quincenal'];

    public function laborales(): HasMany
    {
        return $this->hasMany(LaboralEmpleado::class, 'ID_Puesto', 'ID');
    }

    /**
     * Subdepartamentos que existen en cada departamento, sacados de los puestos.
     * Son las opciones del campo "Subdepartamento" del modal de usuarios (se guarda en
     * usuarios.SubDepartamento) y los mismos cuadros que dibuja el Organigrama.
     *
     * Vive aquí (y no en un controlador) porque lo usan Usuarios y el Organigrama.
     *
     * Llave = departamento normalizado (sin acentos, mayúsculas, sin espacios extra), la misma regla
     * que normalizar() del JS del modal, para que encuentre el departamento aunque cambie la escritura.
     *
     * @return array<string, array<int, string>>
     */
    public static function subdepartamentosPorDepartamento(): array
    {
        $filas = static::query()
            ->select('Departamento', 'SubDepartamento')
            ->distinct()
            ->whereNotNull('SubDepartamento')
            ->where('SubDepartamento', '!=', '')
            ->orderBy('SubDepartamento')
            ->get();

        $opciones = [];
        foreach ($filas as $fila) {
            $llave = Str::upper(Str::ascii(trim((string) $fila->Departamento)));
            $sub = trim((string) $fila->SubDepartamento);
            // Evita repetidos cuando el mismo subdepartamento está escrito con espacios de más
            if ($sub !== '' && !in_array($sub, $opciones[$llave] ?? [], true)) {
                $opciones[$llave][] = $sub;
            }
        }

        return $opciones;
    }
}
