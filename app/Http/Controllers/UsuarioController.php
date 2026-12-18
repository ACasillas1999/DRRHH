<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Puesto;
use App\Models\Responsable;
use App\Models\Role;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:usuarios,Username'],
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'rol' => ['required', 'string', 'exists:roles,name'],
            'departamento' => ['nullable', 'string', 'max:150'],
            // "Responsable" ya no viene del modal (12-09): se calcula solo, ver Responsable::idAutomatico()
            // Subdepartamento directo (texto, como en puestos). Opcional: un Jefe no lo necesita y un
            // Encargado/Gerente puede estar en el área sin subdepartamento
            'subdepartamento' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $nuevo = Usuario::create([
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

        // Historial (mejora sobre el legacy, que no registra altas de usuarios): quién lo agregó queda en Usuario_ID
        $ubicacion = trim(($data['departamento'] ?? '') . (!empty($data['subdepartamento']) ? ' / ' . $data['subdepartamento'] : ''));
        $this->registrarHistorial(
            "Nuevo usuario agregado: {$nuevo->Username} ({$nuevo->Rol}" . ($ubicacion !== '' ? ", {$ubicacion}" : '') . ')'
        );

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
            // 12-18: cambiar contraseña desde el modal. nullable = vacío no la cambia.
            // confirmed = debe coincidir con el campo password_confirmation
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'La nueva contraseña y su confirmación no coinciden.',
        ]);

        // Para el historial: columnas que se reportan y cómo estaban ANTES de guardar. Se toma aquí porque
        // después del update Laravel actualiza getOriginal() con los valores nuevos.
        // "Responsable" no se lista: lo calcula el sistema.
        $etiquetas = [
            'Username' => 'Usuario', 'Nombre' => 'Nombre', 'Correo' => 'Correo', 'Telefono' => 'Teléfono',
            'Rol' => 'Rol', 'Departamento' => 'Departamento', 'SubDepartamento' => 'Subdepartamento',
        ];
        $antes = $usuario->only(array_keys($etiquetas));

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

        // Historial: solo si algo cambió. getChanges() = las columnas que el update de arriba SÍ modificó
        $detalle = [];
        foreach (array_intersect_key($usuario->getChanges(), $etiquetas) as $columna => $nuevoValor) {
            $valorAntes = trim((string) ($antes[$columna] ?? '')) ?: '(vacío)';
            $valorDespues = trim((string) $nuevoValor) ?: '(vacío)';
            $detalle[] = "{$etiquetas[$columna]}: {$valorAntes} → {$valorDespues}";
        }
        // 12-18: contraseña nueva (solo si escribieron una). Se guarda cifrada con bcrypt igual que en
        // store(); el login del legacy la acepta porque usa password_verify(). Se guarda aparte del
        // update de arriba para que nunca aparezca en el detalle del historial.
        if (!empty($data['password'])) {
            $usuario->update(['Password' => bcrypt($data['password'])]);
            // En el historial solo QUE se cambió, jamás el valor
            $detalle[] = 'Contraseña cambiada';
        }

        if ($detalle) {
            $this->registrarHistorial(
                "Actualización del usuario {$usuario->Username}: " . implode('; ', $detalle)
            );
        }

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado correctamente.');
    }

    /**
     * Botón Desactivar / Activar de la tabla (12-18). Invierte usuarios.Activo (1 ↔ 0).
     *   - Desactivar: la persona ya no puede iniciar sesión, y si está dentro, el middleware
     *     CuentaActiva la saca en su siguiente clic.
     *   - No se permite desactivar tu propia cuenta (te quedarías fuera sin forma de regresar).
     *   - No borra nada: Activar la deja exactamente como estaba.
     */
    public function cambiarActivo(string $id): RedirectResponse
    {
        $usuario = Usuario::findOrFail($id);

        if ((int) $usuario->ID === (int) auth()->id()) {
            return redirect()->route('usuarios.index')
                ->withErrors(['activo' => 'No puedes desactivar tu propia cuenta.']);
        }

        // ?? 1: si por algo viene null se toma como activa (el valor por defecto de la columna)
        $nuevo = (int) ($usuario->Activo ?? 1) === 1 ? 0 : 1;
        $usuario->update(['Activo' => $nuevo]);

        $accion = $nuevo === 1 ? 'activada' : 'desactivada';
        $this->registrarHistorial("Cuenta {$accion}: {$usuario->Username}");

        return redirect()->route('usuarios.index')
            ->with('status', "La cuenta de {$usuario->Username} fue {$accion}.");
    }

    /**
     * Un renglón en historial_cambios por alta/edición de usuario (12-10, pedido del usuario; el legacy no lo hace).
     *   - Usuario_ID: quién hizo el cambio (el que inició sesión).
     *   - N_Empleado = 0: no es un cambio de un empleado (misma convención que Estimados y Razones Sociales).
     *     Por eso en el historial del LEGACY no se ve (historial.php hace JOIN con personales); en DRRHH sí.
     *   - Str::limit: corta a 255 caracteres por si la columna Cambio es VARCHAR(255) (un texto más largo
     *     haría fallar el guardado en MySQL estricto).
     */
    private function registrarHistorial(string $cambio): void
    {
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => Str::limit($cambio, 255, ''),
            // Hora de México como el resto del historial (la app corre en UTC)
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);
    }
}
