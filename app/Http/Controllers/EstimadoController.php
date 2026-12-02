<?php

namespace App\Http\Controllers;

use App\Models\EmpleadoEstimado;
use App\Models\HistorialCambio;
use App\Models\Puesto;
use App\Models\Ubicacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstimadoController extends Controller
{
    public function index(): View
    {
        $estimadosTodos = EmpleadoEstimado::orderBy('Sucursal')->orderBy('Departamento')->orderBy('Puesto')->get();
        $estimadosPorSucursal = $estimadosTodos->groupBy('Sucursal');

        $sucursales = Ubicacion::orderBy('Ubicacion')->pluck('Ubicacion');
        $puestos = Puesto::orderBy('Nombre_Puesto')->get(['Nombre_Puesto', 'Departamento']);

        return view('estimados.index', compact('estimadosPorSucursal', 'sucursales', 'puestos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'Sucursal' => ['required', 'string', 'max:150'],
            'Departamento' => ['required', 'string', 'max:150'],
            'Puesto' => ['required', 'string', 'max:150'],
            'Estimado_Empleados' => ['required', 'integer', 'min:0'],
        ]);

        EmpleadoEstimado::create($data);

        // Mismo registro que el legacy (Funcion_Agregar_Estimados.php): N_Empleado = 0 porque no es de un empleado
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Nuevo puesto estimado agregado a: {$data['Sucursal']}",
            // Hora de México como el legacy; la app sigue en UTC
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('estimados.index')->with('status', 'Empleado estimado agregado correctamente.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $estimado = EmpleadoEstimado::findOrFail($id);

        $data = $request->validate([
            'Departamento' => ['required', 'string', 'max:150'],
            'Puesto' => ['required', 'string', 'max:150'],
            'Estimado_Empleados' => ['required', 'integer', 'min:0'],
        ]);

        $estimado->update($data);

        // Mismo texto que el legacy (Funcion_Actualizar_Empleados_Estimados.php). El legacy guarda una sucursal
        // completa y registra solo el último puesto; DRRHH edita un renglón, así que registra el puesto editado
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Actualizacion de Numeros Estimado del Puesto con Nombre: {$data['Puesto']}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('estimados.index')->with('status', 'Empleado estimado actualizado correctamente.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $estimado = EmpleadoEstimado::findOrFail($id);
        $estimado->delete();

        // El legacy no tiene "eliminar estimado"; se deja registro con el estilo de su alta/edición
        // (N_Empleado = 0 porque no es de un empleado). $estimado sigue en memoria tras delete()
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Puesto estimado eliminado de: {$estimado->Sucursal} con Nombre: {$estimado->Puesto}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('estimados.index')->with('status', 'Empleado estimado eliminado correctamente.');
    }
}
