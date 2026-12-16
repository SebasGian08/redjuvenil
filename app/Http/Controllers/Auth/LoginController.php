<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'usuario.required' => 'Ingresa tu usuario o correo.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        // Se puede ingresar con el usuario o con el correo.
        $campo = filter_var($datos['usuario'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credenciales = [
            $campo => $datos['usuario'],
            'password' => $datos['password'],
            'estado' => 1,
        ];

        if (! Auth::attempt($credenciales)) {
            throw ValidationException::withMessages([
                'usuario' => 'Usuario o contraseña incorrectos, o el usuario está inactivo.',
            ]);
        }

        $request->session()->regenerate();

        $usuario = Auth::user();
        $usuario->ultimo_acceso = now();
        $usuario->save();

        return redirect()->intended(route('inicio'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
