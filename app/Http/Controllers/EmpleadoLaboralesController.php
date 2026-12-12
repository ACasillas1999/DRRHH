<?php

namespace App\Http\Controllers;

use App\Models\EmpleadoDiaLaboral;
use App\Models\HistorialCambio;
use App\Models\LaboralEmpleado;
use App\Models\Puesto;
use App\Models\Ubicacion;
use App\Support\AsistenciaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmpleadoLaboralesController extends Controller
{
    public function edit(string $n_empleado)
    {
        $laboral = LaboralEmpleado::with('puesto')->where('N_Empleado', $n_empleado)->firstOrFail();
        $puestos = Puesto::orderBy('Nombre_Puesto')->get(['ID', 'Nombre_Puesto', 'Departamento']);
        // Departamentos para la cascada Departamento → Puesto (legacy: SELECT DISTINCT Departamento FROM puestos)
        $departamentos = Puesto::query()->whereNotNull('Departamento')->where('Departamento', '!=', '')->distinct()->orderBy('Departamento')->pluck('Departamento');
        // Sucursales físicas (legacy: get_ubicaciones.php → SELECT ID, Ubicacion FROM Ubicaciones)
        $ubicaciones = Ubicacion::query()->pluck('Ubicacion');
        // La razón social ya no sale de la tabla razones_sociales: la vista usa la lista fija del legacy

        $diasLaborales = AsistenciaHelper::diasLaboralesDe($n_empleado);
        $horaEntradaSabado = AsistenciaHelper::tablaDiasDisponible()
            ? EmpleadoDiaLaboral::where('N_Empleado', (int) $n_empleado)->value('hora_entrada_sabado')
            : null;

        // Opciones del campo "Jefe Directo"; se pasa el jefe actual para no perderlo si ya no está en la lista
        $opcionesJefe = LaboralEmpleado::opcionesJefeDirecto($laboral->Jefe_Directo_ID);

        return view('empleados.editar-laborales', compact(
            'laboral',
            'puestos',
            'departamentos',
            'ubicaciones',
            'diasLaborales',
            'horaEntradaSabado',
            'opcionesJefe'
        ));
    }

    public function update(Request $request, string $n_empleado): RedirectResponse
    {
        $laboral = LaboralEmpleado::where('N_Empleado', $n_empleado)->firstOrFail();

        $data = $request->validate([
            'ID_Puesto' => ['required', 'exists:puestos,ID'],
            // Obligatorios como en el legacy (los <select> tienen required)
            'Nomeclatura' => ['required', 'string', 'max:100'],
            'Fisica' => ['required', 'string', 'max:100'],
            'Salario_Diario' => ['nullable', 'numeric'],
            // Texto libre como en el legacy (bind "s"): hay valores como "9000 LIBRES", "N/A", "$500.00 A MES VENCIDO"
            'Sueldo' => ['nullable', 'string', 'max:255'],
            'Salario_Diario_Neto' => ['nullable', 'numeric'],
            'Sueldo_Neto' => ['nullable', 'string', 'max:255'],
            'Hora_Comida' => ['nullable', 'string', 'max:50'],
            'Efectivo' => ['nullable', 'numeric'],
            'Comision' => ['nullable', 'string', 'max:255'],
            'KPI' => ['nullable', 'string', 'max:255'],
            'Horario' => ['nullable', 'string', 'max:100'],
            // Tipo de pago: obligatorio y solo Semanal/Quincenal (columna de DRRHH; se guarda con el update de abajo)
            'Tipo_Pago' => ['required', Rule::in(LaboralEmpleado::TIPOS_PAGO)],
            // Jefe directo opcional ('' → NULL por ConvertEmptyStringsToNull); exists da mensaje claro antes que la FK
            'Jefe_Directo_ID' => ['nullable', 'integer', 'exists:usuarios,ID'],
            'Telefono_Empresarial' => ['nullable', 'string', 'max:30'],
            'Extension' => ['nullable', 'string', 'max:30'],
            'Correo_Empresarial' => ['nullable', 'email', 'max:150'],
            'dias_laborales' => ['nullable', 'array'],
            'dias_laborales.*' => ['integer', 'between:1,7'],
            'hora_entrada_sabado' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
        ], array_merge(LaboralEmpleado::mensajesTipoPago(), LaboralEmpleado::mensajesJefeDirecto()));

        // Extraer campos propios de DRRHH (no existen en laborales_empleado del legacy)
        $diasSeleccionados = $data['dias_laborales'] ?? null;
        $horaEntradaSabado = $data['hora_entrada_sabado'] ?? null;
        unset($data['dias_laborales'], $data['hora_entrada_sabado']);

        $data['Nomeclatura'] = $data['Nomeclatura'] ?? null;
        // Vacío → 0 solo en los campos numéricos del legacy (Salario_Diario, Salario_Diario_Neto, Efectivo)
        foreach (['Salario_Diario', 'Salario_Diario_Neto', 'Efectivo'] as $campo) {
            $data[$campo] = $data[$campo] ?? 0;
        }
        // Vacío → '' en los campos de texto, igual que el legacy (ya NO se convierte KPI/Comisión a 0)
        foreach (['Fisica', 'Hora_Comida', 'Horario', 'Telefono_Empresarial', 'Extension', 'Correo_Empresarial', 'Sueldo', 'Sueldo_Neto', 'Comision', 'KPI'] as $campo) {
            $data[$campo] = $data[$campo] ?? '';
        }

        $laboral->update($data);

        // Guardar excepción de días laborales en tabla propia de DRRHH (si difiere del default L-S o trae hora sábado)
        if (AsistenciaHelper::tablaDiasDisponible() && is_array($diasSeleccionados) && !empty($diasSeleccionados)) {
            $diasLimpios = array_values(array_unique(array_map('intval', $diasSeleccionados)));
            sort($diasLimpios);
            $horaSab = is_string($horaEntradaSabado) && trim($horaEntradaSabado) !== '' ? trim($horaEntradaSabado) : null;

            if ($diasLimpios === AsistenciaHelper::DEFAULT_DIAS_LABORALES && $horaSab === null) {
                EmpleadoDiaLaboral::where('N_Empleado', (int) $n_empleado)->delete();
            } else {
                EmpleadoDiaLaboral::updateOrCreate(
                    ['N_Empleado' => (int) $n_empleado],
                    [
                        'dias_laborales' => implode(',', $diasLimpios),
                        'hora_entrada_sabado' => $horaSab,
                    ]
                );
            }
        }

        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => $n_empleado,
            'Cambio' => "Actualización de datos laborales del empleado con ID: {$n_empleado}",
            // Hora de México como el legacy (su date() usa date.timezone=America/Mexico_City); la app sigue en UTC
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('empleados.show', $n_empleado)->with('status', 'Datos laborales actualizados correctamente.');
    }
}
