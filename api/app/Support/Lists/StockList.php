<?php

namespace App\Support\Lists;

use App\Models\Material;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stock per material, summed from the ledger; each lot is valued at its own unit price. */
final class StockList
{
    /** @return Builder<Material> */
    public static function query(Request $request): Builder
    {
        $totals = DB::table('stock_entries as e')
            ->join('lots as l', 'l.id', '=', 'e.lot_id')
            ->groupBy('e.material_id')
            ->selectRaw('e.material_id, sum(e.quantity) as balance, round(sum(e.quantity * l.unit_price))::bigint as value');

        $query = Material::query()
            ->with(['category', 'unit'])
            ->leftJoinSub($totals, 't', 't.material_id', '=', 'materials.id')
            ->select('materials.*')
            ->selectRaw('coalesce(t.balance, 0)::numeric(20, 4) as balance, coalesce(t.value, 0) as value')
            ->selectRaw('(materials.reorder_level is not null and coalesce(t.balance, 0) < materials.reorder_level) as low');

        return ListQuery::apply($query, $request, search: ['code', 'name'], sortable: ['code', 'name'], filters: [
            'division' => fn (Builder $q, string $value) => $q->whereHas('category', fn (Builder $c) => $c->where('division', $value)),
            'level' => fn (Builder $q, string $value) => match ($value) {
                'low' => $q->whereNotNull('materials.reorder_level')->whereRaw('coalesce(t.balance, 0) < materials.reorder_level'),
                'in_stock' => $q->whereRaw('coalesce(t.balance, 0) <> 0'),
                default => $q,
            },
        ], default: 'code');
    }
}
