<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Adjustment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Adjustment */
class AdjustmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'type' => $this->getAttribute('type'),
            'lot_id' => $this->getAttribute('lot_id'),
            'lot' => $this->lot?->number,
            'material' => $this->lot?->material?->name,
            'unit' => $this->lot?->material?->unit?->getAttribute('code'),
            'location' => $this->location?->getAttribute('code'),
            'quantity' => $this->getAttribute('quantity'),
            'adjusted_date' => $this->adjusted_date->toDateString(),
            'reason' => $this->getAttribute('reason'),
            'status' => $this->getAttribute('status'),
            'requested_by' => $this->requester?->name,
            'decided_by' => $this->decider?->name,
        ];
    }
}
