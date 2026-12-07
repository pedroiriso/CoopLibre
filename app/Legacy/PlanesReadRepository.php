<?php

namespace App\Legacy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PlanesReadRepository
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginatePlanes(?string $search, int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->connection->table('PLANES as p')
            ->leftJoin('MODELOS as m', 'm.ID_PLAN', '=', 'p.ID')
            ->leftJoin('INSCRIPCIONES as i', 'i.ID_PLAN', '=', 'p.ID')
            ->select([
                'p.ID as id_plan',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'p.ESTADO as est_plan',
            ])
            ->selectRaw('COUNT(DISTINCT m.ID) as modelos_cantidad')
            ->selectRaw('COUNT(DISTINCT i.ID) as inscripciones_cantidad')
            ->groupBy([
                'p.ID',
                'p.CODIGO',
                'p.NOMBRE',
                'p.ESTADO',
            ]);

        if (is_string($search) && $search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('p.CODIGO', 'like', "%{$search}%")
                    ->orWhere('p.NOMBRE', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderBy('p.CODIGO')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, object>
     */
    public function listPlanOptions(): Collection
    {
        return $this->connection->table('PLANES as p')
            ->select([
                'p.ID as id_plan',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
            ])
            ->orderBy('p.CODIGO')
            ->get();
    }

    public function findPlanById(int $planId): ?object
    {
        $plan = $this->connection->table('PLANES as p')
            ->select([
                'p.ID as id_plan',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'p.FECHA as fec_plan',
                'p.ANIO_INICIO as anio_inicio',
                'p.MES_INICIO as mes_inicio',
                'p.DIA_VTO as dia_vto',
                'p.ESTADO as est_plan',
                'p.OBS1 as obs_plan',
            ])
            ->where('p.ID', $planId)
            ->first();

        if ($plan !== null) {
            $plan->fec_plan = $this->formatDate($plan->fec_plan);
        }

        return $plan;
    }

    /**
     * @return Collection<int, object>
     */
    public function getModelosByPlanId(int $planId): Collection
    {
        return $this->connection->table('MODELOS as m')
            ->select([
                'm.ID as id_modelo',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
                'm.AMBIENTES as ambientes',
                'm.SUPERFICIE as superficie',
                'm.VALOR_CUOTA as valor_cuota',
                'm.ESTADO as est_modelo',
            ])
            ->where('m.ID_PLAN', $planId)
            ->orderBy('m.CODIGO')
            ->get();
    }

    public function getPlanSummaryById(int $planId): object
    {
        return $this->connection->table('INSCRIPCIONES as i')
            ->leftJoin('CUOTAS as c', 'c.ID_INSCRIPCION', '=', 'i.ID')
            ->where('i.ID_PLAN', $planId)
            ->selectRaw('COUNT(DISTINCT i.ID) as inscripciones_cantidad')
            ->selectRaw('COUNT(DISTINCT i.ID_SOCIO) as socios_cantidad')
            ->selectRaw('COUNT(c.ID) as cuotas_cantidad')
            ->first() ?? (object) [
                'inscripciones_cantidad' => 0,
                'socios_cantidad' => 0,
                'cuotas_cantidad' => 0,
            ];
    }

    /**
     * @return Collection<int, object>
     */
    public function getSociosByPlanId(int $planId, int $limit = 20): Collection
    {
        return $this->connection->table('INSCRIPCIONES as i')
            ->join('SOCIOS as s', 's.ID', '=', 'i.ID_SOCIO')
            ->select([
                's.ID as id_socio',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                's.DNI as dni_socio',
                's.ESTADO as est_socio',
            ])
            ->where('i.ID_PLAN', $planId)
            ->groupBy([
                's.ID',
                's.CODIGO',
                's.NOMBRE',
                's.DNI',
                's.ESTADO',
            ])
            ->orderBy('s.CODIGO')
            ->limit($limit)
            ->get();
    }

    private function formatDate(mixed $value): string
    {
        return $value === null ? '—' : Carbon::parse((string) $value)->format('d/m/Y');
    }
}
