<?php

namespace App\Support\Lists;

use App\Models\StockEntry;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The ledger, newest first. */
final class StockEntryList
{
    /** @return Builder<StockEntry> */
    public static function query(Request $request): Builder
    {
        $request->validate(['from' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'to' => ['sometimes', 'nullable', 'date_format:Y-m-d']]);

        return ListQuery::apply(StockEntry::query()->with(['lot', 'location', 'material.unit', 'order']), $request, sortable: ['id', 'entry_date'], filters: [
            'type' => fn (Builder $q, string $value) => $q->where('type', $value),
            'material_id' => fn (Builder $q, string $value) => $q->where('material_id', (int) $value),
            'location_id' => fn (Builder $q, string $value) => $q->where('location_id', (int) $value),
            'from' => fn (Builder $q, string $value) => $q->where('entry_date', '>=', $value),
            'to' => fn (Builder $q, string $value) => $q->where('entry_date', '<=', $value),
        ], default: '-id');
    }
}
