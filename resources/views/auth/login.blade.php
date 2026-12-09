@extends('layouts.app')

@section('title', 'Ingresar · CoopLibre')
@section('module', 'Acceso seguro')

@section('content')
    <section class="coop-login-shell">
        <div class="coop-login-card">
            <p class="coop-eyebrow">Autenticación y permisos verificables</p>
            <h2 class="coop-section-title">Ingresá a CoopLibre</h2>
            <p class="coop-section-subtitle">Las instalaciones migradas conservan usuarios, grupos y acciones. La primera validación de una clave heredada la actualiza a un hash moderno para la web.</p>

            @if (session('status'))
                <p class="coop-success-message">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="coop-login-form">
                @csrf
                <label>Usuario o correo
                    <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
                </label>
                <label>Contraseña
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                @error('username')<p class="coop-error-message">{{ $message }}</p>@enderror
                <button type="submit" class="coop-primary-button">Ingresar</button>
            </form>

            <aside class="coop-demo-credentials">
                <strong>Acceso público ficticio</strong>
                <span>Usuario: <code>demo</code></span>
                <span>Contraseña: <code>cooplibre-demo</code></span>
                <small>No corresponde a ninguna persona ni instalación real.</small>
            </aside>
        </div>
    </section>
@endsection
