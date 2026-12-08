<?php

namespace App\Http\Controllers;

use App\Models\Puesto;
use App\Models\Responsable;
use App\Models\Role;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'departamentos' => $departamentos,
            // Opciones del campo "Subdepartamento" (registros de responsables). Se mandan con la
            // página (son pocos) en vez de pedirlos con fetch: no hay espera y no se borra el dato
            // si alguien guarda antes de que cargue la lista. Consulta compartida con el Organigrama.
            'responsablesPorDepartamento' => Responsable::opcionesPorDepartamento(),
            // Opciones del campo "Subdepartamento" directo (usuarios.SubDepartamento): todos los
            // subdepartamentos que existen en los puestos, tengan o no responsable dado de alta
            'subdepartamentosPorDepartamento' => Puesto::subdepartamentosPorDepartamento(),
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
            // Subdepartamento directo (texto, como en puestos). Opcional: un Jefe no lo necesita
            'subdepartamento' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            // De dónde se abrió el modal: solo se acepta "organigrama" (lista cerrada, no una URL libre)
            'origen' => ['nullable', 'in:organigrama'],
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
            // Columna nueva solo de DRRHH (el legacy no la manda ni la lee): vacío se guarda como NULL
            'SubDepartamento' => $data['subdepartamento'] ?? null,
        ]);

        // Si se agregó desde el organigrama, regresa ahí con el mismo departamento abierto
        if (($data['origen'] ?? null) === 'organigrama') {
            return redirect()
                ->route('organigrama.index', ['abrir' => $data['departamento'] ?? ''])
                ->with('status', 'Usuario agregado correctamente.');
        }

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
            'subdepartamento' => ['nullable', 'string', 'max:255'],
            // De dónde se abrió el modal: solo se acepta "organigrama" (lista cerrada, no una URL libre)
            'origen' => ['nullable', 'in:organigrama'],
        ]);

        $usuario->update([
            'Username' => $data['username'],
            'Rol' => $data['rol'],
            'Nombre' => $data['nombre'],
            'Correo' => $data['correo'],
            'Telefono' => $data['telefono'] ?? '',
            'Departamento' => $data['departamento'] ?? '',
            'Responsable' => $data['responsable'] ?? '',
            'SubDepartamento' => $data['subdepartamento'] ?? null,
        ]);

        // Si se editó desde el organigrama, regresa ahí con su departamento (el nuevo, si se cambió) abierto
        if (($data['origen'] ?? null) === 'organigrama') {
            return redirect()
                ->route('organigrama.index', ['abrir' => $data['departamento'] ?? ''])
                ->with('status', 'Usuario actualizado correctamente.');
        }

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }
}
