@extends('layouts.app')

@section('title', 'Detalle de plan · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('planes.index') }}">Planes</a>
    <span>/</span>
    <span>Detalle</span>
@endsection

@section('content')
    <section>
        <h2 class="coop-section-title">Detalle del plan</h2>

        <div class="coop-details-grid">
            <article class="coop-card">
                <h3>Datos generales</h3>
                <dl class="coop-definition-list">
                    <dt>Código</dt>
                    <dd>{{ $plan->cod_plan ?: '—' }}</dd>
                    <dt>Nombre</dt>
                    <dd>{{ $plan->nom_plan ?: 'Sin nombre' }}</dd>
                    <dt>Fecha</dt>
                    <dd>{{ $plan->fec_plan }}</dd>
                    <dt>Año/Mes inicio</dt>
                    <dd>{{ $plan->anio_inicio ?? '—' }}/{{ $plan->mes_inicio ?? '—' }}</dd>
                    <dt>Día de vencimiento</dt>
                    <dd>{{ $plan->dia_vto ?? '—' }}</dd>
                    <dt>Estado</dt>
                    <dd><span class="coop-status">{{ \App\Support\LegacyStateLabel::plan($plan->est_plan) }}</span></dd>
                    <dt>Observación</dt>
                    <dd>{{ $plan->obs_plan ?: '—' }}</dd>
                </dl>
            </article>

            <article class="coop-card">
                <h3>Resumen</h3>
                <dl class="coop-definition-list">
                    <dt>Inscripciones</dt>
                    <dd>{{ $summary->inscripciones_cantidad }}</dd>
                    <dt>Socios distintos</dt>
                    <dd>{{ $summary->socios_cantidad }}</dd>
                    <dt>Cuotas</dt>
                    <dd>{{ $summary->cuotas_cantidad }}</dd>
                </dl>
            </article>
        </div>

        <h3 class="coop-subtitle">Modelos vinculados</h3>
        @if ($modelos->isEmpty())
            <p class="coop-empty-state">Este plan no tiene modelos vinculados.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Ambientes</th>
                        <th>Superficie</th>
                        <th>Valor cuota</th>
                        <th>Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($modelos as $modelo)
                        <tr>
                            <td>{{ $modelo->cod_modelo ?: '—' }}</td>
                            <td>{{ $modelo->nom_modelo ?: 'Sin nombre' }}</td>
                            <td>{{ $modelo->ambientes ?? '—' }}</td>
                            <td>{{ $modelo->superficie ?? '—' }}</td>
                            <td>{{ number_format((float) ($modelo->valor_cuota ?? 0), 2, ',', '.') }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::modelo($modelo->est_modelo) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="coop-subtitle">Socios vinculados (máximo 20)</h3>
        @if ($socios->isEmpty())
            <p class="coop-empty-state">Este plan no tiene socios vinculados.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>DNI</th>
                        <th>Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($socios as $socio)
                        <tr>
                            <td><a href="{{ route('socios.show', $socio->id_socio) }}">{{ $socio->cod_socio ?: '—' }}</a></td>
                            <td>{{ $socio->nom_socio ?: 'Sin nombre' }}</td>
                            <td>{{ $socio->dni_socio ?: '—' }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::socio($socio->est_socio) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
