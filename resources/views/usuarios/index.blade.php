@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <x-encabezado titulo="Usuarios del sistema" icono="person-gear"
                  subtitulo="Administrador: acceso total. Cajero: atiende la caja y los pedidos, sin cambiar precios, borrar datos ni ver ingresos." />

    <!-- Crear usuario -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">Crear usuario</div>
        <div class="card-body">
            <form action="{{ route('usuarios.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                               autocomplete="off" maxlength="255" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select" required>
                            @foreach (\App\Models\User::ROLES as $clave => $texto)
                                <option value="{{ $clave }}" @selected(old('rol', 'cajero') === $clave)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control"
                               autocomplete="new-password" minlength="8" required>
                        <small class="text-muted">Mínimo 8 caracteres.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Repite la contraseña</label>
                        <input type="password" name="password_confirmation" class="form-control"
                               autocomplete="new-password" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-3">
                    <i class="bi bi-person-plus"></i> Crear usuario
                </button>
            </form>
        </div>
    </div>

    <!-- Lista de usuarios -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">Usuarios registrados ({{ $usuarios->count() }})</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th style="min-width: 170px;">Rol</th>
                            <th>Creado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td>
                                    {{ $usuario->name }}
                                    @if ($usuario->is(auth()->user()))
                                        <span class="badge text-bg-primary">Tú</span>
                                    @endif
                                </td>
                                <td>{{ $usuario->email }}</td>
                                <td>
                                    @if ($usuario->is(auth()->user()))
                                        <span class="badge text-bg-info"><i class="bi bi-shield-check"></i> {{ $usuario->rol_texto }}</span>
                                    @else
                                        <form action="{{ route('usuarios.rol', $usuario) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <select name="rol" class="form-select form-select-sm" onchange="this.form.submit()">
                                                @foreach (\App\Models\User::ROLES as $clave => $texto)
                                                    <option value="{{ $clave }}" @selected($usuario->rol === $clave)>{{ $texto }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </td>
                                <td>{{ $usuario->created_at?->format('d/m/Y') }}</td>
                                <td class="text-end">
                                    @unless ($usuario->is(auth()->user()))
                                        <form action="{{ route('usuarios.destroy', $usuario) }}" method="POST" class="d-inline"
                                              data-confirmar="¿Eliminar al usuario {{ $usuario->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
