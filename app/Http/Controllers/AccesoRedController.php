<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccesoRedController extends Controller
{
    private const DEFAULT_IP = '192.168.60.142';
    private const DEFAULT_DOMINIO = 'rh.grupoascencio.local';

    private function autorizar(Request $request): void
    {
        $user = $request->user();
        $puede = $user && method_exists($user, 'hasPermission') && (
            $user->hasPermission('modules.usuarios') ||
            $user->hasPermission('modules.roles')
        );

        abort_unless($puede, 403, 'No tienes permiso para acceder a esta sección.');
    }

    public function index(Request $request)
    {
        $this->autorizar($request);

        $dominio = self::DEFAULT_DOMINIO;
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '' && !in_array(strtolower($appHost), ['localhost', '127.0.0.1'], true) && !filter_var($appHost, FILTER_VALIDATE_IP)) {
            $dominio = strtolower($appHost);
        }

        $ip = self::DEFAULT_IP;
        $previewBat = $this->generarContenidoBat($ip, $dominio);

        return view('configuracion.acceso-red', compact('ip', 'dominio', 'previewBat'));
    }

    public function descargarBat(Request $request): Response
    {
        $this->autorizar($request);

        $datos = $request->validate([
            'ip' => ['required', 'ipv4'],
            'dominio' => ['required', 'string', 'max:253', 'regex:/^[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?)+$/'],
        ], [
            'ip.required' => 'La dirección IP del servidor es obligatoria.',
            'ip.ipv4' => 'La dirección IP debe tener un formato IPv4 válido (ej. 192.168.60.142).',
            'dominio.required' => 'El dominio local es obligatorio.',
            'dominio.regex' => 'El dominio local solo puede contener letras, números, guiones y puntos (ej. rh.grupoascencio.local).',
        ]);

        $ip = trim($datos['ip']);
        $dominio = strtolower(trim($datos['dominio']));
        $contenido = $this->generarContenidoBat($ip, $dominio);

        return response($contenido, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="configurar_acceso_rh.bat"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function generarContenidoBat(string $ip, string $dominio): string
    {
        $lineas = [
            '@echo off',
            'chcp 65001 >nul',
            'title Configuracion de Acceso - Gpo Ascencio RH',
            '',
            ':: Verificar permisos de Administrador y auto-elevar si hace falta',
            'net session >nul 2>&1',
            'if %errorlevel% neq 0 (',
            '    echo Solicitando permisos de Administrador...',
            '    powershell -NoProfile -Command "Start-Process -FilePath \'%~f0\' -Verb RunAs"',
            '    exit /b',
            ')',
            '',
            'set "HOSTS=%SystemRoot%\System32\drivers\etc\hosts"',
            'set "SERVER_IP=' . $ip . '"',
            'set "DOMINIO=' . $dominio . '"',
            'set "TMP_HOSTS=%TEMP%\hosts_rh_tmp.txt"',
            '',
            'echo ======================================================',
            'echo   Configurando acceso local a Gpo Ascencio RH',
            'echo   Dominio : %DOMINIO%',
            'echo   Servidor: %SERVER_IP%',
            'echo ======================================================',
            'echo.',
            '',
            ':: Quitar atributo de solo lectura si existe',
            'attrib -r "%HOSTS%" >nul 2>&1',
            '',
            ':: Eliminar entradas previas del mismo dominio para evitar duplicados',
            'findstr /V /I /C:"%DOMINIO%" "%HOSTS%" > "%TMP_HOSTS%"',
            '',
            ':: Agregar la nueva entrada al final del archivo hosts',
            'echo.>> "%TMP_HOSTS%"',
            'echo %SERVER_IP% %DOMINIO%>> "%TMP_HOSTS%"',
            '',
            'copy /y "%TMP_HOSTS%" "%HOSTS%" >nul',
            'if %errorlevel% neq 0 (',
            '    echo [ERROR] No se pudo actualizar el archivo hosts.',
            '    echo Verifica que tu antivirus no este bloqueando el archivo hosts.',
            '    del /f /q "%TMP_HOSTS%" >nul 2>&1',
            '    pause',
            '    exit /b 1',
            ')',
            '',
            'del /f /q "%TMP_HOSTS%" >nul 2>&1',
            '',
            ':: Limpiar cache DNS de Windows',
            'ipconfig /flushdns >nul',
            '',
            'echo [OK] Acceso configurado correctamente.',
            'echo Ya puedes entrar desde tu navegador a: http://%DOMINIO%',
            'echo.',
            'set /p ABRIR=Deseas abrir el sistema ahora en tu navegador? (S/N): ',
            'if /i "%ABRIR%"=="S" start "" "http://%DOMINIO%"',
            '',
            'pause',
        ];

        return implode("\r\n", $lineas) . "\r\n";
    }
}
