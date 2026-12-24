<?php

namespace App\Http\Middleware;

use App\Models\EmpleadoCredencialMovil;
use App\Models\LaboralEmpleado;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticación independiente para el portal de Checador Móvil (/checador-movil).
 * Usa una clave de sesión propia y NO autentica al usuario en el guard de RH.
 */
class ChecadorMovilAuth
{
    public const SESSION_KEY = 'checador_movil_n_empleado';

    public function handle(Request $request, Closure $next): Response
    {
        $nEmpleado = (int) $request->session()->get(self::SESSION_KEY, 0);

        if ($nEmpleado <= 0) {
            return $this->noAutorizado($request, 'Inicia sesión para registrar tu checada.');
        }

        $activo = LaboralEmpleado::where('N_Empleado', $nEmpleado)
            ->where('Estatus', 'ACTIVO')
            ->exists();

        $credencialActiva = EmpleadoCredencialMovil::where('N_Empleado', $nEmpleado)
            ->where('activo', true)
            ->exists();

        if (!$activo || !$credencialActiva) {
            $request->session()->forget(self::SESSION_KEY);
            return $this->noAutorizado($request, 'Tu acceso móvil fue desactivado. Contacta a Recursos Humanos.');
        }

        $request->attributes->set('checador_movil_n_empleado', $nEmpleado);

        return $next($request);
    }

    private function noAutorizado(Request $request, string $mensaje): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'error' => $mensaje], 401);
        }

        return redirect()->route('checador-movil.login')->withErrors(['acceso' => $mensaje]);
    }
}
