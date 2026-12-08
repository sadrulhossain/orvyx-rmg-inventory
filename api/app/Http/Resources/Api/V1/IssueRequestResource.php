<?php

namespace App\Http\Resources\Api\V1;

use App\Models\IssueRequest;
use App\Models\IssueRequestLine;
use App\Support\Documents;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin IssueRequest */
class IssueRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->getAttribute('number'),
            'order_id' => $this->getAttribute('order_id'),
            'order' => $this->order?->getAttribute('number'),
            'destination_type' => $this->getAttribute('destination_type'),
            'destination' => $this->getAttribute('destination'),
            'needed_by' => $this->needed_by?->toDateString(),
            'note' => $this->getAttribute('note'),
            'status' => $this->getAttribute('status'),
            'next_statuses' => Documents::next('issue_request', (string) $this->getAttribute('status')),
            'requested_by' => $this->requester?->name,
            'decided_by' => $this->whenLoaded('decider', fn () => $this->decider?->name),
            'issue_id' => $this->whenLoaded('issue', fn () => $this->issue?->id),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (IssueRequestLine $line) => [
                'material_id' => $line->getAttribute('material_id'),
                'material' => $line->material?->name,
                'material_code' => $line->material?->code,
                'unit' => $line->material?->unit?->getAttribute('code'),
                'quantity' => $line->getAttribute('quantity'),
            ])->all()),
        ];
    }
}
