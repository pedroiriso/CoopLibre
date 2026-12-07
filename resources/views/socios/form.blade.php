@extends('layouts.app')

@section('title', ($socio ? 'Editar' : 'Nuevo').' socio · Coopteba Web')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a><span>/</span>
    <a href="{{ route('socios.index') }}">Socios</a><span>/</span>
    <span>{{ $socio ? 'Editar' : 'Nuevo' }}</span>
@endsection

@section('content')
    <section>
        <p class="coop-eyebrow">ABM de socios</p>
        <h2 class="coop-section-title">{{ $socio ? 'Editar datos del socio' : 'Registrar un nuevo socio' }}</h2>
        <p class="coop-form-help">Este formulario actualiza únicamente la copia local de trabajo.</p>

        @if ($errors->any())
            <div class="coop-error-message" role="alert">
                <strong>Revisá los datos indicados.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form class="coop-card coop-member-form" method="POST" action="{{ $socio ? route('socios.update', $socio->id_socio) : route('socios.store') }}">
            @csrf
            @if ($socio) @method('PUT') @endif

            <fieldset>
                <legend>Identificación</legend>
                <label>Código <input name="codigo" value="{{ old('codigo', $socio?->cod_socio) }}" maxlength="10" required></label>
                <label>Nombre completo <input name="nombre" value="{{ old('nombre', $socio?->nom_socio) }}" maxlength="40" required></label>
                <label>DNI <input id="dni" name="dni" value="{{ old('dni', $socio?->dni_socio) }}" maxlength="8" inputmode="numeric" pattern="[0-9]{7,8}" required></label>
                <label>Sexo de nacimiento
                    <select id="sexo-nacimiento" name="sexo_nacimiento" required>
                        <option value="">Seleccionar</option>
                        <option value="F" @selected(old('sexo_nacimiento', $socio?->sexo_nacimiento) === 'F')>Femenino</option>
                        <option value="M" @selected(old('sexo_nacimiento', $socio?->sexo_nacimiento) === 'M')>Masculino</option>
                    </select>
                </label>
                <label>CUIL calculado
                    <input id="cuil-preview" value="{{ old('cuil', $socio?->cuil_socio) }}" readonly aria-describedby="cuil-help" placeholder="Se completa automáticamente">
                    <small id="cuil-help">Cálculo orientativo. Verificá el resultado contra la constancia oficial de ANSES.</small>
                </label>
                <label>Fecha del socio <input name="fecha" type="date" value="{{ old('fecha', $socio?->fec_socio_input) }}"></label>
                <label>Prioridad
                    <select name="id_prioridad" required>
                        <option value="">Seleccionar</option>
                        @foreach ($catalogs['prioridades'] as $item)<option value="{{ $item->id }}" @selected((string) old('id_prioridad', $socio?->id_prioridad) === (string) $item->id)>{{ $item->nombre }}</option>@endforeach
                    </select>
                </label>
            </fieldset>

            <fieldset>
                <legend>Contacto y domicilio</legend>
                <label>Teléfono <input name="telefono" value="{{ old('telefono', $socio?->tel_socio) }}" maxlength="30"></label>
                <label>Email <input name="email" type="email" value="{{ old('email', $socio?->mail_socio) }}" maxlength="50"></label>
                <label>Email institucional <input name="email_institucional" type="email" value="{{ old('email_institucional', $socio?->mail_institucional) }}" maxlength="50"></label>
                <label>Domicilio <input name="domicilio" value="{{ old('domicilio', $socio?->dir_socio) }}" maxlength="40"></label>
                <label>Código postal <input name="cp" value="{{ old('cp', $socio?->cp_socio) }}" maxlength="8"></label>
                @foreach ([['id_localidad', 'Localidad', 'localidades', $socio?->id_localidad], ['id_provincia', 'Provincia', 'provincias', $socio?->id_provincia], ['id_regimen', 'Régimen', 'regimenes', $socio?->id_regimen]] as [$name, $label, $catalog, $selected])
                    <label>{{ $label }}
                        <select name="{{ $name }}"><option value="">Sin especificar</option>
                            @foreach ($catalogs[$catalog] as $item)<option value="{{ $item->id }}" @selected((string) old($name, $selected) === (string) $item->id)>{{ $item->nombre }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
            </fieldset>

            <fieldset>
                <legend>Documentación y observaciones</legend>
                <label>Vencimiento documentación <input name="vto_documentacion" type="date" value="{{ old('vto_documentacion', $socio?->fec_vto_documentacion_input) }}"></label>
                <label>Vencimiento constancia <input name="vto_constancia" type="date" value="{{ old('vto_constancia', $socio?->fec_vto_constancia_input) }}"></label>
                <label class="coop-form-wide">Observaciones <textarea name="observaciones" maxlength="80" rows="3">{{ old('observaciones', $socio?->observaciones) }}</textarea></label>
            </fieldset>

            <div class="coop-action-buttons">
                <button class="coop-primary-button" type="submit">{{ $socio ? 'Guardar cambios' : 'Crear socio' }}</button>
                <a class="coop-secondary-button" href="{{ $socio ? route('socios.show', $socio->id_socio) : route('socios.index') }}">Cancelar</a>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const dni = document.getElementById('dni');
            const birthSex = document.getElementById('sexo-nacimiento');
            const preview = document.getElementById('cuil-preview');
            const weights = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

            const refreshCuil = () => {
                const digits = dni.value.replace(/\D/g, '');
                if (!/^[0-9]{7,8}$/.test(digits) || !['F', 'M'].includes(birthSex.value)) {
                    preview.value = '';
                    return;
                }

                const paddedDni = digits.padStart(8, '0');
                let prefix = birthSex.value === 'F' ? '27' : '20';
                const base = prefix + paddedDni;
                const sum = [...base].reduce((total, digit, index) => total + Number(digit) * weights[index], 0);
                const remainder = 11 - (sum % 11);
                let checkDigit;
                if (remainder === 10) {
                    prefix = '23';
                    checkDigit = birthSex.value === 'F' ? 4 : 9;
                } else {
                    checkDigit = remainder === 11 ? 0 : remainder;
                }
                preview.value = `${prefix}-${paddedDni}-${checkDigit}`;
            };

            dni.addEventListener('input', refreshCuil);
            birthSex.addEventListener('change', refreshCuil);
            refreshCuil();
        })();
    </script>
@endsection
