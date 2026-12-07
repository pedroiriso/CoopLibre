@extends('layouts.app')

@section('title', $moduleData['title'].' · Coopteba Web')
@section('module', $moduleData['title'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>{{ $moduleData['title'] }}</span>
@endsection

@section('content')
    <section>
        <div class="coop-page-heading">
            <div>
                <p class="coop-eyebrow">Módulo relevado</p>
                <h2 class="coop-section-title">{{ $moduleData['title'] }}</h2>
                <p class="coop-section-subtitle">{{ $moduleData['description'] }}</p>
            </div>
            <span class="coop-progress-badge">Próxima etapa</span>
        </div>

        <div class="coop-module-grid">
            @foreach ($moduleData['areas'] as $area)
                <article class="coop-card coop-module-card">
                    <span class="coop-card-icon">{{ mb_strtoupper(mb_substr($area, 0, 2)) }}</span>
                    <h3>{{ $area }}</h3>
                    <p>Área identificada en el sistema original. Su circuito funcional está pendiente de reconstrucción.</p>
                    <span class="coop-muted-action">Vista planificada</span>
                </article>
            @endforeach
        </div>
    </section>
@endsection
