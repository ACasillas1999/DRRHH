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
     * Opciones del campo "Subdepartamento" del modal de usuarios, agrupadas por departamento.
     *
     * Son los registros de responsables (misma consulta que el legacy get_responsables.php).
     * El modal guarda su ID en usuarios.Responsable, igual que el legacy, así ambas apps
     * entienden el dato (organigrama, Incidencias y Vacaciones del legacy).
     *
     * Vive aquí (y no en un controlador) porque lo usan Usuarios y el Organigrama:
     * un solo lugar que cambiar si cambia la consulta.
     *
     * Llave = departamento normalizado (sin acentos, mayúsculas, sin espacios extra) para que
     * "Comercial " del registro coincida con "COMERCIAL" del select, como haría MySQL (_ci).
     *
     * @return array<string, array<int, array{id: string, texto: string}>>
     */
    public static function opcionesPorDepartamento(): array
    {
        $responsables = DB::table('responsables as r')
            // El join con personales se conserva aunque ya no se muestre el nombre: deja fuera los
            // responsables cuyo empleado no existe, igual que el legacy get_responsables.php
            ->join('personales as p', 'r.Responsable', '=', 'p.N_Empleado')
            ->join('laborales_empleado as le', 'le.N_Empleado', '=', 'p.N_Empleado')
            ->select('r.ID', 'r.Departamento', 'r.SubDepartamento', 'le.Fisica')
            ->orderBy('r.SubDepartamento')
            ->get();

        $opciones = [];
        foreach ($responsables as $r) {
            $llave = Str::upper(Str::ascii(trim((string) $r->Departamento)));
            $opciones[$llave][] = [
                'id' => (string) $r->ID,
                // Solo "SUBDEPARTAMENTO — SUCURSAL" (sin el nombre del responsable, a pedido del usuario)
                'texto' => trim((string) $r->SubDepartamento) . ' — ' . trim((string) $r->Fisica),
            ];
        }

        return $opciones;
    }
}
