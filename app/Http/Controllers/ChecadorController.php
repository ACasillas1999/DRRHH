<?php

namespace App\Http\Controllers;

use App\Models\Checador;
use App\Models\Personal;
use App\Services\HikCentralService;
use App\Support\AsistenciaHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class ChecadorController extends Controller
{
    public function __construct(
        private readonly HikCentralService $hikCentral
    ) {}

    // Códigos de evento "acceso concedido" (0x1), "tarjeta exitosa" (0x5), "rostro reconocido" (0x4b)
    private const CODIGOS_CHECADA_EXITOSA = '0x1,0x5,0x4b';

    /**
     * CRUD: Listado de checadores
     */
    public function index()
    {
        $checadores = Checador::orderBy('nombre')->get();
        return view('checadores.index', compact('checadores'));
    }

    /**
     * CRUD: Guardar nuevo checador
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:checadores,nombre',
            'ip' => 'required|string|max:50',
            'puerto' => 'required|integer',
            'usuario' => 'required|string|max:50',
            'password' => 'required|string|max:100',
        ]);

        $checador = Checador::create([
            'nombre' => $request->input('nombre'),
            'ip' => $request->input('ip'),
            'puerto' => $request->input('puerto'),
            'usuario' => $request->input('usuario'),
            'password' => $request->input('password'),
            'activo' => $request->has('activo') ? 1 : 0
        ]);

        return redirect()->route('checadores.index')->with('success', 'Checador creado correctamente.');
    }

    /**
     * CRUD: Actualizar checador
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:checadores,nombre,' . $id,
            'ip' => 'required|string|max:50',
            'puerto' => 'required|integer',
            'usuario' => 'required|string|max:50',
            'password' => 'required|string|max:100',
        ]);

        $checador = Checador::findOrFail($id);
        $checador->update([
            'nombre' => $request->input('nombre'),
            'ip' => $request->input('ip'),
            'puerto' => $request->input('puerto'),
            'usuario' => $request->input('usuario'),
            'password' => $request->input('password'),
            'activo' => $request->has('activo') ? 1 : 0
        ]);

        return redirect()->route('checadores.index')->with('success', 'Checador actualizado correctamente.');
    }

    /**
     * CRUD: Eliminar checador
     */
    public function destroy($id)
    {
        $checador = Checador::findOrFail($id);
        $checador->delete();

        return redirect()->route('checadores.index')->with('success', 'Checador eliminado correctamente.');
    }

    /**
     * CONSULTAS HIKCENTRAL: Vista principal para consultas específicas de eventos en HikCentral OpenAPI
     */
    public function lector()
    {
        $hikCentralConfigured = $this->hikCentral->isConfigured();
        $hikDoors = [];
        $hikError = null;

        if ($hikCentralConfigured) {
            $doorsRes = $this->hikCentral->listDoors();
            if ($doorsRes['ok']) {
                foreach (($doorsRes['data']['list'] ?? []) as $door) {
                    $code = (string) ($door['doorIndexCode'] ?? '');
                    $name = trim((string) ($door['doorName'] ?? ''));
                    if ($code !== '') {
                        $hikDoors[] = [
                            'code'     => $code,
                            'name'     => preg_replace('/_Door_1$/i', '', $name) ?: $name,
                            'raw_name' => $name,
                        ];
                    }
                }
                usort($hikDoors, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
            } else {
                $hikError = $doorsRes['msg'] ?? 'No se pudieron cargar las puertas de HikCentral.';
            }
        }

        return view('checadores.lector', compact('hikCentralConfigured', 'hikDoors', 'hikError'));
    }

    /**
     * CONSULTAS HIKCENTRAL: Petición AJAX para consultar eventos específicos en HikCentral OpenAPI
     */
    public function leerEventosRaw(Request $request)
    {
        if (!$this->hikCentral->isConfigured()) {
            return response()->json([
                'error' => 'HikCentral no está configurado en el servidor (.env).',
            ], 400);
        }

        $hoyMx = now('America/Mexico_City')->toDateString();
        $fechaInicio = $request->input('fecha_inicio', $hoyMx);
        $fechaFin = $request->input('fecha_fin', $fechaInicio);
        $doorCode = trim((string) $request->input('door_code', 'all'));
        $eventTypeParam = trim((string) $request->input('event_type', 'all'));
        $empleadoFiltro = mb_strtolower(trim((string) $request->input('empleado', '')), 'UTF-8');

        $startCarbon = Carbon::parse($fechaInicio)->startOfDay();
        $endCarbon = Carbon::parse($fechaFin)->startOfDay();
        if ($endCarbon->lt($startCarbon)) {
            [$startCarbon, $endCarbon] = [$endCarbon, $startCarbon];
        }
        if ($startCarbon->diffInDays($endCarbon) > 31) {
            return response()->json([
                'error' => 'El rango máximo permitido por consulta es de 31 días.',
            ], 422);
        }

        $doorCodes = ($doorCode !== '' && $doorCode !== 'all') ? [$doorCode] : [];

        $eventTypes = match ($eventTypeParam) {
            (string) HikCentralService::EVENT_TYPE_FACE_OK        => [HikCentralService::EVENT_TYPE_FACE_OK],
            (string) HikCentralService::EVENT_TYPE_FINGERPRINT_OK => [HikCentralService::EVENT_TYPE_FINGERPRINT_OK],
            (string) HikCentralService::EVENT_TYPE_CARD_OK        => [HikCentralService::EVENT_TYPE_CARD_OK],
            default                                               => HikCentralService::ACCEPTED_EVENT_TYPES,
        };

        $mapsRes = $this->hikCentral->getPersonIndexMaps($request->boolean('refresh'));
        if (!$mapsRes['ok']) {
            return response()->json([
                'error' => 'No se pudo obtener el padrón de personas de HikCentral: ' . ($mapsRes['msg'] ?? 'Error de conexión'),
            ], 502);
        }

        $eventsRes = $this->hikCentral->listDoorEventsForRange(
            $startCarbon->toDateString(),
            $endCarbon->toDateString(),
            $doorCodes,
            $eventTypes
        );

        if (!$eventsRes['ok']) {
            return response()->json([
                'error' => 'No se pudieron consultar los eventos en HikCentral: ' . ($eventsRes['msg'] ?? 'Error de conexión'),
            ], 502);
        }

        $byPersonId = $mapsRes['data']['by_person_id'] ?? [];

        // Precargar nombres locales para enriquecer resultados
        $localNames = Personal::pluck('Nombre_Completo', 'N_Empleado')->mapWithKeys(function ($nombre, $nEmp) {
            return [HikCentralService::canonicalCode((string) $nEmp) => $nombre];
        })->all();

        $rows = [];
        $uniqueEmps = [];
        $groupsByEmpDate = [];

        foreach (($eventsRes['data']['events'] ?? []) as $idx => $ev) {
            $personId = (string) ($ev['personId'] ?? '');
            $personInfo = $personId !== '' ? ($byPersonId[$personId] ?? null) : null;
            $personCode = $personInfo['person_code'] ?? '';
            $canon = $personInfo['code_canonical'] ?? '';
            $nombreLocal = ($canon !== '' && isset($localNames[$canon])) ? $localNames[$canon] : '';
            $nombreMostrar = $nombreLocal ?: ($personInfo['person_name'] ?? ($ev['personName'] ?? 'Sin identificar'));

            if ($empleadoFiltro !== '') {
                $haystack = mb_strtolower("{$personCode} {$canon} {$nombreMostrar}", 'UTF-8');
                if (!str_contains($haystack, $empleadoFiltro)) {
                    continue;
                }
            }

            $timeStr = $ev['eventTime'] ?? $ev['deviceTime'] ?? null;
            $parsed = $timeStr ? Carbon::parse($timeStr) : null;

            $doorRaw = trim((string) ($ev['doorName'] ?? ''));
            $doorClean = preg_replace('/_Door_1$/i', '', $doorRaw) ?: ($doorRaw ?: '—');

            $evType = (int) ($ev['eventType'] ?? 0);
            $verificacion = match ($evType) {
                HikCentralService::EVENT_TYPE_FACE_OK        => 'Rostro',
                HikCentralService::EVENT_TYPE_FINGERPRINT_OK => 'Huella',
                HikCentralService::EVENT_TYPE_CARD_OK        => 'Tarjeta',
                default                                      => 'Acceso (' . $evType . ')',
            };

            if ($canon !== '') {
                $uniqueEmps[$canon] = true;
            }

            $rowIndex = count($rows);
            $rows[] = [
                'fecha_hora'     => $parsed ? $parsed->format('d/m/Y H:i:s') : '—',
                'fecha'          => $parsed ? $parsed->toDateString() : '',
                'timestamp'      => $parsed ? $parsed->timestamp : 0,
                'n_empleado'     => $personCode !== '' ? $personCode : '—',
                'nombre'         => $nombreMostrar,
                'puerta'         => $doorClean,
                'verificacion'   => $verificacion,
                'tipo_marca'     => '—',
                'tiempo_comida'  => null,
                'event_type'     => $evType,
                'person_id'      => $personId !== '' ? $personId : '—',
            ];

            $groupEmpKey = $canon !== '' ? $canon : ($personId !== '' ? "pid_{$personId}" : '');
            if ($groupEmpKey !== '' && $parsed) {
                $groupsByEmpDate["{$groupEmpKey}|{$parsed->toDateString()}"][] = [
                    'key'  => $rowIndex,
                    'hora' => $parsed->format('H:i:s'),
                    'ts'   => $parsed->timestamp,
                ];
            }
        }

        // Clasificar Entrada / Salida a comer / Regreso de comer / Salida por empleado y día
        foreach ($groupsByEmpDate as $marcasDia) {
            $clasif = AsistenciaHelper::clasificarChecadasDelDia($marcasDia);
            foreach ($clasif['etiquetas'] as $rIdx => $etiqueta) {
                if (isset($rows[$rIdx])) {
                    $rows[$rIdx]['tipo_marca'] = $etiqueta;
                    if ($etiqueta === 'Regreso de comer' && $clasif['tiempo_comida_texto']) {
                        $rows[$rIdx]['tiempo_comida'] = $clasif['tiempo_comida_texto'];
                    }
                }
            }
        }

        usort($rows, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return response()->json([
            'ok'               => true,
            'events'           => $rows,
            'total'            => count($rows),
            'empleados_unicos' => count($uniqueEmps),
            'doors_count'      => $eventsRes['data']['doors_count'] ?? count($doorCodes),
        ]);
    }

    /**
     * PUSH: Activa el envío de eventos en tiempo real (HTTP Listening) de un checador
     */
    public function activarPush($id)
    {
        $checador = Checador::findOrFail($id);
        $resultado = $this->configurarPushEnDispositivo($checador, true);

        if ($resultado['ok']) {
            $checador->update(['push_habilitado' => true]);

            return redirect()->route('checadores.index')->with('success', "Push en tiempo real activado en {$checador->nombre}.");
        }

        return redirect()->route('checadores.index')->with('error', "No se pudo activar el push en {$checador->nombre}: {$resultado['error']}");
    }

    /**
     * PUSH: Desactiva el envío de eventos en tiempo real de un checador
     */
    public function desactivarPush($id)
    {
        $checador = Checador::findOrFail($id);
        $resultado = $this->configurarPushEnDispositivo($checador, false);

        if ($resultado['ok']) {
            $checador->update(['push_habilitado' => false]);

            return redirect()->route('checadores.index')->with('success', "Push en tiempo real desactivado en {$checador->nombre}.");
        }

        return redirect()->route('checadores.index')->with('error', "No se pudo desactivar el push en {$checador->nombre}: {$resultado['error']}");
    }

    /**
     * PUSH: Activa el push en todos los checadores activos
     */
    public function activarPushTodos()
    {
        return $this->aplicarPushATodos(true);
    }

    /**
     * PUSH: Desactiva el push en todos los checadores
     */
    public function desactivarPushTodos()
    {
        return $this->aplicarPushATodos(false);
    }

    private function aplicarPushATodos(bool $activar)
    {
        $checadores = Checador::where('activo', 1)->get();
        $exitosos = [];
        $fallidos = [];

        foreach ($checadores as $checador) {
            $resultado = $this->configurarPushEnDispositivo($checador, $activar);
            if ($resultado['ok']) {
                $checador->update(['push_habilitado' => $activar]);
                $exitosos[] = $checador->nombre;
            } else {
                $fallidos[] = "{$checador->nombre} ({$resultado['error']})";
            }
        }

        $accion = $activar ? 'activado' : 'desactivado';
        $mensaje = "Push {$accion} en " . count($exitosos) . " de " . count($checadores) . " checadores.";
        if (!empty($fallidos)) {
            $mensaje .= ' Fallaron: ' . implode(', ', $fallidos) . '.';

            return redirect()->route('checadores.index')->with('error', $mensaje);
        }

        return redirect()->route('checadores.index')->with('success', $mensaje);
    }

    /**
     * Envía la configuración de HTTP Listening (httpHosts/1) al dispositivo.
     * Requiere XML (el firmware rechaza JSON en el PUT aunque el GET sí lo acepte).
     */
    private function configurarPushEnDispositivo(Checador $checador, bool $activar): array
    {
        $xml = $activar ? $this->xmlActivarPush() : $this->xmlDesactivarPush();
        $url = "http://{$checador->ip}:{$checador->puerto}/ISAPI/Event/notification/httpHosts/1";

        try {
            $response = Http::withDigestAuth($checador->usuario, $checador->password)
                ->withBody($xml, 'application/xml')
                ->timeout(6)
                ->put($url);

            if ($response->successful() && str_contains($response->body(), '<statusCode>1</statusCode>')) {
                return ['ok' => true];
            }

            return ['ok' => false, 'error' => 'el dispositivo rechazó la configuración'];
        } catch (\Exception $e) {
            return ['ok' => false, 'error' => 'no se pudo conectar'];
        }
    }

    private function xmlActivarPush(): string
    {
        $ip = config('checadores.webhook_ip');
        $puerto = config('checadores.webhook_port');
        $path = config('checadores.webhook_path');
        $codigos = self::CODIGOS_CHECADA_EXITOSA;

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<HttpHostNotification version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema">
<id>1</id>
<url>{$path}</url>
<protocolType>HTTP</protocolType>
<parameterFormatType>XML</parameterFormatType>
<addressingFormatType>ipaddress</addressingFormatType>
<ipAddress>{$ip}</ipAddress>
<portNo>{$puerto}</portNo>
<httpAuthenticationMethod>none</httpAuthenticationMethod>
<SubscribeEvent>
<heartbeat>30</heartbeat>
<eventMode>list</eventMode>
<EventList>
<Event>
<type>AccessControllerEvent</type>
<minorAlarm></minorAlarm>
<minorException></minorException>
<minorOperation></minorOperation>
<minorEvent>{$codigos}</minorEvent>
<pictureURLType>binary</pictureURLType>
</Event>
</EventList>
</SubscribeEvent>
</HttpHostNotification>
XML;
    }

    private function xmlDesactivarPush(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<HttpHostNotification version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema">
<id>1</id>
<url></url>
<protocolType>HTTP</protocolType>
<parameterFormatType></parameterFormatType>
<addressingFormatType>ipaddress</addressingFormatType>
<ipAddress>0.0.0.0</ipAddress>
<portNo>0</portNo>
<httpAuthenticationMethod>none</httpAuthenticationMethod>
</HttpHostNotification>
XML;
    }
}
