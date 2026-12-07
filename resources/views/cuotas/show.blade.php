@extends('layouts.app')

@section('title', 'Detalle de cuota · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a><span>/</span>
    <a href="{{ route('cuotas.index') }}">Cuotas</a><span>/</span>
    <span>Cuota {{ $cuota->num_vto ?? $cuota->id_cuota }}</span>
@endsection

@section('content')
    <section class="coop-installment-page">
        <article class="coop-card coop-installment-header">
            <div>
                <p class="coop-eyebrow">Inscripción {{ $cuota->id_inscripcion ?? '—' }}</p>
                <h2 class="coop-section-title">Cuota {{ $cuota->num_vto ?? 'sin número' }}</h2>
                <p>{{ $cuota->nom_socio ?: 'Socio sin nombre' }} · {{ $cuota->nom_plan ?: 'Plan sin nombre' }} · vence {{ $cuota->fec_vto ?? 'sin fecha' }}</p>
            </div>
            <div class="coop-installment-badges">
                <span class="coop-status">{{ $cuota->estado_pago_label }}</span>
                <span class="coop-status">{{ $cuota->estado_valorizacion_label }}</span>
            </div>
        </article>

        <div class="coop-payment-summary coop-installment-summary">
            <article class="coop-summary-tile">
                <span>Valor de la cuota</span>
                <strong>{{ $cuota->importe_cuota === null ? 'Sin generar' : '$ '.number_format((float) $cuota->importe_cuota, 2, ',', '.') }}</strong>
                <small>Suma de componentes activos</small>
            </article>
            <article class="coop-summary-tile">
                <span>Total pagado</span>
                <strong>$ {{ number_format((float) $cuota->pagado_total, 2, ',', '.') }}</strong>
                <small>{{ $cuota->pagos_aplicados }} {{ $cuota->pagos_aplicados === 1 ? 'recibo aplicado' : 'recibos aplicados' }}</small>
            </article>
            <article class="coop-summary-tile is-highlighted">
                <span>Saldo</span>
                <strong>{{ $cuota->saldo_cuota === null ? '—' : '$ '.number_format((float) $cuota->saldo_cuota, 2, ',', '.') }}</strong>
                <small>No incluye cuotas futuras sin valor</small>
            </article>
            <article class="coop-summary-tile">
                <span>Última imputación</span>
                <strong>{{ $cuota->ultima_imputacion ?? '—' }}</strong>
                <small>{{ $cuota->primera_imputacion && $cuota->primera_imputacion !== $cuota->ultima_imputacion ? 'Desde '.$cuota->primera_imputacion : 'Fecha de aplicación' }}</small>
            </article>
        </div>

        @if ($cuota->componentes->isEmpty())
            <p class="coop-empty-state">Cuota programada sin valores puros. Todavía no representa una deuda monetaria.</p>
        @else
            <article class="coop-card">
                <div class="coop-card-heading">
                    <div><p class="coop-eyebrow">Composición monetaria</p><h3>Conceptos de la cuota</h3></div>
                    <span class="coop-muted-action">{{ $cuota->componentes->count() }} {{ $cuota->componentes->count() === 1 ? 'concepto' : 'conceptos' }}</span>
                </div>
                <div class="coop-component-list">
                    @foreach ($cuota->componentes as $componente)
                        @php
                            $porcentajePagado = $componente->valor > 0 ? min(100, max(0, ($componente->imputado / $componente->valor) * 100)) : 0;
                        @endphp
                        <section class="coop-component-row">
                            <div class="coop-component-title">
                                <strong>{{ $componente->tipo_valor }}</strong>
                                @if ($componente->observacion)<span>{{ $componente->observacion }}</span>@endif
                            </div>
                            <div class="coop-component-values">
                                <span><small>Valor</small>$ {{ number_format($componente->valor, 2, ',', '.') }}</span>
                                <span><small>Pagado</small>$ {{ number_format($componente->imputado, 2, ',', '.') }}</span>
                                <span><small>Saldo</small>$ {{ number_format($componente->saldo, 2, ',', '.') }}</span>
                            </div>
                            <div class="coop-progress-track" aria-label="{{ number_format($porcentajePagado, 0) }}% pagado"><span style="width: {{ $porcentajePagado }}%"></span></div>
                            <details class="coop-inline-details">
                                <summary>Datos originales</summary>
                                <p>ID valor puro: {{ $componente->id_val_puro }} · Fecha: {{ $componente->fecha ?? '—' }} · Usuario: {{ $componente->id_usuario ?? '—' }} · Estado: {{ $componente->estado ?? '—' }}</p>
                            </details>
                        </section>
                    @endforeach
                </div>
            </article>
        @endif

        <article class="coop-card">
            <div class="coop-card-heading">
                <div><p class="coop-eyebrow">Trazabilidad</p><h3>Recibos aplicados</h3></div>
                <span class="coop-muted-action">{{ $cuota->recibos->count() }} {{ $cuota->recibos->count() === 1 ? 'recibo' : 'recibos' }}</span>
            </div>
            @if ($cuota->recibos->isEmpty())
                <p class="coop-empty-state">No existen recibos aplicados a esta cuota.</p>
            @else
                <div class="coop-receipt-list">
                    @foreach ($cuota->recibos as $recibo)
                        <details class="coop-receipt" @if($loop->first) open @endif>
                            <summary>
                                <span><strong>Recibo {{ $recibo->num_recibo ?? $recibo->id_pago }}</strong><small>Contable: {{ $recibo->fecha_contable ?? '—' }}</small></span>
                                <strong>$ {{ number_format($recibo->total_imputado, 2, ',', '.') }}</strong>
                            </summary>
                            <div class="coop-receipt-body">
                                <dl class="coop-receipt-meta">
                                    <div><dt>Fecha del pago</dt><dd>{{ $recibo->fecha_pago ?? '—' }}</dd></div>
                                    <div><dt>Fecha contable</dt><dd>{{ $recibo->fecha_contable ?? '—' }}</dd></div>
                                    <div><dt>Usuario</dt><dd>{{ $recibo->id_usuario ?? '—' }}</dd></div>
                                    <div><dt>ID de pago</dt><dd>{{ $recibo->id_pago }}</dd></div>
                                </dl>
                                @if ($recibo->observacion)<p class="coop-note"><strong>Observación:</strong> {{ $recibo->observacion }}</p>@endif
                                <div class="coop-table-wrap">
                                    <table class="coop-table">
                                        <thead><tr><th>Concepto aplicado</th><th>Importe</th></tr></thead>
                                        <tbody>
                                        @foreach ($recibo->conceptos as $concepto)
                                            <tr><td>{{ $concepto->tipo_valor }}</td><td>$ {{ number_format($concepto->importe, 2, ',', '.') }}</td></tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <details class="coop-accounting-details">
                                    <summary>Ver distribución contable por fondo</summary>
                                    <div class="coop-table-wrap">
                                        <table class="coop-table">
                                            <thead><tr><th>Concepto</th><th>Fondo</th><th>Imputación</th><th>Importe</th><th>Referencia</th></tr></thead>
                                            <tbody>
                                            @foreach ($recibo->operaciones as $operacion)
                                                <tr>
                                                    <td>{{ $operacion->tipo_valor }}</td><td>{{ $operacion->nom_fondo }}</td>
                                                    <td>{{ $operacion->fecha_imputacion ?? '—' }}</td><td>$ {{ number_format($operacion->importe, 2, ',', '.') }}</td>
                                                    <td>Op. {{ $operacion->id_operacion }} · VP {{ $operacion->id_val_puro }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                                @if ($recibo->procb_secuencia || $recibo->procb_cajero)
                                    <p class="coop-technical-line">Procesamiento: {{ $recibo->procb_secuencia ?: '—' }} · Cajero: {{ $recibo->procb_cajero ?: '—' }}</p>
                                @endif
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </article>

        <details class="coop-card coop-advanced-details">
            <summary>Información técnica y auditoría</summary>
            <div class="coop-details-grid">
                <dl class="coop-definition-list">
                    <dt>ID cuota</dt><dd>{{ $cuota->id_cuota }}</dd><dt>Estado original</dt><dd>{{ \App\Support\LegacyStateLabel::cuota($cuota->est_cuota) }} · código {{ $cuota->est_cuota ?? '—' }}</dd>
                    <dt>ID vencimiento</dt><dd>{{ $cuota->id_vto ?? '—' }}</dd><dt>ID tipo mora</dt><dd>{{ $cuota->id_t_mora ?? '—' }}</dd>
                    <dt>Fórmula histórica</dt><dd>{{ $cuota->nom_formula ?: 'Sin nombre' }} (ID {{ $cuota->id_formula ?? '—' }})</dd>
                </dl>
                <dl class="coop-definition-list">
                    <dt>Alta</dt><dd>{{ $cuota->sis_fecha_alta }}</dd><dt>Modificación</dt><dd>{{ $cuota->sis_fecha_mod }}</dd>
                    <dt>Baja</dt><dd>{{ $cuota->sis_fecha_baja }}</dd><dt>Valor de referencia</dt><dd>{{ $cuota->val_cuota_ref === null ? '—' : '$ '.number_format((float) $cuota->val_cuota_ref, 2, ',', '.') }}</dd>
                </dl>
            </div>
        </details>

        <p class="coop-related-links">
            <a href="{{ route('inscripciones.show', $cuota->id_inscripcion) }}">Volver a la inscripción</a>
            @if ($cuota->id_socio !== null)<a href="{{ route('socios.show', $cuota->id_socio) }}">Ver socio</a>@endif
            @if ($cuota->id_plan !== null)<a href="{{ route('planes.show', $cuota->id_plan) }}">Ver plan</a>@endif
        </p>
    </section>
@endsection
