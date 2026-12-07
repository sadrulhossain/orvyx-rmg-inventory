<?php

namespace App\Support\Lists;

use App\Models\UnitConversion;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class UnitConversionList
{
    /** @return Builder<UnitConversion> */
    public static function query(Request $request): Builder
    {
        $query = UnitConversion::query()->with(['fromUnit', 'toUnit']);

        return ListQuery::apply(
            $query,
            $request,
            sortable: ['factor', 'id'],
            default: 'id',
        );
    }
}
