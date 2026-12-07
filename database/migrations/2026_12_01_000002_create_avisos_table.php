<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Avisos por WhatsApp a los clientes: queda registro de cada mensaje y de si se envió.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('tipo', 20);                          // recibido, listo, recordatorio
            $table->string('telefono', 30)->nullable();          // en formato internacional: 591XXXXXXXX
            $table->text('mensaje');
            $table->string('estado', 20)->default('pendiente');  // pendiente, enviado, error, sin_telefono
            $table->string('canal', 20)->nullable();             // api (automático) o manual (un clic)
            $table->string('error')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();

            $table->index('estado');
        });

        // Para saber desde cuándo un pedido espera al cliente (recordatorios)
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('listo_at')->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('listo_at');
        });

        Schema::dropIfExists('avisos');
    }
};
