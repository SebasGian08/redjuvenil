<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * "Mi perfil": cada usuario edita sus propios datos y su contraseña.
 * No requiere permisos especiales; solo estar autenticado.
 */
class PerfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('perfil.edit', [
            'usuario' => $request->user()->load(['persona.tipo', 'roles']),
        ]);
    }

    /** Datos de la cuenta y datos de contacto de la persona vinculada. */
    public function update(Request $request)
    {
        $usuario = $request->user();
        $persona = $usuario->persona;

        $reglas = [
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('usuarios', 'username')->ignore($usuario->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($usuario->id)],
        ];
        if ($persona) {
            $reglas += [
                'celular' => ['nullable', 'string', 'max:20'],
                'telefono' => ['nullable', 'string', 'max:20'],
                'direccion' => ['nullable', 'string', 'max:255'],
            ];
        }

        $datos = $request->validate($reglas, [
            'username.regex' => 'El usuario solo puede tener letras, números, punto, guion y guion bajo.',
        ], [
            'username' => 'usuario',
            'email' => 'correo',
        ]);

        DB::transaction(function () use ($usuario, $persona, $datos) {
            $usuario->update([
                'username' => $datos['username'],
                'email' => $datos['email'] ?? null,
            ]);

            $persona?->update([
                'celular' => $datos['celular'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'direccion' => $datos['direccion'] ?? null,
            ]);
        });

        return redirect()->route('perfil.edit')->with('ok', 'Tus datos se actualizaron correctamente.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_actual', Password::min(8)->letters()->numbers()],
        ], [
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.different' => 'La nueva contraseña debe ser distinta a la actual.',
        ], [
            'password_actual' => 'contraseña actual',
            'password' => 'nueva contraseña',
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        // Renueva el identificador de la sesión actual por seguridad.
        $request->session()->regenerate();

        return redirect()->route('perfil.edit')->with('ok', 'Tu contraseña se cambió correctamente.');
    }
}
