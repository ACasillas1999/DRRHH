<?php

namespace App\Http\Controllers;

use App\Models\LaboralEmpleado;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    private const COLUMNAS_EXPORTABLES = [
        'Nomeclatura', 'Fisica', 'Fecha_Ingreso', 'Fecha_Egreso', 'N_Empleado', 'Nombre_Completo',
        'Nombre_Puesto', 'Departamento', 'Salario_Diario', 'IMSS', 'RFC', 'Sexo', 'Edad',
        'CURP', 'Fecha_Nacimiento', 'Domicilio', 'Estado_Civil', 'Telefono', 'Celular',
        'Correo_Electronico', 'Tel_Emergencia', 'Contacto_Emergencia', 'Parentesco_B', 'Domicilio_B', 'Horario', 'KPI',
        'Comision', 'Estatus', 'Telefono_Empresarial', 'Extension', 'Correo_Empresarial', 'Reclutador', 'motivo_baja', 'comentario',
    ];

    public function index(): View
    {
        $activos = DB::table('personales as p')
            ->join('laborales_empleado as le', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->join('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
            ->where('le.Estatus', 'ACTIVO')
            ->select('pu.Nombre_Puesto', 'le.Nomeclatura', 'pu.Departamento', 'le.Fisica')
            ->get();

        $porPuesto = $activos->countBy('Nombre_Puesto');
        $porNomenclatura = $activos->countBy('Nomeclatura');
        $porDepartamento = $activos->countBy('Departamento');
        $porEstatus = LaboralEmpleado::select('Estatus')->get()->countBy('Estatus');

        // Pestaña Plantilla: activos agrupados por puesto + razón social + departamento + sucursal.
        // Se mandan al navegador para que los filtros recalculen las barras sin recargar la página.
        $plantillaGrupos = $activos
            ->groupBy(fn ($a) => $a->Nombre_Puesto . '|' . $a->Nomeclatura . '|' . $a->Departamento . '|' . $a->Fisica)
            ->map(fn ($g) => [
                'puesto' => (string) $g[0]->Nombre_Puesto,
                'razon' => (string) $g[0]->Nomeclatura,
                'depto' => (string) $g[0]->Departamento,
                'sucursal' => (string) $g[0]->Fisica,
                'total' => $g->count(),
            ])
            ->values();
        $totalBajas = (int) ($porEstatus['BAJA'] ?? 0);

        // Gráfica "Empleados por estatus" de la pestaña Plantilla: todos los laborales (como $porEstatus),
        // agrupados por estatus + razón social + departamento + sucursal para que respondan a los filtros.
        // LEFT JOIN a puestos para no perder a quien no tenga puesto (el total sigue igual a $porEstatus)
        $estatusGrupos = DB::table('laborales_empleado as le')
            ->leftJoin('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
            ->selectRaw("le.Estatus as estatus, COALESCE(le.Nomeclatura, '') as razon, COALESCE(pu.Departamento, '') as depto, COALESCE(le.Fisica, '') as sucursal, COUNT(*) as total")
            ->groupBy('le.Estatus', 'le.Nomeclatura', 'pu.Departamento', 'le.Fisica')
            ->get()
            ->map(fn ($f) => ['estatus' => (string) $f->estatus, 'razon' => $f->razon, 'depto' => $f->depto, 'sucursal' => $f->sucursal, 'total' => (int) $f->total]);

        // Comparativa por sucursal: el cruce estimado ↔ actuales se hace EN MySQL (LEFT JOIN), igual que el legacy.
        // Así la collation de la BD trata 'QUERÉTARO' = 'QUERETARO' (acentos/mayúsculas); el === de PHP no lo hacía
        // y dejaba en 0 a los empleados de sucursales escritas con acento en los estimados.
        $actualesSub = DB::table('laborales_empleado as le')
            ->join('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
            ->where('le.Estatus', 'ACTIVO')
            ->select('le.Fisica', 'pu.Nombre_Puesto')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('le.Fisica', 'pu.Nombre_Puesto');

        $filasComparativa = DB::table('empleados_estimados as ee')
            ->leftJoinSub($actualesSub, 'act', function ($join) {
                $join->on('ee.Sucursal', '=', 'act.Fisica')
                     ->on('ee.Puesto', '=', 'act.Nombre_Puesto');
            })
            ->select('ee.Sucursal', 'ee.Departamento', 'ee.Puesto', 'ee.Estimado_Empleados')
            ->selectRaw('COALESCE(act.total, 0) as actuales')
            ->orderBy('ee.Sucursal')   // mismo orden que el legacy (botones y renglones)
            ->orderBy('ee.Puesto')
            ->get();

        $comparativaPorSucursal = [];
        $comparativaFilas = []; // misma info en lista plana (con departamento) para el mapa de cobertura
        foreach ($filasComparativa as $f) {
            $comparativaPorSucursal[$f->Sucursal][] = [
                'puesto' => $f->Puesto,
                'actuales' => (int) $f->actuales,
                'estimados' => (int) $f->Estimado_Empleados,
                'diferencia' => (int) $f->actuales - (int) $f->Estimado_Empleados,
            ];
            $comparativaFilas[] = [
                'sucursal' => (string) $f->Sucursal,
                'depto' => (string) $f->Departamento,
                'puesto' => (string) $f->Puesto,
                'actuales' => (int) $f->actuales,
                'estimados' => (int) $f->Estimado_Empleados,
            ];
        }

        // Comparativa global por puesto: misma lista y orden que el legacy (todos los nombres de `puestos`, con 0 si
        // no hay estimado), pero SIN su error: el legacy une `puestos` con los estimados renglón por renglón y, como
        // hay nombres de puesto repetidos en varios departamentos, su SUM salía multiplicado (CHOFER ALMACENISTA 120
        // en vez de 40). Aquí los estimados se suman ANTES de unirlos (un renglón por nombre) y MAX toma ese valor.
        $estimadosSub = DB::table('empleados_estimados')
            ->select('Puesto')
            ->selectRaw('SUM(Estimado_Empleados) as estimados')
            ->groupBy('Puesto');

        // Activos por nombre de puesto, igual que el legacy (COUNT DISTINCT)
        $activosSub = DB::table('laborales_empleado as le')
            ->join('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
            ->where('le.Estatus', 'ACTIVO')
            ->select('pu.Nombre_Puesto')
            ->selectRaw('COUNT(DISTINCT le.N_Empleado) as actuales')
            ->groupBy('pu.Nombre_Puesto');

        $filasGlobal = DB::table('puestos as pu')
            ->leftJoinSub($estimadosSub, 'est', 'pu.Nombre_Puesto', '=', 'est.Puesto')
            ->leftJoinSub($activosSub, 'act', 'pu.Nombre_Puesto', '=', 'act.Nombre_Puesto')
            ->select('pu.Nombre_Puesto')
            ->selectRaw('MAX(COALESCE(act.actuales, 0)) as actuales')
            ->selectRaw('MAX(COALESCE(est.estimados, 0)) as estimados')
            ->groupBy('pu.Nombre_Puesto')
            ->orderBy('pu.Nombre_Puesto')
            ->get();

        $comparativaGlobalPorPuesto = [];
        foreach ($filasGlobal as $f) {
            $comparativaGlobalPorPuesto[] = [
                'puesto' => $f->Nombre_Puesto,
                'actuales' => (int) $f->actuales,
                'estimados' => (int) $f->estimados,
                'diferencia' => (int) $f->actuales - (int) $f->estimados,
            ];
        }

        // Pestaña Ingresos / Renuncias: totales por mes y sucursal (el periodo se elige en el navegador).
        // Mismo criterio que ingresosRenuncias(): ingresos = empleados ACTIVOS por Fecha_Ingreso,
        // renuncias = empleados en BAJA por Fecha_Egreso. Se ignoran fechas de relleno (1900-01-01, 0000-00-00).
        $movimientosMes = [];
        foreach (['ingresos' => ['ACTIVO', 'fl.Fecha_Ingreso'], 'renuncias' => ['BAJA', 'fl.Fecha_Egreso']] as $tipo => [$estatus, $campo]) {
            $filas = DB::table('fechas_laborales as fl')
                ->join('laborales_empleado as le', 'le.N_Empleado', '=', 'fl.N_Empleado')
                ->where('le.Estatus', $estatus)
                ->whereNotNull('le.Fisica')
                ->where($campo, '>=', '2000-01-01')
                ->selectRaw("DATE_FORMAT($campo, '%Y-%m') as mes, le.Fisica as sucursal, COUNT(*) as total")
                ->groupBy('mes', 'le.Fisica')
                ->get();
            foreach ($filas as $f) {
                $movimientosMes[] = ['tipo' => $tipo, 'mes' => $f->mes, 'sucursal' => (string) $f->sucursal, 'total' => (int) $f->total];
            }
        }

        $columnasDisponibles = self::COLUMNAS_EXPORTABLES; // pestaña Exportar a Excel

        return view('reportes.index', compact(
            'porPuesto',
            'porNomenclatura',
            'porDepartamento',
            'porEstatus',
            'comparativaPorSucursal',
            'comparativaGlobalPorPuesto',
            'plantillaGrupos',
            'totalBajas',
            'estatusGrupos',
            'comparativaFilas',
            'movimientosMes',
            'columnasDisponibles'
        ));
    }

    public function ingresosRenuncias(Request $request): View
    {
        $fechaInicio = $request->input('fecha_inicio', '2020-01-01');
        $fechaFin = $request->input('fecha_fin', now()->format('Y-m-d'));

        // Incluye Fisica vacía ('') como el legacy (SELECT DISTINCT Fisica): sus empleados cuentan en el global.
        // NULL se excluye porque en el legacy `Fisica = NULL` nunca coincide (mismo resultado)
        $sucursales = LaboralEmpleado::whereNotNull('Fisica')->distinct()->pluck('Fisica');

        $contratacionesPorFecha = [];
        $renunciasPorFecha = [];

        foreach ($sucursales as $fisica) {
            $contrataciones = DB::table('fechas_laborales as fl')
                ->join('laborales_empleado as le', 'le.N_Empleado', '=', 'fl.N_Empleado')
                ->where('le.Estatus', 'ACTIVO')
                ->whereBetween('fl.Fecha_Ingreso', [$fechaInicio, $fechaFin])
                ->where('le.Fisica', $fisica)
                ->select('fl.Fecha_Ingreso')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('fl.Fecha_Ingreso')
                ->orderBy('fl.Fecha_Ingreso')
                ->get();

            $renuncias = DB::table('fechas_laborales as fl')
                ->join('laborales_empleado as le', 'le.N_Empleado', '=', 'fl.N_Empleado')
                ->where('le.Estatus', 'BAJA')
                ->whereBetween('fl.Fecha_Egreso', [$fechaInicio, $fechaFin])
                ->where('le.Fisica', $fisica)
                ->select('fl.Fecha_Egreso')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('fl.Fecha_Egreso')
                ->orderBy('fl.Fecha_Egreso')
                ->get();

            $contratacionesPorFecha[$fisica] = $contrataciones->pluck('total', 'Fecha_Ingreso')->toArray();
            $renunciasPorFecha[$fisica] = $renuncias->pluck('total', 'Fecha_Egreso')->toArray();
        }

        $contratacionesGlobales = [];
        $renunciasGlobales = [];
        foreach ($sucursales as $fisica) {
            foreach ($contratacionesPorFecha[$fisica] as $fecha => $total) {
                $contratacionesGlobales[$fecha] = ($contratacionesGlobales[$fecha] ?? 0) + $total;
            }
            foreach ($renunciasPorFecha[$fisica] as $fecha => $total) {
                $renunciasGlobales[$fecha] = ($renunciasGlobales[$fecha] ?? 0) + $total;
            }
        }
        ksort($contratacionesGlobales);
        ksort($renunciasGlobales);

        return view('reportes.ingresos-renuncias', compact(
            'fechaInicio',
            'fechaFin',
            'sucursales',
            'contratacionesPorFecha',
            'renunciasPorFecha',
            'contratacionesGlobales',
            'renunciasGlobales'
        ));
    }

    public function exportar(Request $request): View|JsonResponse
    {
        $columnasSeleccionadas = $request->input('columns', []);
        $previewData = [];

        // Vista previa pedida desde la pestaña "Exportar a Excel" de Reportes (fetch con Accept: application/json):
        // responde solo las columnas elegidas, sin salir de la página.
        if ($request->wantsJson()) {
            $columnas = array_values(array_intersect($columnasSeleccionadas, self::COLUMNAS_EXPORTABLES));
            $filas = empty($columnas) ? collect() : DB::table('personales as p')
                ->join('laborales_empleado as le', 'p.N_Empleado', '=', 'le.N_Empleado')
                ->join('fechas_laborales as fl', 'fl.N_Empleado', '=', 'le.N_Empleado')
                ->join('puestos as pu', 'pu.ID', '=', 'le.ID_Puesto')
                ->limit(50)
                ->get()
                ->map(fn ($row) => array_map(fn ($c) => $row->{$c} ?? '', $columnas));

            return response()->json(['columnas' => $columnas, 'filas' => $filas]);
        }

        if ($request->isMethod('post') && !empty($columnasSeleccionadas)) {
            $previewData = DB::table('personales as p')
                ->join('laborales_empleado as le', 'p.N_Empleado', '=', 'le.N_Empleado')
                ->join('fechas_laborales as fl', 'fl.N_Empleado', '=', 'le.N_Empleado')
                ->join('puestos as pu', 'pu.ID', '=', 'le.ID_Puesto')
                ->limit(50)
                ->get()
                ->map(fn ($row) => (array) $row);
        }

        return view('reportes.exportar', [
            'columnasDisponibles' => self::COLUMNAS_EXPORTABLES,
            'columnasSeleccionadas' => $columnasSeleccionadas,
            'previewData' => $previewData,
        ]);
    }

    public function exportarExcel(Request $request): StreamedResponse
    {
        $columnasSeleccionadas = array_values(array_intersect(
            $request->input('columns', []),
            self::COLUMNAS_EXPORTABLES
        ));

        abort_if(empty($columnasSeleccionadas), 422, 'No se seleccionaron columnas válidas para exportar.');

        $filas = DB::table('personales as p')
            ->join('laborales_empleado as le', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->join('fechas_laborales as fl', 'fl.N_Empleado', '=', 'le.N_Empleado')
            ->join('puestos as pu', 'pu.ID', '=', 'le.ID_Puesto')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach (array_values($columnasSeleccionadas) as $i => $columna) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', $columna);
        }

        foreach ($filas as $filaIndex => $fila) {
            foreach (array_values($columnasSeleccionadas) as $i => $columna) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . ($filaIndex + 2), $fila->{$columna} ?? '');
            }
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'RH_Personalizado.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Reporte de cumpleaños de empleados ACTIVOS agrupados/filtrables por mes.
     */
    public function cumpleanos(Request $request): View
    {
        $ahoraMx = now('America/Mexico_City');
        $mesActual = $ahoraMx->month;
        $diaActual = $ahoraMx->day;
        $mesSeleccionado = $request->query('mes');
        if ($mesSeleccionado !== null && $mesSeleccionado !== 'todos') {
            $mesNum = (int) $mesSeleccionado;
            $mesSeleccionado = ($mesNum >= 1 && $mesNum <= 12) ? (string) $mesNum : (string) $mesActual;
        } elseif ($mesSeleccionado === null) {
            $mesSeleccionado = (string) $mesActual;
        }

        $empleados = $this->consultarCumpleanosActivos();

        $ubicaciones = $empleados
            ->pluck('Fisica')
            ->filter(fn ($v) => trim((string) $v) !== '')
            ->unique()
            ->sort()
            ->values();

        return view('reportes.cumpleanos', compact(
            'empleados',
            'ubicaciones',
            'mesActual',
            'diaActual',
            'mesSeleccionado'
        ));
    }

    /**
     * Exporta a Excel el reporte de cumpleaños de empleados ACTIVOS (filtrado por mes/ubicación opcional).
     */
    public function exportarCumpleanosExcel(Request $request): StreamedResponse
    {
        $mes = $request->query('mes');
        $ubicacion = trim((string) $request->query('ubicacion', ''));

        $mesesNombre = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        $filas = $this->consultarCumpleanosActivos(
            ($mes !== null && $mes !== '' && $mes !== 'todos' && (int) $mes >= 1 && (int) $mes <= 12) ? (int) $mes : null,
            $ubicacion !== '' ? $ubicacion : null
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cumpleaños');

        $encabezados = ['N° Empleado', 'Nombre Completo', 'Fecha de Nacimiento', 'Puesto', 'Ubicación Física'];
        foreach ($encabezados as $i => $titulo) {
            $celda = Coordinate::stringFromColumnIndex($i + 1) . '1';
            $sheet->setCellValue($celda, $titulo);
            $sheet->getStyle($celda)->getFont()->setBold(true);
        }

        foreach ($filas as $idx => $emp) {
            $r = $idx + 2;
            $fechaFmt = $emp->Fecha_Nacimiento ? date('d/m/Y', strtotime($emp->Fecha_Nacimiento)) : '';
            $sheet->setCellValue("A{$r}", $emp->N_Empleado);
            $sheet->setCellValue("B{$r}", $emp->Nombre_Completo);
            $sheet->setCellValue("C{$r}", $fechaFmt);
            $sheet->setCellValue("D{$r}", $emp->Nombre_Puesto);
            $sheet->setCellValue("E{$r}", $emp->Fisica);
        }

        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sufijo = ($mes && isset($mesesNombre[(int) $mes])) ? '_' . $mesesNombre[(int) $mes] : '_Todos';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, "Cumpleanos_Activos{$sufijo}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function consultarCumpleanosActivos(?int $mes = null, ?string $ubicacion = null)
    {
        $query = DB::table('personales as p')
            ->join('laborales_empleado as le', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->leftJoin('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
            ->where('le.Estatus', 'ACTIVO')
            ->whereNotNull('p.Fecha_Nacimiento')
            ->where('p.Fecha_Nacimiento', '>', '1900-01-01');

        if ($mes !== null) {
            $query->whereMonth('p.Fecha_Nacimiento', $mes);
        }

        if ($ubicacion !== null) {
            $query->where('le.Fisica', $ubicacion);
        }

        return $query
            ->select([
                'p.N_Empleado',
                'p.Nombre_Completo',
                'p.Fecha_Nacimiento',
                DB::raw("COALESCE(pu.Nombre_Puesto, '') as Nombre_Puesto"),
                DB::raw("COALESCE(le.Fisica, '') as Fisica"),
                DB::raw('MONTH(p.Fecha_Nacimiento) as mes'),
                DB::raw('DAY(p.Fecha_Nacimiento) as dia'),
            ])
            ->orderByRaw('MONTH(p.Fecha_Nacimiento) ASC')
            ->orderByRaw('DAY(p.Fecha_Nacimiento) ASC')
            ->orderBy('p.Nombre_Completo')
            ->get();
    }
}
