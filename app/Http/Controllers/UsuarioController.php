<?php

namespace App\Http\Controllers;

use App\Models\Puesto;
use App\Models\Role;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        $usuarios = Usuario::orderBy('Nombre')->get();

        $departamentos = Puesto::distinct()
            ->whereNotNull('Departamento')
            ->where('Departamento', '!=', '')
            ->orderBy('Departamento')
            ->pluck('Departamento');

        // Opciones del campo "Subdepartamento": son los registros de responsables (misma consulta
        // que el legacy get_responsables.php). Se guarda su ID en usuarios.Responsable, igual que el
        // legacy, así ambas apps entienden el dato (organigrama, Incidencias y Vacaciones del legacy).
        // Se mandan con la página (son pocos) en vez de pedirlos con fetch: así no hay espera
        // y no se borra el dato si alguien guarda antes de que cargue la lista.
        $responsables = DB::table('responsables as r')
            ->join('personales as p', 'r.Responsable', '=', 'p.N_Empleado')
            ->join('laborales_empleado as le', 'le.N_Empleado', '=', 'p.N_Empleado')
            ->select('r.ID', 'r.Departamento', 'r.SubDepartamento', 'p.Nombre_Completo', 'le.Fisica')
            ->orderBy('r.SubDepartamento')
            ->get();

        // Agrupados por departamento con llave normalizada (sin acentos, mayúsculas, sin espacios extra)
        // para que "Comercial " del registro coincida con "COMERCIAL" del select, como haría MySQL (_ci)
        $responsablesPorDepartamento = [];
        foreach ($responsables as $r) {
            $llave = Str::upper(Str::ascii(trim((string) $r->Departamento)));
            $responsablesPorDepartamento[$llave][] = [
                'id' => (string) $r->ID,
                'texto' => trim((string) $r->SubDepartamento) . ' — ' . trim((string) $r->Fisica)
                    . ' (' . trim((string) $r->Nombre_Completo) . ')',
            ];
        }

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'departamentos' => $departamentos,
            'responsablesPorDepartamento' => $responsablesPorDepartamento,
            // Los roles salen de la tabla roles (se crean en /roles)
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:usuarios,Username'],
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'rol' => ['required', 'string', 'exists:roles,name'],
            'departamento' => ['nullable', 'string', 'max:150'],
            'responsable' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        Usuario::create([
            'Username' => $data['username'],
            'Password' => bcrypt($data['password']),
            'Rol' => $data['rol'],
            'Nombre' => $data['nombre'],
            'Correo' => $data['correo'],
            'Telefono' => $data['telefono'] ?? '',
            'Departamento' => $data['departamento'] ?? '',
            'Responsable' => $data['responsable'] ?? '',
        ]);

        return redirect()->route('usuarios.index')->with('status', 'Usuario agregado correctamente.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $usuario = Usuario::findOrFail($id);

        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:usuarios,Username,' . $id . ',ID'],
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'rol' => ['required', 'string', 'exists:roles,name'],
            'departamento' => ['nullable', 'string', 'max:150'],
            'responsable' => ['nullable', 'string', 'max:50'],
        ]);

        $usuario->update([
            'Username' => $data['username'],
            'Rol' => $data['rol'],
            'Nombre' => $data['nombre'],
            'Correo' => $data['correo'],
            'Telefono' => $data['telefono'] ?? '',
            'Departamento' => $data['departamento'] ?? '',
            'Responsable' => $data['responsable'] ?? '',
        ]);

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }
}
