<?php

namespace App\Support\Lists;

use App\Models\Material;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class MaterialList
{
    /** @return Builder<Material> */
    public static function query(Request $request): Builder
    {
        $query = Material::query()->with(['category', 'unit', 'colour', 'size']);

        return ListQuery::apply(
            $query,
            $request,
            search: ['code', 'name', 'description'],
            sortable: ['code', 'name', 'id'],
            filters: [
                'material_category_id' => fn (Builder $q, string $value) => $q->where('material_category_id', (int) $value),
                'active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes'),
            ],
            default: 'code',
        );
    }
}
