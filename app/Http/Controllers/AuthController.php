<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['usuario' => 'required|string|max:255', 'contrasena' => 'required|string']);
        $usuario = mb_strtolower(trim($data['usuario']));
        $key = $usuario.'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'usuario' => 'Demasiados intentos. Espera '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }
        // El acceso es por nombre de usuario; si se escribe un correo registrado, también se acepta.
        $campo = str_contains($usuario, '@') ? 'correo' : 'usuario';
        if (! Auth::attempt([$campo => $usuario, 'password' => $data['contrasena'], 'activo' => true])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'usuario' => 'Usuario o contraseña incorrectos, o usuario inactivo.',
            ]);
        }
        RateLimiter::clear($key);
        $r->session()->regenerate();

        return redirect()->intended(route('backlog'));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
