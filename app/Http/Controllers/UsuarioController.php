<?php

namespace App\Http\Controllers;

use App\Models\Puesto;
use App\Models\Responsable;
use App\Models\Role;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            // Opciones del campo "Subdepartamento" directo (usuarios.SubDepartamento): todos los
            // subdepartamentos que existen en los puestos, tengan o no responsable dado de alta
            'subdepartamentosPorDepartamento' => Puesto::subdepartamentosPorDepartamento(),
            // Los roles salen de la tabla roles (se crean en /roles)
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Tipo de alta del organigrama (el botón "+" donde se dio clic). Misma regla que el modal,
        // revisada aquí porque el HTML se puede modificar desde el navegador:
        //   departamento    -> solo Jefe (sin subdepartamento: manda en todo el departamento)
        //   subdepartamento -> solo Encargado o Gerente (con su subdepartamento o "Sin subdepartamento")
        // Desde Usuarios no se manda y todo queda libre, como siempre.
        $alta = $request->input('alta');
        $reglaRolPorAlta = match ($alta) {
            'departamento' => [Rule::in(['Jefe'])],
            'subdepartamento' => [Rule::in(['Encargado', 'Gerente'])],
            default => [],
        };

        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:usuarios,Username'],
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            // array_merge: las reglas de siempre + la del tipo de alta (si hay)
            'rol' => array_merge(['required', 'string', 'exists:roles,name'], $reglaRolPorAlta),
            'departamento' => ['nullable', 'string', 'max:150'],
            // "Responsable" ya no viene del modal (12-09): se calcula solo, ver Responsable::idAutomatico()
            // Subdepartamento directo (texto, como en puestos). Opcional: un Jefe no lo necesita y un
            // Encargado/Gerente puede estar en el área sin subdepartamento
            'subdepartamento' => ['nullable', 'string', 'max:255'],
            // Subdepartamento del cuadro del organigrama: no se guarda, solo para reabrir el modal si hay error
            'sub_cuadro' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            // De dónde se abrió el modal: solo se acepta "organigrama" (lista cerrada, no una URL libre)
            'origen' => ['nullable', 'in:organigrama'],
            // Tipo de alta: lista cerrada y solo tiene sentido viniendo del organigrama
            'alta' => ['nullable', 'in:departamento,subdepartamento', 'prohibited_unless:origen,organigrama'],
        ], [
            'rol.in' => $alta === 'departamento'
                ? 'Desde el departamento solo se puede agregar un Jefe.'
                : 'Desde un subdepartamento solo se puede agregar un Encargado o un Gerente.',
            // Solo pasan si alguien modifica el formulario: un mensaje genérico basta
            'alta.in' => 'Tipo de alta no válido.',
            'alta.prohibited_unless' => 'Tipo de alta no válido.',
        ]);

        // Un Jefe agregado desde el departamento no lleva subdepartamento aunque llegue uno
        if ($alta === 'departamento') {
            $data['subdepartamento'] = null;
        }

        Usuario::create([
            'Username' => $data['username'],
            'Password' => bcrypt($data['password']),
            'Rol' => $data['rol'],
            'Nombre' => $data['nombre'],
            'Correo' => $data['correo'],
            'Telefono' => $data['telefono'] ?? '',
            'Departamento' => $data['departamento'] ?? '',
            // Calculado: el legacy lo necesita para saber qué empleados ve (vacío si no hay una sola coincidencia)
            'Responsable' => Responsable::idAutomatico($data['rol'], $data['departamento'] ?? null, $data['subdepartamento'] ?? null) ?? '',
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
            // "Responsable" ya no viene del modal (12-09): se calcula solo (abajo)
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
            // Calculado con los datos nuevos; si no hay una sola coincidencia se CONSERVA el que ya tenía
            // (así editar en DRRHH nunca le quita a nadie lo que ve en el legacy)
            'Responsable' => Responsable::idAutomatico($data['rol'], $data['departamento'] ?? null, $data['subdepartamento'] ?? null)
                ?? $usuario->Responsable,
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
