<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // Pantalla de inicio de sesión
    public function mostrarLogin()
    {
        return view('auth.login');
    }

    // Verificar correo y contraseña
    public function login(Request $request)
    {
        $credenciales = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt($credenciales, $request->boolean('recordar'))) {
            return back()
                ->withErrors(['email' => 'El correo o la contraseña son incorrectos.'])
                ->onlyInput('email');
        }

        // Nueva sesión para evitar robo de sesión
        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    // Cerrar sesión
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada correctamente.');
    }

    // Formulario para cambiar la contraseña propia
    public function editarPassword()
    {
        return view('auth.password');
    }

    // Guardar la nueva contraseña
    public function actualizarPassword(Request $request)
    {
        $request->validate([
            'password_actual' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => $request->password,
        ]);

        return redirect()->route('inicio')->with('success', 'Contraseña actualizada correctamente.');
    }
}
