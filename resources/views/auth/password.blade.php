@extends('layouts.app')

@section('titulo', 'Cambiar contraseña')

@section('contenido')
    <x-encabezado titulo="Cambiar contraseña" icono="shield-lock-fill"
                  subtitulo="Usa una contraseña que solo tú conozcas" />

    <div class="card shadow-sm" style="max-width: 500px;">
        <div class="card-body">
            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Contraseña actual</label>
                    <input type="password" name="password_actual" class="form-control"
                           autocomplete="current-password" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nueva contraseña</label>
                    <input type="password" name="password" class="form-control"
                           autocomplete="new-password" minlength="8" required>
                    <small class="text-muted">Mínimo 8 caracteres.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Repite la nueva contraseña</label>
                    <input type="password" name="password_confirmation" class="form-control"
                           autocomplete="new-password" minlength="8" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                    <a href="{{ route('inicio') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
