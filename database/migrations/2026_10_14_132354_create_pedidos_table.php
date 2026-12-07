<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();

            // Cliente que deja la ropa
            $table->foreignId('cliente_id')
                ->constrained('clientes')
                ->restrictOnDelete();

            // Información del pedido
            $table->string('descripcion_prendas');
            $table->string('servicio');
            $table->unsignedInteger('cantidad')->default(1);

            // Precios en bolivianos
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('total', 10, 2);

            // Fechas
            $table->date('fecha_recepcion');
            $table->date('fecha_entrega')->nullable();

            // Estado actual del pedido
            $table->enum('estado', [
                'recibido',
                'en_proceso',
                'listo',
                'entregado'
            ])->default('recibido');

            // Observaciones adicionales
            $table->text('observaciones')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
