<?php

namespace App\Legacy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SociosReadRepository
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateSocios(
        ?string $name,
        ?string $dni = null,
        ?int $enrollment = null,
        ?int $planId = null,
        string $status = 'activos',
        bool $withoutEnrollment = false,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $query = $this->connection->table('SOCIOS as s')
            ->where('s.ID', '<>', 0)
            ->select([
                's.ID as id_socio',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                's.DNI as dni_socio',
                's.CUIL as cuil_socio',
                's.CUIL_PREFIJO as cuil_prefijo',
                's.SEXO_NACIMIENTO as sexo_nacimiento',
                's.ESTADO as est_socio',
                's.SIS_FECHA_ALTA as fec_alta',
            ]);

        if (is_string($name) && $name !== '') {
            $query->where('s.NOMBRE', 'like', "%{$name}%");
        }

        if (is_string($dni) && $dni !== '') {
            $query->where('s.DNI', 'like', "%{$dni}%");
        }

        if ($enrollment !== null) {
            $query->whereExists(function ($builder) use ($enrollment): void {
                $builder
                    ->selectRaw('1')
                    ->from('INSCRIPCIONES as i')
                    ->whereColumn('i.ID_SOCIO', 's.ID')
                    ->where('i.ID', '<>', 0)
                    ->where('i.ID', $enrollment);
            });
        }

        if ($status === 'activos') {
            $query->where('s.ESTADO', 1);
        } elseif ($status === 'borrados') {
            $query->where('s.ESTADO', 0);
        }

        if ($withoutEnrollment) {
            $query->whereNotExists(function ($builder): void {
                $builder
                    ->selectRaw('1')
                    ->from('INSCRIPCIONES as i')
                    ->whereColumn('i.ID_SOCIO', 's.ID')
                    ->where('i.ID', '<>', 0);
            });
        } elseif ($planId !== null) {
            $query->whereExists(function ($builder) use ($planId): void {
                $builder
                    ->selectRaw('1')
                    ->from('INSCRIPCIONES as i')
                    ->whereColumn('i.ID_SOCIO', 's.ID')
                    ->where('i.ID', '<>', 0)
                    ->where('i.ID_PLAN', $planId);
            });
        }

        return $query
            ->orderBy('s.NOMBRE')
            ->orderBy('s.ID')
            ->paginate($perPage)
            ->through(function (object $socio): object {
                $socio->fec_alta = $this->formatDate($socio->fec_alta);

                return $socio;
            })
            ->withQueryString();
    }

    public function findSocioById(int $socioId): ?object
    {
        if ($socioId === 0) {
            return null;
        }

        $socio = $this->connection->table('SOCIOS as s')
            ->leftJoin('LOC as l', 'l.ID', '=', 's.ID_LOC')
            ->leftJoin('PCIA as p', 'p.ID', '=', 's.ID_PCIA')
            ->leftJoin('REGIMENES as r', 'r.ID', '=', 's.ID_REGIMEN')
            ->leftJoin('T_PRIORIDADES as pr', 'pr.ID', '=', 's.ID_PRIORIDAD')
            ->select([
                's.ID as id_socio',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                's.DNI as dni_socio',
                's.CUIL as cuil_socio',
                's.CUIL_PREFIJO as cuil_prefijo',
                's.SEXO_NACIMIENTO as sexo_nacimiento',
                's.ESTADO as est_socio',
                's.SIS_FECHA_ALTA as fec_alta',
                's.TELEFONO1 as tel_socio',
                's.EMAIL1 as mail_socio',
                's.DOMICILIO as dir_socio',
                's.CP as cp_socio',
                's.OBS1 as observaciones',
                's.FECHA as fec_socio',
                's.VTO_DOC as fec_vto_documentacion',
                's.VTO_CONST as fec_vto_constancia',
                's.EMAIL_INST as mail_institucional',
                's.ID_LOC as id_localidad',
                'l.NOMBRE as localidad',
                's.ID_PCIA as id_provincia',
                'p.NOMBRE as provincia',
                's.ID_REGIMEN as id_regimen',
                'r.NOMBRE as regimen',
                's.ID_PRIORIDAD as id_prioridad',
                'pr.NOMBRE as prioridad',
            ])
            ->where('s.ID', $socioId)
            ->first();

        if ($socio !== null) {
            $socio->fec_socio_input = $this->formatDateInput($socio->fec_socio);
            $socio->fec_vto_documentacion_input = $this->formatDateInput($socio->fec_vto_documentacion);
            $socio->fec_vto_constancia_input = $this->formatDateInput($socio->fec_vto_constancia);
            $socio->fec_alta = $this->formatDate($socio->fec_alta);
            $socio->fec_socio = $this->formatDate($socio->fec_socio);
            $socio->fec_vto_documentacion = $this->formatDate($socio->fec_vto_documentacion);
            $socio->fec_vto_constancia = $this->formatDate($socio->fec_vto_constancia);
        }

        return $socio;
    }

    private function formatDateInput(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, Collection<int, object>> */
    public function formCatalogs(): array
    {
        return [
            'localidades' => $this->catalog('LOC'),
            'provincias' => $this->catalog('PCIA'),
            'regimenes' => $this->catalog('REGIMENES'),
            'prioridades' => $this->catalog('T_PRIORIDADES'),
        ];
    }

    /** @return Collection<int, object> */
    private function catalog(string $table): Collection
    {
        return $this->connection->table($table)->select(['ID as id', 'NOMBRE as nombre'])->orderBy('NOMBRE')->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function getInscripcionesSummaryBySocioId(int $socioId): Collection
    {
        return $this->connection->table('INSCRIPCIONES as i')
            ->leftJoin('PLANES as p', 'p.ID', '=', 'i.ID_PLAN')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->leftJoin('CUOTAS as c', 'c.ID_INSCRIPCION', '=', 'i.ID')
            ->select([
                'i.ID as id_inscripcion',
                'i.ID_PLAN as id_plan',
                'i.ID_MODELO as id_modelo',
                'i.FECHA as fec_inscripcion',
                'i.ESTADO as est_inscripcion',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
            ])
            ->selectRaw('COUNT(c.ID) as cuotas_cantidad')
            ->selectRaw('COALESCE(SUM(c.VAL_CUOTA_REF), 0) as cuotas_total_ref')
            ->where('i.ID_SOCIO', $socioId)
            ->where('i.ID', '<>', 0)
            ->groupBy([
                'i.ID',
                'i.ID_PLAN',
                'i.ID_MODELO',
                'i.FECHA',
                'i.ESTADO',
                'p.CODIGO',
                'p.NOMBRE',
                'm.CODIGO',
                'm.NOMBRE',
            ])
            ->orderByRaw('CASE i.ESTADO WHEN 1 THEN 0 WHEN 2 THEN 1 WHEN 3 THEN 2 WHEN 0 THEN 3 ELSE 4 END')
            ->orderBy('i.ID', 'desc')
            ->get()
            ->map(function (object $inscripcion): object {
                $inscripcion->fec_inscripcion = $this->formatDate($inscripcion->fec_inscripcion);

                return $inscripcion;
            });
    }

    /**
     * @return Collection<int, object>
     */
    public function getFamiliaresBySocioId(int $socioId): Collection
    {
        return $this->connection->table('SOCIOS_FAMILIARES as sf')
            ->leftJoin('T_FAMILIAR as tf', 'tf.ID', '=', 'sf.T_FAMILIAR')
            ->select([
                'sf.ID as id_familiar',
                'sf.NOMBRE as nom_familiar',
                'sf.DNI as dni_familiar',
                'sf.FECHA_NAC as fec_nacimiento',
                'sf.OBS1 as observaciones',
                'sf.T_FAMILIAR as id_tipo_familiar',
                'tf.NOMBRE as tipo_familiar',
            ])
            ->where('sf.ID_SOCIO', $socioId)
            ->where('sf.ESTADO', 1)
            ->orderBy('sf.NOMBRE')
            ->orderBy('sf.ID')
            ->get()
            ->map(function (object $familiar): object {
                $familiar->fec_nacimiento = $this->formatDate($familiar->fec_nacimiento);

                return $familiar;
            });
    }

    /**
     * @return array{socios:int,inscripciones:int,cuotas:int}
     */
    public function getDashboardMetrics(): array
    {
        return [
            'socios' => (int) $this->connection->table('SOCIOS')->count('ID'),
            'inscripciones' => (int) $this->connection->table('INSCRIPCIONES')->count('ID'),
            'cuotas' => (int) $this->connection->table('CUOTAS')->count('ID'),
        ];
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '—';
        }

        try {
            return Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable) {
            return '—';
        }
    }
}
