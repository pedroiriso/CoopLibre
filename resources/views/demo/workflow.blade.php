@extends('layouts.app')

@section('title', 'Recorrido de demostración · CoopLibre')
@section('module', 'Demostración verificable')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a><span>/</span><span>Recorrido sintético</span>
@endsection

@section('content')
    <section>
        @if (session('status'))
            <p class="coop-success-message">{{ session('status') }}</p>
        @endif

        <div class="coop-page-heading">
            <div>
                <p class="coop-eyebrow">100% sintético · reproducible · sin datos reales</p>
                <h2 class="coop-section-title">Del asociado al recibo, en una sola vista</h2>
                <p class="coop-section-subtitle">Este recorrido demuestra cómo CoopLibre enlaza asociados, adhesiones, cuotas, pagos, imputaciones, recibos y auditoría usando exclusivamente el modelo de datos nuevo.</p>
            </div>
            <span class="coop-readonly-badge">Demo pública segura</span>
        </div>

        <ol class="coop-workflow-steps" aria-label="Circuito de gestión demostrado">
            <li><strong>1. Asociado</strong><span>Identidad sintética</span></li>
            <li><strong>2. Adhesión</strong><span>Plan y modelo</span></li>
            <li><strong>3. Cuota</strong><span>Importe trazable</span></li>
            <li><strong>4. Pago</strong><span>Registro idempotente</span></li>
            <li><strong>5. Recibo</strong><span>Auditoría verificable</span></li>
        </ol>

        <div class="coop-access-panel">
            <div>
                <p class="coop-eyebrow">Sesión y autorización</p>
                <h3>{{ auth()->user()->name }}</h3>
                <p>{{ auth()->user()->legacy_user_id ? 'Perfil migrado: grupos y acciones leídos desde la base.' : 'Perfil ficticio de demostración.' }}</p>
            </div>
            <dl>
                <dt>Grupos</dt><dd>{{ implode(' · ', $access['groups']) ?: 'Sin grupos activos' }}</dd>
                <dt>Acciones</dt><dd>{{ implode(' · ', $access['actions']) ?: 'Sin acciones activas' }}</dd>
            </dl>
        </div>

        <div class="coop-permission-grid" aria-label="Prueba de permisos por operación">
            @foreach ([
                ['members.manage', 'Asociados', 'Simular modificación', 'demo.actions.member'],
                ['payments.manage', 'Tesorería', 'Simular registración', 'demo.actions.payment'],
                ['users.manage', 'Seguridad', 'Simular administración', 'demo.actions.users'],
            ] as [$permission, $area, $label, $route])
                <article class="coop-permission-card">
                    <span class="{{ auth()->user()->hasPermission($permission) ? 'is-allowed' : 'is-denied' }}">
                        {{ auth()->user()->hasPermission($permission) ? 'Permitido' : 'Restringido' }}
                    </span>
                    <h3>{{ $area }}</h3>
                    <code>{{ $permission }}</code>
                    @if (auth()->user()->hasPermission($permission))
                        <form method="POST" action="{{ route($route) }}">@csrf<button class="coop-secondary-button">{{ $label }}</button></form>
                    @else
                        <button class="coop-secondary-button" disabled>{{ $label }}</button>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="coop-table-wrap">
            <table class="coop-table">
                <thead><tr><th>Asociado</th><th>Plan / modelo</th><th>Cuotas</th><th>Pagos</th><th>Imputado</th><th>Recibos</th></tr></thead>
                <tbody>
                @foreach ($journeys as $journey)
                    <tr>
                        <td><strong>{{ $journey->full_name }}</strong><br><small>{{ $journey->member_code }}</small></td>
                        <td>{{ $journey->plan_name }}<br><small>{{ $journey->model_name }}</small></td>
                        <td>{{ $journey->installments_count }} · $ {{ number_format((float) $journey->installments_total, 2, ',', '.') }}</td>
                        <td>{{ $journey->payments_count }}</td>
                        <td>$ {{ number_format((float) $journey->allocated_total, 2, ',', '.') }}</td>
                        <td>{{ $journey->receipts_count }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="coop-dashboard-grid coop-demo-detail-grid">
            <article class="coop-card">
                <p class="coop-eyebrow">Pago de ejemplo</p>
                <h3>Recibo {{ sprintf('%04d-%08d', $payment->point_of_sale, $payment->receipt_number) }}</h3>
                <dl class="coop-definition-list">
                    <dt>Asociado</dt><dd>{{ $payment->full_name }}</dd>
                    <dt>Fecha</dt><dd>{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d/m/Y') }}</dd>
                    <dt>Referencia</dt><dd>{{ $payment->bank_sequence }}</dd>
                    <dt>Origen</dt><dd>{{ $payment->bank_cashier }}</dd>
                </dl>
            </article>

            <article class="coop-card">
                <p class="coop-eyebrow">Imputaciones</p>
                <h3>Descomposición transparente</h3>
                @foreach ($allocations as $allocation)
                    <div class="coop-demo-allocation">
                        <span>{{ $allocation->resolution_rule_version }}</span>
                        <strong>$ {{ number_format((float) $allocation->allocated_amount, 2, ',', '.') }}</strong>
                    </div>
                @endforeach
            </article>

            <article class="coop-card">
                <p class="coop-eyebrow">Auditoría</p>
                <h3>Eventos inmutables del circuito</h3>
                <ul class="coop-audit-list">
                    @foreach ($audit as $event)
                        <li><code>{{ $event->event_name }}</code><span>{{ \Illuminate\Support\Carbon::parse($event->occurred_at)->format('d/m/Y H:i:s') }}</span></li>
                    @endforeach
                </ul>
            </article>
        </div>

        <p class="coop-demo-note"><strong>Nota de privacidad:</strong> nombres, documentos, usuarios, importes y referencias de esta pantalla fueron inventados para la demostración. No representan personas, cooperativas ni operaciones reales.</p>
    </section>
@endsection
