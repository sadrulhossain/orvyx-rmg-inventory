<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StockCount;
use App\Models\StockCountLine;
use App\Support\StockCounts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An open count is blind: the expected quantity and variance appear only once it is submitted.
 *
 * @mixin StockCount
 */
class StockCountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $blind = $this->getAttribute('status') === 'open';

        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'division' => $this->getAttribute('division'),
            'location_id' => $this->getAttribute('location_id'),
            'location' => $this->location?->getAttribute('code'),
            'count_date' => $this->count_date->toDateString(),
            'status' => $this->getAttribute('status'),
            'note' => $this->getAttribute('note'),
            'created_by' => $this->creator?->name,
            'decided_by' => $this->decider?->name,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (StockCountLine $l) => [
                'id' => $l->id,
                'material' => $l->material?->name,
                'material_code' => $l->material?->code,
                'unit' => $l->material?->unit?->getAttribute('code'),
                'lot' => $l->lot?->number,
                'shade_lot' => $l->lot?->shade_lot,
                'location' => $l->location?->getAttribute('code'),
                'counted_quantity' => $l->counted_quantity,
                'expected_quantity' => $blind ? null : $l->expected_quantity,
                'variance' => $blind ? null : StockCounts::variance($l),
                'reason' => $l->reason,
            ])->all()),
        ];
    }
}
