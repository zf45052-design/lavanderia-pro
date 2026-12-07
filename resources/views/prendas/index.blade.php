@extends('layouts.app')

@section('titulo', 'Prendas')

@section('contenido')
    <x-encabezado titulo="Catálogo de prendas" icono="tags-fill"
                  subtitulo="Tipos de ropa y sus precios. Son los botones que aparecen en la caja rápida" />

    <!-- Registrar prenda -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">Registrar prenda</div>
        <div class="card-body">
            <form action="{{ route('prendas.store') }}" method="POST">
                @csrf
                @include('prendas._form', ['prenda' => null])

                <button type="submit" class="btn btn-primary mt-3">
                    <i class="bi bi-save"></i> Guardar prenda
                </button>
            </form>
        </div>
    </div>

    <!-- Lista de prendas -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">Prendas registradas ({{ $prendas->count() }})</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th class="text-end">Lavado</th>
                            <th class="text-end">Planchado</th>
                            <th class="text-end">Lav. + planch.</th>
                            <th class="text-center">Veces pedida</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prendas as $prenda)
                            <tr class="{{ $prenda->activo ? '' : 'text-muted' }}">
                                <td>
                                    <span class="fw-semibold">{{ $prenda->nombre }}</span>
                                    @if ($prenda->descripcion)
                                        <div class="small text-muted">{{ $prenda->descripcion }}</div>
                                    @endif
                                </td>
                                <td>{{ $prenda->categoria ?: '—' }}</td>
                                @foreach (\App\Models\Prenda::COLUMNA_PRECIO as $columna)
                                    <td class="text-end text-nowrap {{ (float) $prenda->{$columna} > 0 ? '' : 'text-danger' }}">
                                        {{ number_format((float) $prenda->{$columna}, 2) }}{{ $prenda->unidad === 'kg' ? '/kg' : '' }}
                                    </td>
                                @endforeach
                                <td class="text-center">{{ $prenda->detalles_count }}</td>
                                <td>
                                    <form action="{{ route('prendas.activo', $prenda) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm {{ $prenda->activo ? 'btn-success' : 'btn-outline-secondary' }}"
                                                title="Clic para {{ $prenda->activo ? 'desactivar' : 'activar' }}">
                                            {{ $prenda->activo ? 'Activa' : 'Inactiva' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('prendas.edit', $prenda) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                    <form action="{{ route('prendas.destroy', $prenda) }}" method="POST" class="d-inline"
                                          data-confirmar="¿Eliminar la prenda {{ $prenda->nombre }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8"><x-vacio mensaje="Todavía no hay prendas registradas." /></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
