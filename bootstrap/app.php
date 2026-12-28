<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Confía en proxies inversos (ngrok, Cloudflare Tunnel, etc.) para respetar HTTPS (X-Forwarded-Proto)
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        // Si entra por el subdominio público de Cloudflare Tunnel, solo permite /checador-movil*
        $middleware->web(prepend: [\App\Http\Middleware\SoloChecadorMovilPublico::class]);
        // 12-18: en cada petición web revisa que la cuenta siga activa (usuarios.Activo); si no, la saca
        $middleware->web(append: [\App\Http\Middleware\CuentaActiva::class]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/checador*',
        ]);
    })
        ->withExceptions(function (Exceptions $exceptions): void {
        // Error 419 (token CSRF vencido): pasa cuando una pestaña se quedó abierta
        // más que SESSION_LIFETIME (p. ej. tras reiniciar el equipo) y se manda
        // o se refresca un formulario viejo. En vez de la pantalla "Page Expired",
        // se regresa al login con un aviso (lo pinta el bloque $errors de auth/login).
        $exceptions->render(function (HttpException $e, Request $request) {
            // Solo nos interesa el 419; cualquier otro error sigue su camino normal
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            // Peticiones fetch/AJAX esperan JSON, no una redirección
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu sesión expiró, vuelve a entrar.'], 419);
            }

            if ($request->is('checador-movil*')) {
                return redirect()->route('checador-movil.login')
                    ->withErrors(['acceso' => 'Tu sesión expiró, vuelve a iniciar sesión.']);
            }

            return redirect()->route('login')
                ->withErrors(['sesion' => 'Tu sesión expiró, vuelve a iniciar sesión.']);
        });
    })->create();
