@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div class="lp-login">
        <!-- Ilustración (se oculta en celular) -->
        <div class="lp-login-arte">
            <img src="{{ asset('img/lavadora.svg') }}" alt="Lavadora con ropa tendida">
            <h2>Tu ropa, limpia y a tiempo</h2>
            <p>Controla pedidos, clientes y entregas de tu lavandería desde un solo lugar.</p>
        </div>

        <!-- Formulario -->
        <div class="lp-login-form">
            <div class="w-100" style="max-width: 400px;">
                <div class="text-center mb-4">
                    <img src="{{ asset('img/logo.svg') }}" alt="" width="72" height="72">
                    <h1 class="h3 fw-bold mt-3 mb-1">Lavandería Pro</h1>
                    <p class="text-secondary mb-0">Ingresa para continuar</p>
                </div>

                @include('partials.mensajes')

                <div class="card">
                    <div class="card-body p-4">
                        <form action="{{ url('/login') }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Correo electrónico</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-envelope text-primary"></i></span>
                                    <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                                           placeholder="tucorreo@ejemplo.com" autocomplete="username" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="bi bi-lock text-primary"></i></span>
                                    <input type="password" name="password" class="form-control"
                                           autocomplete="current-password" required>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="recordar" value="1" id="recordar">
                                <label class="form-check-label" for="recordar">Mantener la sesión iniciada</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="bi bi-box-arrow-in-right"></i> Ingresar
                            </button>
                        </form>
                    </div>
                </div>

                <p class="text-center text-secondary small mt-4 mb-0">
                    <i class="bi bi-droplet-half text-primary"></i> Lavandería Pro · {{ date('Y') }}
                </p>
            </div>
        </div>
    </div>
@endsection
