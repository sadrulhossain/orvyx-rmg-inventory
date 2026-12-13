<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Order;
use App\Models\Reservation;
use App\Support\ListQuery;
use App\Support\Requirements;
use App\Support\Reservations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Routes are gated with `can:reservations.*` (and `can:stock.view` for availability) in routes/api.php. */
class ReservationController extends Controller
{
    /**
     * Stock reserved for an order
     *
     * What the plan needs per material, how much is held for the order now, and the reservations themselves.
     */
    public function index(Order $order): JsonResponse
    {
        $order->load('plan');
        $reservations = Reservation::query()->with(['material.unit', 'lot'])->where('order_id', $order->id)->orderByDesc('id')->get();

        $requirements = [];

        foreach ($order->plan ? Requirements::totals($order->plan) : [] as $r) {
            $requirements[] = [
                ...$r,
                'reserved' => (string) DB::scalar("select coalesce(sum(quantity), 0)::numeric(20, 4) from reservations where order_id = ? and material_id = ? and status = 'active'", [$order->id, $r['material_id']]),
                'held' => Reservations::held($order->id, $r['material_id']),
                'available' => Reservations::available($r['material_id']),
            ];
        }

        $listed = [];

        foreach ($reservations as $r) {
            $listed[] = [
                'id' => $r->id,
                'material_id' => $r->material_id,
                'material' => $r->material?->name,
                'material_code' => $r->material?->code,
                'unit' => $r->material?->unit?->getAttribute('code'),
                'lot_id' => $r->lot_id,
                'lot' => $r->lot?->number,
                'quantity' => $r->getAttribute('quantity'),
                'status' => $r->getAttribute('status'),
                'note' => $r->getAttribute('note'),
            ];
        }

        return response()->json(['data' => ['requirements' => $requirements, 'reservations' => $listed]]);
    }

    /**
     * Reserve stock for an order
     *
     * The material must be in the order plan; the total reserved cannot pass what the plan needs, nor what is free on hand.
     */
    public function store(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'lot_id' => ['nullable', 'integer', 'exists:lots,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $reservation = Reservations::reserve($order, $data);

        return response()->json(['data' => ['id' => $reservation->id]], 201);
    }

    /** Release a reservation: the stock is free for other orders again */
    public function destroy(Reservation $reservation): JsonResponse
    {
        Reservations::release($reservation);

        return response()->json(['data' => ['id' => $reservation->id, 'status' => 'released']]);
    }

    /**
     * On hand, reserved and available, per material and location
     *
     * A reservation belongs to a material (and a lot when it names one), not to a shelf, so the reserved and
     * available figures are the material's, repeated on each of its locations.
     */
    public function availability(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $materials = Material::query()->with('unit')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('stock_entries as e')->whereColumn('e.material_id', 'materials.id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'ilike', "%{$search}%")->orWhere('name', 'ilike', "%{$search}%")))
            ->orderBy('code')
            ->paginate(ListQuery::perPage($request));

        /** @var array<int, list<array{location: string, on_hand: string}>> $where */
        $where = [];

        $places = DB::table('stock_entries as e')->join('locations as l', 'l.id', '=', 'e.location_id')
            ->whereIn('e.material_id', $materials->pluck('id'))
            ->groupBy('e.material_id', 'l.id', 'l.code')->havingRaw('sum(e.quantity) <> 0')->orderBy('l.code')
            ->selectRaw('e.material_id, l.code as location, sum(e.quantity)::numeric(20, 4) as on_hand')->get();

        foreach ($places as $place) {
            $where[(int) $place->material_id][] = ['location' => (string) $place->location, 'on_hand' => (string) $place->on_hand];
        }

        $rows = [];

        foreach ($materials->items() as $m) {
            $rows[] = [
                'material_id' => $m->id,
                'code' => $m->code,
                'name' => $m->name,
                'unit' => $m->unit?->getAttribute('code'),
                'on_hand' => Reservations::onHand($m->id),
                'reserved' => Reservations::heldForOthers($m->id, null),
                'available' => Reservations::available($m->id),
                'locations' => $where[$m->id] ?? [],
            ];
        }

        return response()->json([
            'data' => $rows,
            'meta' => ['current_page' => $materials->currentPage(), 'last_page' => $materials->lastPage(), 'per_page' => $materials->perPage(), 'total' => $materials->total()],
        ]);
    }
}
