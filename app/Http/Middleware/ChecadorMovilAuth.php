<?php

namespace App\Http\Middleware;

use App\Models\EmpleadoCredencialMovil;
use App\Models\LaboralEmpleado;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticación independiente y persistente para el portal de Checador Móvil (/checador-movil).
 * Usa una clave de sesión y cookie propias; NO autentica al usuario en el guard de RH.
 * La sesión permanece activa hasta que el empleado cierra sesión o RH deshabilita su acceso / cambia PIN / da de baja.
 */
class ChecadorMovilAuth
{
    public const SESSION_KEY = 'checador_movil_n_empleado';
    public const COOKIE_NAME = 'checador_movil_token';
    // 400 días en minutos (máximo estándar de navegadores; se renueva automáticamente en cada acceso)
    public const COOKIE_MINUTES = 576000;

    public function handle(Request $request, Closure $next): Response
    {
        $nEmpleado = (int) $request->session()->get(self::SESSION_KEY, 0);

        if ($nEmpleado <= 0) {
            $nEmpleado = self::restaurarDesdeCookie($request);
        }

        if ($nEmpleado <= 0) {
            return $this->noAutorizado($request, 'Inicia sesión para registrar tu checada.');
        }

        $activo = LaboralEmpleado::where('N_Empleado', $nEmpleado)
            ->where('Estatus', 'ACTIVO')
            ->exists();

        $credencial = EmpleadoCredencialMovil::where('N_Empleado', $nEmpleado)
            ->where('activo', true)
            ->first();

        if (!$activo || !$credencial) {
            $request->session()->forget(self::SESSION_KEY);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
            return $this->noAutorizado($request, 'Tu acceso móvil fue desactivado. Contacta a Recursos Humanos.');
        }

        // Si el empleado tiene cookie pero su token fue revocado desde RH (ej. cambio de PIN o suspensión), expulsarlo
        $cookieRaw = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($cookieRaw !== '' && !self::tokenCoincide($cookieRaw, $nEmpleado, $credencial)) {
            $request->session()->forget(self::SESSION_KEY);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
            return $this->noAutorizado($request, 'Tu acceso fue actualizado por RH. Inicia sesión nuevamente.');
        }

        $request->attributes->set('checador_movil_n_empleado', $nEmpleado);

        return $next($request);
    }

    /**
     * Intenta restaurar la sesión móvil usando la cookie persistente HttpOnly.
     */
    public static function restaurarDesdeCookie(Request $request): int
    {
        $cookieRaw = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($cookieRaw === '' || !str_contains($cookieRaw, '|')) {
            return 0;
        }

        [$empStr, $plainToken] = explode('|', $cookieRaw, 2);
        $nEmp = (int) $empStr;
        if ($nEmp <= 0 || strlen($plainToken) < 32) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
            return 0;
        }

        $activo = LaboralEmpleado::where('N_Empleado', $nEmp)
            ->where('Estatus', 'ACTIVO')
            ->exists();

        $credencial = EmpleadoCredencialMovil::where('N_Empleado', $nEmp)
            ->where('activo', true)
            ->first();

        if (!$activo || !$credencial || !self::tokenCoincide($cookieRaw, $nEmp, $credencial)) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
            return 0;
        }

        $request->session()->put(self::SESSION_KEY, $nEmp);

        // Renovar la cookie deslizante para que nunca caduque mientras el usuario siga activo
        Cookie::queue(cookie(
            self::COOKIE_NAME,
            $cookieRaw,
            self::COOKIE_MINUTES,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        ));

        return $nEmp;
    }

    private static function tokenCoincide(string $cookieRaw, int $nEmp, EmpleadoCredencialMovil $credencial): bool
    {
        if (!str_contains($cookieRaw, '|') || empty($credencial->remember_token_hash)) {
            return false;
        }

        [$empStr, $plainToken] = explode('|', $cookieRaw, 2);
        if ((int) $empStr !== $nEmp || $plainToken === '') {
            return false;
        }

        return hash_equals((string) $credencial->remember_token_hash, hash('sha256', $plainToken));
    }

    private function noAutorizado(Request $request, string $mensaje): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'error' => $mensaje], 401);
        }

        return redirect()->route('checador-movil.login')->withErrors(['acceso' => $mensaje]);
    }
}
