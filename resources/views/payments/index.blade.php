@extends('layouts.app')

@section('title', 'Pagos de socios · Coopteba Web')
@section('module', 'Ingresos · Pagos de socios')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <span>Ingresos</span>
    <span>/</span>
    <span>Pagos efectivo de socios</span>
@endsection

@section('content')
    <section>
        <div class="coop-page-heading">
            <div>
                <p class="coop-eyebrow">Circuito de ingresos</p>
                <h2 class="coop-section-title">Ingreso de pago</h2>
                <p class="coop-section-subtitle">Seleccioná cuotas, previsualizá la imputación y generá un recibo de prueba sin alterar la contabilidad.</p>
            </div>
            <span class="coop-simulation-badge">Modo simulación</span>
        </div>

        <div class="coop-payment-layout">
            <aside class="coop-card coop-payment-search">
                <h3>Seleccionar socio</h3>
                <form method="GET" action="{{ route('pagos-socios.index') }}" class="coop-stacked-form">
                    <label for="q">Inscripción, socio, DNI, plan o modelo</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100" placeholder="Ej.: 283, Pedro, 30111222">
                    <button class="coop-button-link" type="submit">Buscar</button>
                </form>

                <div class="coop-result-list">
                    @forelse ($inscripciones as $inscripcion)
                        <a class="coop-result-item @if($selectedInscripcion?->id_inscripcion === $inscripcion->id_inscripcion) is-selected @endif"
                           href="{{ route('pagos-socios.index', ['q' => $search, 'inscripcion' => $inscripcion->id_inscripcion]) }}">
                            <strong>{{ $inscripcion->nom_socio ?: 'Socio sin nombre' }}</strong>
                            <span>Inscripción {{ $inscripcion->id_inscripcion }} · {{ $inscripcion->nom_plan ?: 'Sin plan' }}</span>
                        </a>
                    @empty
                        <p class="coop-empty-state">No hay inscripciones para esta búsqueda.</p>
                    @endforelse
                </div>

                @if ($inscripciones->hasPages())
                    <div class="coop-pagination">{{ $inscripciones->links() }}</div>
                @endif
            </aside>

            <div class="coop-payment-workspace">
                @if ($selectedInscripcion === null)
                    <div class="coop-card coop-payment-empty">
                        <span class="coop-empty-icon">$</span>
                        <h3>Elegí una inscripción para comenzar</h3>
                        <p>La demo mostrará el socio, su plan y las cuotas importadas sin alterar ningún dato.</p>
                    </div>
                @else
                    @if (session('payment_simulation.confirmed'))
                        <div class="coop-payment-notice" role="status">{{ session('payment_simulation.confirmed') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="coop-payment-errors" role="alert">
                            <strong>No pudimos confirmar el pago:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <article class="coop-card coop-payment-header-card">
                        <div>
                            <p class="coop-eyebrow">Socio seleccionado</p>
                            <h3>{{ $selectedInscripcion->nom_socio ?: 'Socio sin nombre' }}</h3>
                            <p>{{ $selectedInscripcion->cod_socio ?: 'Sin código' }} · Inscripción {{ $selectedInscripcion->id_inscripcion }}</p>
                        </div>
                        <span class="coop-status">{{ $selectedInscripcion->estado_label }}</span>
                    </article>

                    <div class="coop-payment-summary">
                        <article class="coop-summary-tile">
                            <span>Plan</span>
                            <strong>{{ $selectedInscripcion->nom_plan ?: 'Sin plan' }}</strong>
                            <small>{{ $selectedInscripcion->cod_plan ?: '—' }}</small>
                        </article>
                        <article class="coop-summary-tile">
                            <span>Modelo</span>
                            <strong>{{ $selectedInscripcion->nom_modelo ?: 'Sin modelo' }}</strong>
                            <small>{{ $selectedInscripcion->cod_modelo ?: '—' }} · Valor vigente: $ {{ number_format((float) ($selectedInscripcion->val_cuota_modelo ?? 0), 2, ',', '.') }}</small>
                        </article>
                        <article class="coop-summary-tile">
                            <span>Última cuota con pago</span>
                            <strong>{{ $latestPaidCuota?->num_vto ?? '—' }}</strong>
                            <small>{{ $latestPaidCuota?->fec_vto ?? 'Sin pagos reconstruidos' }}</small>
                        </article>
                        <article class="coop-summary-tile is-highlighted">
                            <span>Próxima cuota pendiente</span>
                            <strong>{{ $nextPendingCuota?->num_vto ?? '—' }}</strong>
                            <small>{{ $nextPendingCuota?->saldo_cuota === null ? 'Importe por determinar' : '$ '.number_format((float) $nextPendingCuota->saldo_cuota, 2, ',', '.') }}</small>
                        </article>
                    </div>

                    <article class="coop-card coop-payment-entry">
                        <div class="coop-card-heading">
                            <div>
                                <p class="coop-eyebrow">Datos del pago</p>
                                <h3>Preparar una imputación de prueba</h3>
                                <p>El importe a cuotas y el interdepósito se muestran separados.</p>
                            </div>
                        </div>

                        <form id="payment-form" method="GET" action="{{ route('pagos-socios.index') }}" class="coop-payment-entry-form">
                            @csrf
                            <input type="hidden" name="q" value="{{ $search }}">
                            <input type="hidden" name="inscripcion" value="{{ $selectedInscripcion->id_inscripcion }}">

                            <label for="fecha_pago">Fecha de pago
                                <input id="fecha_pago" name="fecha_pago" type="date" value="{{ $simulatedDate }}">
                            </label>

                            <label for="importe">Importe ficticio
                                <input id="importe" name="importe" type="number" min="0" max="999999999.99" step="0.01"
                                       value="{{ $simulatedAmount > 0 ? number_format($simulatedAmount, 2, '.', '') : '' }}"
                                       placeholder="0,00">
                            </label>

                            <label for="interdeposito">Interdepósito
                                <input id="interdeposito" name="interdeposito" type="number" min="0" max="999999999.99" step="0.01"
                                       value="{{ number_format($interdepositAmount, 2, '.', '') }}">
                            </label>

                            <label for="medio_pago">Medio de pago
                                <select id="medio_pago" name="medio_pago">
                                    <option value="efectivo" @selected($paymentMethod === 'efectivo')>Efectivo</option>
                                    <option value="transferencia" @selected($paymentMethod === 'transferencia')>Transferencia</option>
                                    <option value="deposito" @selected($paymentMethod === 'deposito')>Depósito</option>
                                </select>
                            </label>

                            <input type="hidden" name="desde" value="{{ $periodFrom }}">
                            <input type="hidden" name="hasta" value="{{ $periodTo }}">

                            <button class="coop-button-link" type="submit">Previsualizar imputación</button>
                        </form>

                        @if ($paymentPreview !== null)
                            <div class="coop-simulation-result" role="status">
                                <div>
                                    <span>Total del recibo</span>
                                    <strong>$ {{ number_format($paymentPreview['total_amount'], 2, ',', '.') }}</strong>
                                </div>
                                <div>
                                    <span>Aplicado a cuotas</span>
                                    <strong>$ {{ number_format($paymentPreview['allocated_amount'], 2, ',', '.') }}</strong>
                                </div>
                                @if ($paymentPreview['unallocated_amount'] > 0)
                                    <div>
                                        <span>Importe no asignado</span>
                                        <strong>$ {{ number_format($paymentPreview['unallocated_amount'], 2, ',', '.') }}</strong>
                                    </div>
                                @endif
                                <small>Previsualización ordenada por vencimiento. Todavía no calcula mora automática.</small>
                            </div>
                            <div class="coop-table-wrap" style="margin-top: 1rem">
                                <table class="coop-table">
                                    <thead><tr><th>Cuota</th><th>Administrativo</th><th>Vivienda transitoria</th><th>Construcción</th></tr></thead>
                                    <tbody>
                                    @foreach ($paymentPreview['allocations'] as $allocation)
                                        <tr>
                                            <td>{{ $allocation['num_vto'] ?? $allocation['id_cuota'] }}</td>
                                            @foreach ($allocation['fund_allocations'] as $fundAllocation)
                                                <td>$ {{ number_format($fundAllocation['amount'], 2, ',', '.') }}</td>
                                            @endforeach
                                        </tr>
                                        <tr><td colspan="4"><small>Fórmula histórica: {{ $allocation['formula_name'] }} (ID {{ $allocation['formula_id'] }})</small></td></tr>
                                    @endforeach
                                    @if ($paymentPreview['interdeposit_amount'] > 0)
                                        <tr><td>Interdepósito</td><td>$ {{ number_format($paymentPreview['interdeposit_amount'], 2, ',', '.') }}</td><td>—</td><td>—</td></tr>
                                    @endif
                                    </tbody>
                                </table>
                            </div>
                            <p><a class="coop-text-link" href="{{ route('payment-formula.show') }}">Ver fórmula y prioridades de imputación</a></p>
                        @endif
                    </article>

                    <article class="coop-card">
                        <div class="coop-card-heading">
                            <div>
                                <p class="coop-eyebrow">Orden de imputación</p>
                                <h3>Cuotas operativamente relevantes</h3>
                                <p>Incluye el historial y como máximo la próxima cuota futura; las restantes quedan reservadas para el generador.</p>
                            </div>
                            <a class="coop-text-link" href="{{ route('inscripciones.show', $selectedInscripcion->id_inscripcion) }}">Ver inscripción completa</a>
                        </div>

                        <form method="GET" action="{{ route('pagos-socios.index') }}" class="coop-installment-filter">
                            <input type="hidden" name="q" value="{{ $search }}">
                            <input type="hidden" name="inscripcion" value="{{ $selectedInscripcion->id_inscripcion }}">
                            @if ($simulatedAmount > 0)
                                <input type="hidden" name="fecha_pago" value="{{ $simulatedDate }}">
                                <input type="hidden" name="importe" value="{{ number_format($simulatedAmount, 2, '.', '') }}">
                            @endif
                            <input type="hidden" name="interdeposito" value="{{ number_format($interdepositAmount, 2, '.', '') }}">
                            <input type="hidden" name="medio_pago" value="{{ $paymentMethod }}">
                            @foreach ($selectedCuotaIds as $selectedCuotaId)
                                <input type="hidden" name="cuotas[]" value="{{ $selectedCuotaId }}">
                            @endforeach
                            <label for="desde">Desde
                                <input id="desde" name="desde" type="date" value="{{ $periodFrom }}">
                            </label>
                            <label for="hasta">Hasta
                                <input id="hasta" name="hasta" type="date" value="{{ $periodTo }}">
                            </label>
                            <button class="coop-secondary-button" type="submit">Aplicar período</button>
                        </form>

                        @if ($paginatedCuotas->isEmpty())
                            <p class="coop-empty-state">No hay cuotas generadas dentro de este período.</p>
                        @else
                            <div class="coop-table-wrap">
                                <table class="coop-table">
                                    <thead>
                                    <tr>
                                        <th>Elegir</th>
                                        <th>Orden</th>
                                        <th>Cuota</th>
                                        <th>Vencimiento</th>
                                        <th>Importe conocido</th>
                                        <th>Pagado base</th>
                                        <th>Saldo</th>
                                        <th>Estado</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($paginatedCuotas as $cuota)
                                        <tr>
                                            <td>
                                                <input form="payment-form" type="checkbox" name="cuotas[]" value="{{ $cuota->id_cuota }}"
                                                       @checked(in_array((int) $cuota->id_cuota, $selectedCuotaIds, true))
                                                       @disabled($cuota->saldo_cuota === null || (float) $cuota->saldo_cuota <= 0)
                                                       aria-label="Seleccionar cuota {{ $cuota->num_vto ?? $cuota->id_cuota }}">
                                            </td>
                                            <td>{{ $paginatedCuotas->firstItem() + $loop->index }}</td>
                                            <td><a href="{{ route('cuotas.show', $cuota->id_cuota) }}">{{ $cuota->num_vto ?? $cuota->id_cuota }}</a></td>
                                            <td>{{ $cuota->fec_vto ?? 'Sin fecha' }}</td>
                                            <td>{{ $cuota->importe_cuota === null ? 'Por determinar' : '$ '.number_format((float) $cuota->importe_cuota, 2, ',', '.') }}</td>
                                            <td>$ {{ number_format((float) $cuota->pagado_cuota, 2, ',', '.') }}</td>
                                            <td>{{ $cuota->saldo_cuota === null ? 'Por determinar' : '$ '.number_format((float) $cuota->saldo_cuota, 2, ',', '.') }}</td>
                                            <td><span class="coop-status">{{ $cuota->estado_pago_label }}</span></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($paginatedCuotas->hasPages())
                                <div class="coop-pagination coop-pagination-compact">{{ $paginatedCuotas->onEachSide(1)->links() }}</div>
                            @endif
                        @endif
                    </article>

                    <article class="coop-card coop-payment-actions">
                        <div>
                            <p class="coop-eyebrow">Confirmación de prueba</p>
                            <h3>Generar recibo sin contabilizar</h3>
                            <p>Conserva el recibo en esta sesión. No escribe en Firebird ni en las tablas contables importadas.</p>
                        </div>
                        <div class="coop-action-buttons">
                            @if ($confirmedReceipt !== null && (int) $confirmedReceipt['inscripcion_id'] === (int) $selectedInscripcion->id_inscripcion)
                                <button type="button" class="coop-secondary-button" onclick="window.print()">Imprimir recibo</button>
                            @endif
                            <button form="payment-form" type="submit" class="coop-primary-button"
                                    formaction="{{ route('pagos-socios.confirm') }}" formmethod="POST"
                                    @disabled($paymentPreview === null)>Confirmar pago de prueba</button>
                        </div>
                    </article>

                    @if ($confirmedReceipt !== null && (int) $confirmedReceipt['inscripcion_id'] === (int) $selectedInscripcion->id_inscripcion)
                        <article class="coop-card coop-test-receipt" id="recibo-prueba">
                            <div class="coop-card-heading">
                                <div>
                                    <p class="coop-eyebrow">Recibo de prueba {{ $confirmedReceipt['reference'] }}</p>
                                    <h3>{{ $confirmedReceipt['socio'] }}</h3>
                                    <p>{{ \Carbon\CarbonImmutable::parse($confirmedReceipt['date'])->format('d/m/Y') }} · {{ ucfirst($confirmedReceipt['payment_method']) }}</p>
                                </div>
                                <strong class="coop-receipt-total">$ {{ number_format($confirmedReceipt['total_amount'], 2, ',', '.') }}</strong>
                            </div>
                            <dl class="coop-definition-list">
                                <dt>Aplicado a cuotas</dt><dd>$ {{ number_format($confirmedReceipt['allocated_amount'], 2, ',', '.') }}</dd>
                                <dt>Interdepósito</dt><dd>$ {{ number_format($confirmedReceipt['interdeposit_amount'], 2, ',', '.') }}</dd>
                                <dt>Sin asignar</dt><dd>$ {{ number_format($confirmedReceipt['unallocated_amount'], 2, ',', '.') }}</dd>
                            </dl>
                            <div class="coop-table-wrap">
                                <table class="coop-table">
                                    <thead><tr><th>Cuota</th><th>Vencimiento</th><th>Saldo anterior</th><th>Imputado</th></tr></thead>
                                    <tbody>
                                    @foreach ($confirmedReceipt['allocations'] as $allocation)
                                        <tr>
                                            <td>{{ $allocation['num_vto'] ?? $allocation['id_cuota'] }}</td>
                                            <td>{{ $allocation['fec_vto'] ?? 'Sin fecha' }}</td>
                                            <td>{{ $allocation['known_balance'] === null ? 'Por determinar' : '$ '.number_format($allocation['known_balance'], 2, ',', '.') }}</td>
                                            <td>$ {{ number_format($allocation['amount'], 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    @endif
                @endif
            </div>
        </div>
    </section>
@endsection
