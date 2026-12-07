<?php

namespace App\Http\Controllers;

use App\Legacy\PlanesReadRepository;
use App\Legacy\SociosReadRepository;
use App\Writes\SociosWriteRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SociosController extends Controller
{
    public function index(Request $request, SociosReadRepository $sociosReadRepository, PlanesReadRepository $planesReadRepository): View
    {
        $name = trim((string) $request->query('nombre', $request->query('q', '')));
        $dni = trim((string) $request->query('dni', ''));
        $enrollment = trim((string) $request->query('inscripcion', ''));
        $validatedName = mb_substr($name, 0, 100);
        $validatedDni = mb_substr($dni, 0, 20);
        $validatedEnrollment = $enrollment !== '' && filter_var($enrollment, FILTER_VALIDATE_INT) !== false
            ? (int) $enrollment
            : null;
        $selectedPlan = $request->query('plan');
        $validatedPlan = $selectedPlan !== null && filter_var($selectedPlan, FILTER_VALIDATE_INT) !== false
            ? (int) $selectedPlan
            : null;
        $status = in_array($request->query('estado'), ['activos', 'borrados', 'todos'], true)
            ? (string) $request->query('estado')
            : 'activos';
        $withoutEnrollment = $request->boolean('sin_inscripcion');

        if ($withoutEnrollment) {
            $validatedPlan = null;
            $status = 'activos';
        }

        return view('socios.index', [
            'socios' => $sociosReadRepository->paginateSocios(
                $validatedName,
                $validatedDni,
                $validatedEnrollment,
                $validatedPlan,
                $status,
                $withoutEnrollment,
                20,
            ),
            'name' => $validatedName,
            'dni' => $validatedDni,
            'enrollment' => $validatedEnrollment,
            'planes' => $planesReadRepository->listPlanOptions(),
            'selectedPlan' => $validatedPlan,
            'status' => $status,
            'withoutEnrollment' => $withoutEnrollment,
        ]);
    }

    public function show(int $socio, SociosReadRepository $sociosReadRepository): View
    {
        $socioData = $sociosReadRepository->findSocioById($socio);

        abort_if($socioData === null, 404);

        return view('socios.show', [
            'socio' => $socioData,
            'inscripciones' => $sociosReadRepository->getInscripcionesSummaryBySocioId($socio),
            'familiares' => $sociosReadRepository->getFamiliaresBySocioId($socio),
        ]);
    }

    public function create(SociosReadRepository $sociosReadRepository): View
    {
        return view('socios.form', [
            'socio' => null,
            'catalogs' => $sociosReadRepository->formCatalogs(),
        ]);
    }

    public function store(Request $request, SociosWriteRepository $sociosWriteRepository): RedirectResponse
    {
        $data = $this->validateSocio($request);
        $id = $sociosWriteRepository->create($data);

        return redirect()->route('socios.show', $id)->with('status', 'Socio creado correctamente.');
    }

    public function edit(int $socio, SociosReadRepository $sociosReadRepository): View
    {
        $socioData = $sociosReadRepository->findSocioById($socio);
        abort_if($socioData === null, 404);

        return view('socios.form', [
            'socio' => $socioData,
            'catalogs' => $sociosReadRepository->formCatalogs(),
        ]);
    }

    public function update(Request $request, int $socio, SociosReadRepository $sociosReadRepository, SociosWriteRepository $sociosWriteRepository): RedirectResponse
    {
        $currentSocio = $sociosReadRepository->findSocioById($socio);
        abort_if($currentSocio === null, 404);
        $sociosWriteRepository->update($socio, $this->validateSocio($request, $currentSocio));

        return redirect()->route('socios.show', $socio)->with('status', 'Datos del socio actualizados.');
    }

    /** @return array<string, mixed> */
    private function validateSocio(Request $request, ?object $currentSocio = null): array
    {
        $codeRules = ['required', 'string', 'max:10'];
        $dniRules = ['required', 'regex:/^\d{7,8}$/'];

        if ($currentSocio === null || (string) $request->input('codigo') !== (string) $currentSocio->cod_socio) {
            $codeRules[] = Rule::unique('SOCIOS', 'CODIGO');
        }

        if ($currentSocio === null || (string) $request->input('dni') !== (string) $currentSocio->dni_socio) {
            $dniRules[] = Rule::unique('SOCIOS', 'DNI');
        }

        return $request->validate([
            'codigo' => $codeRules,
            'nombre' => ['required', 'string', 'max:40'],
            'dni' => $dniRules,
            'sexo_nacimiento' => ['required', Rule::in(['F', 'M'])],
            'fecha' => ['nullable', 'date'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:50'],
            'email_institucional' => ['nullable', 'email', 'max:50'],
            'domicilio' => ['nullable', 'string', 'max:40'],
            'cp' => ['nullable', 'string', 'max:8'],
            'id_localidad' => ['nullable', 'integer'],
            'id_provincia' => ['nullable', 'integer'],
            'id_regimen' => ['nullable', 'integer'],
            'id_prioridad' => ['required', 'integer'],
            'vto_documentacion' => ['nullable', 'date'],
            'vto_constancia' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:80'],
        ], [
            'codigo.required' => 'Ingresá el código del socio.',
            'codigo.max' => 'El código no puede superar los 10 caracteres.',
            'codigo.unique' => 'Ya existe un socio con ese código.',
            'nombre.required' => 'Ingresá el nombre completo del socio.',
            'nombre.max' => 'El nombre no puede superar los 40 caracteres.',
            'dni.required' => 'Ingresá el DNI del socio.',
            'dni.regex' => 'El DNI debe contener únicamente 7 u 8 números.',
            'dni.unique' => 'Ya existe un socio registrado con ese DNI.',
            'sexo_nacimiento.required' => 'Seleccioná el sexo de nacimiento para calcular el CUIL.',
            'sexo_nacimiento.in' => 'Seleccioná una opción válida para el sexo de nacimiento.',
            '*.date' => 'Ingresá una fecha válida.',
            '*.email' => 'Ingresá una dirección de correo válida.',
            '*.integer' => 'Seleccioná una opción válida.',
            'id_prioridad.required' => 'Seleccioná la prioridad del socio.',
            'telefono.max' => 'El teléfono no puede superar los 30 caracteres.',
            'domicilio.max' => 'El domicilio no puede superar los 40 caracteres.',
            'cp.max' => 'El código postal no puede superar los 8 caracteres.',
            'observaciones.max' => 'Las observaciones no pueden superar los 80 caracteres.',
        ]);
    }
}
