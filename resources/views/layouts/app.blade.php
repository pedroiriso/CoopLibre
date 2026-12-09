<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CoopLibre')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="coop-body">
@php($compatibilityAvailable = \Illuminate\Support\Facades\Schema::hasTable('SOCIOS'))
<div class="coop-layout">
    <aside class="coop-sidebar" aria-label="Navegación principal">
        <div class="coop-brand">
            <span class="coop-brand-mark">C</span>
            <div>
                <h1 class="coop-logo">CoopLibre</h1>
                <p>Sistema de gestión</p>
            </div>
        </div>
        <nav class="coop-nav">
            <a class="coop-nav-link @if(request()->routeIs('dashboard')) is-active @endif" href="{{ route('dashboard') }}"><span>⌂</span> Inicio</a>
            <a class="coop-nav-link @if(request()->routeIs('demo.*')) is-active @endif" href="{{ auth()->check() ? route('demo.workflow') : route('login') }}"><span>◎</span> Recorrido demo</a>

            @if ($compatibilityAvailable)
            <details class="coop-nav-group" @if(request()->routeIs(['socios.*', 'planes.*', 'inscripciones.*'])) open @endif>
                <summary>ABM y Socios</summary>
                <a class="coop-nav-link @if(request()->routeIs('socios.*')) is-active @endif" href="{{ route('socios.index') }}">Socios</a>
                <a class="coop-nav-link @if(request()->routeIs('planes.*')) is-active @endif" href="{{ route('planes.index') }}">Planes y modelos</a>
                <a class="coop-nav-link @if(request()->routeIs('inscripciones.*')) is-active @endif" href="{{ route('inscripciones.index') }}">Inscripciones</a>
            </details>

            <details class="coop-nav-group" @if(request()->routeIs(['cuotas.*', 'pagos-socios.*', 'payment-formula.*'])) open @endif>
                <summary>Ingresos</summary>
                <a class="coop-nav-link @if(request()->routeIs('pagos-socios.*')) is-active @endif" href="{{ route('pagos-socios.index') }}">Pagos efectivo de socios</a>
                <a class="coop-nav-link @if(request()->routeIs('payment-formula.*')) is-active @endif" href="{{ route('payment-formula.show') }}">Fórmula de imputación</a>
                <a class="coop-nav-link @if(request()->routeIs('cuotas.*')) is-active @endif" href="{{ route('cuotas.index') }}">Cuotas y valores</a>
            </details>
            @endif

            @foreach (['egresos', 'informes', 'utilidades', 'contabilidad', 'transferencias', 'facturacion'] as $module)
                <a class="coop-nav-link @if(request()->routeIs('modules.show') && request()->route('module') === $module) is-active @endif" href="{{ route('modules.show', $module) }}">{{ ucfirst($module) }}</a>
            @endforeach
        </nav>
        <div class="coop-sidebar-footer">
            <span class="coop-online-dot"></span>
            {{ $compatibilityAvailable ? 'Adaptador local · Sólo lectura' : 'Demo sintética · Segura' }}
        </div>
    </aside>

    <div class="coop-main-wrap">
        <header class="coop-header">
            <div>
                <p class="coop-header-kicker">Cooperativa de vivienda</p>
                <strong>@yield('module', 'Panel principal')</strong>
            </div>
            <div class="coop-header-actions">
                <p class="coop-readonly-badge">{{ $compatibilityAvailable ? 'Prototipo sólo lectura · Datos importados' : 'Demo · Datos 100% sintéticos' }}</p>
                @auth
                    <span class="coop-user-chip">{{ auth()->user()->name }} · {{ auth()->user()->legacy_user_id ? 'Perfil heredado' : auth()->user()->role->label() }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="coop-header-link">Salir</button></form>
                @else
                    <a class="coop-header-link" href="{{ route('login') }}">Ingresar</a>
                @endauth
            </div>
        </header>

        @hasSection('breadcrumbs')
            <nav class="coop-breadcrumbs" aria-label="Breadcrumbs">
                @yield('breadcrumbs')
            </nav>
        @endif

        <main class="coop-main">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
