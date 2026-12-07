<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El catálogo de prendas ahora guarda el precio de cada servicio,
// así al registrar un pedido el precio se pone solo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prendas', function (Blueprint $table) {
            $table->decimal('precio_lavado', 10, 2)->default(0)->after('categoria');
            $table->decimal('precio_planchado', 10, 2)->default(0)->after('precio_lavado');
            $table->decimal('precio_lavado_planchado', 10, 2)->default(0)->after('precio_planchado');
            $table->string('unidad', 10)->default('pza')->after('precio_lavado_planchado'); // pza o kg
        });
    }

    public function down(): void
    {
        Schema::table('prendas', function (Blueprint $table) {
            $table->dropColumn(['precio_lavado', 'precio_planchado', 'precio_lavado_planchado', 'unidad']);
        });
    }
};
