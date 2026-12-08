<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Material */
class StockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'division' => $this->category?->getAttribute('division'),
            'unit' => $this->unit?->getAttribute('code'),
            'balance' => (string) $this->getAttribute('balance'),
            'reorder_level' => $this->reorder_level,
            'low' => (bool) $this->getAttribute('low'),
            'value' => $this->when((bool) $request->user()?->can('stock.value'), fn () => (int) $this->getAttribute('value')),
        ];
    }
}
