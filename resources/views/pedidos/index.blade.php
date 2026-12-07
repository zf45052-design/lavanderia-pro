@extends('layouts.app')

@section('titulo', 'Pedidos')

@php
    $bs = fn ($n) => number_format((float) $n, 2, ',', '.') . ' Bs';
@endphp

@section('contenido')
    <x-encabezado titulo="Pedidos" icono="basket2-fill"
                  subtitulo="Sigue cada pedido desde que lo recibes hasta que lo entregas">
        <a href="{{ route('pedidos.create') }}" class="btn btn-light">
            <i class="bi bi-lightning-charge-fill"></i> Nuevo pedido (caja rápida)
        </a>
    </x-encabezado>

    <div class="card shadow-sm">
        <div class="card-body">
            <!-- Filtros -->
            <form action="{{ route('pedidos.index') }}" method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" name="buscar" class="form-control"
                               placeholder="N.º de pedido, cliente, teléfono o prenda" value="{{ $buscar }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los estados</option>
                        @foreach (\App\Models\Pedido::ESTADOS as $clave => $texto)
                            <option value="{{ $clave }}" @selected($estado === $clave)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Buscar</button>
                    @if ($buscar !== '' || $estado)
                        <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary">Quitar</a>
                    @endif
                </div>
            </form>

            <div class="d-flex flex-wrap justify-content-between small text-muted mb-2">
                <span>{{ $pedidos->total() }} {{ $pedidos->total() === 1 ? 'pedido encontrado' : 'pedidos encontrados' }}</span>
                <span>Suma de los pedidos encontrados: <strong class="text-body">{{ $bs($sumaTotal) }}</strong></span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>N.º</th>
                            <th>Cliente</th>
                            <th>Prendas</th>
                            <th>Entrega</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Saldo</th>
                            <th style="min-width: 150px;">Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pedidos as $pedido)
                            <tr class="{{ $pedido->atrasado ? 'table-danger' : '' }}">
                                <td class="fw-semibold">{{ $pedido->numero }}</td>
                                <td>
                                    {{ $pedido->cliente->nombre ?? 'Cliente no disponible' }}
                                    @if ($pedido->cliente?->telefono)
                                        <div class="small text-muted">{{ $pedido->cliente->telefono }}</div>
                                    @endif
                                </td>
                                <td class="small" style="max-width: 260px;">{{ $pedido->descripcion_prendas }}</td>
                                <td class="text-nowrap">
                                    {{ $pedido->fecha_entrega?->format('d/m/Y') ?? 'Sin definir' }}
                                    @if ($pedido->atrasado)
                                        <span class="badge text-bg-danger">Atrasado</span>
                                    @elseif ($pedido->estado !== 'entregado' && $pedido->fecha_entrega?->isToday())
                                        <span class="badge text-bg-warning">Hoy</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold text-nowrap">{{ $bs($pedido->total) }}</td>
                                <td class="text-end text-nowrap {{ $pedido->saldo > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $pedido->saldo > 0 ? $bs($pedido->saldo) : 'Pagado' }}
                                </td>

                                <!-- Cambiar estado rápido -->
                                <td>
                                    <form action="{{ route('pedidos.estado', $pedido) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <select name="estado" class="form-select form-select-sm border-{{ $pedido->estado_color }}"
                                                onchange="this.form.submit()">
                                            @foreach (\App\Models\Pedido::ESTADOS as $clave => $texto)
                                                <option value="{{ $clave }}" @selected($pedido->estado === $clave)>{{ $texto }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>

                                <td class="text-end text-nowrap">
                                    @if ($pedido->estado !== 'entregado')
                                        <form action="{{ route('pedidos.entregar', $pedido) }}" method="POST" class="d-inline"
                                              data-confirmar="¿Entregar el pedido N.º {{ $pedido->numero }}?{{ $pedido->saldo > 0 ? ' Cobrar ' . $bs($pedido->saldo) . '.' : '' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-success" title="Entregar y cobrar">
                                                <i class="bi bi-bag-check"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-sm btn-outline-secondary" title="Ver ticket">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    <a href="{{ route('pedidos.edit', $pedido) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @can('admin')
                                        <form action="{{ route('pedidos.destroy', $pedido) }}" method="POST" class="d-inline"
                                              data-confirmar="¿Eliminar el pedido N.º {{ $pedido->numero }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <x-vacio :mensaje="$buscar !== '' || $estado ? 'No se encontraron pedidos con esos filtros.' : 'Todavía no hay pedidos registrados.'" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pedidos->hasPages())
                <div class="mt-3">{{ $pedidos->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
@endsection
