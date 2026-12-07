@extends('layouts.app')

@section('title', 'Fórmula de imputación · Coopteba Web')
@section('module', 'Ingresos · Fórmula de imputación')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a><span>/</span><span>Ingresos</span><span>/</span><span>Fórmula de imputación</span>
@endsection

@section('content')
    <section>
        <div class="coop-page-heading">
            <div>
                <p class="coop-eyebrow">Regla contable vigente</p>
                <h2 class="coop-section-title">{{ $formula['name'] }}</h2>
                <p class="coop-section-subtitle">Así distribuye el sistema original cada componente del pago entre los fondos.</p>
            </div>
            <span class="coop-simulation-badge">Sólo lectura</span>
        </div>

        @foreach ($formula['rules']->groupBy('value_type') as $valueType => $rules)
            <article class="coop-card" style="margin-bottom: 1rem">
                <div class="coop-card-heading">
                    <div><p class="coop-eyebrow">Componente</p><h3>{{ $valueType ?: 'Sin tipo' }}</h3></div>
                    <strong>{{ number_format((float) $rules->sum('percentage'), 1, ',', '.') }}%</strong>
                </div>
                <div class="coop-table-wrap">
                    <table class="coop-table">
                        <thead><tr><th>Prioridad</th><th>Destino</th><th>Porcentaje</th><th>Cómo se aplica</th></tr></thead>
                        <tbody>
                        @foreach ($rules as $rule)
                            <tr>
                                <td>{{ $rule->allocation_order }}</td>
                                <td>{{ $rule->fund ?: 'Fondo '.$rule->fund_id }}</td>
                                <td><strong>{{ number_format((float) $rule->percentage, 1, ',', '.') }}%</strong></td>
                                <td>Se completa antes de pasar al siguiente destino.</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endforeach

        <article class="coop-card">
            <p><strong>Lectura práctica:</strong> un pago parcial de Cuota Base completa primero el 3,7% Administrativo, luego el 3,7% de Vivienda Transitoria y finalmente Construcción. El Interdepósito se registra íntegramente en Administrativo.</p>
            <p class="coop-section-subtitle">La pantalla refleja la fórmula importada; no modifica Firebird ni la copia local.</p>
        </article>

        @if ($history->isNotEmpty())
            <article class="coop-card" style="margin-top: 1rem">
                <div class="coop-card-heading">
                    <div>
                        <p class="coop-eyebrow">Historial protegido</p>
                        <h3>Fórmula asignada a cada vencimiento</h3>
                        <p>Cambiar la fórmula predeterminada no modifica cuotas anteriores: cada vencimiento conserva su ID de fórmula.</p>
                    </div>
                </div>
                <div class="coop-table-wrap">
                    <table class="coop-table">
                        <thead><tr><th>ID</th><th>Fórmula</th><th>Aplica desde</th><th>Primer vencimiento</th><th>Último vencimiento</th><th>Vencimientos</th><th>Estado</th></tr></thead>
                        <tbody>
                        @foreach ($history as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->applies_from ? \Carbon\CarbonImmutable::parse($item->applies_from)->format('d/m/Y') : '—' }}</td>
                                <td>{{ $item->first_due_date ? \Carbon\CarbonImmutable::parse($item->first_due_date)->format('d/m/Y') : '—' }}</td>
                                <td>{{ $item->last_due_date ? \Carbon\CarbonImmutable::parse($item->last_due_date)->format('d/m/Y') : '—' }}</td>
                                <td>{{ number_format((int) $item->due_dates_count, 0, ',', '.') }}</td>
                                <td>{{ (int) $item->is_default === 1 ? 'Predeterminada actual' : ((int) $item->state === 1 ? 'Histórica activa' : 'Inactiva') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endif
    </section>
@endsection
