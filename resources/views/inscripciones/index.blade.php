@extends('layouts.app')

@section('title', 'Inscripciones · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>Inscripciones</span>
@endsection

@section('content')
    <section>
        <h2 class="coop-section-title">Listado de inscripciones</h2>

        <form method="GET" action="{{ route('inscripciones.index') }}" class="coop-search-form">
            <label for="q">Buscar por inscripción, socio, plan o modelo</label>
            <input id="q" name="q" type="text" value="{{ $search }}" maxlength="100" placeholder="Ej.: 10, C1, Ana, P1, M-A">
            <label for="plan">Filtrar por plan</label>
            <select id="plan" name="plan">
                <option value="">Todos</option>
                @foreach ($planes as $plan)
                    <option value="{{ $plan->id_plan }}" @selected($selectedPlan === (int) $plan->id_plan)>
                        {{ $plan->cod_plan ?: '—' }} · {{ $plan->nom_plan ?: 'Sin nombre' }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="coop-button-link">Buscar</button>
        </form>

        @if ($inscripciones->total() === 0 && $search === '')
            <p class="coop-empty-state">Aún no hay inscripciones para mostrar.</p>
        @elseif ($inscripciones->count() === 0)
            <p class="coop-empty-state">No se encontraron resultados para la búsqueda actual.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Inscripción</th>
                        <th>Socio</th>
                        <th>Plan</th>
                        <th>Modelo</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Cuotas</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($inscripciones as $inscripcion)
                        <tr>
                            <td><a href="{{ route('inscripciones.show', $inscripcion->id_inscripcion) }}">{{ $inscripcion->id_inscripcion }}</a></td>
                            <td>
                                @if ($inscripcion->id_socio !== null)
                                    <a href="{{ route('socios.show', $inscripcion->id_socio) }}">{{ ($inscripcion->cod_socio ?: '—') }} · {{ ($inscripcion->nom_socio ?: 'Sin nombre') }}</a>
                                @else
                                    {{ ($inscripcion->cod_socio ?: '—') }} · {{ ($inscripcion->nom_socio ?: 'Sin nombre') }}
                                @endif
                            </td>
                            <td>
                                @if ($inscripcion->id_plan !== null)
                                    <a href="{{ route('planes.show', $inscripcion->id_plan) }}">{{ ($inscripcion->cod_plan ?: '—') }} · {{ ($inscripcion->nom_plan ?: 'Sin plan') }}</a>
                                @else
                                    {{ ($inscripcion->cod_plan ?: '—') }} · {{ ($inscripcion->nom_plan ?: 'Sin plan') }}
                                @endif
                            </td>
                            <td>{{ ($inscripcion->cod_modelo ?: '—') }} · {{ ($inscripcion->nom_modelo ?: 'Sin modelo') }}</td>
                            <td>{{ $inscripcion->fec_inscripcion }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::inscripcion($inscripcion->est_inscripcion) }}</span></td>
                            <td>{{ $inscripcion->cuotas_cantidad }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="coop-pagination">
                {{ $inscripciones->links() }}
            </div>
        @endif
    </section>
@endsection
