<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class HikCentralService
{
    public const EVENT_TYPE_FACE_OK = 196893;
    public const EVENT_TYPE_FINGERPRINT_OK = 197127;
    public const EVENT_TYPE_CARD_OK = 198914;
    public const ACCEPTED_EVENT_TYPES = [
        self::EVENT_TYPE_FACE_OK,
        self::EVENT_TYPE_FINGERPRINT_OK,
        self::EVENT_TYPE_CARD_OK,
    ];
    public const CACHE_KEY_PERSON_MAPS = 'hikcentral.person_maps.v1';
    public const CACHE_KEY_DOORS = 'hikcentral.doors.v1';
    private string $protocol;
    private string $host;
    private int $port;
    private string $appKey;
    private string $appSecret;
    private string $userId;
    private string $domainId;
    private int $timeout;
    private bool $verifySsl;

    public function __construct()
    {
        $this->protocol = (string) config('hikcentral.protocol', 'https');
        $this->host = trim((string) config('hikcentral.host', ''));
        $this->port = (int) config('hikcentral.port', 443);
        $this->appKey = trim((string) config('hikcentral.app_key', ''));
        $this->appSecret = trim((string) config('hikcentral.app_secret', ''));
        $this->userId = trim((string) config('hikcentral.user_id', ''));
        $this->domainId = trim((string) config('hikcentral.domain_id', ''));
        $this->timeout = (int) config('hikcentral.timeout', 20);
        $this->verifySsl = (bool) config('hikcentral.verify_ssl', false);
    }

    public function isConfigured(): bool
    {
        return $this->host !== '' && $this->appKey !== '' && $this->appSecret !== '';
    }

    public function getHostLabel(): string
    {
        return "{$this->protocol}://{$this->host}:{$this->port}";
    }

    /**
     * Ejecuta una petición POST firmada (HMAC-SHA256) al OpenAPI Artemis de HikCentral.
     */
    public function request(string $endpoint, array $payload = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'http_status' => 0,
                'code' => null,
                'msg' => 'HikCentral no está configurado en el archivo .env (HIKCENTRAL_HOST / APP_KEY / APP_SECRET).',
                'data' => null,
            ];
        }

        $endpoint = '/' . ltrim($endpoint, '/');
        $url = "{$this->protocol}://{$this->host}:{$this->port}{$endpoint}";

        $accept = 'application/json';
        $contentType = 'application/json;charset=UTF-8';
        $nonce = (string) Str::uuid();
        $timestamp = (string) round(microtime(true) * 1000);

        $signHeaders = [
            'x-ca-key' => $this->appKey,
            'x-ca-nonce' => $nonce,
            'x-ca-timestamp' => $timestamp,
        ];
        ksort($signHeaders);

        $headerLines = [];
        foreach ($signHeaders as $k => $v) {
            $headerLines[] = "{$k}:{$v}";
        }

        $stringToSign = implode("\n", [
            'POST',
            $accept,
            $contentType,
            ...$headerLines,
            $endpoint,
        ]);

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, $this->appSecret, true));

        $headers = [
            'Accept' => $accept,
            'Content-Type' => $contentType,
            'x-ca-key' => $this->appKey,
            'x-ca-nonce' => $nonce,
            'x-ca-timestamp' => $timestamp,
            'x-ca-signature-headers' => implode(',', array_keys($signHeaders)),
            'x-ca-signature' => $signature,
        ];

        if ($this->userId !== '') {
            $headers['userId'] = $this->userId;
        }
        if ($this->domainId !== '') {
            $headers['domainId'] = $this->domainId;
        }

        // HikCentral requiere objeto JSON "{}" si el payload está vacío (no "[]").
        $bodyJson = empty($payload)
            ? '{}'
            : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $client = Http::withHeaders($headers)
                ->timeout($this->timeout)
                ->withOptions(['verify' => $this->verifySsl]);

            $response = $client->withBody($bodyJson, $contentType)->post($url);
            $httpStatus = $response->status();
            $json = $response->json();

            if (!is_array($json)) {
                return [
                    'ok' => false,
                    'http_status' => $httpStatus,
                    'code' => null,
                    'msg' => "Respuesta inesperada de HikCentral (HTTP {$httpStatus}).",
                    'data' => null,
                    'raw' => $response->body(),
                ];
            }

            $apiCode = isset($json['code']) ? (string) $json['code'] : null;
            $ok = $response->successful() && $apiCode === '0';

            return [
                'ok' => $ok,
                'http_status' => $httpStatus,
                'code' => $apiCode,
                'msg' => (string) ($json['msg'] ?? ($ok ? 'Success' : 'Error desconocido de HikCentral')),
                'data' => $json['data'] ?? null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'http_status' => 0,
                'code' => null,
                'msg' => 'No se pudo conectar con HikCentral (' . $this->host . '): ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    public function testConnection(): array
    {
        return $this->request('/artemis/api/common/v1/version', []);
    }

    /**
     * Descarga el padrón completo de personas de HikCentral paginando automáticamente.
     */
    public function listAllPersons(int $pageSize = 200): array
    {
        $all = [];
        $pageNo = 1;
        $total = null;
        $maxPages = 50; // Tope de seguridad (hasta 10,000 personas)

        do {
            $res = $this->request('/artemis/api/resource/v1/person/personList', [
                'pageNo' => $pageNo,
                'pageSize' => $pageSize,
            ]);

            if (!$res['ok']) {
                return $res;
            }

            $data = $res['data'] ?? [];
            $list = $data['list'] ?? [];
            $total = isset($data['total']) ? (int) $data['total'] : count($list);

            foreach ($list as $item) {
                $all[] = $item;
            }

            $received = count($list);
            if ($received === 0 || count($all) >= $total) {
                break;
            }

            $pageNo++;
        } while ($pageNo <= $maxPages);

        return [
            'ok' => true,
            'http_status' => 200,
            'code' => '0',
            'msg' => 'Success',
            'data' => [
                'total' => $total ?? count($all),
                'list' => $all,
            ],
        ];
    }

    public function getPersonById(string $personId): array
    {
        return $this->request('/artemis/api/resource/v1/person/personId/personInfo', [
            'personId' => $personId,
        ]);
    }

    public function getPersonByCode(string $personCode): array
    {
        return $this->request('/artemis/api/resource/v1/person/personCode/personInfo', [
            'personCode' => $personCode,
        ]);
    }

    /**
     * Obtiene la foto biométrica de una persona en HikCentral (devuelve bytes binarios y mime).
     */
    public function getPersonPhoto(string $personId, string $picUri): array
    {
        $res = $this->request('/artemis/api/resource/v1/person/picture_data', [
            'personId' => $personId,
            'picUri' => $picUri,
        ]);

        // HikCentral V3.0.0 devuelve directamente "data:image/jpeg;base64,..." en texto plano con HTTP 200
        // (sin envolverlo en JSON), aunque otras versiones pueden devolver JSON o binario directo.
        $raw = null;
        if ($res['ok']) {
            $raw = $res['data'];
            if (is_array($raw)) {
                $raw = $raw['picData'] ?? $raw['data'] ?? $raw['faceData'] ?? '';
            }
        } elseif (($res['http_status'] ?? 0) === 200 && !empty($res['raw'])) {
            $raw = $res['raw'];
        } else {
            return $res;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [
                'ok' => false,
                'http_status' => 404,
                'code' => null,
                'msg' => 'HikCentral no devolvió contenido de imagen para esta persona.',
                'data' => null,
            ];
        }

        $mime = 'image/jpeg';
        $trimmed = trim($raw);
        $binary = null;

        if (preg_match('#^data:(image/[a-zA-Z0-9.+-]+);base64,(.*)$#s', $trimmed, $m)) {
            $mime = strtolower($m[1]);
            $binary = base64_decode(preg_replace('/\s+/', '', $m[2]), true);
        } elseif (str_starts_with($raw, "\xFF\xD8\xFF") || str_starts_with($raw, "\x89PNG")) {
            $binary = $raw;
        } else {
            $binary = base64_decode(preg_replace('/\s+/', '', $trimmed), true);
        }

        if ($binary === false || $binary === null || $binary === '') {
            return [
                'ok' => false,
                'http_status' => 500,
                'code' => null,
                'msg' => 'No se pudo decodificar la imagen devuelta por HikCentral.',
                'data' => null,
            ];
        }

        // Detectar MIME real desde bytes mágicos si es posible
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = finfo_buffer($finfo, $binary);
                finfo_close($finfo);
                if (is_string($detected) && str_starts_with($detected, 'image/')) {
                    $mime = $detected;
                }
            }
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'code' => '0',
            'msg' => 'Success',
            'data' => [
                'binary' => $binary,
                'mime' => $mime,
            ],
        ];
    }

    public function listOrganizations(): array
    {
        return $this->request('/artemis/api/resource/v1/org/orgList', [
            'pageNo' => 1,
            'pageSize' => 200,
        ]);
    }

    /**
     * Lista las puertas (checadores) registradas en HikCentral (con caché de 10 min).
     */
    public function listDoors(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY_DOORS);
        }

        $cached = Cache::get(self::CACHE_KEY_DOORS);
        if (is_array($cached)) {
            return [
                'ok' => true,
                'http_status' => 200,
                'code' => '0',
                'msg' => 'Success',
                'data' => ['list' => $cached, 'total' => count($cached)],
            ];
        }

        $res = $this->request('/artemis/api/resource/v1/acsDoor/acsDoorList', [
            'pageNo' => 1,
            'pageSize' => 200,
        ]);

        if ($res['ok']) {
            $list = $res['data']['list'] ?? [];
            Cache::put(self::CACHE_KEY_DOORS, $list, now()->addMinutes(10));
        }

        return $res;
    }

    /**
     * Descarga todas las checadas válidas (rostro, huella, tarjeta) de una fecha específica.
     */
    public function listDoorEventsForDate(
        string $fecha,
        array $doorIndexCodes = [],
        array $eventTypes = self::ACCEPTED_EVENT_TYPES
    ): array {
        return $this->listDoorEventsForRange($fecha, $fecha, $doorIndexCodes, $eventTypes);
    }

    /**
     * Descarga todas las checadas válidas (rostro, huella, tarjeta) en un rango de fechas
     * desde HikCentral (/artemis/api/acs/v1/door/events), paginando de 500 en 500.
     */
    public function listDoorEventsForRange(
        string $startDate,
        string $endDate,
        array $doorIndexCodes = [],
        array $eventTypes = self::ACCEPTED_EVENT_TYPES
    ): array {
        if (empty($doorIndexCodes)) {
            $doorsRes = $this->listDoors();
            if (!$doorsRes['ok']) {
                return $doorsRes;
            }
            $doorIndexCodes = array_values(array_filter(array_map(
                fn ($d) => (string) ($d['doorIndexCode'] ?? ''),
                $doorsRes['data']['list'] ?? []
            )));
        }

        if (empty($doorIndexCodes)) {
            return [
                'ok' => false,
                'http_status' => 404,
                'code' => null,
                'msg' => 'No se encontraron puertas (checadores) registradas en HikCentral.',
                'data' => null,
            ];
        }

        $startTime = "{$startDate}T00:00:00-06:00";
        $endTime = "{$endDate}T23:59:59-06:00";
        $allEvents = [];
        $pageSize = 500; // Máximo aceptado por HikCentral V3.0.0 en door/events
        $maxPagesPerType = 100;

        foreach ($eventTypes as $eventType) {
            $pageNo = 1;
            $fetchedForType = 0;

            do {
                $res = $this->request('/artemis/api/acs/v1/door/events', [
                    'startTime' => $startTime,
                    'endTime' => $endTime,
                    'doorIndexCodes' => array_values($doorIndexCodes),
                    'eventType' => (int) $eventType,
                    'pageNo' => $pageNo,
                    'pageSize' => $pageSize,
                ]);

                if (!$res['ok']) {
                    return $res;
                }

                $data = $res['data'] ?? [];
                $list = $data['list'] ?? [];
                $total = isset($data['total']) ? (int) $data['total'] : count($list);

                foreach ($list as $ev) {
                    $allEvents[] = $ev;
                }

                $received = count($list);
                $fetchedForType += $received;
                if ($received === 0 || $fetchedForType >= $total) {
                    break;
                }

                $pageNo++;
            } while ($pageNo <= $maxPagesPerType);
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'code' => '0',
            'msg' => 'Success',
            'data' => [
                'events' => $allEvents,
                'total' => count($allEvents),
                'doors_count' => count($doorIndexCodes),
            ],
        ];
    }

    /**
     * Construye y cachea (5 min) los índices de personas de HikCentral para cruzar
     * personId (que devuelve door/events) <-> personCode (N_Empleado de DRRHH).
     */
    public function getPersonIndexMaps(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            self::clearPersonCache();
        }

        $cached = Cache::get(self::CACHE_KEY_PERSON_MAPS);
        if (is_array($cached)) {
            return ['ok' => true, 'data' => $cached];
        }

        $res = $this->listAllPersons(200);
        if (!$res['ok']) {
            return $res;
        }

        $byPersonId = [];
        $codesCanonical = [];

        foreach (($res['data']['list'] ?? []) as $p) {
            $personId = (string) ($p['personId'] ?? '');
            $personCode = trim((string) ($p['personCode'] ?? ''));
            $canon = self::canonicalCode($personCode);

            if ($personId === '') {
                continue;
            }

            $byPersonId[$personId] = [
                'person_id' => $personId,
                'person_code' => $personCode,
                'code_canonical' => $canon,
                'person_name' => trim((string) ($p['personName'] ?? '')),
                'org_index_code' => (string) ($p['orgIndexCode'] ?? ''),
            ];

            if ($canon !== '' && !isset($codesCanonical[$canon])) {
                $codesCanonical[$canon] = $personId;
            }
        }

        $maps = [
            'by_person_id' => $byPersonId,
            'codes_canonical' => $codesCanonical,
            'total_persons' => count($byPersonId),
        ];

        Cache::put(self::CACHE_KEY_PERSON_MAPS, $maps, now()->addMinutes(5));

        return ['ok' => true, 'data' => $maps];
    }

    public static function clearPersonCache(): void
    {
        Cache::forget(self::CACHE_KEY_PERSON_MAPS);
    }

    public static function canonicalCode(string $code): string
    {
        $trimmed = trim($code);
        if ($trimmed === '') {
            return '';
        }
        if (ctype_digit($trimmed)) {
            $stripped = ltrim($trimmed, '0');

            return $stripped === '' ? '0' : $stripped;
        }

        return strtoupper($trimmed);
    }

    public function addPerson(array $payload): array
    {
        return $this->request('/artemis/api/resource/v1/person/single/add', $payload);
    }

    public function updatePerson(array $payload): array
    {
        return $this->request('/artemis/api/resource/v1/person/single/update', $payload);
    }

    public function updatePersonFace(string $personId, string $faceDataBase64): array
    {
        return $this->request('/artemis/api/resource/v1/person/face/update', [
            'personId' => $personId,
            'faceData' => $faceDataBase64,
        ]);
    }

    /**
     * Divide Nombre_Completo de DRRHH ("APELLIDO_P APELLIDO_M NOMBRE(S)") en
     * (personGivenName, personFamilyName) para HikCentral.
     */
    public static function splitLocalName(string $fullName): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $fullName));
        if ($clean === '') {
            return ['given' => '', 'family' => ''];
        }

        $parts = explode(' ', $clean);
        if (count($parts) === 1) {
            return ['given' => $parts[0], 'family' => ''];
        }

        // En personales.Nombre_Completo el formato habitual es "APELLIDO_P APELLIDO_M NOMBRE(S)".
        if (count($parts) >= 3) {
            $family = implode(' ', array_slice($parts, 0, 2));
            $given = implode(' ', array_slice($parts, 2));
        } else {
            $family = $parts[0];
            $given = $parts[1];
        }

        return ['given' => $given, 'family' => $family];
    }

    /**
     * Convierte (personGivenName, personFamilyName) de HikCentral al formato local
     * "APELLIDOS NOMBRES" en mayúsculas.
     */
    public static function formatAsLocalName(string $givenName, string $familyName, string $fallbackPersonName = ''): string
    {
        $given = trim(preg_replace('/\s+/', ' ', $givenName));
        $family = trim(preg_replace('/\s+/', ' ', $familyName));

        if ($family !== '' && $given !== '') {
            return mb_strtoupper("{$family} {$given}", 'UTF-8');
        }

        $single = $family !== '' ? $family : ($given !== '' ? $given : trim(preg_replace('/\s+/', ' ', $fallbackPersonName)));

        return mb_strtoupper($single, 'UTF-8');
    }
}
