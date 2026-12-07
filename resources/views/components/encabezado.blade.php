{{-- Banner de título de cada página.
     Uso: <x-encabezado titulo="Clientes" subtitulo="..." icono="people"> botones opcionales </x-encabezado> --}}
@props(['titulo', 'subtitulo' => null, 'icono' => 'droplet-half'])

<div class="lp-encabezado d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="lp-encabezado-icono"><i class="bi bi-{{ $icono }}"></i></span>
        <div>
            <h1>{{ $titulo }}</h1>
            @if ($subtitulo)
                <p>{{ $subtitulo }}</p>
            @endif
        </div>
    </div>

    @if (trim($slot) !== '')
        <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
