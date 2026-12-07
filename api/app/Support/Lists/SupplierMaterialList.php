<?php

namespace App\Support\Lists;

use App\Models\SupplierMaterial;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class SupplierMaterialList
{
    /** @return Builder<SupplierMaterial> */
    public static function query(Request $request): Builder
    {
        $query = SupplierMaterial::query()->with(['supplier', 'material', 'certification']);
        $term = trim($request->string('search')->toString());

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('quality', 'ilike', $like)
                    ->orWhereHas('supplier', fn (Builder $r) => $r->where(fn (Builder $w) => $w->where('name', 'ilike', $like)->orWhere('code', 'ilike', $like)))
                    ->orWhereHas('material', fn (Builder $r) => $r->where(fn (Builder $w) => $w->where('name', 'ilike', $like)->orWhere('code', 'ilike', $like)));
            });
        }

        return ListQuery::apply(
            $query,
            $request,
            sortable: ['quality', 'id'],
            filters: [
                'supplier_id' => fn (Builder $q, string $value) => $q->where('supplier_id', (int) $value),
                'material_id' => fn (Builder $q, string $value) => $q->where('material_id', (int) $value),
            ],
            default: 'id',
        );
    }
}
