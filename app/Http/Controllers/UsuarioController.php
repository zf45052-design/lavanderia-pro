<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// Solo el administrador entra aquí (ver routes/web.php)
class UsuarioController extends Controller
{
    // Lista de usuarios que pueden entrar al sistema
    public function index()
    {
        $usuarios = User::orderBy('rol')->orderBy('name')->get();

        return view('usuarios.index', compact('usuarios'));
    }

    // Crear un usuario (por ejemplo, un cajero)
    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create($datos);

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario ' . $datos['name'] . ' creado como ' . mb_strtolower(User::ROLES[$datos['rol']]) . '.');
    }

    // Cambiar el rol de un usuario
    public function cambiarRol(Request $request, User $usuario)
    {
        $request->validate(['rol' => ['required', Rule::in(array_keys(User::ROLES))]]);

        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puedes cambiar tu propio rol.');
        }

        $usuario->update(['rol' => $request->rol]);

        return back()->with('success', $usuario->name . ' ahora es ' . mb_strtolower($usuario->rol_texto) . '.');
    }

    // Eliminar un usuario (no se puede eliminar a uno mismo)
    public function destroy(Request $request, User $usuario)
    {
        if ($usuario->is($request->user())) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $usuario->delete();

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
