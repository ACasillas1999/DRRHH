<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Responsable extends Model
{
    protected $table = 'Responsables';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];

    /**
     * ID de responsables que le toca a un usuario, calculado solo (el campo "Responsable" ya no
     * está en el modal de usuarios: 12-09, pedido del usuario al ocultar el submódulo Responsables).
     *
     * Por qué hace falta: el legacy (incidencias.php, vacaciones.php, incapacidades.php) usa
     * usuarios.Responsable para saber QUÉ empleados ve un Jefe, Encargado o Gerente. Vacío = no ve a nadie.
     *
     * Regla (solo filas cuyo empleado existe, igual que las opciones que tenía el modal):
     *   - Encargado / Gerente: la fila con su mismo Departamento y Subdepartamento.
     *   - Jefe: la fila "JEFE DE DEPARTAMENTO" de su departamento; si no hay, cualquier fila del
     *     departamento SIEMPRE QUE todas sean de la misma persona (el legacy del Jefe solo mira
     *     departamento + persona responsable, no el subdepartamento).
     *   - Otros roles (Admin, RH...): el legacy no lo usa -> null.
     * Si hay varias filas posibles (p. ej. una por sucursal) o ninguna -> null: no se adivina.
     * Textos comparados normalizados (sin acentos, mayúsculas, sin espacios extra), como MySQL _ci.
     */
    public static function idAutomatico(?string $rol, ?string $departamento, ?string $subdepartamento): ?string
    {
        $normalizar = fn ($texto) => Str::upper(Str::ascii(trim((string) $texto)));
        $dep = $normalizar($departamento);
        $sub = $normalizar($subdepartamento);

        if ($dep === '' || !in_array($rol, ['Jefe', 'Encargado', 'Gerente'], true)) {
            return null;
        }

        // Todas las filas del departamento (la tabla es chica: se filtra en PHP para normalizar igual que el resto)
        $filas = DB::table('responsables as r')
            ->join('personales as p', 'r.Responsable', '=', 'p.N_Empleado')
            ->select('r.ID', 'r.Departamento', 'r.SubDepartamento', 'r.Responsable')
            ->get()
            ->filter(fn ($r) => $normalizar($r->Departamento) === $dep);

        if ($rol === 'Jefe') {
            $deJefe = $filas->filter(fn ($r) => $normalizar($r->SubDepartamento) === 'JEFE DE DEPARTAMENTO');
            if ($deJefe->count() === 1) {
                return (string) $deJefe->first()->ID;
            }
            // Sin fila de jefe: sirve cualquiera si todas son de la misma persona
            if ($filas->isNotEmpty() && $filas->pluck('Responsable')->unique()->count() === 1) {
                return (string) $filas->sortBy('ID')->first()->ID;
            }
            return null;
        }

        // Encargado / Gerente: necesita subdepartamento y una sola fila que coincida
        if ($sub === '') {
            return null;
        }
        $coinciden = $filas->filter(fn ($r) => $normalizar($r->SubDepartamento) === $sub);

        return $coinciden->count() === 1 ? (string) $coinciden->first()->ID : null;
    }
}
