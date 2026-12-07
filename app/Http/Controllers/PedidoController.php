<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Prenda;
use App\Services\Avisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    // Lista de pedidos con búsqueda (N.º, cliente, teléfono o prendas) y filtro por estado
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = $request->query('estado');

        // Si escriben solo un número de pedido que existe, se abre directamente
        $numero = ltrim($buscar, '#0');
        if ($buscar !== '' && ctype_digit($numero) && strlen($numero) <= 6 && ($pedido = Pedido::find((int) $numero))) {
            return redirect()->route('pedidos.show', $pedido);
        }

        $consulta = Pedido::with('cliente')
            ->when(array_key_exists((string) $estado, Pedido::ESTADOS), fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('descripcion_prendas', 'like', "%{$buscar}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$buscar}%")
                            ->orWhere('telefono', 'like', "%{$buscar}%"));
                });
            });

        return view('pedidos.index', [
            'pedidos' => (clone $consulta)->latest('id')->paginate(20)->withQueryString(),
            'sumaTotal' => (float) (clone $consulta)->sum('total'),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    // Pantalla de registro rápido (caja)
    public function create()
    {
        return view('pedidos.caja', $this->datosCaja());
    }

    // Registrar un nuevo pedido
    public function store(Request $request)
    {
        $pedido = DB::transaction(function () use ($request) {
            $datos = $this->validar($request);

            $pedido = Pedido::create($datos['pedido'] + ['estado' => 'recibido']);
            $pedido->detalles()->createMany($datos['detalles']);

            return $pedido;
        });

        // Aviso por WhatsApp al cliente: "recibimos tu pedido"
        $aviso = Avisos::crear($pedido, 'recibido');

        $mensaje = 'Pedido N.º ' . $pedido->numero . ' registrado (' . number_format((float) $pedido->total, 2) . ' Bs).';

        // "Guardar y siguiente": vuelve a la caja vacía para atender al siguiente de la fila
        if ($request->input('accion') === 'siguiente') {
            return $this->conAviso(redirect()->route('pedidos.create'), $aviso)
                ->with('success', $mensaje)
                ->with('ultimoPedido', $pedido->id);
        }

        return $this->conAviso(redirect()->route('pedidos.show', ['pedido' => $pedido, 'imprimir' => 1]), $aviso)
            ->with('success', $mensaje);
    }

    // Ver el detalle de un pedido (sirve como ticket para imprimir)
    public function show(Pedido $pedido)
    {
        $pedido->load('cliente', 'detalles.prenda', 'avisos');

        return view('pedidos.show', compact('pedido'));
    }

    // Editar un pedido en la misma pantalla de caja
    public function edit(Pedido $pedido)
    {
        $pedido->load('cliente', 'detalles');

        return view('pedidos.caja', ['pedido' => $pedido] + $this->datosCaja());
    }

    // Guardar los cambios de un pedido
    public function update(Request $request, Pedido $pedido)
    {
        $estadoAnterior = $pedido->estado;

        DB::transaction(function () use ($request, $pedido) {
            $datos = $this->validar($request, true);

            $pedido->update($datos['pedido'] + $this->fechasDeEstado($pedido, $datos['pedido']['estado']));
            $pedido->detalles()->delete();
            $pedido->detalles()->createMany($datos['detalles']);
        });

        $aviso = $this->avisarSiEstaListo($pedido, $estadoAnterior);

        return $this->conAviso(redirect()->route('pedidos.show', $pedido), $aviso)
            ->with('success', 'Pedido N.º ' . $pedido->numero . ' actualizado correctamente.');
    }

    // Eliminar un pedido (sus prendas se borran con él)
    public function destroy(Pedido $pedido)
    {
        $numero = $pedido->numero;
        $pedido->delete();

        return redirect()
            ->route('pedidos.index')
            ->with('success', 'Pedido N.º ' . $numero . ' eliminado correctamente.');
    }

    // Cambiar el estado de un pedido (lista o botón de avance rápido)
    public function cambiarEstado(Request $request, Pedido $pedido)
    {
        $request->validate([
            'estado' => ['required', Rule::in(array_keys(Pedido::ESTADOS))],
        ]);

        $estadoAnterior = $pedido->estado;

        $pedido->update(['estado' => $request->estado] + $this->fechasDeEstado($pedido, $request->estado));

        $aviso = $this->avisarSiEstaListo($pedido, $estadoAnterior);

        return $this->conAviso(back(), $aviso)
            ->with('success', 'Pedido N.º ' . $pedido->numero . ': ' . $pedido->estado_texto . '.');
    }

    // Entregar al cliente y cobrar el saldo en un solo clic
    public function entregar(Pedido $pedido)
    {
        $saldo = $pedido->saldo;

        $pedido->update([
            'estado' => 'entregado',
            'a_cuenta' => $pedido->total,
            'listo_at' => $pedido->listo_at ?? now(),
            'entregado_at' => now(),
        ]);

        $cobro = $saldo > 0 ? ' Se cobraron ' . number_format($saldo, 2) . ' Bs.' : ' Ya estaba pagado.';

        return back()->with('success', 'Pedido N.º ' . $pedido->numero . ' entregado.' . $cobro);
    }

    // Fechas que acompañan a cada estado: cuándo quedó listo y cuándo se entregó
    private function fechasDeEstado(Pedido $pedido, string $estado): array
    {
        return [
            'listo_at' => in_array($estado, ['listo', 'entregado'], true) ? ($pedido->listo_at ?? now()) : null,
            'entregado_at' => $estado === 'entregado' ? ($pedido->entregado_at ?? now()) : null,
        ];
    }

    // Aviso "tu pedido está listo" solo cuando recién pasa a listo
    private function avisarSiEstaListo(Pedido $pedido, string $estadoAnterior): ?\App\Models\Aviso
    {
        return $pedido->estado === 'listo' && $estadoAnterior !== 'listo'
            ? Avisos::crear($pedido, 'listo')
            : null;
    }

    // En modo manual, se ofrece el botón para mandar el aviso con un clic
    private function conAviso($respuesta, ?\App\Models\Aviso $aviso)
    {
        return $aviso && $aviso->estado === 'pendiente' && ! Avisos::automatico()
            ? $respuesta->with('avisoPendiente', $aviso->id)
            : $respuesta;
    }

    // Datos que necesita la pantalla de caja
    private function datosCaja(): array
    {
        return [
            'prendas' => Prenda::where('activo', true)
                ->orderBy('categoria')
                ->orderBy('nombre')
                ->get()
                ->map->paraCaja()
                ->values(),
            'pedido' => null,
        ];
    }

    // Validar el formulario, crear el cliente si es nuevo y calcular totales
    private function validar(Request $request, bool $conEstado = false): array
    {
        $reglas = [
            'cliente_id' => 'nullable|required_without:cliente_nombre|exists:clientes,id',
            'cliente_nombre' => 'nullable|required_without:cliente_id|string|max:255',
            'cliente_telefono' => 'nullable|string|max:30',

            'items' => 'required|array|min:1|max:100',
            'items.*.prenda_id' => 'nullable|integer|exists:prendas,id',
            'items.*.descripcion' => 'required|string|max:100',
            'items.*.servicio' => ['required', Rule::in(Pedido::SERVICIOS)],
            'items.*.cantidad' => 'required|numeric|min:0.1|max:9999',
            'items.*.precio_unitario' => 'required|numeric|min:0|max:99999',

            'fecha_recepcion' => 'required|date',
            'fecha_entrega' => 'nullable|date|after_or_equal:fecha_recepcion',
            'a_cuenta' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string|max:1000',
        ];

        if ($conEstado) {
            $reglas['estado'] = ['required', Rule::in(array_keys(Pedido::ESTADOS))];
        }

        $datos = $request->validate($reglas, [
            'items.required' => 'Agrega al menos una prenda al pedido.',
            'items.min' => 'Agrega al menos una prenda al pedido.',
            'cliente_id.required_without' => 'Elige un cliente o escribe el nombre de uno nuevo.',
            'cliente_nombre.required_without' => 'Elige un cliente o escribe el nombre de uno nuevo.',
        ], [
            'items.*.descripcion' => 'prenda',
            'items.*.servicio' => 'servicio',
            'items.*.cantidad' => 'cantidad',
            'items.*.precio_unitario' => 'precio',
            'a_cuenta' => 'a cuenta',
        ]);

        // El cajero no puede cambiar precios: las prendas del catálogo se cobran a precio de catálogo
        $puedeCambiarPrecios = $request->user()?->can('admin') ?? false;
        $catalogo = $puedeCambiarPrecios
            ? collect()
            : Prenda::whereIn('id', array_filter(array_column($datos['items'], 'prenda_id')))->get()->keyBy('id');

        // Detalle: el total se calcula en el servidor, nunca se confía en el navegador
        $detalles = [];
        $total = 0;
        foreach ($datos['items'] as $item) {
            $cantidad = round((float) $item['cantidad'], 2);
            $prenda = $catalogo->get($item['prenda_id'] ?? null);
            $precio = round($prenda ? $prenda->precioPara($item['servicio']) : (float) $item['precio_unitario'], 2);
            $subtotal = round($cantidad * $precio, 2);
            $total += $subtotal;

            $detalles[] = [
                'prenda_id' => $item['prenda_id'] ?? null,
                'descripcion' => trim($item['descripcion']),
                'servicio' => $item['servicio'],
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'subtotal' => $subtotal,
            ];
        }
        $total = round($total, 2);

        $aCuenta = round((float) ($datos['a_cuenta'] ?? 0), 2);
        if ($aCuenta > $total) {
            throw ValidationException::withMessages([
                'a_cuenta' => 'Lo pagado a cuenta (' . number_format($aCuenta, 2) . ' Bs) no puede ser mayor al total (' . number_format($total, 2) . ' Bs).',
            ]);
        }

        $servicios = array_unique(array_column($detalles, 'servicio'));

        $pedido = [
            'cliente_id' => $datos['cliente_id'] ?? $this->clienteNuevo($datos)->id,
            'descripcion_prendas' => mb_strimwidth($this->resumen($detalles), 0, 255, '…'),
            'servicio' => count($servicios) === 1 ? $servicios[0] : 'Varios',
            'cantidad' => max(1, (int) ceil(array_sum(array_column($detalles, 'cantidad')))),
            'precio_unitario' => null,
            'total' => $total,
            'a_cuenta' => $aCuenta,
            'fecha_recepcion' => $datos['fecha_recepcion'],
            'fecha_entrega' => $datos['fecha_entrega'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        if ($conEstado) {
            $pedido['estado'] = $datos['estado'];
        }

        return ['pedido' => $pedido, 'detalles' => $detalles];
    }

    // Cliente escrito en la caja: si su teléfono ya existe se reutiliza (evita duplicados)
    private function clienteNuevo(array $datos): Cliente
    {
        $telefono = trim((string) ($datos['cliente_telefono'] ?? ''));

        if ($telefono !== '' && ($existente = Cliente::where('telefono', $telefono)->first())) {
            return $existente;
        }

        // Sin teléfono: si hay exactamente un cliente con el mismo nombre, se usa ese (evita duplicados
        // cuando el cajero escribe el nombre y no elige la sugerencia)
        if ($telefono === '') {
            $mismoNombre = Cliente::whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim($datos['cliente_nombre']))])->limit(2)->get();
            if ($mismoNombre->count() === 1) {
                return $mismoNombre->first();
            }
        }

        return Cliente::create([
            'nombre' => trim($datos['cliente_nombre']),
            'telefono' => $telefono !== '' ? $telefono : null,
        ]);
    }

    // Texto corto para listas: "3 Camisa, 2 Pantalón, 1.5 kg Ropa por kilo"
    private function resumen(array $detalles): string
    {
        return collect($detalles)
            ->map(fn ($d) => rtrim(rtrim(number_format($d['cantidad'], 2, '.', ''), '0'), '.') . ' ' . $d['descripcion'])
            ->implode(', ');
    }
}
