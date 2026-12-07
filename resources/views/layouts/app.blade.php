<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a2e4d">
    <title>@yield('titulo', 'Inicio') | Lavandería Pro</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/lavanderia.css') }}?v=1" rel="stylesheet">

    @stack('estilos')
</head>
<body>

@auth
    @php
        $menu = [
            ['inicio', 'inicio', 'speedometer2', 'Panel principal'],
            ['pedidos.create', 'pedidos.create', 'lightning-charge', 'Caja rápida'],
            ['pedidos.index', ['pedidos.index', 'pedidos.show', 'pedidos.edit'], 'basket2', 'Pedidos'],
            ['clientes.index', 'clientes.*', 'people', 'Clientes'],
            ['avisos.index', 'avisos.*', 'whatsapp', 'Avisos WhatsApp'],
        ];
        $usuario = auth()->user();
        $avisosPendientes = \App\Models\Aviso::where('estado', 'pendiente')->count();
    @endphp

    <div class="lp-app">
        <!-- Menú lateral (en celular se abre con el botón ☰) -->
        <aside class="lp-lateral offcanvas-lg offcanvas-start" tabindex="-1" id="menuLateral">
            <div class="offcanvas-body">
                <div class="d-flex justify-content-between align-items-start">
                    <a href="{{ route('inicio') }}" class="lp-marca">
                        <img src="{{ asset('img/logo.svg') }}" alt="">
                        <span>
                            <strong>Lavandería Pro</strong>
                            <small>Limpio y a tiempo</small>
                        </span>
                    </a>
                    <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas"
                            data-bs-target="#menuLateral" aria-label="Cerrar menú"></button>
                </div>

                <div class="lp-seccion">Menú</div>
                <nav class="nav flex-column lp-menu">
                    @foreach ($menu as [$ruta, $patron, $icono, $texto])
                        <a class="nav-link {{ request()->routeIs($patron) ? 'active' : '' }}" href="{{ route($ruta) }}">
                            <i class="bi bi-{{ $icono }}"></i> {{ $texto }}
                            @if ($ruta === 'avisos.index' && $avisosPendientes)
                                <span class="badge rounded-pill text-bg-warning ms-auto">{{ $avisosPendientes }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="lp-seccion">Atajos</div>
                <nav class="nav flex-column lp-menu">
                    <a class="nav-link" href="{{ route('pedidos.index', ['estado' => 'listo']) }}">
                        <i class="bi bi-bag-check"></i> Pedidos listos
                    </a>
                    @can('admin')
                        <a class="nav-link {{ request()->routeIs('prendas.*') ? 'active' : '' }}" href="{{ route('prendas.index') }}">
                            <i class="bi bi-tags"></i> Prendas y precios
                        </a>
                        <a class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">
                            <i class="bi bi-person-gear"></i> Usuarios y roles
                        </a>
                    @endcan
                </nav>

                <!-- Usuario conectado -->
                <div class="lp-usuario mt-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="lp-avatar">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</span>
                        <div class="text-truncate">
                            <div class="text-white fw-semibold text-truncate">{{ $usuario->name }}</div>
                            <div class="small text-truncate" style="color:#9fbdd0">
                                <i class="bi bi-{{ $usuario->esAdmin() ? 'shield-check' : 'person-badge' }}"></i> {{ $usuario->rol_texto }}
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('password.edit') }}" class="btn btn-sm btn-outline-light flex-fill" title="Cambiar contraseña">
                            <i class="bi bi-key"></i>
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="flex-fill">
                            @csrf
                            <button class="btn btn-sm btn-light w-100" title="Cerrar sesión">
                                <i class="bi bi-box-arrow-right"></i> Salir
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="lp-contenido">
            <!-- Barra superior -->
            <header class="lp-barra d-flex align-items-center justify-content-between gap-2 no-imprimir">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas"
                            data-bs-target="#menuLateral" aria-label="Abrir menú">
                        <i class="bi bi-list"></i>
                    </button>
                    <img src="{{ asset('img/logo.svg') }}" alt="" width="32" class="d-lg-none">
                    <span class="text-secondary small d-none d-sm-inline">
                        <i class="bi bi-calendar3"></i>
                        {{ ucfirst(now()->locale('es')->translatedFormat('l, j \d\e F \d\e Y')) }}
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <form action="{{ route('pedidos.index') }}" method="GET" class="d-none d-md-block">
                        <input type="search" name="buscar" class="form-control form-control-sm" style="width: 240px"
                               placeholder="Buscar ticket, cliente o teléfono">
                    </form>
                    <a href="{{ route('pedidos.create') }}" class="btn btn-primary btn-sm" title="Atajo: F2">
                        <i class="bi bi-lightning-charge-fill"></i> <span class="d-none d-sm-inline">Nuevo pedido</span>
                        <span class="badge bg-light text-primary d-none d-lg-inline">F2</span>
                    </a>
                </div>
            </header>

            <main class="lp-pagina">
                @include('partials.mensajes')
                @yield('contenido')
            </main>
        </div>
    </div>
@else
    @yield('contenido')
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Pedir confirmación antes de eliminar
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.dataset.confirmar)) {
                e.preventDefault();
            }
        });
    });
</script>

<script>
    // F2 desde cualquier pantalla abre la caja rápida (dentro de la caja, F2 busca cliente)
    document.addEventListener('keydown', function (e) {
        if (e.key === 'F2' && !document.getElementById('formCaja')) {
            e.preventDefault();
            window.location.href = @json(auth()->check() ? route('pedidos.create') : route('login'));
        }
    });
</script>

@stack('scripts')
</body>
</html>
