<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Stock reports, all summed from the ledger. Quantities come back as exact decimal strings, money as paisa. */
final class Reports
{
    /**
     * Per material: stock at the start of the period, what came in, what went out and what was left.
     * Transfers move goods between locations only, so they are neither.
     *
     * @return list<array<string, string>>
     */
    public static function movement(string $from, string $to): array
    {
        return self::rows(<<<'SQL'
            select m.code, m.name as material, u.code as unit,
                   coalesce(sum(e.quantity) filter (where e.entry_date < ?::date), 0)::numeric(20, 4) as opening,
                   coalesce(sum(e.quantity) filter (where e.entry_date >= ?::date and e.type <> 'transfer' and e.quantity > 0), 0)::numeric(20, 4) as received,
                   coalesce(-sum(e.quantity) filter (where e.entry_date >= ?::date and e.type <> 'transfer' and e.quantity < 0), 0)::numeric(20, 4) as issued,
                   sum(e.quantity)::numeric(20, 4) as closing
            from stock_entries e
            join materials m on m.id = e.material_id
            join units u on u.id = m.unit_id
            where e.entry_date <= ?::date
            group by m.id, u.code
            order by m.code
            SQL, [$from, $from, $from, $to]);
    }

    /**
     * Per material: what is in stock by how long ago its lot was received.
     *
     * @return list<array<string, string>>
     */
    public static function stockAge(string $today): array
    {
        return self::rows(<<<'SQL'
            select m.code, m.name as material, u.code as unit,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date <= 30), 0)::numeric(20, 4) as days_30,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date between 31 and 90), 0)::numeric(20, 4) as days_90,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date between 91 and 180), 0)::numeric(20, 4) as days_180,
                   coalesce(sum(e.quantity) filter (where ?::date - l.received_date > 180), 0)::numeric(20, 4) as older,
                   sum(e.quantity)::numeric(20, 4) as total
            from stock_entries e
            join lots l on l.id = e.lot_id
            join materials m on m.id = e.material_id
            join units u on u.id = m.unit_id
            group by m.id, u.code
            having sum(e.quantity) <> 0
            order by m.code
            SQL, [$today, $today, $today, $today]);
    }

    /**
     * Value of stock by store division and owner, each lot at its own unit price.
     *
     * @return list<array<string, string>>
     */
    public static function valuation(): array
    {
        return self::rows(<<<'SQL'
            select c.division, e.ownership, round(sum(e.quantity * l.unit_price))::bigint as value
            from stock_entries e
            join lots l on l.id = e.lot_id
            join materials m on m.id = e.material_id
            join material_categories c on c.id = m.material_category_id
            group by c.division, e.ownership
            having sum(e.quantity) <> 0
            order by c.division, e.ownership
            SQL);
    }

    /**
     * @param  list<string>  $bindings
     * @return list<array<string, string>>
     */
    private static function rows(string $sql, array $bindings = []): array
    {
        return array_values(array_map(
            fn (object $row) => array_map(fn (mixed $value) => (string) $value, (array) $row),
            DB::select($sql, $bindings),
        ));
    }
}
