<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PrendaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Inicio de sesión (solo para quien no ha entrado)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');

    // Máximo 5 intentos por minuto para evitar que adivinen contraseñas
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// Todo lo demás requiere haber iniciado sesión
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/mi-contrasena', [AuthController::class, 'editarPassword'])->name('password.edit');
    Route::put('/mi-contrasena', [AuthController::class, 'actualizarPassword'])->name('password.update');

    // Panel principal
    Route::get('/', InicioController::class)->name('inicio');

    // Búsqueda instantánea de clientes (la usa la caja)
    Route::get('/clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');

    // Clientes: listar, registrar y editar (eliminar solo el administrador)
    Route::resource('clientes', ClienteController::class)
        ->except(['create', 'show', 'destroy'])
        ->parameters(['clientes' => 'cliente']);

    // Pedidos: listar, registrar (caja rápida), ver y editar (eliminar solo el administrador)
    Route::resource('pedidos', PedidoController::class)
        ->except(['destroy'])
        ->parameters(['pedidos' => 'pedido']);

    Route::patch('/pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado'])
        ->name('pedidos.estado');

    // Entregar y cobrar el saldo en un clic
    Route::patch('/pedidos/{pedido}/entregar', [PedidoController::class, 'entregar'])
        ->name('pedidos.entregar');

    // Avisos por WhatsApp
    Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos.index');
    Route::post('/avisos/recordatorios', [AvisoController::class, 'recordatorios'])->name('avisos.recordatorios');
    Route::post('/avisos/{aviso}/enviar', [AvisoController::class, 'enviar'])->name('avisos.enviar');
    Route::post('/avisos/{aviso}/manual', [AvisoController::class, 'manual'])->name('avisos.manual');

    // ===== Solo el administrador =====
    Route::middleware('can:admin')->group(function () {
        Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
        Route::delete('/pedidos/{pedido}', [PedidoController::class, 'destroy'])->name('pedidos.destroy');

        // Catálogo de prendas y precios
        Route::resource('prendas', PrendaController::class)
            ->except(['create', 'show'])
            ->parameters(['prendas' => 'prenda']);

        Route::patch('/prendas/{prenda}/activo', [PrendaController::class, 'cambiarActivo'])
            ->name('prendas.activo');

        // Usuarios del sistema y sus roles
        Route::resource('usuarios', UsuarioController::class)
            ->only(['index', 'store', 'destroy'])
            ->parameters(['usuarios' => 'usuario']);

        Route::patch('/usuarios/{usuario}/rol', [UsuarioController::class, 'cambiarRol'])->name('usuarios.rol');
    });
});
