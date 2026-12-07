<?php

namespace App\Support\Lists;

use App\Models\Unit;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class UnitList
{
    /** @return Builder<Unit> */
    public static function query(Request $request): Builder
    {
        $query = Unit::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['code', 'name'],
            sortable: ['code', 'name', 'id'],
            default: 'code',
        );
    }
}
