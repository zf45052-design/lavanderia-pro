<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Permiso de administrador: precios, usuarios, eliminar datos y ver los ingresos
        Gate::define('admin', fn (User $usuario) => $usuario->esAdmin());
    }
}
