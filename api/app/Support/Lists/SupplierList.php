<?php

namespace App\Support\Lists;

use App\Models\Supplier;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class SupplierList
{
    /** @return Builder<Supplier> */
    public static function query(Request $request): Builder
    {
        $query = Supplier::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['code', 'name', 'country', 'contact_person'],
            sortable: ['code', 'name', 'country', 'id'],
            filters: [
                'active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes'),
            ],
            default: 'name',
        );
    }
}
