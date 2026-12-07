@extends('layouts.app')

@section('title', 'Inicio · Coopteba Web')
@section('module', 'Resumen operativo')

@section('breadcrumbs')
    <span>Inicio</span>
@endsection

@section('content')
    <section>
        <div class="coop-page-heading">
            <div>
                <p class="coop-eyebrow">Vista general</p>
                <h2 class="coop-section-title">Panel operativo</h2>
                <p class="coop-section-subtitle">Acceso rápido a socios, planes, inscripciones, cuotas y simulación de pagos.</p>
            </div>
            <a class="coop-button-link" href="{{ route('pagos-socios.index') }}">Abrir ingreso de pago</a>
        </div>

        <div class="coop-cards-grid">
            <article class="coop-card">
                <span class="coop-card-icon">SO</span>
                <h3>Socios activos</h3>
                <p class="coop-metric">{{ number_format($metrics['socios']) }}</p>
                <a href="{{ route('socios.index') }}">Consultar socios</a>
            </article>
            <article class="coop-card">
                <span class="coop-card-icon">IN</span>
                <h3>Inscripciones</h3>
                <p class="coop-metric">{{ number_format($metrics['inscripciones']) }}</p>
                <a href="{{ route('inscripciones.index') }}">Ver inscripciones</a>
            </article>
            <article class="coop-card">
                <span class="coop-card-icon">CU</span>
                <h3>Cuotas registradas</h3>
                <p class="coop-metric">{{ number_format($metrics['cuotas']) }}</p>
                <a href="{{ route('cuotas.index') }}">Explorar cuotas</a>
            </article>
        </div>

        <div class="coop-dashboard-grid">
            <article class="coop-card coop-feature-card">
                <p class="coop-eyebrow">Circuito prioritario</p>
                <h3>Ingreso de pagos de socios</h3>
                <p>Buscá una inscripción y revisá cómo quedaría preparada la imputación antes de implementar movimientos reales.</p>
                <a class="coop-text-link" href="{{ route('pagos-socios.index') }}">Ir a la simulación</a>
            </article>
            <article class="coop-card coop-feature-card">
                <p class="coop-eyebrow">Estado del desarrollo</p>
                <h3>Demo funcional y segura</h3>
                <ul class="coop-check-list">
                    <li>Consultas sobre la copia importada</li>
                    <li>Navegación completa por módulos</li>
                    <li>Sin escrituras ni pagos reales</li>
                </ul>
            </article>
        </div>
    </section>
@endsection
