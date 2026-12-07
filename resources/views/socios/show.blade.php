@extends('layouts.app')

@section('title', 'Ficha de socio · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('socios.index') }}">Socios</a>
    <span>/</span>
    <span>Ficha</span>
@endsection

@section('content')
    <section>
        <div class="coop-card-heading">
            <h2 class="coop-section-title">Ficha del socio</h2>
            <a class="coop-button-link" href="{{ route('socios.edit', $socio->id_socio) }}">Editar datos</a>
        </div>

        @if (session('status'))
            <p class="coop-success-message">{{ session('status') }}</p>
        @endif

        <div class="coop-details-grid">
            <article class="coop-card">
                <h3>Datos generales</h3>
                <dl class="coop-definition-list">
                    <dt>Código</dt>
                    <dd>{{ $socio->cod_socio ?: '—' }}</dd>
                    <dt>Nombre</dt>
                    <dd>{{ $socio->nom_socio }}</dd>
                    <dt>DNI</dt>
                    <dd>{{ $socio->dni_socio ?: '—' }}</dd>
                    <dt>CUIL</dt>
                    <dd>{{ $socio->cuil_socio ?: '—' }}</dd>
                    <dt>Sexo de nacimiento</dt>
                    <dd>{{ $socio->sexo_nacimiento === 'F' ? 'Femenino' : ($socio->sexo_nacimiento === 'M' ? 'Masculino' : '—') }}</dd>
                    <dt>Estado</dt>
                    <dd><span class="coop-status">{{ \App\Support\LegacyStateLabel::socio($socio->est_socio) }}</span></dd>
                    <dt>Fecha del socio</dt>
                    <dd>{{ $socio->fec_socio }}</dd>
                    <dt>Fecha de carga</dt>
                    <dd>{{ $socio->fec_alta }}</dd>
                    <dt>Teléfono</dt>
                    <dd>{{ $socio->tel_socio ?: '—' }}</dd>
                    <dt>Email</dt>
                    <dd>{{ $socio->mail_socio ?: '—' }}</dd>
                    <dt>Email institucional</dt>
                    <dd>{{ $socio->mail_institucional ?: '—' }}</dd>
                    <dt>Dirección</dt>
                    <dd>{{ $socio->dir_socio ?: '—' }}</dd>
                    <dt>Código postal</dt>
                    <dd>{{ $socio->cp_socio ?: '—' }}</dd>
                    <dt>Localidad</dt>
                    <dd>{{ $socio->localidad ?: ($socio->id_localidad ? 'ID '.$socio->id_localidad : '—') }}</dd>
                    <dt>Provincia</dt>
                    <dd>{{ $socio->provincia ?: ($socio->id_provincia ? 'ID '.$socio->id_provincia : '—') }}</dd>
                    <dt>Régimen</dt>
                    <dd>{{ $socio->regimen ?: ($socio->id_regimen ? 'ID '.$socio->id_regimen : '—') }}</dd>
                    <dt>Prioridad</dt>
                    <dd>{{ $socio->prioridad ?: ($socio->id_prioridad ? 'ID '.$socio->id_prioridad : '—') }}</dd>
                    <dt>Vencimiento documentación</dt>
                    <dd>{{ $socio->fec_vto_documentacion }}</dd>
                    <dt>Vencimiento constancia</dt>
                    <dd>{{ $socio->fec_vto_constancia }}</dd>
                    <dt>Observaciones</dt>
                    <dd>{{ $socio->observaciones ?: '—' }}</dd>
                </dl>
            </article>
        </div>

        <h3 class="coop-subtitle">Familiares</h3>

        @if ($familiares->isEmpty())
            <p class="coop-empty-state">Este socio no tiene familiares activos vinculados.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>DNI</th>
                        <th>Fecha de nacimiento</th>
                        <th>Vínculo</th>
                        <th>Observaciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($familiares as $familiar)
                        <tr>
                            <td>{{ $familiar->nom_familiar ?: 'Sin nombre' }}</td>
                            <td>{{ $familiar->dni_familiar ?: '—' }}</td>
                            <td>{{ $familiar->fec_nacimiento }}</td>
                            <td>{{ $familiar->tipo_familiar ?: 'Tipo '.$familiar->id_tipo_familiar }}</td>
                            <td>{{ $familiar->observaciones ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="coop-subtitle">Inscripciones y resumen de cuotas</h3>

        @if ($inscripciones->isEmpty())
            <p class="coop-empty-state">Este socio no tiene inscripciones vinculadas.</p>
        @else
            <div class="coop-table-wrap">
                <table class="coop-table">
                    <thead>
                    <tr>
                        <th>ID inscripción</th>
                        <th>Plan</th>
                        <th>Modelo</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Cantidad cuotas</th>
                        <th>Suma referencia</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($inscripciones as $inscripcion)
                        <tr>
                            <td><a href="{{ route('inscripciones.show', $inscripcion->id_inscripcion) }}">{{ $inscripcion->id_inscripcion }}</a></td>
                            <td>
                                @if ((int) $inscripcion->id_plan !== 0)
                                    <a href="{{ route('planes.show', $inscripcion->id_plan) }}">{{ ($inscripcion->cod_plan ?: '—') }} · {{ ($inscripcion->nom_plan ?: 'Sin plan') }}</a>
                                @else
                                    Sin plan
                                @endif
                            </td>
                            <td>
                                @if ((int) $inscripcion->id_modelo !== 0 && $inscripcion->nom_modelo !== null)
                                    {{ ($inscripcion->cod_modelo ?: '—') }} · {{ $inscripcion->nom_modelo }}
                                @else
                                    Sin modelo
                                @endif
                            </td>
                            <td>{{ $inscripcion->fec_inscripcion }}</td>
                            <td><span class="coop-status">{{ \App\Support\LegacyStateLabel::inscripcion($inscripcion->est_inscripcion) }}</span></td>
                            <td>{{ $inscripcion->cuotas_cantidad }}</td>
                            <td>{{ number_format((float) $inscripcion->cuotas_total_ref, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
