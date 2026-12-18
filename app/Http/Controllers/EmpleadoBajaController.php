<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\DocumentoBaja;
use App\Models\EmpleadoReingreso;
use App\Models\FechaLaboral;
use App\Models\HistorialCambio;
use App\Models\LaboralEmpleado;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmpleadoBajaController extends Controller
{
    public function store(Request $request, string $n_empleado): RedirectResponse
    {
        $data = $request->validate([
            'fecha_baja' => ['required', 'date'],
            'motivo_baja' => ['required', 'string', 'max:255'],
            'recontratable' => ['nullable', 'string', 'max:10'],
             // Obligatorio como en el legacy (el textarea tiene required y maxlength="500")
            'comentarios' => ['required', 'string', 'max:500'],

        ]);

        $laboral = LaboralEmpleado::where('N_Empleado', $n_empleado)->firstOrFail();

        DB::transaction(function () use ($n_empleado, $data, $laboral) {
            $laboral->update(['Estatus' => 'BAJA']);

            // Actualizar únicamente el período laboral más reciente (preserva reingresos previos)
            $ultimaFecha = FechaLaboral::where('N_Empleado', $n_empleado)
                ->orderByDesc('ID')
                ->first();

            if ($ultimaFecha) {
                $ultimaFecha->update([
                    'Fecha_Egreso' => $data['fecha_baja'],
                    'motivo_baja' => $data['motivo_baja'],
                    'recontratable' => $data['recontratable'] ?? '',
                    'comentario' => $data['comentarios'] ?? '',
                ]);
            }

            HistorialCambio::create([
                'Usuario_ID' => auth()->id(),
                'N_Empleado' => $n_empleado,
                'Cambio' => "Se dio de BAJA a Empleado con ID: {$n_empleado}",
                // Hora de México como el legacy (su date() usa date.timezone=America/Mexico_City); la app sigue en UTC
                'Fecha_Hora' => now('America/Mexico_City'),

            ]);

            foreach (['RENUNCIA', 'ENCUESTA_DE_SALIDA', 'RATIFICACIÓN', 'FINIQUITO', 'FOLIO_BAJA'] as $nombreDocumento) {
                DocumentoBaja::create([
                    'N_Empleado' => $n_empleado,
                    'Nombre_Documento' => $nombreDocumento,
                    'Ruta_Documento' => null,
                    'Fecha_Subida' => null,
                ]);
            }
        });

        return redirect()->route('empleados.show', $n_empleado)->with('status', 'Empleado dado de baja correctamente.');
    }

    /**
     * Reactiva a un empleado en estatus BAJA (reingreso / personal de temporada).
     * Requiere permiso configurable: actions.empleados_reactivar.
     */
    public function reactivar(Request $request, string $n_empleado): RedirectResponse
    {
        $data = $request->validate([
            'fecha_reingreso' => ['required', 'date'],
            'tipo_reingreso'  => ['required', 'string', 'max:80'],
            'tipo_contrato'   => ['required', 'in:Determinado,Indeterminado'],
            'motivo'          => ['required', 'string', 'max:500'],
        ], [
            'fecha_reingreso.required' => 'Indica la fecha de reingreso.',
            'tipo_reingreso.required'  => 'Selecciona el tipo de reingreso.',
            'tipo_contrato.required'   => 'Selecciona el tipo de contrato para el reingreso.',
            'tipo_contrato.in'         => 'El tipo de contrato debe ser Determinado o Indeterminado.',
            'motivo.required'          => 'Ingresa el motivo o comentario de la reactivación.',
        ]);

        $laboral = LaboralEmpleado::where('N_Empleado', $n_empleado)->firstOrFail();

        if (strtoupper((string) $laboral->Estatus) !== 'BAJA') {
            return redirect()
                ->route('empleados.show', $n_empleado)
                ->with('error', 'Este empleado ya se encuentra en estatus ACTIVO.');
        }

        $usuario = auth()->user();
        $usuarioNombre = $usuario?->Nombre ?: ($usuario?->Username ?: 'Sistema');
        $contratosCreados = 0;

        DB::transaction(function () use ($n_empleado, $data, $laboral, $usuario, $usuarioNombre, &$contratosCreados) {
            $ultimaFecha = FechaLaboral::where('N_Empleado', $n_empleado)
                ->orderByDesc('ID')
                ->first();

            $fechaBajaAnterior = $ultimaFecha && !\App\Support\Fecha::vacia($ultimaFecha->Fecha_Egreso)
                ? $ultimaFecha->Fecha_Egreso
                : null;
            $motivoBajaAnterior = $ultimaFecha?->motivo_baja ?: null;

            // 1. Cambiar estatus a ACTIVO
            $laboral->update(['Estatus' => 'ACTIVO']);

            // 2. Registrar nuevo período laboral en fechas_laborales (mantiene intactos los períodos previos)
            $nuevaFechaLaboral = FechaLaboral::create([
                'N_Empleado'      => (int) $n_empleado,
                'Fecha_Ingreso'   => $data['fecha_reingreso'],
                'Fecha_Egreso'    => null,
                'Fecha_Alta_IMSS' => null,
                'Fecha_Baja_IMSS' => null,
                'motivo_baja'     => null,
                'comentario'      => '',
                'recontratable'   => '',
            ]);

            // 3. Generar los nuevos contratos pendientes de subir para este reingreso (conserva los anteriores)
            $nuevosContratos = $this->construirContratos($data['tipo_contrato'], $data['fecha_reingreso']);
            foreach ($nuevosContratos as $contrato) {
                Contrato::create(array_merge(['N_Empleado' => (int) $n_empleado], $contrato));
            }
            $contratosCreados = count($nuevosContratos);

            // 4. Registrar trazabilidad del reingreso
            EmpleadoReingreso::create([
                'N_Empleado'           => (int) $n_empleado,
                'Fecha_Reingreso'      => $data['fecha_reingreso'],
                'Fecha_Baja_Anterior'  => $fechaBajaAnterior,
                'Motivo_Baja_Anterior' => $motivoBajaAnterior,
                'Tipo_Reingreso'       => $data['tipo_reingreso'],
                'Motivo'               => trim($data['motivo']),
                'Usuario_ID'           => $usuario?->ID ?? auth()->id(),
                'Usuario_Nombre'       => $usuarioNombre,
                'Fecha_Laboral_ID'     => $nuevaFechaLaboral->ID ?? null,
            ]);

            // 5. Registrar en el Historial de Cambios global
            $fechaFmt = Carbon::parse($data['fecha_reingreso'])->format('d/m/Y');
            HistorialCambio::create([
                'Usuario_ID' => auth()->id(),
                'N_Empleado' => $n_empleado,
                'Cambio'     => "Se REACTIVÓ al empleado #{$n_empleado} ({$data['tipo_reingreso']}, contrato {$data['tipo_contrato']}) con fecha de reingreso {$fechaFmt}. Motivo: " . trim($data['motivo']),
                'Fecha_Hora' => now('America/Mexico_City'),
            ]);
        });

        return redirect()
            ->route('empleados.show', $n_empleado)
            ->with('status', 'Empleado reactivado correctamente. Recuerda subir los nuevos contratos generados.')
            ->with('contratos_reactivacion_pendientes', $contratosCreados);
    }

    /**
     * Misma estructura de contratos que al dar de alta un nuevo empleado.
     */
    private function construirContratos(string $tipo, string $fechaIngreso): array
    {
        if ($tipo === 'Indeterminado') {
            return [
                ['Tipo_de_Contrato' => 'Indeterminado', 'F_Inicio' => $fechaIngreso, 'F_Vence' => null],
                ['Tipo_de_Contrato' => 'Convenio', 'F_Inicio' => $fechaIngreso, 'F_Vence' => null],
            ];
        }

        $contratos = [];
        $inicio = Carbon::parse($fechaIngreso);

        for ($i = 0; $i < 3; $i++) {
            $vence = $inicio->copy()->addDays(28);
            $contratos[] = [
                'Tipo_de_Contrato' => 'Determinado',
                'F_Inicio' => $inicio->toDateString(),
                'F_Vence' => $vence->toDateString(),
            ];
            $inicio = $vence->copy()->addDay();
        }

        $contratos[] = ['Tipo_de_Contrato' => 'Indeterminado', 'F_Inicio' => $inicio->toDateString(), 'F_Vence' => null];
        $contratos[] = ['Tipo_de_Contrato' => 'Convenio', 'F_Inicio' => $inicio->toDateString(), 'F_Vence' => null];

        return $contratos;
    }
}
