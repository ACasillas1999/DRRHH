<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Candado de seguridad para exposición pública vía Cloudflare Tunnel.
 *
 * Si CHECADOR_PUBLIC_HOST está configurado en .env (ej. "checador.grupoascencio.com"),
 * cualquier petición que entre por ese dominio público SOLO puede acceder al Checador Móvil
 * (/checador-movil* y /pwa/*). La raíz "/" redirige al checador móvil, y cualquier otra ruta
 * del ERP de RH (/login, /empleados, /incidencias, etc.) devuelve 404.
 *
 * Las peticiones desde la red local (rh.grupoascencio.local, IP LAN, localhost) siguen normal.
 */
class SoloChecadorMovilPublico
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawHosts = trim((string) env('CHECADOR_PUBLIC_HOST', ''));
        if ($rawHosts === '') {
            return $next($request);
        }

        $publicHosts = array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', $rawHosts)
        ));

        $requestHost = strtolower($request->getHost());
        if (!in_array($requestHost, $publicHosts, true)) {
            return $next($request);
        }

        // Raíz del dominio público: llevar directo al checador móvil
        if ($request->path() === '/') {
            return redirect()->route('checador-movil.index');
        }

        // Rutas permitidas en el subdominio público
        if (
            $request->is('checador-movil')
            || $request->is('checador-movil/*')
            || $request->is('pwa/*')
            || $request->is('up')
        ) {
            return $next($request);
        }

        // Bloquear por completo el ERP de RH desde internet
        abort(404);
    }
}
