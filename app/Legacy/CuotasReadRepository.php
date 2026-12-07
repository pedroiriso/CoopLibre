<?php

namespace App\Legacy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CuotasReadRepository
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateCuotas(
        ?string $search,
        ?int $planId = null,
        ?int $estado = null,
        string $dateField = 'vencimiento',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $perPage = 50,
    ): LengthAwarePaginator {
        $today = Carbon::today()->toDateString();
        $valorHistorico = $this->valorHistoricoSubquery($today);
        $valorBaseActivo = $this->valorBaseActivoSubquery();
        $valorComponentesActivos = $this->valorComponentesActivosSubquery();
        $query = $this->connection->table('CUOTAS as c')
            ->leftJoin('INSCRIPCIONES as i', 'i.ID', '=', 'c.ID_INSCRIPCION')
            ->leftJoin('SOCIOS as s', 's.ID', '=', 'i.ID_SOCIO')
            ->leftJoin('PLANES as p', 'p.ID', '=', 'i.ID_PLAN')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->leftJoin('VTO_CUOTAS as v', 'v.ID', '=', 'c.ID_VTO')
            ->select([
                'c.ID as id_cuota',
                'c.ID_INSCRIPCION as id_inscripcion',
                'c.ESTADO as est_cuota',
                'c.VAL_CUOTA_REF as val_cuota_ref',
                'v.NUMERO as num_vto',
                'v.FECHA_VTO as fec_vto',
                'i.ID_SOCIO as id_socio',
                'i.ID_PLAN as id_plan',
                'i.ID_MODELO as id_modelo',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                's.DNI as dni_socio',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
                'm.VALOR_CUOTA as val_cuota_modelo',
            ])
            ->selectSub($valorBaseActivo, 'val_cuota_base_activa')
            ->selectSub($valorComponentesActivos, 'val_componentes_activos')
            ->selectSub($valorHistorico, 'val_cuota_historico');

        if (is_string($search) && $search !== '') {
            $query->where(function ($builder) use ($search): void {
                if (ctype_digit($search)) {
                    $builder
                        ->where('c.ID', (int) $search)
                        ->orWhere('c.ID_INSCRIPCION', (int) $search)
                        ->orWhere('s.CODIGO', $search)
                        ->orWhere('s.DNI', $search);

                    return;
                }

                $builder
                    ->where('s.CODIGO', 'like', "%{$search}%")
                    ->orWhere('s.NOMBRE', 'like', "%{$search}%")
                    ->orWhere('s.DNI', 'like', "%{$search}%")
                    ->orWhere('p.CODIGO', 'like', "%{$search}%")
                    ->orWhere('p.NOMBRE', 'like', "%{$search}%")
                    ->orWhere('m.CODIGO', 'like', "%{$search}%")
                    ->orWhere('m.NOMBRE', 'like', "%{$search}%");
            });
        }

        if ($planId !== null) {
            $query->where('i.ID_PLAN', $planId);
        }

        if ($estado !== null) {
            $query->where('c.ESTADO', $estado);
        }

        if ($dateField === 'imputacion' && ($dateFrom !== null || $dateTo !== null)) {
            $query->whereExists(function ($builder) use ($dateFrom, $dateTo): void {
                $builder->selectRaw('1')
                    ->from('VAL_PUROS as vp_fecha')
                    ->join('OPERACIONES as o_fecha', 'o_fecha.ID_VAL_PURO', '=', 'vp_fecha.ID')
                    ->join('PAGOS as p_fecha', 'p_fecha.ID', '=', 'o_fecha.ID_PAGO')
                    ->whereColumn('vp_fecha.ID_CUOTA', 'c.ID')
                    ->where('o_fecha.ESTADO', 1)
                    ->where('p_fecha.ESTADO', 1)
                    ->when($dateFrom !== null, fn ($q) => $q->whereDate('o_fecha.FECHA', '>=', $dateFrom))
                    ->when($dateTo !== null, fn ($q) => $q->whereDate('o_fecha.FECHA', '<=', $dateTo));
            });
        } else {
            $query
                ->when($dateFrom !== null, fn ($q) => $q->whereDate('v.FECHA_VTO', '>=', $dateFrom))
                ->when($dateTo !== null, fn ($q) => $q->whereDate('v.FECHA_VTO', '<=', $dateTo));
        }

        $paginator = $query
            ->orderByDesc('c.ID')
            ->paginate($perPage)
            ->through(function (object $cuota): object {
                $cuota->importe_cuota = $this->resolveImporteCuota($cuota);
                $cuota->fec_vto = $this->formatDate($cuota->fec_vto);

                return $cuota;
            });

        $this->hydratePaymentBreakdown($paginator->getCollection());

        return $paginator->withQueryString();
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

    /**
     * @return Collection<int, object>
     */
    public function listEstadoOptions(): Collection
    {
        return $this->connection->table('CUOTAS as c')
            ->select('c.ESTADO as est_cuota')
            ->whereNotNull('c.ESTADO')
            ->distinct()
            ->orderBy('c.ESTADO')
            ->get();
    }

    public function findCuotaById(int $cuotaId): ?object
    {
        $today = Carbon::today()->toDateString();
        $valorHistorico = $this->valorHistoricoSubquery($today);
        $valorBaseActivo = $this->valorBaseActivoSubquery();
        $valorComponentesActivos = $this->valorComponentesActivosSubquery();
        $cuota = $this->connection->table('CUOTAS as c')
            ->leftJoin('INSCRIPCIONES as i', 'i.ID', '=', 'c.ID_INSCRIPCION')
            ->leftJoin('SOCIOS as s', 's.ID', '=', 'i.ID_SOCIO')
            ->leftJoin('PLANES as p', 'p.ID', '=', 'i.ID_PLAN')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->leftJoin('VTO_CUOTAS as v', 'v.ID', '=', 'c.ID_VTO')
            ->leftJoin('FORMULAS as formula', 'formula.ID', '=', 'v.ID_FORMULA')
            ->select([
                'c.ID as id_cuota',
                'c.ID_INSCRIPCION as id_inscripcion',
                'c.ID_VTO as id_vto',
                'c.ID_T_MORA as id_t_mora',
                'c.VAL_CUOTA_REF as val_cuota_ref',
                'c.ESTADO as est_cuota',
                'v.NUMERO as num_vto',
                'v.FECHA_VTO as fec_vto',
                'v.ID_FORMULA as id_formula',
                'formula.NOMBRE as nom_formula',
                'c.SIS_FECHA_ALTA as sis_fecha_alta',
                'c.SIS_FECHA_MOD as sis_fecha_mod',
                'c.SIS_FECHA_BAJA as sis_fecha_baja',
                'i.ID_SOCIO as id_socio',
                'i.ID_PLAN as id_plan',
                'i.ID_MODELO as id_modelo',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
                'm.VALOR_CUOTA as val_cuota_modelo',
            ])
            ->selectSub($valorBaseActivo, 'val_cuota_base_activa')
            ->selectSub($valorComponentesActivos, 'val_componentes_activos')
            ->selectSub($valorHistorico, 'val_cuota_historico')
            ->where('c.ID', $cuotaId)
            ->first();

        if ($cuota === null) {
            return null;
        }

        $cuota->sis_fecha_alta = $this->formatDateTime($cuota->sis_fecha_alta);
        $cuota->sis_fecha_mod = $this->formatDateTime($cuota->sis_fecha_mod);
        $cuota->sis_fecha_baja = $this->formatDateTime($cuota->sis_fecha_baja);
        $cuota->importe_cuota = $this->resolveImporteCuota($cuota);
        $cuota->fec_vto = $this->formatDate($cuota->fec_vto);
        $this->hydratePaymentBreakdown(collect([$cuota]));
        $this->hydrateComponentBreakdown($cuota);

        return $cuota;
    }

    private function formatDateTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return Carbon::parse((string) $value)->format('d/m/Y H:i:s');
    }

    private function formatDate(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : Carbon::parse((string) $value)->format('d/m/Y');
    }

    private function valorHistoricoSubquery(string $today): Builder
    {
        return $this->connection->table('VALOR_CUOTA as vc')
            ->select('vc.VALOR')
            ->whereColumn('vc.ID_PLAN', 'i.ID_PLAN')
            ->whereColumn('vc.ID_MODELO', 'i.ID_MODELO')
            ->whereRaw(
                'vc.FECHA <= CASE WHEN v.FECHA_VTO IS NOT NULL AND v.FECHA_VTO <= ? THEN v.FECHA_VTO ELSE ? END',
                [$today, $today],
            )
            ->orderByDesc('vc.FECHA')
            ->orderByDesc('vc.ID')
            ->limit(1);
    }

    private function resolveImporteCuota(object $cuota): mixed
    {
        if ($cuota->val_componentes_activos !== null && (float) $cuota->val_componentes_activos > 0) {
            return $cuota->val_componentes_activos;
        }

        if ($cuota->val_cuota_base_activa !== null && (float) $cuota->val_cuota_base_activa > 0) {
            return $cuota->val_cuota_base_activa;
        }

        if ($cuota->val_cuota_ref !== null && (float) $cuota->val_cuota_ref > 0) {
            return $cuota->val_cuota_ref;
        }

        return null;
    }

    private function valorBaseActivoSubquery(): Builder
    {
        return $this->connection->table('VAL_PUROS as vp_base')
            ->join('T_VAL_PUROS as tvp_base', 'tvp_base.ID', '=', 'vp_base.ID_T_VAL_PUROS')
            ->select('vp_base.VALOR')
            ->whereColumn('vp_base.ID_CUOTA', 'c.ID')
            ->where('tvp_base.NOMBRE', 'Cuota Base')
            ->where('vp_base.ESTADO', 1)
            ->orderByDesc('vp_base.ID')
            ->limit(1);
    }

    private function valorComponentesActivosSubquery(): Builder
    {
        return $this->connection->table('VAL_PUROS as vp_total')
            ->selectRaw('SUM(vp_total.VALOR)')
            ->whereColumn('vp_total.ID_CUOTA', 'c.ID')
            ->where('vp_total.ESTADO', 1);
    }

    /** @param Collection<int, object> $cuotas */
    private function hydratePaymentBreakdown(Collection $cuotas): void
    {
        $cuotaIds = $cuotas->pluck('id_cuota')->filter()->values();
        foreach ($cuotas as $cuota) {
            $cuota->pagado_cuota = 0.0;
            $cuota->pagado_interdeposito = 0.0;
            $cuota->pagado_otros = 0.0;
            $cuota->pagado_total = 0.0;
            $cuota->primera_imputacion = null;
            $cuota->ultima_imputacion = null;
            $cuota->pagos_aplicados = 0;
            $cuota->estado_valorizacion_label = $cuota->importe_cuota === null
                ? 'Programada sin valor'
                : 'Valorizada';
        }
        $pagosPorCuota = [];

        if ($cuotaIds->isNotEmpty()) {
            $operaciones = $this->connection->table('OPERACIONES as o')
                ->join('PAGOS as pago', 'pago.ID', '=', 'o.ID_PAGO')
                ->join('VAL_PUROS as vp', 'vp.ID', '=', 'o.ID_VAL_PURO')
                ->leftJoin('T_VAL_PUROS as tvp', 'tvp.ID', '=', 'vp.ID_T_VAL_PUROS')
                ->whereIn('vp.ID_CUOTA', $cuotaIds->all())
                ->where('pago.ESTADO', 1)
                ->where('o.ESTADO', 1)
                ->select([
                    'o.ID_PAGO as id_pago',
                    'o.ID_VAL_PURO as id_val_puro',
                    'o.ID_FONDO as id_fondo',
                    'o.IMPORTE as importe',
                    'o.FECHA as fecha_imputacion',
                    'vp.ID_CUOTA as id_cuota',
                    'tvp.NOMBRE as tipo_valor',
                ])
                ->get();

            $porId = $cuotas->keyBy('id_cuota');
            foreach ($operaciones as $operacion) {
                $cuota = $porId->get($operacion->id_cuota);
                if ($cuota === null) {
                    continue;
                }

                $importe = (float) ($operacion->importe ?? 0);
                $cuota->pagado_total += $importe;
                $pagosPorCuota[$operacion->id_cuota][$operacion->id_pago] = true;
                if ($operacion->fecha_imputacion !== null) {
                    $fecha = (string) $operacion->fecha_imputacion;
                    $cuota->primera_imputacion = $cuota->primera_imputacion === null
                        ? $fecha
                        : min($cuota->primera_imputacion, $fecha);
                    $cuota->ultima_imputacion = $cuota->ultima_imputacion === null
                        ? $fecha
                        : max($cuota->ultima_imputacion, $fecha);
                }
                if (in_array($operacion->tipo_valor, ['Cuota Base', 'Cuota Base Congelada'], true)) {
                    $cuota->pagado_cuota += $importe;
                } elseif ($operacion->tipo_valor === 'Interdeposito') {
                    $cuota->pagado_interdeposito += $importe;
                } else {
                    $cuota->pagado_otros += $importe;
                }
            }
        }

        foreach ($cuotas as $cuota) {
            $cuota->pagos_aplicados = count($pagosPorCuota[$cuota->id_cuota] ?? []);
            $cuota->primera_imputacion = $this->formatDate($cuota->primera_imputacion);
            $cuota->ultima_imputacion = $this->formatDate($cuota->ultima_imputacion);
            $cuota->saldo_cuota = $cuota->importe_cuota === null
                ? null
                : max(0.0, (float) $cuota->importe_cuota - $cuota->pagado_total);
            $cuota->estado_pago_label = $cuota->importe_cuota === null
                ? 'Programada sin valor'
                : ($cuota->pagado_total <= 0
                    ? 'Pendiente'
                    : (($cuota->saldo_cuota ?? 0) <= 0.01 ? 'Pagada' : 'Parcial'));
        }
    }

    private function hydrateComponentBreakdown(object $cuota): void
    {
        $rows = $this->connection->table('VAL_PUROS as vp')
            ->leftJoin('T_VAL_PUROS as tvp', 'tvp.ID', '=', 'vp.ID_T_VAL_PUROS')
            ->leftJoin('OPERACIONES as o', function ($join): void {
                $join->on('o.ID_VAL_PURO', '=', 'vp.ID')
                    ->where('o.ESTADO', 1);
            })
            ->leftJoin('PAGOS as pago', function ($join): void {
                $join->on('pago.ID', '=', 'o.ID_PAGO')
                    ->where('pago.ESTADO', 1);
            })
            ->leftJoin('FONDOS as fondo', 'fondo.ID', '=', 'o.ID_FONDO')
            ->where('vp.ID_CUOTA', $cuota->id_cuota)
            ->where('vp.ESTADO', 1)
            ->select([
                'vp.ID as id_val_puro',
                'tvp.NOMBRE as tipo_valor',
                'vp.VALOR as valor',
                'vp.OBS1 as observacion_valor',
                'vp.FECHA as fecha_valor',
                'vp.ID_USUARIO as id_usuario_valor',
                'vp.ESTADO as estado_valor',
                'o.ID as id_operacion',
                'o.IMPORTE as importe_imputado',
                'o.FECHA as fecha_imputacion',
                'o.OBS1 as observacion_operacion',
                'o.ID_USUARIO as id_usuario_operacion',
                'o.ID_FONDO as id_fondo',
                'fondo.NOMBRE as nom_fondo',
                'pago.ID as id_pago',
                'pago.NUM as num_recibo',
                'pago.FECHA as fecha_pago',
                'pago.FECHA_CONTABLE as fecha_contable',
                'pago.OBS1 as observacion_pago',
                'pago.ID_USUARIO as id_usuario_pago',
                'pago.PROCB_SECUENCIA as procb_secuencia',
                'pago.PROCB_CAJERO as procb_cajero',
            ])
            ->orderBy('vp.ID')
            ->orderBy('o.ID')
            ->get();

        $cuota->componentes = $rows
            ->groupBy('id_val_puro')
            ->map(function (Collection $componentRows): object {
                $first = $componentRows->first();
                $imputado = $componentRows->sum(fn (object $row): float => (float) ($row->importe_imputado ?? 0));

                return (object) [
                    'id_val_puro' => $first->id_val_puro,
                    'tipo_valor' => $first->tipo_valor ?: 'Sin tipo',
                    'valor' => (float) ($first->valor ?? 0),
                    'imputado' => $imputado,
                    'saldo' => max(0.0, (float) ($first->valor ?? 0) - $imputado),
                    'observacion' => $first->observacion_valor,
                    'fecha' => $this->formatDate($first->fecha_valor),
                    'id_usuario' => $first->id_usuario_valor,
                    'estado' => $first->estado_valor,
                ];
            })
            ->values();

        $cuota->recibos = $rows
            ->filter(fn (object $row): bool => $row->id_pago !== null)
            ->groupBy('id_pago')
            ->map(function (Collection $paymentRows): object {
                $first = $paymentRows->first();

                return (object) [
                    'id_pago' => $first->id_pago,
                    'num_recibo' => $first->num_recibo,
                    'fecha_pago' => $this->formatDate($first->fecha_pago),
                    'fecha_contable' => $this->formatDate($first->fecha_contable),
                    'observacion' => $first->observacion_pago,
                    'id_usuario' => $first->id_usuario_pago,
                    'procb_secuencia' => $first->procb_secuencia,
                    'procb_cajero' => $first->procb_cajero,
                    'total_imputado' => $paymentRows->sum(fn (object $row): float => (float) ($row->importe_imputado ?? 0)),
                    'conceptos' => $paymentRows
                        ->groupBy('id_val_puro')
                        ->map(function (Collection $conceptRows): object {
                            $concept = $conceptRows->first();

                            return (object) [
                                'id_val_puro' => $concept->id_val_puro,
                                'tipo_valor' => $concept->tipo_valor ?: 'Sin tipo',
                                'importe' => $conceptRows->sum(fn (object $row): float => (float) ($row->importe_imputado ?? 0)),
                            ];
                        })
                        ->values(),
                    'operaciones' => $paymentRows->map(fn (object $row): object => (object) [
                        'id_operacion' => $row->id_operacion,
                        'id_val_puro' => $row->id_val_puro,
                        'id_fondo' => $row->id_fondo,
                        'tipo_valor' => $row->tipo_valor ?: 'Sin tipo',
                        'nom_fondo' => $row->nom_fondo ?: 'Sin fondo',
                        'importe' => (float) ($row->importe_imputado ?? 0),
                        'fecha_imputacion' => $this->formatDate($row->fecha_imputacion),
                        'observacion' => $row->observacion_operacion,
                        'id_usuario' => $row->id_usuario_operacion,
                    ])->values(),
                ];
            })
            ->values();
    }
}
