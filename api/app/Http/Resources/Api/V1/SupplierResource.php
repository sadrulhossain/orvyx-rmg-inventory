<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Supplier */
class SupplierResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'country' => $this->country,
            'contact_person' => $this->contact_person,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'active' => $this->active,
            'currency' => $this->currency,
            'payment_terms_days' => $this->payment_terms_days,
            'lead_time_days' => $this->lead_time_days,
            'tax_number' => $this->tax_number,
            'bank_details' => $this->bank_details,
            'credit_limit' => $this->credit_limit,
            'contacts' => $this->contacts->map(fn ($c) => ['name' => $c->name, 'role' => $c->role, 'phone' => $c->phone, 'email' => $c->email])->all(),
        ];
    }
}
