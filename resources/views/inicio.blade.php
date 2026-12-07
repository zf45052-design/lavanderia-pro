@extends('layouts.app')

@section('titulo', 'Inicio')

@php
    // Formato de dinero: 1.234,50 Bs
    $bs = fn ($n) => number_format((float) $n, 2, ',', '.') . ' Bs';
    $maxSemana = max(1, $semana->max('total'));
    $maxPrenda = max(1, (float) $topPrendas->max('cantidad'));
    $botonAvance = [
        'en_proceso' => ['Empezar', 'play-fill', 'btn-outline-warning'],
        'listo' => ['Marcar listo', 'check2', 'btn-outline-info'],
    ];
@endphp

@push('estilos')
<style>
    .panel .etiqueta { color: var(--lp-texto-2); font-size: .9rem; }
    .panel .valor { color: var(--lp-texto); font-size: 1.7rem; font-weight: 700; line-height: 1.2; }
    .panel .icono-circulo {
        width: 52px; height: 52px; border-radius: 1rem; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem;
    }
    .panel .ic-rojo { background: #fde0e0; color: #c0392b; }
    .panel .ic-ambar { background: #ffefc4; color: #a26a00; }
    .panel .ic-agua { background: #d2f3f8; color: #0b7fab; }
    .panel .ic-verde { background: #cdf2e4; color: #0b6b4f; }
    .panel .ic-morado { background: #ece3fb; color: #6741b5; }
    .panel .tarjeta-enlace { transition: transform .15s, box-shadow .15s; cursor: pointer; }
    .panel .tarjeta-enlace:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(10, 46, 77, .12) !important; }
    .panel .bienvenida-arte { width: 150px; margin: -.75rem 0 -2.2rem; }

    /* Acciones rápidas */
    .panel .accion-rapida { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem;
                            padding: 1rem .5rem; border-radius: 1rem; font-weight: 600; height: 100%; }
    .panel .accion-rapida i { font-size: 1.6rem; }

    /* Buscador grande */
    .panel .buscador .form-control { font-size: 1.05rem; }

    /* Gráfico de barras de la semana */
    .panel .barras { display: flex; align-items: flex-end; gap: .5rem; height: 170px; }
    .panel .barra { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; }
    .panel .barra .relleno { width: 100%; max-width: 42px; border-radius: .5rem .5rem .15rem .15rem; min-height: 3px;
                             background: linear-gradient(180deg, var(--lp-acento), var(--lp-primario)); }
    .panel .barra.hoy .relleno { background: linear-gradient(180deg, #ffc94d, #e0a100); }
    .panel .barra .monto { font-size: .7rem; color: var(--lp-texto-2); margin-bottom: .2rem; white-space: nowrap; }
    .panel .barra .dia { font-size: .75rem; margin-top: .3rem; color: var(--lp-texto-2); }

    /* Ranking de prendas */
    .panel .ranking .pista { height: 8px; background: var(--lp-suave); border-radius: 1rem; overflow: hidden; }
    .panel .ranking .pista div { height: 100%; background: linear-gradient(90deg, var(--lp-primario), var(--lp-acento)); }

    .panel .filtros .btn { border-radius: 2rem; }
</style>
@endpush

@section('contenido')
<div class="panel">

    <!-- Saludo + buscador -->
    <div class="lp-encabezado">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="flex-fill" style="max-width: 640px;">
                <h1>¡Hola, {{ explode(' ', auth()->user()->name)[0] }}! 👋</h1>
                <p class="mb-3">Hay <strong>{{ $pendientes->count() }}</strong> {{ $pendientes->count() === 1 ? 'pedido' : 'pedidos' }} por entregar y <strong>{{ $bs($porCobrar) }}</strong> por cobrar.</p>

                <form action="{{ route('pedidos.index') }}" method="GET" class="buscador">
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-white border-0"><i class="bi bi-search"></i></span>
                        <input type="search" name="buscar" class="form-control border-0" id="buscadorPanel"
                               placeholder="¿Viene a recoger? Escribe N.º de ticket, nombre o teléfono…">
                        <button class="btn btn-light">Buscar</button>
                    </div>
                </form>
            </div>
            <img src="{{ asset('img/lavadora.svg') }}" alt="" class="bienvenida-arte d-none d-md-block">
        </div>
    </div>

    <!-- Acciones rápidas -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('pedidos.create') }}" class="btn btn-primary accion-rapida w-100">
                <i class="bi bi-lightning-charge-fill"></i> Nuevo pedido
                <span class="small fw-normal opacity-75">Caja rápida · F2</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('pedidos.index', ['estado' => 'listo']) }}" class="btn btn-outline-success accion-rapida w-100 bg-white">
                <i class="bi bi-bag-check-fill"></i> Entregar pedido
                <span class="small fw-normal text-muted">{{ $listos }} listos</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('clientes.index') }}" class="btn btn-outline-primary accion-rapida w-100 bg-white">
                <i class="bi bi-people-fill"></i> Clientes
                <span class="small fw-normal text-muted">{{ $totalClientes }} registrados</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            @can('admin')
                <a href="{{ route('prendas.index') }}" class="btn btn-outline-primary accion-rapida w-100 bg-white">
                    <i class="bi bi-tags-fill"></i> Precios
                    <span class="small fw-normal text-muted">Catálogo de prendas</span>
                </a>
            @else
                <a href="{{ route('avisos.index') }}" class="btn btn-outline-success accion-rapida w-100 bg-white">
                    <i class="bi bi-whatsapp"></i> Avisos
                    <span class="small fw-normal text-muted">{{ $avisosPendientes }} pendientes</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Avisos: lo que hay que atender (al hacer clic filtran la tabla de abajo) -->
    <div class="row g-3 mb-4">
        @foreach ([
            ['atrasado', $atrasados, 'Atrasados', 'exclamation-octagon-fill', 'ic-rojo'],
            ['hoy', $paraHoy, 'Para entregar hoy', 'clock-fill', 'ic-ambar'],
            ['listo', $listos, 'Listos, esperando al cliente', 'bag-check-fill', 'ic-agua'],
        ] as [$grupo, $valor, $texto, $icono, $color])
            <div class="col-6 col-lg-3">
                <div class="card tarjeta-enlace h-100" data-ir-filtro="{{ $grupo }}">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="icono-circulo {{ $color }}"><i class="bi bi-{{ $icono }}"></i></span>
                        <div>
                            <div class="valor">{{ $valor }}</div>
                            <div class="etiqueta">{{ $texto }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="icono-circulo ic-morado"><i class="bi bi-wallet2"></i></span>
                    <div>
                        <div class="valor">{{ $bs($porCobrar) }}</div>
                        <div class="etiqueta">Saldo por cobrar</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($avisosPendientes)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" style="background:#fff4d6;color:#7a5300">
            <span><i class="bi bi-whatsapp"></i> Hay <strong>{{ $avisosPendientes }}</strong> {{ $avisosPendientes === 1 ? 'aviso' : 'avisos' }} de WhatsApp por enviar a los clientes.</span>
            <a href="{{ route('avisos.index', ['estado' => 'pendiente']) }}" class="btn btn-sm btn-warning">Ver avisos</a>
        </div>
    @endif

    @can('admin')
    <div class="row g-3 mb-4">
        <!-- Ventas de la semana -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h6 fw-bold mb-0">Ventas de los últimos 7 días</h2>
                            <small class="text-muted">Total de pedidos recibidos por día</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">{{ $bs($ingresosHoy) }} <small class="text-muted fw-normal">hoy · {{ $pedidosHoy }} {{ $pedidosHoy === 1 ? 'pedido' : 'pedidos' }}</small></div>
                            <div class="small text-muted">Mes: <strong class="text-body">{{ $bs($ingresosMes) }}</strong> ({{ $pedidosMes }} {{ $pedidosMes === 1 ? 'pedido' : 'pedidos' }})</div>
                        </div>
                    </div>
                    <div class="barras">
                        @foreach ($semana as $dia)
                            <div class="barra {{ $loop->last ? 'hoy' : '' }}" title="{{ $dia['pedidos'] }} pedidos · {{ $bs($dia['total']) }}">
                                <span class="monto">{{ $dia['total'] > 0 ? number_format($dia['total'], 0, ',', '.') : '' }}</span>
                                <div class="relleno" style="height: {{ round($dia['total'] / $maxSemana * 100) }}%"></div>
                                <span class="dia">{{ $dia['etiqueta'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Prendas más pedidas -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body ranking">
                    <h2 class="h6 fw-bold mb-0">Prendas más pedidas del mes</h2>
                    <small class="text-muted d-block mb-3">Para saber dónde está el trabajo y el ingreso</small>
                    @forelse ($topPrendas as $p)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold">{{ $loop->iteration }}. {{ $p->descripcion }}</span>
                                <span class="text-muted">{{ rtrim(rtrim(number_format((float) $p->cantidad, 2, '.', ''), '0'), '.') }} · {{ $bs($p->importe) }}</span>
                            </div>
                            <div class="pista"><div style="width: {{ round((float) $p->cantidad / $maxPrenda * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aún no hay pedidos este mes.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endcan

    <!-- Pedidos pendientes con acciones de un clic -->
    <div class="card" id="pendientes">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-hourglass-split"></i> Pedidos por entregar ({{ $pendientes->count() }})</span>
            <div class="filtros d-flex flex-wrap gap-1" id="filtros">
                <button type="button" class="btn btn-sm btn-light" data-filtro="todos">Todos</button>
                <button type="button" class="btn btn-sm btn-outline-light" data-filtro="atrasado">Atrasados ({{ $atrasados }})</button>
                <button type="button" class="btn btn-sm btn-outline-light" data-filtro="hoy">Hoy ({{ $paraHoy }})</button>
                <button type="button" class="btn btn-sm btn-outline-light" data-filtro="listo">Listos ({{ $listos }})</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>N.º</th>
                            <th>Cliente</th>
                            <th>Prendas</th>
                            <th>Entrega</th>
                            <th class="text-end">Saldo</th>
                            <th>Estado</th>
                            <th class="text-end">Acción rápida</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendientes as $pedido)
                            @php
                                $grupos = trim(($pedido->atrasado ? 'atrasado ' : '')
                                    . ($pedido->fecha_entrega?->isToday() ? 'hoy ' : '')
                                    . ($pedido->estado === 'listo' ? 'listo' : ''));
                            @endphp
                            <tr data-grupos="{{ $grupos }}">
                                <td class="fw-semibold">
                                    <a href="{{ route('pedidos.show', $pedido) }}" class="text-decoration-none">{{ $pedido->numero }}</a>
                                </td>
                                <td>
                                    {{ $pedido->cliente->nombre ?? 'Cliente no disponible' }}
                                    @if ($pedido->cliente?->telefono)
                                        <div class="small text-muted">{{ $pedido->cliente->telefono }}</div>
                                    @endif
                                </td>
                                <td class="small" style="max-width: 240px;">{{ $pedido->descripcion_prendas }}</td>
                                <td class="text-nowrap">
                                    {{ $pedido->fecha_entrega?->format('d/m/Y') ?? 'Sin definir' }}
                                    @if ($pedido->atrasado)
                                        <span class="badge text-bg-danger"><i class="bi bi-exclamation-octagon"></i> Atrasado</span>
                                    @elseif ($pedido->fecha_entrega?->isToday())
                                        <span class="badge text-bg-warning"><i class="bi bi-clock"></i> Hoy</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap {{ $pedido->saldo > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                    {{ $pedido->saldo > 0 ? $bs($pedido->saldo) : 'Pagado' }}
                                </td>
                                <td><span class="badge text-bg-{{ $pedido->estado_color }}">{{ $pedido->estado_texto }}</span></td>
                                <td class="text-end text-nowrap">
                                    @if ($pedido->estado === 'listo')
                                        <form action="{{ route('pedidos.entregar', $pedido) }}" method="POST" class="d-inline"
                                              data-confirmar="¿Entregar el pedido N.º {{ $pedido->numero }} a {{ $pedido->cliente->nombre ?? 'cliente' }}?{{ $pedido->saldo > 0 ? ' Cobrar ' . $bs($pedido->saldo) . '.' : '' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-success">
                                                <i class="bi bi-bag-check"></i> Entregar{{ $pedido->saldo > 0 ? ' y cobrar' : '' }}
                                            </button>
                                        </form>
                                    @elseif ($siguiente = $botonAvance[$pedido->siguiente_estado] ?? null)
                                        <form action="{{ route('pedidos.estado', $pedido) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="estado" value="{{ $pedido->siguiente_estado }}">
                                            <button class="btn btn-sm {{ $siguiente[2] }}">
                                                <i class="bi bi-{{ $siguiente[1] }}"></i> {{ $siguiente[0] }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-sm btn-outline-secondary" title="Ver ticket">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"><x-vacio mensaje="No hay pedidos pendientes. ¡Todo entregado!" /></td>
                            </tr>
                        @endforelse
                        <tr id="sinFiltro" class="d-none">
                            <td colspan="7" class="text-center text-muted py-4">No hay pedidos en este grupo.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Filtrar la tabla de pendientes sin recargar la página
    (function () {
        const botones = document.querySelectorAll('#filtros [data-filtro]');
        const filas = document.querySelectorAll('#pendientes tr[data-grupos]');

        function filtrar(grupo) {
            let visibles = 0;
            filas.forEach((fila) => {
                const ver = grupo === 'todos' || fila.dataset.grupos.split(' ').includes(grupo);
                fila.classList.toggle('d-none', !ver);
                if (ver) visibles++;
            });
            document.getElementById('sinFiltro').classList.toggle('d-none', visibles > 0 || filas.length === 0);
            botones.forEach((b) => {
                b.classList.toggle('btn-light', b.dataset.filtro === grupo);
                b.classList.toggle('btn-outline-light', b.dataset.filtro !== grupo);
            });
        }

        botones.forEach((b) => b.addEventListener('click', () => filtrar(b.dataset.filtro)));
        document.querySelectorAll('[data-ir-filtro]').forEach((t) => t.addEventListener('click', () => {
            filtrar(t.dataset.irFiltro);
            document.getElementById('pendientes').scrollIntoView({ behavior: 'smooth' });
        }));
    })();
</script>
@endpush
