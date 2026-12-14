<?php

namespace App\Models;

use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'country', 'contact_person', 'phone', 'email', 'address', 'active', 'currency', 'payment_terms_days', 'lead_time_days', 'tax_number', 'bank_details', 'credit_limit'])]
class Supplier extends Model implements Attachable
{
    use Auditable;
    use HasAttachments;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'credit_limit' => 'integer',
        ];
    }

    /** @return HasMany<SupplierContact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class)->orderBy('id');
    }
}
