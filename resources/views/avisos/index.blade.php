@extends('layouts.app')

@section('titulo', 'Avisos WhatsApp')

@section('contenido')
    <x-encabezado titulo="Avisos por WhatsApp" icono="whatsapp"
                  subtitulo="El sistema avisa al cliente cuando recibe su pedido, cuando está listo y si no viene a recogerlo">
        <form action="{{ route('avisos.recordatorios') }}" method="POST">
            @csrf
            <button class="btn btn-light"><i class="bi bi-alarm"></i> Generar recordatorios ahora</button>
        </form>
    </x-encabezado>

    <!-- Modo de trabajo -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body d-flex gap-3">
                    <span class="fs-1 {{ $automatico ? 'text-success' : 'text-warning' }}">
                        <i class="bi bi-{{ $automatico ? 'robot' : 'hand-index-thumb' }}"></i>
                    </span>
                    <div>
                        @if ($automatico)
                            <h2 class="h6 fw-bold mb-1">Modo automático activado</h2>
                            <p class="mb-0 text-muted small">
                                Conectado a la API de WhatsApp Business. Los avisos se envían solos,
                                sin que el cajero haga nada.
                            </p>
                        @else
                            <h2 class="h6 fw-bold mb-1">Modo manual asistido</h2>
                            <p class="mb-0 text-muted small">
                                El sistema escribe el mensaje y lo deja pendiente. Con un clic en <strong>Enviar</strong>
                                se abre WhatsApp con el texto listo. Para que se envíen solos, configura
                                <code>WHATSAPP_TOKEN</code> y <code>WHATSAPP_PHONE_ID</code> en el archivo <code>.env</code>.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-2">¿Cuándo se avisa?</h2>
                    <ul class="small mb-0 ps-3">
                        <li><strong>Pedido recibido:</strong> al guardar en la caja (N.º, total, adelanto y fecha de entrega).</li>
                        <li><strong>Pedido listo:</strong> al marcarlo como listo (con el saldo a pagar).</li>
                        <li><strong>Recordatorio:</strong> si sigue sin recoger después de {{ config('services.whatsapp.dias_recordatorio', 3) }} días (todos los días a las 9:00).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <!-- Filtro por estado -->
            <div class="d-flex flex-wrap gap-1 mb-3">
                <a href="{{ route('avisos.index') }}" class="btn btn-sm {{ $estado ? 'btn-outline-secondary' : 'btn-primary' }}">
                    Todos ({{ $conteo->sum() }})
                </a>
                @foreach (\App\Models\Aviso::ESTADOS as $clave => [$texto, $color])
                    <a href="{{ route('avisos.index', ['estado' => $clave]) }}"
                       class="btn btn-sm {{ $estado === $clave ? 'btn-primary' : 'btn-outline-secondary' }}">
                        {{ $texto }} ({{ $conteo[$clave] ?? 0 }})
                    </a>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>Fecha</th>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Aviso</th>
                            <th style="min-width: 280px;">Mensaje</th>
                            <th>Estado</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($avisos as $aviso)
                            <tr>
                                <td class="small text-nowrap">{{ $aviso->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('pedidos.show', $aviso->pedido_id) }}">{{ $aviso->pedido?->numero }}</a>
                                </td>
                                <td>
                                    {{ $aviso->pedido?->cliente?->nombre ?? '—' }}
                                    <div class="small text-muted">{{ $aviso->telefono ? '+' . $aviso->telefono : 'Sin teléfono válido' }}</div>
                                </td>
                                <td class="small">{{ $aviso->tipo_texto }}</td>
                                <td class="small text-muted">{{ $aviso->mensaje }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $aviso->estado_color }}">{{ $aviso->estado_texto }}</span>
                                    @if ($aviso->canal)
                                        <div class="small text-muted">{{ $aviso->canal === 'api' ? 'Automático' : 'Manual' }} · {{ $aviso->enviado_at?->format('H:i') }}</div>
                                    @endif
                                    @if ($aviso->error)
                                        <div class="small text-danger">{{ $aviso->error }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($aviso->enlace && $aviso->estado !== 'enviado')
                                        @if ($automatico)
                                            <form action="{{ route('avisos.enviar', $aviso) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button class="btn btn-sm btn-success"><i class="bi bi-arrow-repeat"></i> Reintentar</button>
                                            </form>
                                        @endif
                                        <form action="{{ route('avisos.manual', $aviso) }}" method="POST" class="d-inline" target="_blank">
                                            @csrf
                                            <button class="btn btn-sm {{ $automatico ? 'btn-outline-success' : 'btn-success' }}">
                                                <i class="bi bi-whatsapp"></i> Enviar
                                            </button>
                                        </form>
                                    @elseif ($aviso->estado === 'sin_telefono')
                                        <a href="{{ route('clientes.edit', $aviso->pedido->cliente_id) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-telephone-plus"></i> Agregar teléfono
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"><x-vacio mensaje="Todavía no hay avisos. Se crean solos al registrar pedidos y al marcarlos listos." /></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($avisos->hasPages())
                <div class="mt-3">{{ $avisos->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Tras enviar manualmente, recargar para ver el aviso como "Enviado"
    document.querySelectorAll('form[target="_blank"]').forEach((f) =>
        f.addEventListener('submit', () => setTimeout(() => location.reload(), 1200)));
</script>
@endpush
