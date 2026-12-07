{{-- Mensajes de éxito, error y validación --}}
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show no-imprimir">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if (session('avisoPendiente') && ($aviso = \App\Models\Aviso::find(session('avisoPendiente'))) && $aviso->estado === 'pendiente')
    <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 no-imprimir" style="background:#e3f9ec">
        <span><i class="bi bi-whatsapp"></i> Aviso listo para {{ $aviso->pedido->cliente->nombre ?? 'el cliente' }}: <em>{{ $aviso->tipo_texto }}</em>.</span>
        <form action="{{ route('avisos.manual', $aviso) }}" method="POST" target="_blank">
            @csrf
            <button class="btn btn-sm btn-success"><i class="bi bi-send"></i> Enviar por WhatsApp</button>
        </form>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show no-imprimir">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger no-imprimir">
        <strong><i class="bi bi-exclamation-circle-fill"></i> Revisa los siguientes datos:</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
