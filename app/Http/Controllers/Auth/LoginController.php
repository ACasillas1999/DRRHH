<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\CuentaActiva;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt(['Username' => $credentials['username'], 'password' => $credentials['password']])) {
            // 12-18: usuario y contraseña correctos, pero la cuenta está desactivada → no entra.
            // Se revisa DESPUÉS de validar la contraseña para no revelar a un extraño qué usuarios existen.
            if ((int) (Auth::user()->Activo ?? 1) === 0) {
                Auth::logout();

                return back()
                    ->withErrors(['username' => CuentaActiva::MENSAJE])
                    ->onlyInput('username');
            }

            $request->session()->regenerate();

            // Registrar última conexión al iniciar sesión (hora México)
            $ahoraMx = now('America/Mexico_City');
            try {
                \Illuminate\Support\Facades\DB::table('usuarios')
                    ->where('ID', Auth::id())
                    ->update(['Ultima_Conexion' => $ahoraMx]);
                $request->session()->put('ultima_conexion_ping', $ahoraMx->timestamp);
            } catch (\Throwable $e) {
                // Si la columna aún no existe, no bloquea el login
            }

            return redirect()->intended('/');
        }

        return back()
            ->withErrors(['username' => 'Usuario o contraseña incorrectos.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
