@extends('layouts.app')

@section('title', 'Detalle de inscripción · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('inscripciones.index') }}">Inscripciones</a>
    <span>/</span>
    <span>Detalle</span>
@endsection

@section('content')
    <section>
        <h2 class="coop-section-title">Detalle de inscripción</h2>

        <div class="coop-details-grid">
            <article class="coop-card">
                <h3>Datos generales</h3>
                <dl class="coop-definition-list">
                    <dt>ID</dt>
                    <dd>{{ $inscripcion->id_inscripcion }}</dd>
                    <dt>Socio</dt>
                    <dd>
                        @if ($inscripcion->id_socio !== null)
                            <a href="{{ route('socios.show', $inscripcion->id_socio) }}">{{ ($inscripcion->cod_socio ?: '—') }} · {{ ($inscripcion->nom_socio ?: 'Sin nombre') }}</a>
                        @else
                            {{ ($inscripcion->cod_socio ?: '—') }} · {{ ($inscripcion->nom_socio ?: 'Sin nombre') }}
                        @endif
                    </dd>
                    <dt>Plan</dt>
                    <dd>
                        @if ($inscripcion->tiene_plan)
                            <a href="{{ route('planes.show', $inscripcion->id_plan) }}">{{ ($inscripcion->cod_plan ?: '—') }} · {{ ($inscripcion->nom_plan ?: 'Sin plan') }}</a>
                        @else
                            Sin plan
                        @endif
                    </dd>
                    <dt>Modelo</dt>
                    <dd>
                        @if ($inscripcion->tiene_modelo)
                            {{ ($inscripcion->cod_modelo ?: '—') }} · {{ ($inscripcion->nom_modelo ?: 'Sin modelo') }}
                        @else
                            Sin modelo
                        @endif
                    </dd>
                    <dt>Fecha</dt>
                    <dd>{{ $inscripcion->fec_inscripcion }}</dd>
                    <dt>Estado</dt>
                    <dd><span class="coop-status">{{ $inscripcion->estado_label }}</span></dd>
                </dl>
            </article>

            <article class="coop-card">
                <h3>Banderas</h3>
                <dl class="coop-definition-list">
                    <dt>CERRADA</dt>
                    <dd>{{ $cerradaLabel }} <small>(valor: {{ $inscripcion->cerrada ?? 'null' }})</small></dd>
                    <dt>CIERRE_MANUAL</dt>
                    <dd>{{ $cierreManualLabel }} <small>(valor: {{ $inscripcion->cierre_manual ?? 'null' }})</small></dd>
                    <dt>PAGA_BONO</dt>
                    <dd>{{ $pagaBonoLabel }} <small>(valor: {{ $inscripcion->paga_bono ?? 'null' }})</small></dd>
                    <dt>CASA_ENTREGADA</dt>
                    <dd>{{ $casaEntregadaLabel }} <small>(valor: {{ $inscripcion->casa_entregada ?? 'null' }})</small></dd>
                </dl>
            </article>

            <article class="coop-card">
                <h3>Resumen de cuotas</h3>
                <dl class="coop-definition-list">
                    <dt>Cantidad</dt>
                    <dd>{{ $summary->cuotas_cantidad }}</dd>
                    <dt>Valor vigente del modelo</dt>
                    <dd>{{ $inscripcion->val_cuota_modelo === null ? '—' : '$ '.number_format((float) $inscripcion->val_cuota_modelo, 2, ',', '.') }}</dd>
                    @foreach ($summary->por_estado as $estadoResumen)
                        <dt>{{ \App\Support\LegacyStateLabel::cuota($estadoResumen->est_cuota) }}</dt>
                        <dd>{{ $estadoResumen->cantidad }}</dd>
                    @endforeach
                </dl>
            </article>
        </div>

        <article class="coop-card">
            <div class="coop-card-heading">
                <div>
                    <p class="coop-eyebrow">Cobranza histórica</p>
                    <h3>Recibos y conceptos imputados ({{ $paymentHistory->count() }})</h3>
                    <p>Lectura de pagos activos. Disponible aunque la inscripción esté cerrada.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('inscripciones.show', $inscripcion->id_inscripcion) }}" class="coop-installment-filter">
                <label for="pago_desde">Desde
                    <input id="pago_desde" name="pago_desde" type="date" value="{{ $paymentDateFrom }}">
                </label>
                <label for="pago_hasta">Hasta
                    <input id="pago_hasta" name="pago_hasta" type="date" value="{{ $paymentDateTo }}">
                </label>
                <label for="concepto">Concepto
                    <select id="concepto" name="concepto">
                        <option value="">Todos</option>
                        @foreach ($paymentConcepts as $conceptOption)
                            <option value="{{ $conceptOption }}" @selected($paymentConcept === $conceptOption)>{{ $conceptOption }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="coop-secondary-button" type="submit">Filtrar recibos</button>
                <a class="coop-text-link" href="{{ route('inscripciones.show', $inscripcion->id_inscripcion) }}">Limpiar</a>
            </form>

            @forelse ($paymentHistory as $recibo)
                <details class="coop-card" @if($loop->first) open @endif>
                    <summary>
                        <strong>Recibo {{ $recibo->num_recibo ?? $recibo->id_pago }}</strong>
                        · {{ $recibo->fecha_pago ?? 'Sin fecha' }}
                        · $ {{ number_format($recibo->total, 2, ',', '.') }}
                    </summary>

                    <p>
                        Fecha contable: {{ $recibo->fecha_contable ?? '—' }}
                        · ID de pago: {{ $recibo->id_pago }}
                    </p>

                    <div class="coop-details-grid">
                        <div>
                            <p class="coop-eyebrow">Total del recibo</p>
                            <strong>$ {{ number_format($recibo->total, 2, ',', '.') }}</strong>
                        </div>
                        <div>
                            <p class="coop-eyebrow">Composición</p>
                            <dl class="coop-definition-list">
                                @foreach ($recibo->conceptos as $concepto)
                                    <dt>{{ $concepto->nombre }}</dt>
                                    <dd>$ {{ number_format($concepto->total, 2, ',', '.') }}</dd>
                                @endforeach
                            </dl>
                        </div>
                    </div>

                    <h4>Aplicación por cuota</h4>
                    <div class="coop-table-wrap">
                        <table class="coop-table">
                            <thead>
                            <tr>
                                <th>Concepto</th>
                                <th>Cuota</th>
                                <th>Vencimiento</th>
                                <th>Imputación</th>
                                <th>Importe</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($recibo->imputaciones as $operacion)
                                <tr>
                                    <td>
                                        {{ $operacion->tipo_valor }}
                                        @if ($operacion->movimientos_internos > 1)
                                            <br><small>Consolidado de {{ $operacion->movimientos_internos }} movimientos internos</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($operacion->id_cuota !== null)
                                            <a href="{{ route('cuotas.show', $operacion->id_cuota) }}">{{ $operacion->num_vto ?? $operacion->id_cuota }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $operacion->fecha_vencimiento ?? '—' }}</td>
                                    <td>{{ $operacion->fecha_imputacion ?? '—' }}</td>
                                    <td>$ {{ number_format($operacion->importe, 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <p class="coop-empty-state">No hay pagos activos para los filtros seleccionados.</p>
            @endforelse
        </article>

        <h3 class="coop-subtitle">Cuotas relevantes de esta inscripción ({{ $cuotas->count() }})</h3>
        <p>Las cuotas futuras en blanco se omiten aquí. En inscripciones activas se muestra como máximo la próxima; en cerradas, el historial termina en la última cuota que recibió dinero.</p>
        <p><a href="{{ route('cuotas.index', ['q' => $inscripcion->id_inscripcion]) }}">Abrir esta inscripción en el buscador de cuotas</a></p>
        @if ($cuotas->isEmpty())
            <p class="coop-empty-state">Esta inscripción no tiene cuotas vinculadas.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vto. N.º</th>
                        <th>Fecha vto.</th>
                        <th>Fecha de imputación</th>
                        <th>Importe base</th>
                        <th>Pagado a cuota</th>
                        <th>Interdepósito</th>
                        <th>Otros</th>
                        <th>Saldo</th>
                        <th>Pago</th>
                        <th>Tipo de mora</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($cuotas as $cuota)
                        <tr>
                            <td><a href="{{ route('cuotas.show', $cuota->id_cuota) }}">{{ $cuota->id_cuota }}</a></td>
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
                                @if ($cuota->pagos_aplicados > 0)
                                    <br><small>{{ $cuota->pagos_aplicados }} {{ $cuota->pagos_aplicados === 1 ? 'pago' : 'pagos' }}</small>
                                @endif
                            </td>
                            <td>{{ $cuota->importe_cuota === null ? '—' : '$ '.number_format((float) $cuota->importe_cuota, 2, ',', '.') }}</td>
                            <td>$ {{ number_format((float) $cuota->pagado_cuota, 2, ',', '.') }}</td>
                            <td>$ {{ number_format((float) $cuota->pagado_interdeposito, 2, ',', '.') }}</td>
                            <td>$ {{ number_format((float) $cuota->pagado_otros, 2, ',', '.') }}</td>
                            <td>{{ $cuota->saldo_cuota === null ? '—' : '$ '.number_format((float) $cuota->saldo_cuota, 2, ',', '.') }}</td>
                            <td><span class="coop-status">{{ $cuota->estado_pago_label }}</span></td>
                            <td>{{ $cuota->nom_mora ?? ($cuota->id_t_mora === null ? '—' : 'Tipo '.$cuota->id_t_mora) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
