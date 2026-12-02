<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Responsable;
use App\Models\Puesto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResponsableController extends Controller
{
    public function index(): View
    {
        $responsables = \DB::table('Responsables as r')
            ->join('personales as p', 'r.Responsable', '=', 'p.N_Empleado')
            ->select('r.*', 'p.N_Empleado', 'p.Nombre_Completo')
            ->orderBy('r.Departamento')
            ->get();

        $departamentosList = Puesto::distinct()
            ->whereNotNull('Departamento')
            ->where('Departamento', '!=', '')
            ->orderBy('Departamento')
            ->pluck('Departamento');

        return view('responsables.index', compact('responsables', 'departamentosList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $val = $request->validate([
            'departamento'  => ['required', 'string', 'max:255'],
            'subdepartamento' => ['required', 'string', 'max:255'],
            'responsable'   => ['required', 'string', 'max:255'],
        ]);

        Responsable::create([
            'Departamento'    => $val['departamento'],
            'SubDepartamento' => $val['subdepartamento'],
            'Responsable'     => $val['responsable'],
        ]);

        // Mismo historial que el legacy (process_responsable.php); hora de México como su date()
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => $val['responsable'],
            'Cambio' => "Nuevo Responsable Agregado con ID: {$val['responsable']}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('responsables.index')
            ->with('status', 'Responsable asignado correctamente.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $responsable = Responsable::findOrFail($id);
        $responsable->delete();

        // Mismo historial que el legacy (process_responsable.php). OJO: el legacy guarda en N_Empleado
        // el ID de la fila de responsables (no un número de empleado); se copia igual por la regla de BD
        // compartida. $responsable sigue en memoria después de delete(), por eso se puede leer su ID
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => $responsable->ID,
            'Cambio' => "Eliminacion en lista de Responsables: {$responsable->ID}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('responsables.index')
            ->with('status', 'Asignación de responsable eliminada correctamente.');
    }
}
