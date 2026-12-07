<?php

namespace App\Legacy;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentFormulaReadRepository
{
    /** @return Collection<int, object> */
    public function history(): Collection
    {
        $connection = (string) config('database.default');

        if (! Schema::connection($connection)->hasTable('FORMULAS')) {
            return collect();
        }

        $query = DB::connection($connection)->table('FORMULAS as f')
            ->orderBy('f.APLICO')
            ->orderBy('f.ID');

        if (Schema::connection($connection)->hasTable('VTO_CUOTAS')
            && Schema::connection($connection)->hasColumn('VTO_CUOTAS', 'ID_FORMULA')) {
            $query->leftJoin('VTO_CUOTAS as v', 'v.ID_FORMULA', '=', 'f.ID')
                ->selectRaw('f.ID as id, f.NOMBRE as name, f.FECHA as created_at, f.APLICO as applies_from, f.DEFA as is_default, f.ESTADO as state, MIN(v.FECHA_VTO) as first_due_date, MAX(v.FECHA_VTO) as last_due_date, COUNT(v.ID) as due_dates_count')
                ->groupBy('f.ID', 'f.NOMBRE', 'f.FECHA', 'f.APLICO', 'f.DEFA', 'f.ESTADO');
        } else {
            $query->selectRaw('f.ID as id, f.NOMBRE as name, f.FECHA as created_at, f.APLICO as applies_from, f.DEFA as is_default, f.ESTADO as state, NULL as first_due_date, NULL as last_due_date, 0 as due_dates_count');
        }

        return $query->get();
    }

    /** @return array{id:int,name:string,rules:Collection<int, object>,source:string} */
    public function current(): array
    {
        $connection = (string) config('database.default');

        if (! Schema::connection($connection)->hasTable('FORMULAS')
            || ! Schema::connection($connection)->hasTable('ELEMENT')) {
            return $this->fallback();
        }

        $formula = DB::connection($connection)->table('FORMULAS')
            ->where('ESTADO', 1)
            ->orderByDesc('DEFA')
            ->orderByDesc('APLICO')
            ->orderByDesc('ID')
            ->first();

        if ($formula === null) {
            return $this->fallback();
        }

        return $this->buildResult($connection, $formula);
    }

    /** @return array{id:int,name:string,rules:Collection<int, object>,source:string} */
    public function byId(?int $formulaId): array
    {
        if ($formulaId === null || $formulaId <= 0) {
            return $this->current();
        }

        $connection = (string) config('database.default');

        if (! Schema::connection($connection)->hasTable('FORMULAS')
            || ! Schema::connection($connection)->hasTable('ELEMENT')) {
            return $this->fallback();
        }

        $formula = DB::connection($connection)->table('FORMULAS')->where('ID', $formulaId)->first();

        return $formula === null ? $this->current() : $this->buildResult($connection, $formula);
    }

    /** @return array{id:int,name:string,rules:Collection<int, object>,source:string} */
    private function buildResult(string $connection, object $formula): array
    {
        $rules = DB::connection($connection)->table('ELEMENT as e')
            ->leftJoin('T_VAL_PUROS as tvp', 'tvp.ID', '=', 'e.ID_T_VALOR_PURO')
            ->leftJoin('FONDOS as f', 'f.ID', '=', 'e.ID_FONDO')
            ->where('e.ID_FORMULA', $formula->ID)
            ->where('e.ESTADO', 1)
            ->orderBy('e.ID_T_VALOR_PURO')
            ->orderBy('e.ORDEN')
            ->orderBy('e.ID')
            ->get([
                'e.ID as id',
                'e.ID_T_VALOR_PURO as value_type_id',
                'tvp.NOMBRE as value_type',
                'e.ID_FONDO as fund_id',
                'f.NOMBRE as fund',
                'e.VALOR as percentage',
                'e.ORDEN as allocation_order',
            ]);

        return [
            'id' => (int) $formula->ID,
            'name' => (string) $formula->NOMBRE,
            'rules' => $rules,
            'source' => 'legacy',
        ];
    }

    /** @return array{id:int,name:string,rules:Collection<int, object>,source:string} */
    private function fallback(): array
    {
        return [
            'id' => 0,
            'name' => 'Regla operativa verificada',
            'source' => 'fallback',
            'rules' => collect([
                (object) ['value_type_id' => 1, 'value_type' => 'Cuota Base', 'fund_id' => 1, 'fund' => 'Administrativo', 'percentage' => 3.7, 'allocation_order' => 1],
                (object) ['value_type_id' => 1, 'value_type' => 'Cuota Base', 'fund_id' => 2, 'fund' => 'Vivienda Transitoria', 'percentage' => 3.7, 'allocation_order' => 2],
                (object) ['value_type_id' => 1, 'value_type' => 'Cuota Base', 'fund_id' => 3, 'fund' => 'Construcción', 'percentage' => 92.6, 'allocation_order' => 3],
                (object) ['value_type_id' => 7, 'value_type' => 'Interdeposito', 'fund_id' => 1, 'fund' => 'Administrativo', 'percentage' => 100, 'allocation_order' => 1],
            ]),
        ];
    }
}
