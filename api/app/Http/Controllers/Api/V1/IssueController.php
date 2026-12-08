<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\IssueResource;
use App\Models\Issue;
use App\Models\IssueLine;
use App\Support\ListQuery;
use App\Support\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class IssueController extends Controller
{
    public const DETAIL = ['request', 'order', 'issuer', 'lines.lot.material.unit', 'lines.location', 'lines.returns.location'];

    /** List issue notes */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Issue::class);
        $query = ListQuery::apply(Issue::query()->with(['request', 'order', 'issuer']), $request, search: ['number', 'destination'], sortable: ['id', 'number', 'issued_date'], filters: [
            'destination_type' => fn (Builder $q, string $value) => $q->where('destination_type', $value),
        ], default: '-id');

        return IssueResource::collection($query->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Show an issue note with what has come back */
    public function show(Issue $issue): IssueResource
    {
        Gate::authorize('view', $issue);

        return new IssueResource($issue->load(self::DETAIL));
    }

    /** Take goods of an issue line back into the store */
    public function takeBack(Request $request, Issue $issue, IssueLine $line): IssueResource
    {
        Gate::authorize('issues.return');
        abort_unless((int) $line->getAttribute('issue_id') === $issue->id, 404);
        /** @var array{location_id: int, quantity: string, returned_date: string, reason?: string|null} $data */
        $data = $request->validate([
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('active', true)],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:100000000'],
            'returned_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        Store::takeBack($line, $data);

        return new IssueResource($issue->load(self::DETAIL));
    }
}
