<?php

namespace App\Support\Lists;

use App\Models\Certification;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Search, sort and filters, shared by the list and its CSV export. */
final class CertificationList
{
    /** @return Builder<Certification> */
    public static function query(Request $request): Builder
    {
        $query = Certification::query();

        return ListQuery::apply(
            $query,
            $request,
            search: ['name'],
            sortable: ['name', 'id'],
            filters: [
                'active' => fn (Builder $q, string $value) => $q->where('active', $value === 'yes'),
            ],
            default: 'name',
        );
    }
}
