<?php

namespace App\Http\Controllers;

use App\Models\Prenda;
use Illuminate\Http\Request;

class PrendaController extends Controller
{
    // Catálogo de prendas
    public function index()
    {
        $prendas = Prenda::withCount('detalles')
            ->orderByDesc('activo')
            ->orderBy('categoria')
            ->orderBy('nombre')
            ->get();

        return view('prendas.index', compact('prendas'));
    }

    // Registrar una prenda
    public function store(Request $request)
    {
        Prenda::create($this->validar($request));

        return redirect()
            ->route('prendas.index')
            ->with('success', 'Prenda registrada correctamente.');
    }

    // Formulario para editar una prenda
    public function edit(Prenda $prenda)
    {
        return view('prendas.edit', compact('prenda'));
    }

    // Guardar los cambios de una prenda
    public function update(Request $request, Prenda $prenda)
    {
        $prenda->update($this->validar($request));

        return redirect()
            ->route('prendas.index')
            ->with('success', 'Prenda actualizada correctamente.');
    }

    // Activar o desactivar una prenda
    public function cambiarActivo(Prenda $prenda)
    {
        $prenda->update(['activo' => ! $prenda->activo]);

        return redirect()
            ->route('prendas.index')
            ->with('success', $prenda->nombre . ($prenda->activo ? ' activada.' : ' desactivada.'));
    }

    // Eliminar una prenda
    public function destroy(Prenda $prenda)
    {
        $prenda->delete();

        return redirect()
            ->route('prendas.index')
            ->with('success', 'Prenda eliminada correctamente.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'categoria' => 'nullable|string|max:100',
            'precio_lavado' => 'required|numeric|min:0|max:99999',
            'precio_planchado' => 'required|numeric|min:0|max:99999',
            'precio_lavado_planchado' => 'required|numeric|min:0|max:99999',
            'unidad' => 'required|in:' . implode(',', array_keys(Prenda::UNIDADES)),
            'descripcion' => 'nullable|string',
        ], [], [
            'precio_lavado' => 'precio de lavado',
            'precio_planchado' => 'precio de planchado',
            'precio_lavado_planchado' => 'precio de lavado y planchado',
        ]);

        // El checkbox no se envía cuando está desmarcado
        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
