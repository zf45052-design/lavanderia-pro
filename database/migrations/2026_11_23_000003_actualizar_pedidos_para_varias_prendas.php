<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// - Pago a cuenta (adelanto) y fecha real de entrega.
// - Servicio y precio unitario pasan a cada prenda del detalle.
// - Índices para que las búsquedas sigan rápidas con muchos pedidos.
// - Los pedidos antiguos se copian al detalle para no perder nada.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('servicio')->nullable()->change();
            $table->decimal('precio_unitario', 10, 2)->nullable()->change();
            $table->decimal('a_cuenta', 10, 2)->default(0)->after('total');
            $table->timestamp('entregado_at')->nullable()->after('estado');

            $table->index('estado');
            $table->index('fecha_entrega');
            $table->index('fecha_recepcion');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->index('nombre');
            $table->index('telefono');
        });

        // Copiar los pedidos existentes como una línea de detalle
        DB::table('pedidos')->orderBy('id')->each(function ($pedido) {
            DB::table('pedido_detalles')->insert([
                'pedido_id' => $pedido->id,
                'prenda_id' => null,
                'descripcion' => mb_substr($pedido->descripcion_prendas, 0, 100),
                'servicio' => $pedido->servicio ?? 'Lavado',
                'cantidad' => $pedido->cantidad,
                'precio_unitario' => $pedido->precio_unitario ?? 0,
                'subtotal' => $pedido->total,
                'created_at' => $pedido->created_at,
                'updated_at' => $pedido->updated_at,
            ]);
        });

        // Los pedidos ya entregados se consideran pagados
        DB::table('pedidos')->where('estado', 'entregado')->update(['a_cuenta' => DB::raw('total')]);
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropIndex(['nombre']);
            $table->dropIndex(['telefono']);
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex(['estado']);
            $table->dropIndex(['fecha_entrega']);
            $table->dropIndex(['fecha_recepcion']);
            $table->dropColumn(['a_cuenta', 'entregado_at']);
        });
    }
};
