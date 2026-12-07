<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    // Mostrar la lista de clientes (con búsqueda)
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));

        $clientes = Cliente::withCount('pedidos')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('telefono', 'like', "%{$buscar}%");
                });
            })
            ->latest()
            ->get();

        return view('clientes.index', compact('clientes', 'buscar'));
    }

    // Búsqueda instantánea para la caja (responde JSON mientras se escribe)
    public function buscar(Request $request)
    {
        $texto = trim((string) $request->query('q', ''));

        if (mb_strlen($texto) < 1) {
            return response()->json([]);
        }

        $clientes = Cliente::query()
            ->where(function ($q) use ($texto) {
                $q->where('nombre', 'like', "%{$texto}%")
                    ->orWhere('telefono', 'like', "%{$texto}%");
            })
            ->withCount(['pedidos as pendientes' => fn ($q) => $q->where('estado', '!=', 'entregado')])
            ->orderBy('nombre')
            ->limit(8)
            ->get(['id', 'nombre', 'telefono']);

        return response()->json($clientes);
    }

    // Registrar un nuevo cliente
    public function store(Request $request)
    {
        Cliente::create($this->validar($request));

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente registrado correctamente.');
    }

    // Formulario para editar un cliente
    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    // Guardar los cambios de un cliente
    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request));

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente actualizado correctamente.');
    }

    // Eliminar un cliente (solo si no tiene pedidos)
    public function destroy(Cliente $cliente)
    {
        if ($cliente->pedidos()->exists()) {
            return redirect()
                ->route('clientes.index')
                ->with('error', 'No se puede eliminar a ' . $cliente->nombre . ' porque tiene pedidos registrados.');
        }

        $cliente->delete();

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente eliminado correctamente.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
        ]);
    }
}
