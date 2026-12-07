<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoDetalle;

class InicioController extends Controller
{
    // Panel principal: lo que hay que atender hoy, cobros pendientes y un resumen del negocio
    public function __invoke()
    {
        $hoy = today();
        $inicioMes = $hoy->copy()->startOfMonth();

        // Pedidos que todavía no se entregaron, los más urgentes primero
        $pendientes = Pedido::with('cliente')
            ->where('estado', '!=', 'entregado')
            ->orderByRaw('fecha_entrega is null')
            ->orderBy('fecha_entrega')
            ->orderBy('id')
            ->get();

        $delMes = Pedido::whereDate('fecha_recepcion', '>=', $inicioMes->toDateString())
            ->whereDate('fecha_recepcion', '<=', $hoy->toDateString());

        // Ventas de los últimos 7 días (para el gráfico de barras)
        $recientes = Pedido::whereDate('fecha_recepcion', '>=', $hoy->copy()->subDays(6)->toDateString())
            ->get(['fecha_recepcion', 'total'])
            ->groupBy(fn ($p) => $p->fecha_recepcion->toDateString());

        $semana = collect(range(6, 0))->map(function ($atras) use ($hoy, $recientes) {
            $dia = $hoy->copy()->subDays($atras);
            $pedidos = $recientes->get($dia->toDateString(), collect());

            return [
                'etiqueta' => $atras === 0 ? 'Hoy' : ucfirst($dia->locale('es')->translatedFormat('D j')),
                'total' => (float) $pedidos->sum('total'),
                'pedidos' => $pedidos->count(),
            ];
        });

        // Prendas más pedidas del mes (lo que más trabajo da)
        $topPrendas = PedidoDetalle::query()
            ->join('pedidos', 'pedidos.id', '=', 'pedido_detalles.pedido_id')
            ->whereDate('pedidos.fecha_recepcion', '>=', $inicioMes->toDateString())
            ->selectRaw('pedido_detalles.descripcion, SUM(pedido_detalles.cantidad) as cantidad, SUM(pedido_detalles.subtotal) as importe')
            ->groupBy('pedido_detalles.descripcion')
            ->orderByDesc('cantidad')
            ->limit(5)
            ->get();

        return view('inicio', [
            // Avisos
            'atrasados' => $pendientes->filter->atrasado->count(),
            'paraHoy' => $pendientes->filter(fn ($p) => $p->fecha_entrega?->isToday())->count(),
            'listos' => $pendientes->where('estado', 'listo')->count(),
            'porCobrar' => (float) $pendientes->sum(fn ($p) => $p->saldo),

            // Resumen
            'pedidosHoy' => Pedido::whereDate('fecha_recepcion', $hoy->toDateString())->count(),
            'ingresosHoy' => (float) Pedido::whereDate('fecha_recepcion', $hoy->toDateString())->sum('total'),
            'ingresosMes' => (float) (clone $delMes)->sum('total'),
            'pedidosMes' => (clone $delMes)->count(),
            'totalClientes' => Cliente::count(),

            'avisosPendientes' => Aviso::where('estado', 'pendiente')->count(),
            'semana' => $semana,
            'topPrendas' => $topPrendas,
            'pendientes' => $pendientes,
        ]);
    }
}
