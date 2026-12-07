<?php

namespace App\Support\Lists;

use App\Models\Size;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class SizeList
{
    /** @return Builder<Size> */
    public static function query(Request $request): Builder
    {
        $query = Size::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['name'],
            sortable: ['name', 'sort', 'id'],
            default: 'sort',
        );
    }
}
