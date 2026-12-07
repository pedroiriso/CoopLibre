@extends('layouts.app')

@section('title', 'Planes · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>Planes</span>
@endsection

@section('content')
    <section>
        <h2 class="coop-section-title">Listado de planes</h2>

        <form method="GET" action="{{ route('planes.index') }}" class="coop-search-form">
            <label for="q">Buscar por código o nombre</label>
            <input id="q" name="q" type="text" value="{{ $search }}" maxlength="100" placeholder="Ej.: P-01, Plan Familiar">
            <button type="submit" class="coop-button-link">Buscar</button>
        </form>

        @if ($planes->total() === 0 && $search === '')
            <p class="coop-empty-state">Aún no hay planes para mostrar.</p>
        @elseif ($planes->count() === 0)
            <p class="coop-empty-state">No se encontraron resultados para la búsqueda actual.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Estado</th>
                        <th>Modelos</th>
                        <th>Inscripciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($planes as $plan)
                        <tr>
                            <td><a href="{{ route('planes.show', $plan->id_plan) }}">{{ $plan->cod_plan ?: '—' }}</a></td>
                            <td>{{ $plan->nom_plan ?: 'Sin nombre' }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::plan($plan->est_plan) }}</span></td>
                            <td>{{ $plan->modelos_cantidad }}</td>
                            <td>{{ $plan->inscripciones_cantidad }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="coop-pagination">
                {{ $planes->links() }}
            </div>
        @endif
    </section>
@endsection
