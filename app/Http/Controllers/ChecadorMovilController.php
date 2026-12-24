<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ChecadorMovilAuth;
use App\Models\ChecadaMovil;
use App\Models\EmpleadoCredencialMovil;
use App\Models\Incapacidad;
use App\Models\Incidencia;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Models\RutaDocumento;
use App\Models\Vacacion;
use App\Support\AsistenciaHelper;
use App\Support\LegacyFile;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChecadorMovilController extends Controller
{
    private const TZ = 'America/Mexico_City';

    /**
     * Web App Manifest dinámico para instalar el Checador Móvil como PWA.
     */
    public function manifest(): \Illuminate\Http\Response
    {
        $startPath = parse_url(route('checador-movil.index'), PHP_URL_PATH) ?: '/checador-movil';
        $scopePath = rtrim($startPath, '/') . '/';

        $data = [
            'id'               => $startPath,
            'name'             => 'Checador Móvil - Grupo Ascencio',
            'short_name'       => 'Checador GA',
            'description'      => 'Registro de entradas y salidas con selfie y ubicación GPS.',
            'start_url'        => $startPath,
            'scope'            => $startPath,
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'background_color' => '#ffffff',
            'theme_color'      => '#1d4ed8',
            'lang'             => 'es-MX',
            'icons'            => [
                [
                    'src'     => asset('pwa/icon-192.png'),
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src'     => asset('pwa/icon-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ];

        return response(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 200, [
            'Content-Type'  => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    /**
     * Service Worker ligero (network-first) para habilitar la instalación PWA sin romper sesiones/CSRF.
     */
    public function serviceWorker(): \Illuminate\Http\Response
    {
        $scopePath = parse_url(route('checador-movil.index'), PHP_URL_PATH) ?: '/checador-movil';

        $js = <<<'JS'
const CACHE_NAME = 'checador-ga-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // Solo peticiones GET; los POST (login, checar, logout) siempre van directo a red
    if (event.request.method !== 'GET') return;

    event.respondWith(
        fetch(event.request).catch(() =>
            new Response(
                '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sin conexión</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#0f172a;text-align:center;padding:1.5rem}.box{max-width:340px;background:#fff;padding:1.5rem;border-radius:18px;border:1px solid #e2e8f0}button{margin-top:1rem;padding:.7rem 1.2rem;border:none;border-radius:10px;background:#1d4ed8;color:#fff;font-weight:700;cursor:pointer}</style></head><body><div class="box"><h3>Sin conexión a internet</h3><p style="color:#64748b;font-size:.9rem">Conéctate a Wi-Fi o datos móviles para registrar tu checada.</p><button onclick="location.reload()">Reintentar</button></div></body></html>',
                { status: 503, headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
            )
        )
    );
});
JS;

        return response($js, 200, [
            'Content-Type'           => 'application/javascript; charset=UTF-8',
            'Cache-Control'          => 'no-store, no-cache, must-revalidate',
            'Service-Worker-Allowed' => $scopePath,
        ]);
    }

    /**
     * Pantalla de inicio de sesión exclusiva para empleados (sin acceso al sistema de RH).
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ((int) $request->session()->get(ChecadorMovilAuth::SESSION_KEY, 0) > 0) {
            return redirect()->route('checador-movil.index');
        }

        // Si la sesión PHP caducó pero existe cookie persistente válida, restaurar sin pedir PIN
        if (ChecadorMovilAuth::restaurarDesdeCookie($request) > 0) {
            return redirect()->route('checador-movil.index');
        }

        return view('checador-movil.login');
    }

    /**
     * Inicia sesión en el Checador Móvil usando Número de Empleado + PIN/contraseña.
     */
    public function login(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'n_empleado' => ['required', 'integer', 'min:1'],
            'pin'        => ['required', 'string', 'min:4', 'max:32'],
        ], [
            'n_empleado.required' => 'Ingresa tu número de empleado.',
            'n_empleado.integer'  => 'El número de empleado debe ser numérico.',
            'pin.required'        => 'Ingresa tu PIN o contraseña.',
            'pin.min'             => 'El PIN debe tener al menos 4 caracteres.',
        ]);

        $nEmp = (int) $datos['n_empleado'];

        $laboral = LaboralEmpleado::with('personal')
            ->where('N_Empleado', $nEmp)
            ->where('Estatus', 'ACTIVO')
            ->first();

        if (!$laboral || !$laboral->personal) {
            return back()
                ->withInput($request->only('n_empleado'))
                ->withErrors(['n_empleado' => 'No se encontró un empleado activo con ese número.']);
        }

        $credencial = EmpleadoCredencialMovil::where('N_Empleado', $nEmp)->first();

        if (!$credencial) {
            return back()
                ->withInput($request->only('n_empleado'))
                ->withErrors(['acceso' => 'No tienes acceso habilitado al checador móvil. Solicita tu acceso y PIN en Recursos Humanos.']);
        }

        if (!$credencial->activo) {
            return back()
                ->withInput($request->only('n_empleado'))
                ->withErrors(['acceso' => 'Tu acceso al checador móvil está desactivado. Contacta a RH.']);
        }

        if (!Hash::check($datos['pin'], $credencial->pin_hash)) {
            return back()
                ->withInput($request->only('n_empleado'))
                ->withErrors(['pin' => 'PIN o contraseña incorrectos.']);
        }

        $plainToken = bin2hex(random_bytes(32));
        $credencial->update([
            'remember_token_hash' => hash('sha256', $plainToken),
            'ultimo_acceso_at'    => now(self::TZ),
        ]);

        // Sesión completamente aislada del guard de RH (no llama Auth::login) + cookie persistente HttpOnly
        $request->session()->regenerate();
        $request->session()->put(ChecadorMovilAuth::SESSION_KEY, $nEmp);

        Cookie::queue(cookie(
            ChecadorMovilAuth::COOKIE_NAME,
            "{$nEmp}|{$plainToken}",
            ChecadorMovilAuth::COOKIE_MINUTES,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        ));

        return redirect()->route('checador-movil.index');
    }

    /**
     * Cierra únicamente la sesión del checador móvil y revoca su cookie persistente.
     */
    public function logout(Request $request): RedirectResponse
    {
        $nEmp = (int) $request->session()->get(ChecadorMovilAuth::SESSION_KEY, 0);
        if ($nEmp > 0) {
            EmpleadoCredencialMovil::where('N_Empleado', $nEmp)->update(['remember_token_hash' => null]);
        }

        $request->session()->forget(ChecadorMovilAuth::SESSION_KEY);
        $request->session()->regenerateToken();
        Cookie::queue(Cookie::forget(ChecadorMovilAuth::COOKIE_NAME));

        return redirect()->route('checador-movil.login')
            ->with('status', 'Sesión cerrada correctamente.');
    }

    /**
     * Pantalla principal del checador móvil (cámara selfie + GPS obligatorio).
     */
    public function index(Request $request): View
    {
        $nEmp = (int) $request->attributes->get('checador_movil_n_empleado');
        $ahora = now(self::TZ);
        $hoy = $ahora->toDateString();

        $empleado = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->leftJoin('usuarios as jefe', 'laborales_empleado.Jefe_Directo_ID', '=', 'jefe.ID')
            ->where('personales.N_Empleado', $nEmp)
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Horario',
                'laborales_empleado.Dias_Vacaciones_Disponibles',
                'puestos.Nombre_Puesto',
                'jefe.Nombre as Jefe_Nombre',
            ])
            ->firstOrFail();

        $checadasHoy = ChecadaMovil::where('N_Empleado', $nEmp)
            ->whereDate('fecha', $hoy)
            ->orderByDesc('hora')
            ->get();

        $checadasMes = ChecadaMovil::where('N_Empleado', $nEmp)
            ->whereYear('fecha', $ahora->year)
            ->whereMonth('fecha', $ahora->month)
            ->count();

        $recientes = ChecadaMovil::where('N_Empleado', $nEmp)
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->limit(50)
            ->get();

        $tipoSugerido = $checadasHoy->where('tipo', 'ENTRADA')->isEmpty() ? 'ENTRADA' : 'SALIDA';
        $primeraHoy = $checadasHoy->where('tipo', 'ENTRADA')->last()?->hora;
        $ultimaHoy = $checadasHoy->where('tipo', 'SALIDA')->first()?->hora;

        $fotoPerfilUrl = null;
        $rutaFoto = RutaDocumento::where('N_Empleado', $nEmp)->value('Ruta_Foto_Empleado');
        if (!empty($rutaFoto)) {
            $fisica = LegacyFile::path($rutaFoto);
            if ($fisica && is_file($fisica)) {
                $fotoPerfilUrl = route('checador-movil.mi-foto');
            } elseif (preg_match('#^https?://#i', trim((string) $rutaFoto))) {
                $fotoPerfilUrl = trim((string) $rutaFoto);
            }
        }

        return view('checador-movil.index', [
            'empleado'      => $empleado,
            'fotoPerfilUrl' => $fotoPerfilUrl,
            'checadasHoy'   => $checadasHoy,
            'checadasMes'   => $checadasMes,
            'primeraHoy'    => $primeraHoy ? substr((string) $primeraHoy, 0, 5) : '—',
            'ultimaHoy'     => $ultimaHoy ? substr((string) $ultimaHoy, 0, 5) : '—',
            'recientes'     => $recientes,
            'tipoSugerido'  => $tipoSugerido,
            'horaServidor'  => $ahora->format('Y-m-d\TH:i:s'),
            'fechaLegible'  => $ahora->locale('es')->translatedFormat('l j \\d\\e F, Y'),
        ]);
    }

    /**
     * Registra una checada móvil con foto selfie + GPS obligatorio y actualiza incidencias.
     */
    public function checar(Request $request): JsonResponse
    {
        $nEmp = (int) $request->attributes->get('checador_movil_n_empleado');

        $datos = $request->validate([
            'tipo'             => ['required', 'in:ENTRADA,SALIDA'],
            'latitud'          => ['required', 'numeric', 'between:-90,90'],
            'longitud'         => ['required', 'numeric', 'between:-180,180'],
            'precision_metros' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'foto_base64'      => ['nullable', 'string'],
            'foto_archivo'     => ['nullable', 'image', 'max:6144'],
        ], [
            'tipo.required'     => 'Selecciona Entrada o Salida.',
            'latitud.required'  => 'La ubicación GPS es obligatoria para checar.',
            'longitud.required' => 'La ubicación GPS es obligatoria para checar.',
            'foto_archivo.image' => 'El archivo debe ser una imagen válida.',
        ]);

        if (empty($datos['foto_base64']) && !$request->hasFile('foto_archivo')) {
            return response()->json([
                'success' => false,
                'error'   => 'Debes tomar tu foto (selfie) antes de registrar la checada.',
            ], 422);
        }

        $ahora = now(self::TZ);
        $fecha = $ahora->toDateString();
        $hora = $ahora->format('H:i:s');
        $tipo = $datos['tipo'];

        // Solo se permite 1 ENTRADA y 1 SALIDA por día
        $existenteHoy = ChecadaMovil::where('N_Empleado', $nEmp)
            ->whereDate('fecha', $fecha)
            ->where('tipo', $tipo)
            ->orderBy('hora')
            ->first();

        if ($existenteHoy) {
            $horaEx = substr((string) $existenteHoy->hora, 0, 5);
            $etiqueta = $tipo === 'ENTRADA' ? 'entrada' : 'salida';

            return response()->json([
                'success'         => false,
                'ya_registrada'   => true,
                'tipo'            => $tipo,
                'hora_existente'  => $horaEx,
                'error'           => "Ya registraste tu {$etiqueta} hoy a las {$horaEx}. Solo se permite una entrada y una salida por día.",
            ], 409);
        }

        // Guardar selfie en storage/app/public/checadas_movil/YYYY-MM/
        $carpeta = 'checadas_movil/' . $ahora->format('Y-m');
        $nombreArchivo = sprintf('%d_%s_%s_%s.jpg', $nEmp, $fecha, strtolower($tipo), $ahora->format('His') . '_' . substr(uniqid('', true), -4));
        $rutaRelativa = $carpeta . '/' . $nombreArchivo;

        if ($request->hasFile('foto_archivo')) {
            $ext = strtolower($request->file('foto_archivo')->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $nombreArchivo = sprintf('%d_%s_%s_%s.%s', $nEmp, $fecha, strtolower($tipo), $ahora->format('His'), $ext);
            $rutaRelativa = $request->file('foto_archivo')->storeAs($carpeta, $nombreArchivo, 'public');
        } else {
            $binario = $this->decodificarBase64Imagen((string) $datos['foto_base64']);
            if ($binario === null) {
                return response()->json([
                    'success' => false,
                    'error'   => 'No se pudo procesar la foto capturada. Intenta tomarla nuevamente.',
                ], 422);
            }
            Storage::disk('public')->put($rutaRelativa, $binario);
        }

        $checada = ChecadaMovil::create([
            'N_Empleado'       => $nEmp,
            'fecha'            => $fecha,
            'hora'             => $hora,
            'tipo'             => $tipo,
            'foto_path'        => $rutaRelativa,
            'latitud'          => round((float) $datos['latitud'], 7),
            'longitud'         => round((float) $datos['longitud'], 7),
            'precision_metros' => isset($datos['precision_metros']) ? (int) round((float) $datos['precision_metros']) : null,
            'ip'               => $request->ip(),
            'user_agent'       => substr((string) $request->userAgent(), 0, 255),
        ]);

        $estadoIncidencia = $this->sincronizarIncidencia($nEmp, $fecha, $hora);

        return response()->json([
            'success' => true,
            'mensaje' => "{$tipo} registrada a las " . substr($hora, 0, 5),
            'checada' => [
                'id'               => $checada->id,
                'tipo'             => $checada->tipo,
                'fecha'            => $fecha,
                'hora'             => substr($hora, 0, 5),
                'latitud'          => $checada->latitud,
                'longitud'         => $checada->longitud,
                'precision_metros' => $checada->precision_metros,
                'foto_url'         => route('checador-movil.foto', ['id' => $checada->id]),
                'incidencia'       => $estadoIncidencia,
            ],
        ]);
    }

    /**
     * Sirve la selfie de una checada propia al empleado autenticado en el checador móvil.
     */
    public function fotoPropia(Request $request, int $id): BinaryFileResponse
    {
        $nEmp = (int) $request->attributes->get('checador_movil_n_empleado');
        $checada = ChecadaMovil::where('id', $id)->where('N_Empleado', $nEmp)->firstOrFail();

        return $this->servirFoto($checada);
    }

    /**
     * Sirve la foto de perfil registrada en RH para el empleado autenticado.
     */
    public function miFoto(Request $request): BinaryFileResponse
    {
        $nEmp = (int) $request->attributes->get('checador_movil_n_empleado');
        $rutaFoto = RutaDocumento::where('N_Empleado', $nEmp)->value('Ruta_Foto_Empleado');
        $path = $rutaFoto ? LegacyFile::path($rutaFoto) : null;

        abort_unless($path && is_file($path), 404, 'Foto de perfil no encontrada.');

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600']);
    }

    // =========================================================================
    // SECCIÓN ADMINISTRATIVA DE RH (protegida con auth + can:modules.checadores)
    // =========================================================================

    /**
     * Panel en RH para revisar checadas móviles (foto selfie + GPS) y gestionar PINs.
     */
    public function adminIndex(Request $request): View
    {
        $fecha = $request->query('fecha', now(self::TZ)->toDateString());
        $busqueda = trim((string) $request->query('q', ''));
        $tipo = $request->query('tipo', '');

        $query = ChecadaMovil::query()
            ->leftJoin('personales', 'checadas_movil.N_Empleado', '=', 'personales.N_Empleado')
            ->leftJoin('laborales_empleado', 'checadas_movil.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->select([
                'checadas_movil.*',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica as Sucursal',
            ]);

        if ($fecha !== '') {
            $query->whereDate('checadas_movil.fecha', $fecha);
        }
        if (in_array($tipo, ['ENTRADA', 'SALIDA'], true)) {
            $query->where('checadas_movil.tipo', $tipo);
        }
        if ($busqueda !== '') {
            $query->where(function ($q) use ($busqueda) {
                $q->where('personales.Nombre_Completo', 'like', "%{$busqueda}%");
                if (ctype_digit($busqueda)) {
                    $q->orWhere('checadas_movil.N_Empleado', (int) $busqueda);
                }
            });
        }

        $checadas = $query
            ->orderByDesc('checadas_movil.fecha')
            ->orderByDesc('checadas_movil.hora')
            ->paginate(25)
            ->withQueryString();

        return view('checadores.movil', compact('checadas', 'fecha', 'busqueda', 'tipo'));
    }

    /**
     * Módulo de administración de empleados con acceso al Checador Móvil.
     */
    public function adminAccesos(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = $request->query('estado', '');

        $query = EmpleadoCredencialMovil::query()
            ->leftJoin('personales', 'empleado_credenciales_movil.N_Empleado', '=', 'personales.N_Empleado')
            ->leftJoin('laborales_empleado', 'empleado_credenciales_movil.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->select([
                'empleado_credenciales_movil.*',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica as Sucursal',
                'laborales_empleado.Estatus as Estatus_Laboral',
                'puestos.Nombre_Puesto',
            ])
            ->selectSub(
                ChecadaMovil::selectRaw('COUNT(*)')
                    ->whereColumn('checadas_movil.N_Empleado', 'empleado_credenciales_movil.N_Empleado'),
                'total_checadas'
            );

        if ($estado === 'activos') {
            $query->where('empleado_credenciales_movil.activo', true);
        } elseif ($estado === 'suspendidos') {
            $query->where('empleado_credenciales_movil.activo', false);
        }

        if ($busqueda !== '') {
            $query->where(function ($q) use ($busqueda) {
                $q->where('personales.Nombre_Completo', 'like', "%{$busqueda}%")
                    ->orWhere('laborales_empleado.Fisica', 'like', "%{$busqueda}%");
                if (ctype_digit($busqueda)) {
                    $q->orWhere('empleado_credenciales_movil.N_Empleado', (int) $busqueda);
                }
            });
        }

        $accesos = $query
            ->orderByDesc('empleado_credenciales_movil.activo')
            ->orderBy('personales.Nombre_Completo')
            ->paginate(25)
            ->withQueryString();

        $totalHabilitados = EmpleadoCredencialMovil::where('activo', true)->count();
        $totalSuspendidos = EmpleadoCredencialMovil::where('activo', false)->count();

        $yaRegistrados = EmpleadoCredencialMovil::pluck('N_Empleado')->all();
        $empleadosDisponibles = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0)
            ->when(!empty($yaRegistrados), fn ($q) => $q->whereNotIn('personales.N_Empleado', $yaRegistrados))
            ->orderBy('personales.Nombre_Completo')
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica as Sucursal',
                'puestos.Nombre_Puesto',
            ])
            ->get();

        return view('checadores.movil-accesos', compact(
            'accesos',
            'busqueda',
            'estado',
            'totalHabilitados',
            'totalSuspendidos',
            'empleadosDisponibles'
        ));
    }

    /**
     * Habilita acceso móvil y asigna PIN a un empleado activo.
     */
    public function adminCrearAcceso(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'n_empleado' => ['required', 'integer', 'min:1'],
            'pin'        => ['required', 'string', 'min:4', 'max:32'],
        ], [
            'n_empleado.required' => 'Selecciona un empleado.',
            'pin.required'        => 'Escribe un PIN o contraseña para el empleado.',
            'pin.min'             => 'El PIN debe tener al menos 4 caracteres.',
        ]);

        $nEmp = (int) $datos['n_empleado'];

        $activo = LaboralEmpleado::where('N_Empleado', $nEmp)
            ->where('Estatus', 'ACTIVO')
            ->exists();

        if (!$activo) {
            return back()->withErrors(['n_empleado' => "El empleado #{$nEmp} no existe o no está ACTIVO."]);
        }

        EmpleadoCredencialMovil::updateOrCreate(
            ['N_Empleado' => $nEmp],
            [
                'pin_hash' => Hash::make((string) $datos['pin']),
                'activo'   => true,
            ]
        );

        return back()->with('status', "Acceso móvil habilitado para el empleado #{$nEmp}.");
    }

    /**
     * Cambia el PIN de un empleado ya autorizado.
     */
    public function adminActualizarPin(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'pin' => ['required', 'string', 'min:4', 'max:32'],
        ], [
            'pin.required' => 'Escribe el nuevo PIN.',
            'pin.min'      => 'El PIN debe tener al menos 4 caracteres.',
        ]);

        $credencial = EmpleadoCredencialMovil::findOrFail($id);
        $credencial->update([
            'pin_hash'            => Hash::make((string) $datos['pin']),
            'remember_token_hash' => null, // Invalida sesiones abiertas para pedir el nuevo PIN
        ]);

        return back()->with('status', "PIN actualizado para el empleado #{$credencial->N_Empleado}.");
    }

    /**
     * Activa o suspende el acceso móvil de un empleado (conservando su PIN e historial).
     */
    public function adminToggleAcceso(int $id): RedirectResponse
    {
        $credencial = EmpleadoCredencialMovil::findOrFail($id);
        $nuevoActivo = !$credencial->activo;
        $credencial->update([
            'activo'              => $nuevoActivo,
            'remember_token_hash' => $nuevoActivo ? $credencial->remember_token_hash : null,
        ]);

        $texto = $nuevoActivo ? 'habilitado' : 'suspendido';

        return back()->with('status', "Acceso móvil {$texto} para el empleado #{$credencial->N_Empleado}.");
    }

    /**
     * Revoca/elimina el acceso móvil del empleado (conserva sus checadas históricas).
     */
    public function adminEliminarAcceso(int $id): RedirectResponse
    {
        $credencial = EmpleadoCredencialMovil::findOrFail($id);
        $nEmp = $credencial->N_Empleado;
        $credencial->delete();

        return back()->with('status', "Se retiró el acceso móvil al empleado #{$nEmp}.");
    }

    /**
     * Sirve la foto de evidencia a usuarios autenticados de RH (Checadores o Incidencias).
     */
    public function adminFoto(Request $request, int $id): BinaryFileResponse
    {
        $user = $request->user();
        $puede = $user && method_exists($user, 'hasPermission') && (
            $user->hasPermission('modules.checadores') ||
            $user->hasPermission('modules.incidencias')
        );
        abort_unless($puede, 403, 'No tienes permiso para ver esta foto.');

        $checada = ChecadaMovil::findOrFail($id);

        return $this->servirFoto($checada);
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    private function servirFoto(ChecadaMovil $checada): BinaryFileResponse
    {
        $path = Storage::disk('public')->path($checada->foto_path);
        abort_unless(is_file($path), 404, 'Foto no encontrada.');

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600']);
    }

    private function decodificarBase64Imagen(string $dataUri): ?string
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', $dataUri, $m)) {
            return null;
        }

        $binario = base64_decode($m[2], true);
        if ($binario === false || strlen($binario) < 500 || strlen($binario) > 6 * 1024 * 1024) {
            return null;
        }

        return $binario;
    }

    /**
     * Sincroniza la checada móvil con la matriz de incidencias (misma lógica que ChecadorWebhookController).
     */
    private function sincronizarIncidencia(int $nEmp, string $fecha, string $hora): string
    {
        $empleado = LaboralEmpleado::where('N_Empleado', $nEmp)
            ->where('Estatus', 'ACTIVO')
            ->select('N_Empleado', 'Horario')
            ->first();

        if (!$empleado) {
            return 'Sin actualizar';
        }

        $incidencia = Incidencia::where('N_Empleado', $nEmp)->where('Fecha', $fecha)->first();

        if (!$incidencia) {
            $enVacaciones = Vacacion::where('N_Empleado', $nEmp)
                ->where('Estatus', 'APROBADO')
                ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$fecha])
                ->exists();

            $enIncapacidad = Incapacidad::where('N_Empleado', $nEmp)
                ->whereRaw('? BETWEEN Fecha_Inicio AND Fecha_Fin', [$fecha])
                ->exists();

            if ($enVacaciones || $enIncapacidad) {
                return 'Vacaciones/Incapacidad vigente';
            }

            $horaEntradaDia = AsistenciaHelper::horaEntradaParaFecha($empleado->Horario, $nEmp, $fecha);
            $tipo = AsistenciaHelper::esRetardo($hora, $empleado->Horario, $horaEntradaDia) ? 'Retardo' : 'Asistencia';

            Incidencia::create([
                'N_Empleado'                => $nEmp,
                'Fecha'                     => $fecha,
                'Tipo_Incidencia'           => $tipo,
                'Primera_Checada'           => $hora,
                'Ultima_Checada'            => null,
                'Incidencia_Activa'         => 1,
                'Justificacion_Eliminacion' => null,
            ]);

            return $tipo;
        }

        $horas = array_filter([$incidencia->Primera_Checada, $incidencia->Ultima_Checada, $hora]);
        sort($horas);
        $nuevaPrimera = $horas[0];
        $nuevaUltima = count($horas) > 1 ? end($horas) : null;

        $updateData = [
            'Primera_Checada' => $nuevaPrimera,
            'Ultima_Checada'  => $nuevaUltima,
        ];

        if ($incidencia->Tipo_Incidencia === 'Falta' || $nuevaPrimera !== $incidencia->Primera_Checada) {
            $horaEntradaDia = AsistenciaHelper::horaEntradaParaFecha($empleado->Horario, $nEmp, $fecha);
            $updateData['Tipo_Incidencia'] = AsistenciaHelper::esRetardo($nuevaPrimera, $empleado->Horario, $horaEntradaDia)
                ? 'Retardo'
                : 'Asistencia';
        }

        $incidencia->update($updateData);

        return (string) ($updateData['Tipo_Incidencia'] ?? $incidencia->Tipo_Incidencia);
    }
}
