{{-- Mensaje con ilustración cuando una lista está vacía --}}
@props(['mensaje'])

<div class="lp-vacio">
    <img src="{{ asset('img/vacio.svg') }}" alt="">
    <div>{{ $mensaje }}</div>
    {{ $slot }}
</div>
