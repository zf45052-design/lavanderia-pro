@extends('layouts.app')

@section('titulo', 'Pedido N.º ' . $pedido->numero)

@php
    $bs = fn ($n) => number_format((float) $n, 2, ',', '.') . ' Bs';

    // Enlace de WhatsApp para avisar al cliente (Bolivia: se agrega 591 a los celulares de 8 dígitos)
    $telefono = $pedido->cliente?->whatsapp;
    $textoWhatsapp = \App\Services\Avisos::mensaje($pedido, $pedido->estado === 'listo' ? 'listo' : 'recibido');
@endphp

@push('estilos')
<style>
    .ticket-papel { max-width: 420px; font-size: .95rem; }
    .ticket-papel .linea-punteada { border-top: 1px dashed #9aa9b5; margin: .6rem 0; }
    @media print {
        @page { margin: 6mm; }
        .ticket-papel { max-width: 100%; border: 0 !important; font-size: 12px; }
        .ticket-papel .card-body { padding: 0 !important; }
    }
</style>
@endpush

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-imprimir">
        <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Pedidos
        </a>
        <div class="d-flex flex-wrap gap-2">
            @if ($telefono)
                <a href="https://wa.me/{{ $telefono }}?text={{ rawurlencode($textoWhatsapp) }}" target="_blank" rel="noopener"
                   class="btn btn-outline-success">
                    <i class="bi bi-whatsapp"></i> Avisar por WhatsApp
                </a>
            @endif
            @if ($pedido->estado !== 'entregado')
                <form action="{{ route('pedidos.entregar', $pedido) }}" method="POST"
                      data-confirmar="¿Entregar el pedido?{{ $pedido->saldo > 0 ? ' Cobrar ' . $bs($pedido->saldo) . '.' : '' }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-success">
                        <i class="bi bi-bag-check"></i> Entregar{{ $pedido->saldo > 0 ? ' y cobrar ' . $bs($pedido->saldo) : '' }}
                    </button>
                </form>
            @endif
            <a href="{{ route('pedidos.edit', $pedido) }}" class="btn btn-outline-primary">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Imprimir ticket
            </button>
            <a href="{{ route('pedidos.create') }}" class="btn btn-dark">
                <i class="bi bi-skip-forward"></i> Siguiente cliente
            </a>
        </div>
    </div>

    <!-- Ticket -->
    <div class="card ticket-papel mx-auto">
        <div class="card-body p-4">
            <div class="text-center">
                <img src="{{ asset('img/logo.svg') }}" alt="" width="52" height="52" class="mb-1">
                <h2 class="h4 mb-0 fw-bold">Lavandería Pro</h2>
                <div class="text-muted small">Ticket de pedido</div>
                <div class="fs-3 fw-bold mt-2">N.º {{ $pedido->numero }}</div>
                <span class="badge text-bg-{{ $pedido->estado_color }}">{{ $pedido->estado_texto }}</span>
            </div>

            <div class="linea-punteada"></div>

            <div class="d-flex justify-content-between"><span>Cliente</span><strong>{{ $pedido->cliente->nombre ?? 'Cliente no disponible' }}</strong></div>
            @if ($pedido->cliente?->telefono)
                <div class="d-flex justify-content-between"><span>Teléfono</span><span>{{ $pedido->cliente->telefono }}</span></div>
            @endif
            <div class="d-flex justify-content-between"><span>Recibido</span><span>{{ $pedido->fecha_recepcion?->format('d/m/Y') }}</span></div>
            <div class="d-flex justify-content-between"><span>Entrega</span><strong>{{ $pedido->fecha_entrega?->format('d/m/Y') ?? 'Sin definir' }}</strong></div>
            @if ($pedido->entregado_at)
                <div class="d-flex justify-content-between"><span>Entregado</span><span>{{ $pedido->entregado_at->format('d/m/Y H:i') }}</span></div>
            @endif

            <div class="linea-punteada"></div>

            <table class="table table-sm table-borderless mb-0">
                <thead>
                    <tr class="small text-muted">
                        <th class="ps-0">Cant.</th>
                        <th>Prenda / servicio</th>
                        <th class="text-end pe-0">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pedido->detalles as $d)
                        <tr>
                            <td class="ps-0">{{ $d->cantidad_texto }}{{ $d->prenda?->unidad === 'kg' ? ' kg' : '' }}</td>
                            <td>
                                {{ $d->descripcion }}
                                <div class="small text-muted">{{ $d->servicio }} · {{ number_format((float) $d->precio_unitario, 2) }} c/u</div>
                            </td>
                            <td class="text-end pe-0">{{ number_format((float) $d->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="linea-punteada"></div>

            <div class="d-flex justify-content-between fs-5 fw-bold"><span>TOTAL</span><span>{{ $bs($pedido->total) }}</span></div>
            <div class="d-flex justify-content-between"><span>A cuenta</span><span>{{ $bs($pedido->a_cuenta) }}</span></div>
            <div class="d-flex justify-content-between fw-bold {{ $pedido->saldo > 0 ? 'text-danger' : 'text-success' }}">
                <span>SALDO</span><span>{{ $pedido->saldo > 0 ? $bs($pedido->saldo) : 'PAGADO' }}</span>
            </div>

            @if ($pedido->observaciones)
                <div class="linea-punteada"></div>
                <p class="mb-0 small"><strong>Observaciones:</strong> {{ $pedido->observaciones }}</p>
            @endif

            <div class="linea-punteada"></div>
            <p class="text-center text-muted small mb-0">
                Presente este ticket para recoger su ropa.<br>Gracias por su preferencia.
            </p>
        </div>
    </div>

    <!-- Avisos de WhatsApp de este pedido (no se imprime) -->
    @if ($pedido->avisos->isNotEmpty())
        <div class="card mx-auto mt-3 no-imprimir" style="max-width: 420px;">
            <div class="card-body">
                <h2 class="h6 fw-bold"><i class="bi bi-whatsapp text-success"></i> Avisos al cliente</h2>
                @foreach ($pedido->avisos as $aviso)
                    <div class="d-flex justify-content-between align-items-center small py-1 border-bottom">
                        <span>{{ $aviso->tipo_texto }} <span class="text-muted">· {{ $aviso->created_at->format('d/m H:i') }}</span></span>
                        <span class="badge text-bg-{{ $aviso->estado_color }}">{{ $aviso->estado_texto }}</span>
                    </div>
                @endforeach
                <a href="{{ route('avisos.index') }}" class="small d-inline-block mt-2">Ver todos los avisos</a>
            </div>
        </div>
    @endif
@endsection

@if (request()->boolean('imprimir'))
    @push('scripts')
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endpush
@endif
