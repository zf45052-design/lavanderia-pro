@extends('layouts.app')

@section('titulo', 'Clientes')

@section('contenido')
    <x-encabezado titulo="Clientes" icono="people-fill"
                  subtitulo="Las personas que confían su ropa a tu lavandería" />

    <!-- Registrar cliente -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">Registrar cliente</div>
        <div class="card-body">
            <form action="{{ route('clientes.store') }}" method="POST">
                @csrf
                @include('clientes._form', ['cliente' => null])

                <button type="submit" class="btn btn-primary mt-3">
                    <i class="bi bi-save"></i> Guardar cliente
                </button>
            </form>
        </div>
    </div>

    <!-- Lista de clientes -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Clientes registrados ({{ $clientes->count() }})</span>

            <form action="{{ route('clientes.index') }}" method="GET" class="d-flex gap-2">
                <input type="search" name="buscar" class="form-control form-control-sm"
                       placeholder="Buscar por nombre o teléfono" value="{{ $buscar }}">
                <button class="btn btn-sm btn-light"><i class="bi bi-search"></i></button>
                @if ($buscar !== '')
                    <a href="{{ route('clientes.index') }}" class="btn btn-sm btn-outline-light">Quitar</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Pedidos</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clientes as $cliente)
                            <tr>
                                <td>{{ $cliente->id }}</td>
                                <td>{{ $cliente->nombre }}</td>
                                <td>{{ $cliente->telefono ?: '—' }}</td>
                                <td>{{ $cliente->direccion ?: '—' }}</td>
                                <td>
                                    <a href="{{ route('pedidos.index', ['buscar' => $cliente->nombre]) }}">
                                        {{ $cliente->pedidos_count }}
                                    </a>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('pedidos.create', ['cliente' => $cliente->id]) }}" class="btn btn-sm btn-primary" title="Nuevo pedido para este cliente">
                                        <i class="bi bi-lightning-charge-fill"></i> Pedido
                                    </a>
                                    <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                    @can('admin')
                                    <form action="{{ route('clientes.destroy', $cliente) }}" method="POST" class="d-inline"
                                          data-confirmar="¿Eliminar al cliente {{ $cliente->nombre }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-vacio :mensaje="$buscar !== '' ? 'No se encontraron clientes.' : 'Todavía no hay clientes registrados.'" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
