<?php

namespace App\Services;

use App\Models\Personal;
use App\Models\Usuario;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private string $token;
    private string $phoneNumberId;
    private string $version;
    private string $defaultCountryCode;
    private ?string $templateName;
    private string $templateLang;
    private ?string $templateVacAviso;
    private int $timeout;

    public function __construct()
    {
        $cfg = config('services.whatsapp', []);
        $this->token              = (string) ($cfg['token'] ?? '');
        $this->phoneNumberId      = (string) ($cfg['phone_number_id'] ?? '');
        $this->version            = (string) ($cfg['version'] ?? 'v20.0');
        $this->defaultCountryCode = (string) ($cfg['default_country_code'] ?? '52');
        $this->templateName       = !empty($cfg['template_name']) ? (string) $cfg['template_name'] : null;
        $this->templateLang       = (string) ($cfg['template_lang'] ?? 'es_MX');
        $this->templateVacAviso   = !empty($cfg['template_vac_aviso']) ? (string) $cfg['template_vac_aviso'] : null;
        $this->timeout            = max(3, (int) ($cfg['timeout'] ?? 8));
    }

    public function isConfigured(): bool
    {
        return $this->token !== '' && $this->phoneNumberId !== '';
    }

    /**
     * Normaliza un teléfono al formato internacional numérico que exige Meta Cloud API (ej. 523312345678).
     */
    public function normalizePhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (!$digits || strlen($digits) < 10) {
            return null;
        }

        // Número local de 10 dígitos en México -> anteponer código de país (52)
        if (strlen($digits) === 10 && $this->defaultCountryCode !== '') {
            return $this->defaultCountryCode . $digits;
        }

        return $digits;
    }

    /**
     * Limpia un parámetro de plantilla (Meta prohíbe saltos de línea, tabs y >4 espacios seguidos).
     */
    private function sanitizeTemplateParam(string $value, int $maxLen = 300): string
    {
        $clean = preg_replace('/[\r\n\t]+/', ' ', $value);
        $clean = preg_replace('/\s{2,}/', ' ', trim((string) $clean));
        if ($clean === '') {
            return '—';
        }
        return mb_substr($clean, 0, $maxLen);
    }

    /**
     * Verifica si un usuario está habilitado para recibir notificaciones (activo y no BAJA).
     */
    private function usuarioActivoParaNotificar(?Usuario $usuario): bool
    {
        if (!$usuario) {
            return false;
        }
        if (!(int) ($usuario->Activo ?? 0)) {
            return false;
        }
        if (strtoupper(trim((string) ($usuario->Rol ?? ''))) === 'BAJA') {
            return false;
        }
        return true;
    }

    /**
     * Envía la plantilla aprobada `notificacion_rh_sistema` (es_MX, 6 parámetros):
     *   {{1}} = Destinatario
     *   {{2}} = Módulo / tipo de solicitud (ej. Vacaciones, Incapacidades)
     *   {{3}} = Folio
     *   {{4}} = Empleado
     *   {{5}} = Periodo
     *   {{6}} = Estado actual
     */
    public function sendSolicitudTemplate(
        ?string $telefono,
        string $destinatarioNombre,
        string $modulo,
        string|int $folio,
        string $empleado,
        string $periodo,
        string $estadoActual
    ): bool {
        if (!$this->isConfigured()) {
            return false;
        }

        $to = $this->normalizePhone($telefono);
        if (!$to) {
            return false;
        }

        $url = "https://graph.facebook.com/{$this->version}/{$this->phoneNumberId}/messages";
        $template = $this->templateName ?: 'notificacion_rh_sistema';

        $params = [
            $this->sanitizeTemplateParam($destinatarioNombre, 120),
            $this->sanitizeTemplateParam($modulo, 80),
            $this->sanitizeTemplateParam((string) $folio, 40),
            $this->sanitizeTemplateParam($empleado, 150),
            $this->sanitizeTemplateParam($periodo, 150),
            $this->sanitizeTemplateParam($estadoActual, 300),
        ];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'       => $template,
                'language'   => ['code' => $this->templateLang],
                'components' => [[
                    'type'       => 'body',
                    'parameters' => array_map(fn ($text) => [
                        'type' => 'text',
                        'text' => $text,
                    ], $params),
                ]],
            ],
        ];

        try {
            $response = Http::withToken($this->token)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post($url, $payload);

            if ($response->successful()) {
                return true;
            }

            Log::warning('WhatsApp WABA API rechazó el envío de plantilla', [
                'template' => $template,
                'to'       => $to,
                'status'   => $response->status(),
                'body'     => $response->json() ?? $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('Error de conexión con WhatsApp WABA API', [
                'template' => $template,
                'to'       => $to,
                'error'    => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Envía notificación de solicitud por WhatsApp a un usuario puntual (personalizando {{1}} con su nombre).
     */
    public function notifySolicitudToUser(
        ?Usuario $usuario,
        string $modulo,
        string|int $folio,
        string $empleado,
        string $periodo,
        string $estadoActual,
        ?int $excludeUserId = null
    ): bool {
        if (!$this->usuarioActivoParaNotificar($usuario)) {
            return false;
        }
        if ($excludeUserId && (int) $usuario->ID === $excludeUserId) {
            return false;
        }

        $nombreDestino = trim((string) ($usuario->Nombre ?: $usuario->Username ?: 'Usuario'));

        return $this->sendSolicitudTemplate(
            $usuario->Telefono ?? null,
            $nombreDestino,
            $modulo,
            $folio,
            $empleado,
            $periodo,
            $estadoActual
        );
    }

    /**
     * Envía notificación de solicitud por WhatsApp a todos los usuarios activos cuyo rol tenga el permiso indicado,
     * respetando su alcance Quincenal/Semanal y evitando duplicados por teléfono.
     */
    public function notifySolicitudToPermission(
        string $permissionKey,
        string $modulo,
        string|int $folio,
        string $empleado,
        string $periodo,
        string $estadoActual,
        ?string $tipoPago = null,
        ?int $excludeUserId = null
    ): int {
        if (!$this->isConfigured()) {
            return 0;
        }

        $usuarios = Usuario::with('roleModel.permisos')
            ->where('Activo', 1)
            ->where(fn ($q) => $q->whereNull('Rol')->orWhere('Rol', '!=', 'BAJA'))
            ->whereNotNull('Telefono')
            ->where('Telefono', '!=', '')
            ->get();

        $enviados = 0;
        $telefonosEnviados = [];

        foreach ($usuarios as $u) {
            if ($excludeUserId && (int) $u->ID === $excludeUserId) {
                continue;
            }
            if (!$u->hasPermission($permissionKey)) {
                continue;
            }
            if (!$u->puedeGestionarTipoPago($tipoPago)) {
                continue;
            }

            $norm = $this->normalizePhone($u->Telefono);
            if (!$norm || isset($telefonosEnviados[$norm])) {
                continue;
            }

            $telefonosEnviados[$norm] = true;
            $nombreDestino = trim((string) ($u->Nombre ?: $u->Username ?: 'Usuario'));

            if ($this->sendSolicitudTemplate($norm, $nombreDestino, $modulo, $folio, $empleado, $periodo, $estadoActual)) {
                $enviados++;
            }
        }

        return $enviados;
    }

    /**
     * Envía notificación de solicitud por WhatsApp directamente al empleado (usando personales.Celular o Telefono).
     * Evita duplicados si su número coincide con algún teléfono ya notificado (ej. solicitante o actor).
     */
    public function notifySolicitudToEmpleado(
        ?Personal $personal,
        string $modulo,
        string|int $folio,
        string $periodo,
        string $estadoActual,
        array $excludePhones = []
    ): bool {
        if (!$this->isConfigured() || !$personal) {
            return false;
        }

        $rawPhone = trim((string) ($personal->Celular ?: $personal->Telefono ?: ''));
        $norm = $this->normalizePhone($rawPhone);
        if (!$norm) {
            return false;
        }

        foreach ($excludePhones as $ex) {
            $exNorm = $this->normalizePhone($ex);
            if ($exNorm && $exNorm === $norm) {
                return false;
            }
        }

        $nombreEmp = trim((string) ($personal->Nombre_Completo ?: ('Empleado #' . $personal->N_Empleado)));

        return $this->sendSolicitudTemplate(
            $norm,
            $nombreEmp,
            $modulo,
            $folio,
            "{$nombreEmp} (#{$personal->N_Empleado})",
            $periodo,
            $estadoActual
        );
    }

    /**
     * 12-21: aviso de vacaciones por aniversario ("te quedan N días para tomarlas").
     * Si WABA_TEMPLATE_VAC_AVISO está configurada usa esa plantilla propia con 5 variables:
     *   {{1}} = Nombre del empleado
     *   {{2}} = Días de vacaciones disponibles
     *   {{3}} = Días que le quedan para tomarlas
     *   {{4}} = Fecha límite (dd/mm/aaaa)
     *   {{5}} = Fecha de su aniversario (dd/mm/aaaa)
     * Si no, usa la plantilla genérica (notificacion_rh_sistema) para que funcione desde ya.
     */
    public function sendAvisoVacacionesAniversario(
        string $telefono,
        string $nombre,
        int $saldo,
        int $diasRestantes,
        string $fechaLimite,
        string $fechaAniversario
    ): bool {
        if (!$this->isConfigured()) {
            return false;
        }

        if ($this->templateVacAviso === null) {
            return $this->sendSolicitudTemplate(
                $telefono,
                $nombre,
                'Vacaciones',
                'Aniversario ' . $fechaAniversario,
                $nombre,
                'Hasta el ' . $fechaLimite,
                "Tienes {$saldo} día(s) de vacaciones disponibles. Te quedan {$diasRestantes} día(s) para tomarlas (hasta el {$fechaLimite})."
            );
        }

        $to = $this->normalizePhone($telefono);
        if (!$to) {
            return false;
        }

        $params = [
            $this->sanitizeTemplateParam($nombre, 120),
            (string) $saldo,
            (string) $diasRestantes,
            $this->sanitizeTemplateParam($fechaLimite, 20),
            $this->sanitizeTemplateParam($fechaAniversario, 20),
        ];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'       => $this->templateVacAviso,
                'language'   => ['code' => $this->templateLang],
                'components' => [[
                    'type'       => 'body',
                    'parameters' => array_map(fn ($text) => ['type' => 'text', 'text' => $text], $params),
                ]],
            ],
        ];

        try {
            $response = Http::withToken($this->token)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post("https://graph.facebook.com/{$this->version}/{$this->phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                return true;
            }

            Log::warning('WhatsApp WABA API rechazó el aviso de vacaciones por aniversario', [
                'template' => $this->templateVacAviso,
                'to'       => $to,
                'status'   => $response->status(),
                'body'     => $response->json() ?? $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('Error de conexión con WhatsApp WABA API (aviso vacaciones)', [
                'to'    => $to,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
