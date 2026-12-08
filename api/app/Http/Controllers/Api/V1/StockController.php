<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StockEntryResource;
use App\Http\Resources\Api\V1\StockResource;
use App\Models\Material;
use App\Models\StockEntry;
use App\Support\Csv;
use App\Support\ListQuery;
use App\Support\Lists\StockEntryList;
use App\Support\Lists\StockList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockController extends Controller
{
    /** Stock by material, with reorder warnings */
    public function index(Request $request): AnonymousResourceCollection
    {
        return StockResource::collection(StockList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Export stock as CSV (same search, sort and filters as the list) */
    public function export(Request $request): StreamedResponse
    {
        $valued = (bool) $request->user()?->can('stock.value');
        $headers = ['code', 'name', 'division', 'unit', 'quantity', 'reorder_level', ...($valued ? ['value_taka'] : [])];

        return Csv::download('stock.csv', $headers, StockList::query($request)->lazy()->map(fn (Material $m) => [
            $m->code,
            $m->name,
            $m->category?->getAttribute('division'),
            $m->unit?->getAttribute('code'),
            $m->getAttribute('balance'),
            $m->reorder_level,
            ...($valued ? [self::taka((int) $m->getAttribute('value'))] : []),
        ]));
    }

    /** The stock ledger */
    public function entries(Request $request): AnonymousResourceCollection
    {
        return StockEntryResource::collection(StockEntryList::query($request)->paginate(ListQuery::perPage($request))->withQueryString());
    }

    /** Export the ledger as CSV */
    public function exportEntries(Request $request): StreamedResponse
    {
        return Csv::download('stock-ledger.csv', ['date', 'movement', 'material', 'lot', 'location', 'order', 'ownership', 'quantity', 'unit'], StockEntryList::query($request)->lazy()->map(fn (StockEntry $e) => [
            $e->entry_date->toDateString(),
            config("inventory.movements.{$e->getAttribute('type')}.label"),
            $e->material?->code,
            $e->lot?->number,
            $e->location?->getAttribute('code'),
            $e->order?->getAttribute('number'),
            $e->getAttribute('ownership'),
            $e->quantity,
            $e->material?->unit?->getAttribute('code'),
        ]));
    }

    /** Paisa as a taka amount, without floating point. */
    private static function taka(int $paisa): string
    {
        return ($paisa < 0 ? '-' : '').intdiv(abs($paisa), 100).'.'.str_pad((string) (abs($paisa) % 100), 2, '0', STR_PAD_LEFT);
    }
}
