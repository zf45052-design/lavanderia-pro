@extends('layouts.app')

{{-- Caja rápida (versión simple): escribir el cliente → tocar las prendas → cobrar → guardar. --}}

@php
    $editando = (bool) $pedido;

    // Cliente inicial: al editar, el del pedido; si viene de la lista de clientes, ese; si hubo un error, lo escrito
    $clienteInicial = ($idCliente = old('cliente_id', $pedido?->cliente_id ?? request('cliente')))
        ? \App\Models\Cliente::find($idCliente)?->only(['id', 'nombre', 'telefono'])
        : null;

    $inicial = [
        'cliente' => $clienteInicial,
        'clienteNombre' => old('cliente_nombre', $clienteInicial['nombre'] ?? ''),
        'clienteTelefono' => old('cliente_telefono', $clienteInicial['telefono'] ?? ''),
        'items' => old('items', $pedido
            ? $pedido->detalles->map(fn ($d) => [
                'prenda_id' => $d->prenda_id,
                'descripcion' => $d->descripcion,
                'servicio' => $d->servicio,
                'cantidad' => (float) $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
            ])->values()->all()
            : []),
        'aCuenta' => (float) old('a_cuenta', $pedido?->a_cuenta ?? 0),
        'errores' => $errors->all(),
    ];
@endphp

@section('titulo', $editando ? 'Editar pedido N.º ' . $pedido->numero : 'Caja rápida')

@push('estilos')
<style>
    .caja .paso { width: 28px; height: 28px; border-radius: 50%; background: var(--lp-primario); color: #fff;
                  display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; font-weight: 700; }

    /* Sugerencias de clientes */
    .caja .sugerencias { position: absolute; z-index: 30; left: 0; right: 0; top: 100%; margin-top: .25rem;
                         background: #fff; border: 1px solid var(--lp-borde); border-radius: .75rem;
                         box-shadow: 0 12px 30px rgba(10, 46, 77, .15); overflow: hidden; }
    .caja .sugerencias button { display: block; width: 100%; text-align: left; border: 0; background: none; padding: .6rem .9rem; }
    .caja .sugerencias button:hover, .caja .sugerencias button.activo { background: var(--lp-suave); }

    /* Botones de servicio */
    .caja .servicios .btn { flex: 1; font-weight: 600; }

    /* Botones de prendas */
    .caja .rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: .6rem; }
    .caja .prenda-btn { border: 2px solid var(--lp-borde); background: #fff; border-radius: .9rem; padding: .8rem .5rem;
                        text-align: center; position: relative; transition: transform .08s, border-color .15s; }
    .caja .prenda-btn:hover { border-color: var(--lp-acento); }
    .caja .prenda-btn:active { transform: scale(.96); }
    .caja .prenda-btn.elegida { border-color: var(--lp-primario); background: #f3fbfd; }
    .caja .prenda-btn .nombre { font-weight: 700; font-size: 1rem; line-height: 1.15; }
    .caja .prenda-btn .precio { color: var(--lp-primario); font-weight: 700; }
    .caja .prenda-btn .contador { position: absolute; top: -.55rem; right: -.45rem; font-size: .85rem; }

    /* Pedido */
    .caja .resumen { position: sticky; top: 76px; }
    .caja .linea { border-bottom: 1px dashed var(--lp-borde); padding: .6rem 0; }
    .caja .linea:last-child { border-bottom: 0; }
    .caja .cantidad { width: 44px; text-align: center; font-weight: 700; }
    .caja .total-grande { font-size: 2.2rem; font-weight: 800; color: var(--lp-marino); line-height: 1; }
</style>
@endpush

@section('contenido')
<div class="caja">
    <x-encabezado :titulo="$editando ? 'Editar pedido N.º ' . $pedido->numero : 'Caja rápida'" icono="lightning-charge-fill"
                  :subtitulo="$editando ? ($pedido->cliente->nombre ?? null) : 'Escribe el cliente, toca las prendas y guarda.'">
        @if (session('ultimoPedido'))
            <a href="{{ route('pedidos.show', ['pedido' => session('ultimoPedido'), 'imprimir' => 1]) }}" class="btn btn-light">
                <i class="bi bi-printer"></i> Imprimir el ticket anterior
            </a>
        @endif
        <a href="{{ route('pedidos.index') }}" class="btn btn-outline-light"><i class="bi bi-list-ul"></i> Ver pedidos</a>
    </x-encabezado>

    <form id="formCaja" action="{{ $editando ? route('pedidos.update', $pedido) : route('pedidos.store') }}" method="POST" autocomplete="off" novalidate>
        @csrf
        @if ($editando) @method('PUT') @endif
        <input type="hidden" name="accion" value="imprimir">
        <input type="hidden" name="cliente_id" id="cliente_id">
        <input type="hidden" name="fecha_recepcion" id="fecha_recepcion"
               value="{{ old('fecha_recepcion', $pedido?->fecha_recepcion?->format('Y-m-d') ?? today()->format('Y-m-d')) }}">

        <div class="row g-3">
            <!-- ===================== IZQUIERDA ===================== -->
            <div class="col-lg-7">

                <!-- 1. Cliente -->
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h5 fw-bold mb-3"><span class="paso me-2">1</span>Cliente</h2>
                        <div class="row g-2">
                            <div class="col-sm-7 position-relative">
                                <label class="form-label mb-1" for="cliente_nombre">Nombre</label>
                                <input type="text" name="cliente_nombre" id="cliente_nombre" class="form-control form-control-lg"
                                       placeholder="Ej.: Rosa Quispe" maxlength="255">
                                <div id="sugerencias" class="sugerencias d-none"></div>
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label mb-1" for="cliente_telefono">Teléfono</label>
                                <input type="tel" name="cliente_telefono" id="cliente_telefono" class="form-control form-control-lg"
                                       placeholder="Ej.: 71234567" maxlength="30">
                            </div>
                        </div>
                        <div id="estadoCliente" class="small mt-2 text-muted">
                            Si el cliente ya vino antes, aparecerá al escribir su nombre o teléfono.
                        </div>
                    </div>
                </div>

                <!-- 2. Prendas -->
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 fw-bold mb-3"><span class="paso me-2">2</span>Prendas</h2>

                        <!-- Servicio que se aplica a las prendas que se toquen -->
                        <div class="btn-group servicios w-100 mb-3" role="group" id="servicios">
                            @foreach (\App\Models\Pedido::SERVICIOS as $i => $servicio)
                                <input type="radio" class="btn-check" name="servicio_actual" id="srv{{ $i }}"
                                       value="{{ $servicio }}" @checked($i === 2)>
                                <label class="btn btn-outline-primary btn-lg" for="srv{{ $i }}">{{ $servicio }}</label>
                            @endforeach
                        </div>

                        <p class="text-muted small mb-2"><i class="bi bi-hand-index-thumb"></i> Toca una prenda para agregarla. Tócala otra vez para sumar una más.</p>
                        <div class="rejilla" id="rejilla"></div>

                        @if ($prendas->isEmpty())
                            <div class="alert alert-warning mt-3 mb-0">
                                Aún no hay prendas con precio. <a href="{{ route('prendas.index') }}">Agrega prendas</a> o usa "Otra prenda".
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- ===================== DERECHA: resumen y cobro ===================== -->
            <div class="col-lg-5">
                <div class="card resumen">
                    <div class="card-header bg-dark text-white">
                        <span class="paso me-2" style="background:#2ec4d6">3</span>Pedido
                    </div>
                    <div class="card-body">
                        <div id="lineas"></div>
                        <div id="sinLineas" class="text-center text-muted py-4">
                            <i class="bi bi-basket2 fs-1 d-block"></i>
                            Todavía no hay prendas
                        </div>

                        <hr>

                        <!-- Entrega -->
                        <label class="form-label mb-1">¿Cuándo se entrega?</label>
                        <div class="d-flex flex-wrap gap-1 mb-2" id="diasEntrega">
                            @foreach ([0 => 'Hoy', 1 => 'Mañana', 2 => '2 días', 3 => '3 días'] as $dias => $texto)
                                <button type="button" class="btn btn-outline-secondary flex-fill" data-dias="{{ $dias }}">{{ $texto }}</button>
                            @endforeach
                        </div>
                        <input type="date" name="fecha_entrega" id="fecha_entrega" class="form-control mb-3"
                               value="{{ old('fecha_entrega', $pedido ? $pedido->fecha_entrega?->format('Y-m-d') : today()->addDay()->format('Y-m-d')) }}">

                        @if ($editando)
                            <label class="form-label mb-1">Estado</label>
                            <select name="estado" class="form-select mb-3">
                                @foreach (\App\Models\Pedido::ESTADOS as $clave => $texto)
                                    <option value="{{ $clave }}" @selected(old('estado', $pedido->estado) === $clave)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        @endif

                        <textarea name="observaciones" class="form-control mb-3" rows="2" maxlength="1000"
                                  placeholder="Observaciones (opcional): manchas, botones flojos…">{{ old('observaciones', $pedido?->observaciones) }}</textarea>

                        <!-- Total y pago -->
                        <div class="d-flex justify-content-between align-items-end mb-3">
                            <span class="fw-semibold text-muted">TOTAL</span>
                            <span class="total-grande" id="total">0,00 Bs</span>
                        </div>

                        <label class="form-label mb-1" for="a_cuenta">¿Cuánto paga ahora?</label>
                        <div class="input-group mb-2">
                            <input type="number" name="a_cuenta" id="a_cuenta" class="form-control form-control-lg text-end" min="0" step="0.5" value="0">
                            <span class="input-group-text">Bs</span>
                        </div>
                        <div class="d-flex gap-1 mb-3">
                            <button type="button" class="btn btn-outline-secondary flex-fill" data-pago="0">Nada</button>
                            <button type="button" class="btn btn-outline-secondary flex-fill" data-pago="0.5">Mitad</button>
                            <button type="button" class="btn btn-outline-success flex-fill" data-pago="1">Todo</button>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                            <span>Saldo al recoger</span>
                            <span id="saldo" class="text-danger">0,00 Bs</span>
                        </div>

                        <!-- Avisos de lo que falta -->
                        <div id="errores" class="alert alert-danger d-none mb-3"></div>

                        <div id="contenedorItems"></div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fs-5" id="btnGuardar">
                            <i class="bi bi-check2-circle"></i> {{ $editando ? 'Guardar cambios' : 'Guardar pedido' }}
                        </button>
                        @if ($editando)
                            <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-link w-100">Cancelar</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const PRENDAS = @json($prendas);
    const INICIAL = @json($inicial);
    const URL_BUSCAR = @json(route('clientes.buscar'));

    const $ = (id) => document.getElementById(id);
    const bs = (n) => Number(n || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Bs';
    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const redondear = (n) => Math.round(Number(n) * 100) / 100;
    const prendaPorId = (id) => PRENDAS.find((p) => p.id === id);
    const servicioActual = () => document.querySelector('input[name="servicio_actual"]:checked').value;

    // Prendas del pedido: { prenda_id, descripcion, servicio, cantidad, precio_unitario }
    let items = (INICIAL.items || []).map((it) => ({
        prenda_id: it.prenda_id ? Number(it.prenda_id) : null,
        descripcion: it.descripcion ?? '',
        servicio: it.servicio,
        cantidad: Number(it.cantidad) || 1,
        precio_unitario: Number(it.precio_unitario) || 0,
    }));

    // =============== 1. CLIENTE ===============
    // Se escribe nombre y teléfono. Si se elige una sugerencia, se usa ese cliente;
    // si no, al guardar se registra como cliente nuevo (sin pasos extra).
    const nombre = $('cliente_nombre'), telefono = $('cliente_telefono'), sugerencias = $('sugerencias');
    let opciones = [], temporizador = null;

    function marcarCliente(c) {
        $('cliente_id').value = c ? c.id : '';
        $('estadoCliente').className = 'small mt-2 ' + (c ? 'text-success fw-semibold' : 'text-muted');
        $('estadoCliente').innerHTML = c
            ? '<i class="bi bi-check-circle-fill"></i> Cliente registrado' + (c.pendientes ? ' · tiene ' + c.pendientes + ' pedido(s) sin recoger' : '')
            : (nombre.value.trim() ? '<i class="bi bi-person-plus"></i> Cliente nuevo: se registrará al guardar.' : 'Si el cliente ya vino antes, aparecerá al escribir su nombre o teléfono.');
    }

    function elegir(c) {
        nombre.value = c.nombre;
        telefono.value = c.telefono || '';
        marcarCliente(c);
        sugerencias.classList.add('d-none');
    }

    function buscarClientes(texto) {
        clearTimeout(temporizador);
        if (texto.length < 2) { sugerencias.classList.add('d-none'); return; }
        temporizador = setTimeout(async () => {
            try {
                const r = await fetch(URL_BUSCAR + '?q=' + encodeURIComponent(texto), { headers: { Accept: 'application/json' } });
                opciones = r.ok ? await r.json() : [];
            } catch (e) { opciones = []; }
            sugerencias.innerHTML = opciones.map((c, i) =>
                `<button type="button" data-i="${i}"><strong>${esc(c.nombre)}</strong>
                 <span class="text-muted small">· ${esc(c.telefono || 'sin teléfono')}</span></button>`).join('');
            sugerencias.classList.toggle('d-none', opciones.length === 0);
        }, 200);
    }

    // Al escribir, el cliente deja de estar "elegido" hasta que se elija otra vez
    nombre.addEventListener('input', () => { marcarCliente(null); buscarClientes(nombre.value.trim()); });
    telefono.addEventListener('input', () => { marcarCliente(null); buscarClientes(telefono.value.trim()); });
    sugerencias.addEventListener('mousedown', (e) => {
        const b = e.target.closest('button[data-i]');
        if (b) { e.preventDefault(); elegir(opciones[Number(b.dataset.i)]); }
    });
    [nombre, telefono].forEach((campo) => {
        campo.addEventListener('blur', () => setTimeout(() => sugerencias.classList.add('d-none'), 150));
        campo.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            if (!sugerencias.classList.contains('d-none') && opciones.length) elegir(opciones[0]);
            else if (campo === nombre) telefono.focus();
        });
    });

    nombre.value = INICIAL.clienteNombre || '';
    telefono.value = INICIAL.clienteTelefono || '';
    marcarCliente(INICIAL.cliente);

    // =============== 2. PRENDAS ===============
    function pintarRejilla() {
        const servicio = servicioActual();
        $('rejilla').innerHTML = PRENDAS.map((p) => {
            const cuantas = items.filter((it) => it.prenda_id === p.id).reduce((s, it) => s + it.cantidad, 0);
            return `<button type="button" class="prenda-btn ${cuantas ? 'elegida' : ''}" data-id="${p.id}">
                ${cuantas ? `<span class="badge rounded-pill text-bg-danger contador">${cuantas}</span>` : ''}
                <div class="nombre">${esc(p.nombre)}</div>
                <div class="precio">${bs(p.precios[servicio])}${p.unidad === 'kg' ? ' /kg' : ''}</div>
            </button>`;
        }).join('') + `<button type="button" class="prenda-btn" data-otra="1">
            <div class="nombre text-primary"><i class="bi bi-plus-circle"></i> Otra prenda</div>
            <div class="small text-muted">escribes nombre y precio</div>
        </button>`;
    }

    function agregarPrenda(p) {
        const servicio = servicioActual();
        const existente = items.find((it) => it.prenda_id === p.id && it.servicio === servicio);
        if (existente) existente.cantidad = redondear(existente.cantidad + 1);
        else items.push({ prenda_id: p.id, descripcion: p.nombre, servicio, cantidad: 1, precio_unitario: p.precios[servicio] });
        pintarTodo();
    }

    $('rejilla').addEventListener('click', (e) => {
        const b = e.target.closest('.prenda-btn');
        if (!b) return;
        if (b.dataset.otra) {
            items.push({ prenda_id: null, descripcion: '', servicio: servicioActual(), cantidad: 1, precio_unitario: 0 });
            pintarTodo();
            const campos = document.querySelectorAll('#lineas [data-campo="descripcion"]');
            if (campos.length) campos[campos.length - 1].focus();
        } else {
            agregarPrenda(prendaPorId(Number(b.dataset.id)));
        }
    });
    $('servicios').addEventListener('change', pintarRejilla);

    // =============== 3. PEDIDO ===============
    const total = () => redondear(items.reduce((s, it) => s + it.cantidad * it.precio_unitario, 0));

    function pintarLineas() {
        $('sinLineas').classList.toggle('d-none', items.length > 0);
        $('lineas').innerHTML = items.map((it, i) => {
            const p = it.prenda_id ? prendaPorId(it.prenda_id) : null;
            const kg = p && p.unidad === 'kg';
            const libre = !it.prenda_id;
            return `<div class="linea" data-i="${i}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    ${libre
                        ? `<input type="text" class="form-control form-control-sm" data-campo="descripcion" maxlength="100" placeholder="¿Qué prenda es?" value="${esc(it.descripcion)}">`
                        : `<div><div class="fw-bold">${esc(it.descripcion)}</div><div class="small text-muted">${esc(it.servicio)} · ${bs(it.precio_unitario)}${kg ? ' el kilo' : ' c/u'}</div></div>`}
                    <button type="button" class="btn btn-sm btn-outline-danger" data-accion="quitar" title="Quitar"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-accion="menos">−</button>
                    ${kg
                        ? `<input type="number" class="form-control form-control-sm cantidad" data-campo="cantidad" min="0.1" step="0.1" value="${it.cantidad}">`
                        : `<span class="cantidad">${it.cantidad}</span>`}
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-accion="mas">+</button>
                    <span class="small text-muted">${kg ? 'kg' : ''}</span>
                    ${libre ? `<div class="input-group input-group-sm" style="width:120px"><input type="number" class="form-control" data-campo="precio_unitario" min="0" step="0.5" value="${it.precio_unitario}" placeholder="Precio"><span class="input-group-text">Bs</span></div>` : ''}
                    <span class="ms-auto fw-bold" data-subtotal>${bs(it.cantidad * it.precio_unitario)}</span>
                </div>
            </div>`;
        }).join('');
    }

    function pintarTotales() {
        const t = total();
        const pago = Math.min(Number($('a_cuenta').value) || 0, t);
        $('total').textContent = bs(t);
        $('saldo').textContent = bs(t - pago);
        $('saldo').className = t - pago > 0 ? 'text-danger' : 'text-success';
    }

    function pintarTodo() { pintarLineas(); pintarRejilla(); pintarTotales(); ocultarErrores(); }

    $('lineas').addEventListener('click', (e) => {
        const b = e.target.closest('[data-accion]');
        if (!b) return;
        const i = Number(b.closest('.linea').dataset.i);
        if (b.dataset.accion === 'quitar') items.splice(i, 1);
        if (b.dataset.accion === 'mas') items[i].cantidad = redondear(items[i].cantidad + 1);
        if (b.dataset.accion === 'menos') {
            items[i].cantidad = redondear(items[i].cantidad - 1);
            if (items[i].cantidad <= 0) items.splice(i, 1);
        }
        pintarTodo();
    });

    // Lo que se escribe en "Otra prenda" o en los kilos (sin redibujar para no perder el cursor)
    $('lineas').addEventListener('input', (e) => {
        const campo = e.target.dataset.campo;
        if (!campo) return;
        const fila = e.target.closest('.linea');
        const it = items[Number(fila.dataset.i)];
        if (campo === 'descripcion') it.descripcion = e.target.value;
        if (campo === 'cantidad') it.cantidad = Math.max(0, Number(e.target.value) || 0);
        if (campo === 'precio_unitario') it.precio_unitario = Math.max(0, Number(e.target.value) || 0);
        fila.querySelector('[data-subtotal]').textContent = bs(it.cantidad * it.precio_unitario);
        pintarTotales();
    });

    // Pago
    $('a_cuenta').value = INICIAL.aCuenta || 0;
    $('a_cuenta').addEventListener('input', pintarTotales);
    document.querySelectorAll('[data-pago]').forEach((b) => b.addEventListener('click', () => {
        $('a_cuenta').value = redondear(total() * Number(b.dataset.pago));
        pintarTotales();
    }));

    // Fecha de entrega con un clic
    $('diasEntrega').addEventListener('click', (e) => {
        const b = e.target.closest('[data-dias]');
        if (!b) return;
        const fecha = new Date($('fecha_recepcion').value + 'T12:00:00');
        fecha.setDate(fecha.getDate() + Number(b.dataset.dias));
        $('fecha_entrega').value = fecha.toISOString().slice(0, 10);
        document.querySelectorAll('#diasEntrega .btn').forEach((x) => x.classList.toggle('active', x === b));
    });

    // =============== GUARDAR ===============
    function mostrarErrores(lista) {
        $('errores').innerHTML = '<strong><i class="bi bi-exclamation-triangle-fill"></i> Falta completar:</strong><ul class="mb-0 mt-1">'
            + lista.map((t) => `<li>${esc(t)}</li>`).join('') + '</ul>';
        $('errores').classList.remove('d-none');
        $('errores').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function ocultarErrores() { $('errores').classList.add('d-none'); }

    const form = $('formCaja');
    let enviando = false;
    form.addEventListener('submit', (e) => {
        const errores = [];
        if (!$('cliente_id').value && !nombre.value.trim()) errores.push('Escribe el nombre del cliente.');
        if (!items.length) errores.push('Toca al menos una prenda.');
        if (items.some((it) => !String(it.descripcion).trim())) errores.push('Escribe qué prenda es en "Otra prenda".');
        if (items.some((it) => !(it.cantidad > 0))) errores.push('Revisa las cantidades.');
        if ((Number($('a_cuenta').value) || 0) > total()) errores.push('Lo que paga ahora no puede ser más que el total.');
        if ($('fecha_entrega').value && $('fecha_entrega').value < $('fecha_recepcion').value) errores.push('La fecha de entrega no puede ser antes de hoy.');

        if (errores.length || enviando) {
            e.preventDefault();
            if (errores.length) mostrarErrores(errores);
            return;
        }

        $('contenedorItems').innerHTML = items.map((it, i) =>
            ['prenda_id', 'descripcion', 'servicio', 'cantidad', 'precio_unitario'].map((k) =>
                `<input type="hidden" name="items[${i}][${k}]" value="${esc(it[k] ?? '')}">`).join('')
        ).join('');

        // Evita guardar dos veces por doble clic
        enviando = true;
        $('btnGuardar').disabled = true;
        $('btnGuardar').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando…';
    });

    // Atajo: Ctrl+Enter guarda
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); form.requestSubmit(); }
    });

    pintarTodo();
    if (INICIAL.errores && INICIAL.errores.length) mostrarErrores(INICIAL.errores);
    if (!INICIAL.cliente && !INICIAL.clienteNombre) nombre.focus();
})();
</script>
@endpush
