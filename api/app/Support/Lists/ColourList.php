<?php

namespace App\Support\Lists;

use App\Models\Colour;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class ColourList
{
    /** @return Builder<Colour> */
    public static function query(Request $request): Builder
    {
        $query = Colour::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['name', 'code'],
            sortable: ['name', 'code', 'id'],
            default: 'name',
        );
    }
}
