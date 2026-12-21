<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saca de la sesión a un usuario cuya cuenta fue desactivada (usuarios.Activo = 0), 12-18.
 *
 * Cómo funciona: Laravel vuelve a leer al usuario de la BD en CADA petición (con el ID guardado en
 * la sesión). Este middleware corre en todas las rutas web; si ve Activo = 0, cierra la sesión y
 * lo manda al login con el aviso. Así no hace falta "matar" su sesión desde afuera: en cuanto da su
 * siguiente clic o recarga, queda fuera.
 */
class CuentaActiva
{
    public const MENSAJE = 'Tu cuenta está desactivada. Contacta a Recursos Humanos.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // (int): la BD puede regresar "0" como texto. Si la columna aún no existe (migración sin
        // correr) Activo llega null y NO se bloquea a nadie.
        if ($user && $user->Activo !== null && (int) $user->Activo === 0) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Peticiones fetch/AJAX esperan JSON, no una redirección
            if ($request->expectsJson()) {
                return response()->json(['message' => self::MENSAJE], 401);
            }

            return redirect()->route('login')->withErrors(['username' => self::MENSAJE]);
        }

        // Actualizar última conexión mientras la sesión esté activa (máximo 1 escritura cada 3 min)
        if ($user) {
            $ultimoPing = (int) $request->session()->get('ultima_conexion_ping', 0);
            $ahoraTs = time();
            if (($ahoraTs - $ultimoPing) >= 180) {
                try {
                    \Illuminate\Support\Facades\DB::table('usuarios')
                        ->where('ID', $user->ID)
                        ->update(['Ultima_Conexion' => now('America/Mexico_City')]);
                    $request->session()->put('ultima_conexion_ping', $ahoraTs);
                } catch (\Throwable $e) {
                    // Silencioso si la migración no se ha corrido
                }
            }
        }

        return $next($request);
    }
}
