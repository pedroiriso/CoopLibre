@extends('layouts.app')

@section('title', 'Socios · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>Socios</span>
@endsection

@section('content')
    <section>
        <div class="coop-card-heading">
            <h2 class="coop-section-title">Listado de socios</h2>
            <a class="coop-button-link" href="{{ route('socios.create') }}">Nuevo socio</a>
        </div>

        <form method="GET" action="{{ route('socios.index') }}" class="coop-search-form">
            <label for="nombre">Nombre</label>
            <input id="nombre" name="nombre" type="text" value="{{ $name }}" maxlength="100" placeholder="Ej.: Pérez">
            <label for="dni">DNI</label>
            <input id="dni" name="dni" type="text" value="{{ $dni }}" maxlength="20" inputmode="numeric" placeholder="Ej.: 30111222">
            <label for="inscripcion">Inscripción</label>
            <input id="inscripcion" name="inscripcion" type="text" value="{{ $enrollment }}" maxlength="20" inputmode="numeric" placeholder="Ej.: 283">
            <label for="plan">Filtrar por plan</label>
            <select id="plan" name="plan">
                <option value="">Todos</option>
                @foreach ($planes as $plan)
                    <option value="{{ $plan->id_plan }}" @selected($selectedPlan === (int) $plan->id_plan)>
                        {{ $plan->cod_plan ?: '—' }} · {{ $plan->nom_plan ?: 'Sin nombre' }}
                    </option>
                @endforeach
            </select>
            <label for="estado">Estado del socio</label>
            <select id="estado" name="estado">
                <option value="activos" @selected($status === 'activos')>Activos</option>
                <option value="borrados" @selected($status === 'borrados')>Deshabilitados</option>
                <option value="todos" @selected($status === 'todos')>Todos</option>
            </select>
            <label>
                <input name="sin_inscripcion" type="checkbox" value="1" @checked($withoutEnrollment)>
                Sólo socios sin inscripción
            </label>
            <button type="submit" class="coop-button-link">Buscar</button>
            <a href="{{ route('socios.index') }}">Limpiar filtros</a>
        </form>

        @if ($socios->total() === 0 && $name === '' && $dni === '' && $enrollment === null && $selectedPlan === null && ! $withoutEnrollment)
            <p class="coop-empty-state">Aún no hay socios para mostrar.</p>
        @elseif ($socios->count() === 0)
            <p class="coop-empty-state">No se encontraron resultados para la búsqueda actual.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>DNI</th>
                        <th>Estado</th>
                        <th>Alta</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($socios as $socio)
                        <tr>
                            <td>{{ $socio->cod_socio ?: '—' }}</td>
                            <td>{{ $socio->nom_socio ?: 'Sin nombre' }}</td>
                            <td>{{ $socio->dni_socio ?: '—' }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::socio($socio->est_socio) }}</span></td>
                            <td>{{ $socio->fec_alta }}</td>
                            <td><a href="{{ route('socios.show', $socio->id_socio) }}">Ver ficha</a> · <a href="{{ route('socios.edit', $socio->id_socio) }}">Editar</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="coop-pagination">
                {{ $socios->links() }}
            </div>
        @endif
    </section>
@endsection
