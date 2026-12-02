<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\RazonSocial;
use App\Models\LaboralEmpleado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RazonSocialController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->input('busqueda');
        
        $query = RazonSocial::orderBy('Nomenclatura');

        if (!empty($busqueda)) {
            $query->where(function($q) use ($busqueda) {
                $q->where('Nomenclatura', 'like', '%' . $busqueda . '%')
                  ->orWhere('Razon_Social_IMSS', 'like', '%' . $busqueda . '%')
                  ->orWhere('Representante_Legal', 'like', '%' . $busqueda . '%')
                  ->orWhere('RFC_Empresa', 'like', '%' . $busqueda . '%');
            });
        }

        $razonesSociales = $query->paginate(15);

        return view('razones-sociales.index', compact('razonesSociales', 'busqueda'));
    }

    public function create(): View
    {
        return view('razones-sociales.crear');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'Nomenclatura' => ['required', 'string', 'max:255', 'unique:razones_sociales,Nomenclatura'],
            'Razon_Social_IMSS' => ['required', 'string', 'max:255'],
            'Representante_Legal' => ['required', 'string', 'max:255'],
            'RFC_Empresa' => ['required', 'string', 'max:13'],
            'Registro_Patronal' => ['required', 'string', 'max:50'],
            'Declaraciones_A' => ['nullable', 'string', 'max:500'],
            'Declaraciones_B' => ['nullable', 'string', 'max:500'],
            'Declaraciones_F' => ['nullable', 'string', 'max:255'],
        ]);

        // El legacy guarda texto vacío (no NULL) cuando no se capturan las declaraciones;
        // Laravel convierte los campos vacíos a null, así que los regresamos a ''
        foreach (['Declaraciones_A', 'Declaraciones_B', 'Declaraciones_F'] as $campo) {
            $data[$campo] = $data[$campo] ?? '';
        }

        RazonSocial::create($data);

        // Mismo registro que el legacy (Agregar_Razon_Social.php): N_Empleado = 0 porque no es de un empleado
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Se Agrego nueva razon social con nombre: {$data['Nomenclatura']}",
            // Hora de México como el legacy; la app sigue en UTC
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('razones-sociales.index')
            ->with('status', 'Razón Social registrada correctamente.');
    }

    public function edit(string $id): View
    {
        $razonSocial = RazonSocial::findOrFail($id);
        return view('razones-sociales.editar', compact('razonSocial'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $razonSocial = RazonSocial::findOrFail($id);

        $data = $request->validate([
            'Nomenclatura' => ['required', 'string', 'max:255', 'unique:razones_sociales,Nomenclatura,' . $id],
            'Razon_Social_IMSS' => ['required', 'string', 'max:255'],
            'Representante_Legal' => ['required', 'string', 'max:255'],
            'RFC_Empresa' => ['required', 'string', 'max:13'],
            'Registro_Patronal' => ['required', 'string', 'max:50'],
            'Declaraciones_A' => ['nullable', 'string', 'max:500'],
            'Declaraciones_B' => ['nullable', 'string', 'max:500'],
            'Declaraciones_F' => ['nullable', 'string', 'max:255'],
        ]);

        // El legacy guarda texto vacío (no NULL) cuando no se capturan las declaraciones;
        // Laravel convierte los campos vacíos a null, así que los regresamos a ''
        foreach (['Declaraciones_A', 'Declaraciones_B', 'Declaraciones_F'] as $campo) {
            $data[$campo] = $data[$campo] ?? '';
        }

        $razonSocial->update($data);

        // Mismo registro que el legacy (Actualizar_Razon_Social.php): guarda el nombre NUEVO ("a nombre: X")
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Se Actualizo razon social a nombre: {$data['Nomenclatura']}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('razones-sociales.index')
            ->with('status', 'Razón Social actualizada correctamente.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $razonSocial = RazonSocial::findOrFail($id);

        // Validar si hay empleados asociados
        $empleadosAsociados = LaboralEmpleado::where('Nomeclatura', $razonSocial->Nomenclatura)->count();
        if ($empleadosAsociados > 0) {
            return redirect()->route('razones-sociales.index')
                ->with('error', "No es posible eliminar esta Razón Social porque está asignada a {$empleadosAsociados} empleado(s).");
        }

        $razonSocial->delete();

        // El legacy no tiene "eliminar razón social"; se deja registro con el mismo estilo que su alta/edición
        // (N_Empleado = 0 porque no es de un empleado). $razonSocial sigue en memoria tras delete()
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Se Elimino razon social con nombre: {$razonSocial->Nomenclatura}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('razones-sociales.index')
            ->with('status', 'Razón Social eliminada correctamente.');
    }
}
