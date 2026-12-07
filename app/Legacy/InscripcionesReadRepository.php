<?php

namespace App\Legacy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class InscripcionesReadRepository
{
    public function __construct(private readonly ConnectionInterface $connection) {}

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateInscripciones(?string $search, ?int $planId = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->connection->table('INSCRIPCIONES as i')
            ->leftJoin('SOCIOS as s', 's.ID', '=', 'i.ID_SOCIO')
            ->leftJoin('PLANES as p', 'p.ID', '=', 'i.ID_PLAN')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->leftJoin('CUOTAS as c', 'c.ID_INSCRIPCION', '=', 'i.ID')
            ->select([
                'i.ID as id_inscripcion',
                'i.ID_SOCIO as id_socio',
                'i.ID_PLAN as id_plan',
                'i.ID_MODELO as id_modelo',
                'i.FECHA as fec_inscripcion',
                'i.ESTADO as est_inscripcion',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                's.DNI as dni_socio',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
                'm.VALOR_CUOTA as val_cuota_modelo',
            ])
            ->selectRaw('COUNT(c.ID) as cuotas_cantidad')
            ->groupBy([
                'i.ID',
                'i.ID_SOCIO',
                'i.ID_PLAN',
                'i.ID_MODELO',
                'i.FECHA',
                'i.ESTADO',
                's.CODIGO',
                's.NOMBRE',
                's.DNI',
                'p.CODIGO',
                'p.NOMBRE',
                'm.CODIGO',
                'm.NOMBRE',
                'm.VALOR_CUOTA',
            ]);

        if (is_string($search) && $search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('i.ID', 'like', "%{$search}%")
                    ->orWhere('s.CODIGO', 'like', "%{$search}%")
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

        return $query
            ->orderByDesc('i.FECHA')
            ->orderByDesc('i.ID')
            ->paginate($perPage)
            ->through(function (object $inscripcion): object {
                $inscripcion->fec_inscripcion = $this->formatDate($inscripcion->fec_inscripcion);

                return $inscripcion;
            })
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

    public function findInscripcionById(int $inscripcionId): ?object
    {
        $inscripcion = $this->connection->table('INSCRIPCIONES as i')
            ->leftJoin('SOCIOS as s', 's.ID', '=', 'i.ID_SOCIO')
            ->leftJoin('PLANES as p', 'p.ID', '=', 'i.ID_PLAN')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->select([
                'i.ID as id_inscripcion',
                'i.ID_SOCIO as id_socio',
                'i.ID_PLAN as id_plan',
                'i.ID_MODELO as id_modelo',
                'i.FECHA as fec_inscripcion',
                'i.ESTADO as est_inscripcion',
                'i.CERRADA as cerrada',
                'i.CIERRE_MANUAL as cierre_manual',
                'i.PAGA_BONO as paga_bono',
                'i.CASA_ENTREGADA as casa_entregada',
                's.CODIGO as cod_socio',
                's.NOMBRE as nom_socio',
                'p.CODIGO as cod_plan',
                'p.NOMBRE as nom_plan',
                'm.CODIGO as cod_modelo',
                'm.NOMBRE as nom_modelo',
                'm.VALOR_CUOTA as val_cuota_modelo',
            ])
            ->where('i.ID', $inscripcionId)
            ->where('i.ID', '<>', 0)
            ->first();

        if ($inscripcion !== null) {
            $inscripcion->estado_label = $this->inscripcionEstadoLabel($inscripcion->est_inscripcion);
            $inscripcion->tiene_plan = ! in_array($inscripcion->id_plan, [null, 0, '0'], true);
            $inscripcion->tiene_modelo = ! in_array($inscripcion->id_modelo, [null, 0, '0'], true);
            $inscripcion->fec_inscripcion = $this->formatDate($inscripcion->fec_inscripcion);
        }

        return $inscripcion;
    }

    public function getCuotasSummaryByInscripcionId(int $inscripcionId): object
    {
        $summary = $this->connection->table('CUOTAS as c')
            ->where('c.ID_INSCRIPCION', $inscripcionId)
            ->selectRaw('COUNT(c.ID) as cuotas_cantidad')
            ->selectRaw('COALESCE(SUM(c.VAL_CUOTA_REF), 0) as cuotas_total_ref')
            ->first() ?? (object) [
                'cuotas_cantidad' => 0,
                'cuotas_total_ref' => 0,
            ];

        $summary->por_estado = $this->connection->table('CUOTAS as c')
            ->where('c.ID_INSCRIPCION', $inscripcionId)
            ->select('c.ESTADO as est_cuota')
            ->selectRaw('COUNT(c.ID) as cantidad')
            ->groupBy('c.ESTADO')
            ->orderBy('c.ESTADO')
            ->get();

        return $summary;
    }

    /** @return Collection<int, string> */
    public function listPaymentConceptsByInscripcionId(int $inscripcionId): Collection
    {
        return $this->connection->table('PAGOS as pago')
            ->join('OPERACIONES as o', 'o.ID_PAGO', '=', 'pago.ID')
            ->join('VAL_PUROS as vp', 'vp.ID', '=', 'o.ID_VAL_PURO')
            ->leftJoin('T_VAL_PUROS as tvp', 'tvp.ID', '=', 'vp.ID_T_VAL_PUROS')
            ->where('pago.ID_INSCRIPCION', $inscripcionId)
            ->where('pago.ESTADO', 1)
            ->where('o.ESTADO', 1)
            ->whereNotNull('tvp.NOMBRE')
            ->distinct()
            ->orderBy('tvp.NOMBRE')
            ->pluck('tvp.NOMBRE');
    }

    /** @return Collection<int, object> */
    public function getPaymentHistoryByInscripcionId(
        int $inscripcionId,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $concept = null,
    ): Collection {
        $rows = $this->connection->table('PAGOS as pago')
            ->join('OPERACIONES as o', 'o.ID_PAGO', '=', 'pago.ID')
            ->join('VAL_PUROS as vp', 'vp.ID', '=', 'o.ID_VAL_PURO')
            ->leftJoin('T_VAL_PUROS as tvp', 'tvp.ID', '=', 'vp.ID_T_VAL_PUROS')
            ->leftJoin('CUOTAS as c', 'c.ID', '=', 'vp.ID_CUOTA')
            ->leftJoin('VTO_CUOTAS as v', 'v.ID', '=', 'c.ID_VTO')
            ->where('pago.ID_INSCRIPCION', $inscripcionId)
            ->where('pago.ESTADO', 1)
            ->where('o.ESTADO', 1)
            ->when($dateFrom !== null, fn ($query) => $query->whereDate('pago.FECHA', '>=', $dateFrom))
            ->when($dateTo !== null, fn ($query) => $query->whereDate('pago.FECHA', '<=', $dateTo))
            ->when($concept !== null, function ($query) use ($concept): void {
                $query->whereExists(function ($conceptQuery) use ($concept): void {
                    $conceptQuery->selectRaw('1')
                        ->from('OPERACIONES as o_filter')
                        ->join('VAL_PUROS as vp_filter', 'vp_filter.ID', '=', 'o_filter.ID_VAL_PURO')
                        ->join('T_VAL_PUROS as tvp_filter', 'tvp_filter.ID', '=', 'vp_filter.ID_T_VAL_PUROS')
                        ->whereColumn('o_filter.ID_PAGO', 'pago.ID')
                        ->where('o_filter.ESTADO', 1)
                        ->where('tvp_filter.NOMBRE', $concept);
                });
            })
            ->select([
                'pago.ID as id_pago',
                'pago.NUM as num_recibo',
                'pago.FECHA as fecha_pago',
                'pago.FECHA_CONTABLE as fecha_contable',
                'o.ID as id_operacion',
                'o.FECHA as fecha_imputacion',
                'o.IMPORTE as importe',
                'vp.ID_CUOTA as id_cuota',
                'tvp.NOMBRE as tipo_valor',
                'v.NUMERO as num_vto',
                'v.FECHA_VTO as fecha_vencimiento',
            ])
            ->orderByDesc('pago.FECHA')
            ->orderByDesc('pago.ID')
            ->orderBy('o.ID')
            ->get();

        return $rows
            ->groupBy('id_pago')
            ->map(function (Collection $paymentRows): object {
                $first = $paymentRows->first();

                return (object) [
                    'id_pago' => $first->id_pago,
                    'num_recibo' => $first->num_recibo,
                    'fecha_pago' => $this->formatDate($first->fecha_pago),
                    'fecha_contable' => $this->formatDate($first->fecha_contable),
                    'total' => $paymentRows->sum(fn (object $row): float => (float) ($row->importe ?? 0)),
                    'conceptos' => $paymentRows
                        ->groupBy(fn (object $row): string => $row->tipo_valor ?: 'Sin tipo')
                        ->map(fn (Collection $conceptRows, string $name): object => (object) [
                            'nombre' => $name,
                            'total' => $conceptRows->sum(fn (object $row): float => (float) ($row->importe ?? 0)),
                        ])
                        ->values(),
                    'imputaciones' => $paymentRows
                        ->groupBy(fn (object $row): string => ($row->id_cuota ?? 'sin-cuota').'|'.($row->tipo_valor ?: 'Sin tipo'))
                        ->map(function (Collection $allocationRows): object {
                            $allocation = $allocationRows->first();

                            return (object) [
                                'tipo_valor' => $allocation->tipo_valor ?: 'Sin tipo',
                                'importe' => $allocationRows->sum(fn (object $row): float => (float) ($row->importe ?? 0)),
                                'movimientos_internos' => $allocationRows->count(),
                                'id_cuota' => $allocation->id_cuota,
                                'num_vto' => $allocation->num_vto,
                                'fecha_vencimiento' => $this->formatDate($allocation->fecha_vencimiento),
                                'fecha_imputacion' => $this->formatDate($allocation->fecha_imputacion),
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, object>
     */
    public function getCuotasByInscripcionId(int $inscripcionId, ?int $limit = null): Collection
    {
        $today = Carbon::today()->toDateString();
        $moraNombre = $this->connection->table('MORAS as mo')
            ->selectRaw('MIN(mo.NOMBRE)')
            ->whereColumn('mo.TIPO', 'c.ID_T_MORA');
        $valorHistorico = $this->connection->table('VALOR_CUOTA as vc')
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
        $valorBaseActivo = $this->connection->table('VAL_PUROS as vp_base')
            ->join('T_VAL_PUROS as tvp_base', 'tvp_base.ID', '=', 'vp_base.ID_T_VAL_PUROS')
            ->select('vp_base.VALOR')
            ->whereColumn('vp_base.ID_CUOTA', 'c.ID')
            ->where('tvp_base.NOMBRE', 'Cuota Base')
            ->where('vp_base.ESTADO', 1)
            ->orderByDesc('vp_base.ID')
            ->limit(1);

        $query = $this->connection->table('CUOTAS as c')
            ->leftJoin('INSCRIPCIONES as i', 'i.ID', '=', 'c.ID_INSCRIPCION')
            ->leftJoin('MODELOS as m', 'm.ID', '=', 'i.ID_MODELO')
            ->leftJoin('VTO_CUOTAS as v', 'v.ID', '=', 'c.ID_VTO')
            ->select([
                'c.ID as id_cuota',
                'c.ESTADO as est_cuota',
                'c.VAL_CUOTA_REF as val_cuota_ref',
                'm.VALOR_CUOTA as val_cuota_modelo',
                'c.ID_T_MORA as id_t_mora',
                'v.NUMERO as num_vto',
                'v.FECHA_VTO as fec_vto',
            ])
            ->selectSub($valorBaseActivo, 'val_cuota_base_activa')
            ->selectSub($valorHistorico, 'val_cuota_historico')
            ->selectSub($moraNombre, 'nom_mora')
            ->where('c.ID_INSCRIPCION', $inscripcionId)
            ->orderByRaw('CASE WHEN v.FECHA_VTO IS NULL THEN 1 ELSE 0 END')
            ->orderBy('v.FECHA_VTO')
            ->orderByRaw('CASE WHEN v.NUMERO IS NULL THEN 1 ELSE 0 END')
            ->orderBy('v.NUMERO')
            ->orderBy('c.ID');

        if ($this->connection->getSchemaBuilder()->hasColumn('VTO_CUOTAS', 'ID_FORMULA')) {
            $query->addSelect('v.ID_FORMULA as id_formula');
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        $cuotas = $query
            ->get()
            ->map(function (object $cuota): object {
                $cuota->fec_vto_iso = $cuota->fec_vto;
                $cuota->fec_vto = $cuota->fec_vto === null ? null : $this->formatDate($cuota->fec_vto);
                $cuota->importe_cuota = $this->resolveImporteCuota($cuota);

                return $cuota;
            });

        return $this->hydratePaymentBreakdown($cuotas);
    }

    /**
     * Cuotas relevantes para pantallas operativas. Las cuotas futuras en blanco
     * siguen existiendo en la base y quedan reservadas para el módulo generador.
     *
     * @return Collection<int, object>
     */
    public function getOperationalCuotasByInscripcionId(int $inscripcionId, bool $closed): Collection
    {
        $cuotas = $this->getCuotasByInscripcionId($inscripcionId)->values();

        if ($closed) {
            $lastPaidIndex = $cuotas
                ->keys()
                ->filter(fn (int $index): bool => ($cuotas[$index]->pagos_aplicados ?? 0) > 0)
                ->last();

            if ($lastPaidIndex !== null) {
                return $cuotas->take($lastPaidIndex + 1)->values();
            }

            return $cuotas
                ->filter(fn (object $cuota): bool => $cuota->fec_vto_iso !== null
                    && $cuota->fec_vto_iso <= Carbon::today()->toDateString())
                ->values();
        }

        $today = Carbon::today()->toDateString();
        $pastOrPaid = $cuotas->filter(fn (object $cuota): bool => ($cuota->pagos_aplicados ?? 0) > 0
            || ($cuota->fec_vto_iso !== null && $cuota->fec_vto_iso <= $today));
        $nextFuture = $cuotas->first(fn (object $cuota): bool => ($cuota->pagos_aplicados ?? 0) === 0
            && $cuota->fec_vto_iso !== null
            && $cuota->fec_vto_iso > $today);

        return $nextFuture === null
            ? $pastOrPaid->values()
            : $pastOrPaid->push($nextFuture)->unique('id_cuota')->values();
    }

    public function inscripcionEstadoLabel(mixed $estado): string
    {
        return match ($estado === null ? null : (string) $estado) {
            '0' => 'Cerrada',
            '1' => 'Activa',
            '2' => 'Suspendida',
            '3' => 'En venta',
            default => 'Código '.($estado ?? '—'),
        };
    }

    public function formatBinaryFlag(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if ((string) $value === '1') {
            return 'Sí';
        }

        if ((string) $value === '0') {
            return 'No';
        }

        return '—';
    }

    private function formatDate(mixed $value): string
    {
        return $value === null ? '—' : Carbon::parse((string) $value)->format('d/m/Y');
    }

    private function resolveImporteCuota(object $cuota): mixed
    {
        if ($cuota->val_cuota_base_activa !== null && (float) $cuota->val_cuota_base_activa > 0) {
            return $cuota->val_cuota_base_activa;
        }

        if ($cuota->val_cuota_ref !== null && (float) $cuota->val_cuota_ref > 0) {
            return $cuota->val_cuota_ref;
        }

        return null;
    }

    /**
     * @param  Collection<int, object>  $cuotas
     * @return Collection<int, object>
     */
    private function hydratePaymentBreakdown(Collection $cuotas): Collection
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
        }

        if ($cuotaIds->isEmpty()) {
            return $cuotas;
        }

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
        $pagosPorCuota = [];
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

        foreach ($cuotas as $cuota) {
            $cuota->pagos_aplicados = count($pagosPorCuota[$cuota->id_cuota] ?? []);
            $cuota->primera_imputacion = $cuota->primera_imputacion === null ? null : $this->formatDate($cuota->primera_imputacion);
            $cuota->ultima_imputacion = $cuota->ultima_imputacion === null ? null : $this->formatDate($cuota->ultima_imputacion);
            $cuota->saldo_cuota = $cuota->importe_cuota === null
                ? null
                : max(0.0, (float) $cuota->importe_cuota - $cuota->pagado_cuota);
            $cuota->estado_pago_label = $cuota->pagado_cuota <= 0
                ? 'Pendiente'
                : ($cuota->importe_cuota === null
                    ? 'Imputada'
                    : (($cuota->saldo_cuota ?? 0) <= 0.01 ? 'Pagada' : 'Parcial'));
        }

        return $cuotas;
    }
}
