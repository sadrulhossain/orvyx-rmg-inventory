<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Supplier;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Supplier::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::fields();
    }

    /** @return array<string, list<mixed>> */
    public static function fields(?int $ignore = null): array
    {
        return [
            'code' => ['required', 'string', 'max:30', new UniqueInsensitive('suppliers', 'code', $ignore)],
            'name' => ['required', 'string', 'max:160'],
            'country' => ['nullable', 'string', 'max:80'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
            'currency' => ['sometimes', 'string', Rule::in(config('inventory.currencies'))],
            'payment_terms_days' => ['nullable', 'integer', 'between:0,365'],
            'lead_time_days' => ['nullable', 'integer', 'between:0,365'],
            'tax_number' => ['nullable', 'string', 'max:40'],
            'bank_details' => ['nullable', 'string', 'max:500'],
            'credit_limit' => ['nullable', 'integer', 'between:0,100000000000000'],
            'contacts' => ['sometimes', 'array', 'max:20'],
            'contacts.*.name' => ['required', 'string', 'max:120'],
            'contacts.*.role' => ['nullable', 'string', 'max:80'],
            'contacts.*.phone' => ['nullable', 'string', 'max:40'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
