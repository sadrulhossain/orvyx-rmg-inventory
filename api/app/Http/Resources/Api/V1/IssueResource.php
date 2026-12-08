<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Issue;
use App\Models\IssueLine;
use App\Models\StoreReturn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Issue */
class IssueResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'request' => $this->request?->getAttribute('number'),
            'issue_request_id' => $this->getAttribute('issue_request_id'),
            'order' => $this->order?->getAttribute('number'),
            'destination_type' => $this->getAttribute('destination_type'),
            'destination' => $this->getAttribute('destination'),
            'issued_date' => $this->issued_date->toDateString(),
            'note' => $this->getAttribute('note'),
            'issued_by' => $this->issuer?->name,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (IssueLine $line) => [
                'id' => $line->id,
                'lot_id' => $line->getAttribute('lot_id'),
                'lot' => $line->lot?->number,
                'material' => $line->lot?->material?->name,
                'material_code' => $line->lot?->material?->code,
                'unit' => $line->lot?->material?->unit?->getAttribute('code'),
                'location_id' => $line->getAttribute('location_id'),
                'location' => $line->location?->getAttribute('code'),
                'quantity' => $line->getAttribute('quantity'),
                'returns' => $line->returns->map(fn (StoreReturn $r) => [
                    'number' => $r->getAttribute('number'),
                    'returned_date' => $r->returned_date->toDateString(),
                    'quantity' => $r->getAttribute('quantity'),
                    'location' => $r->location?->getAttribute('code'),
                    'reason' => $r->getAttribute('reason'),
                ])->all(),
            ])->all()),
        ];
    }
}
