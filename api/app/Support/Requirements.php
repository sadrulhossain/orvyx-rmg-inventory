<?php

namespace App\Support;

use App\Models\OrderPlan;
use Illuminate\Support\Facades\DB;

/**
 * What an order needs: pieces x consumption x (1 + wastage), rounded up to 4 decimals so it never falls short.
 * Calculated in PostgreSQL numerics, never in floats, and never stored.
 */
final class Requirements
{
    /** @return array<int, array{pieces: int, required: string}> plan material id => figures */
    public static function lines(OrderPlan $plan): array
    {
        $rows = DB::select(<<<'SQL'
            select pm.id,
                   coalesce(sum(l.quantity), 0) as pieces,
                   (ceil(coalesce(sum(l.quantity), 0) * pm.consumption * (100 + pm.wastage_percent) * 100) / 10000)::numeric(20, 4) as required
            from plan_materials pm
            join order_plans p on p.id = pm.order_plan_id
            left join order_lines l on l.order_id = p.order_id
                and (pm.colour_id is null or l.colour_id = pm.colour_id)
                and (pm.size_id is null or l.size_id = pm.size_id)
            where pm.order_plan_id = ?
            group by pm.id
            SQL, [$plan->id]);

        $figures = [];

        foreach ($rows as $row) {
            $figures[(int) $row->id] = ['pieces' => (int) $row->pieces, 'required' => (string) $row->required];
        }

        return $figures;
    }

    /**
     * One total per material, for purchasing.
     *
     * @return list<array{material_id: int, code: string, name: string, unit: string, required: string}>
     */
    public static function totals(OrderPlan $plan): array
    {
        $figures = self::lines($plan);

        if ($figures === []) {
            return [];
        }

        $values = implode(', ', array_fill(0, count($figures), '(?::bigint, ?::numeric)'));
        $bindings = [];

        foreach ($figures as $id => $figure) {
            array_push($bindings, $id, $figure['required']);
        }

        $rows = DB::select("
            select m.id as material_id, m.code, m.name, u.code as unit, sum(f.required)::numeric(20, 4) as required
            from (values {$values}) as f(id, required)
            join plan_materials pm on pm.id = f.id
            join materials m on m.id = pm.material_id
            join units u on u.id = m.unit_id
            group by m.id, u.code
            order by m.code", $bindings);

        return array_values(array_map(fn (object $row) => [
            'material_id' => (int) $row->material_id,
            'code' => (string) $row->code,
            'name' => (string) $row->name,
            'unit' => (string) $row->unit,
            'required' => (string) $row->required,
        ], $rows));
    }
}
