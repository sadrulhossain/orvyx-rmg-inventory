<?php

namespace App\Support\Lists;

use App\Models\Order;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class OrderList
{
    /** @return Builder<Order> */
    public static function query(Request $request): Builder
    {
        return ListQuery::apply(
            Order::query()->with(['buyer', 'style', 'certifications'])->withSum('lines', 'quantity'),
            $request,
            search: ['number', 'buyer_reference'],
            sortable: ['id', 'number', 'order_date', 'ship_date'],
            filters: [
                'status' => fn (Builder $q, string $value) => $q->where('status', $value),
                'buyer_id' => fn (Builder $q, string $value) => $q->where('buyer_id', (int) $value),
            ],
            default: '-id',
        );
    }
}
