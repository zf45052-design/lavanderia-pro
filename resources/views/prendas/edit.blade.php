@extends('layouts.app')

@section('titulo', 'Editar prenda')

@section('contenido')
    <x-encabezado titulo="Editar prenda" :subtitulo="$prenda->nombre" icono="tag-fill" />

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('prendas.update', $prenda) }}" method="POST">
                @csrf
                @method('PUT')
                @include('prendas._form')

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar cambios</button>
                    <a href="{{ route('prendas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
