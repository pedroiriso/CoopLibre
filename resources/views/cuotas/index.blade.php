@extends('layouts.app')

@section('title', 'Cuotas · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>Cuotas</span>
@endsection

@section('content')
    <section>
        <h2 class="coop-section-title">Listado de cuotas</h2>

        <form method="GET" action="{{ route('cuotas.index') }}" class="coop-search-form">
            <label for="q">Buscar por cuota, inscripción, socio, plan o modelo</label>
            <input id="q" name="q" type="text" value="{{ $search }}" maxlength="100" placeholder="Ej.: 120, 45, C-22, Pérez, 30111222">

            <label for="plan">Filtrar por plan</label>
            <select id="plan" name="plan">
                <option value="">Todos</option>
                @foreach ($planes as $plan)
                    <option value="{{ $plan->id_plan }}" @selected($selectedPlan === (int) $plan->id_plan)>
                        {{ $plan->cod_plan ?: '—' }} · {{ $plan->nom_plan ?: 'Sin nombre' }}
                    </option>
                @endforeach
            </select>

            <label for="estado">Filtrar por estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->est_cuota }}" @selected($selectedEstado === (int) $estado->est_cuota)>
                        {{ \App\Support\LegacyStateLabel::cuota($estado->est_cuota) }}
                    </option>
                @endforeach
            </select>

            <label for="fecha_tipo">Fecha a consultar</label>
            <select id="fecha_tipo" name="fecha_tipo">
                <option value="vencimiento" @selected($dateField === 'vencimiento')>Fecha de vencimiento</option>
                <option value="imputacion" @selected($dateField === 'imputacion')>Fecha de imputación</option>
            </select>

            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ $dateFrom }}">

            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ $dateTo }}">

            <label for="por_pagina">Resultados por página</label>
            <select id="por_pagina" name="por_pagina">
                @foreach ([20, 50, 100, 200] as $cantidad)
                    <option value="{{ $cantidad }}" @selected($perPage === $cantidad)>{{ $cantidad }}</option>
                @endforeach
            </select>

            <button type="submit" class="coop-button-link">Buscar</button>
            <a href="{{ route('cuotas.index') }}">Limpiar filtros</a>
        </form>

        @if ($cuotas->total() === 0 && $search === '')
            <p class="coop-empty-state">Aún no hay cuotas para mostrar.</p>
        @elseif ($cuotas->count() === 0)
            <p class="coop-empty-state">No se encontraron resultados para la búsqueda actual.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>N.º</th>
                        <th>Vencimiento</th>
                        <th>Imputación</th>
                        <th>Valor total</th>
                        <th>Aporte a cuota</th>
                        <th>Interdepósito</th>
                        <th>Otros</th>
                        <th>Resultado</th>
                        <th>Detalle</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($cuotas->groupBy('id_inscripcion') as $grupo)
                        @php($cabecera = $grupo->first())
                        <tr>
                            <td colspan="9">
                                <strong>
                                    @if ($cabecera->id_socio !== null)
                                        <a href="{{ route('socios.show', $cabecera->id_socio) }}">{{ $cabecera->cod_socio ?: '—' }} · {{ $cabecera->nom_socio ?: 'Sin nombre' }}</a>
                                    @else
                                        {{ $cabecera->nom_socio ?: 'Sin socio' }}
                                    @endif
                                </strong>
                                · Inscripción <a href="{{ route('inscripciones.show', $cabecera->id_inscripcion) }}">{{ $cabecera->id_inscripcion }}</a>
                                · {{ $cabecera->nom_plan ?: 'Sin plan' }} / {{ $cabecera->nom_modelo ?: 'Sin modelo' }}
                            </td>
                        </tr>
                        @foreach ($grupo as $cuota)
                            <tr>
                                <td>{{ $cuota->num_vto ?? '—' }}</td>
                                <td>{{ $cuota->fec_vto ?? '—' }}</td>
                                <td>
                                    @if ($cuota->primera_imputacion === null)
                                        —
                                    @elseif ($cuota->primera_imputacion === $cuota->ultima_imputacion)
                                        {{ $cuota->primera_imputacion }}
                                    @else
                                        {{ $cuota->primera_imputacion }} al {{ $cuota->ultima_imputacion }}
                                    @endif
                                </td>
                                <td>
                                    {{ $cuota->importe_cuota === null ? 'Sin generar' : '$ '.number_format((float) $cuota->importe_cuota, 2, ',', '.') }}
                                    @if ($cuota->importe_cuota === null)
                                        <br><small>Programada sin valor</small>
                                    @endif
                                </td>
                                <td>$ {{ number_format((float) $cuota->pagado_cuota, 2, ',', '.') }}</td>
                                <td>$ {{ number_format((float) $cuota->pagado_interdeposito, 2, ',', '.') }}</td>
                                <td>$ {{ number_format((float) $cuota->pagado_otros, 2, ',', '.') }}</td>
                                <td><span class="coop-status">{{ $cuota->estado_pago_label }}</span></td>
                                <td><a href="{{ route('cuotas.show', $cuota->id_cuota) }}">Ver</a></td>
                            </tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="coop-pagination">
                {{ $cuotas->links() }}
            </div>
        @endif
    </section>
@endsection
