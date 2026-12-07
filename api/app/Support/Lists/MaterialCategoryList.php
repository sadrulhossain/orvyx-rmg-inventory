<?php

namespace App\Support\Lists;

use App\Models\MaterialCategory;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class MaterialCategoryList
{
    /** @return Builder<MaterialCategory> */
    public static function query(Request $request): Builder
    {
        $query = MaterialCategory::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['name'],
            sortable: ['name', 'division', 'id'],
            filters: [
                'division' => fn (Builder $q, string $value) => $q->where('division', $value),
            ],
            default: 'name',
        );
    }
}
