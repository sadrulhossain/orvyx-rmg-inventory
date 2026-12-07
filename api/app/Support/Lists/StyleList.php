<?php

namespace App\Support\Lists;

use App\Models\Style;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class StyleList
{
    /** @return Builder<Style> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Style::query()->with('buyer')->withCount('bomLines'),
            $request,
            search: ['code', 'name', 'description'],
            sortable: ['id', 'code', 'name'],
            filters: [
                'buyer_id' => fn (Builder $q, string $value) => $q->where('buyer_id', (int) $value),
                'active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes'),
            ],
            default: 'code',
        );
    }
}
