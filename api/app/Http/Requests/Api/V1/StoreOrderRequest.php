<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Order;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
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
            'number' => ['required', 'string', 'max:40', new UniqueInsensitive('orders', 'number', $ignore)],
            'buyer_id' => ['required', 'integer', 'exists:buyers,id'],
            'style_id' => ['required', 'integer', 'exists:styles,id'],
            'buyer_reference' => ['nullable', 'string', 'max:80'],
            'order_date' => ['required', 'date_format:Y-m-d'],
            'ship_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:order_date'],
            'packing_method' => ['nullable', Rule::in(array_keys((array) config('inventory.packing_methods')))],
            'pieces_per_carton' => ['nullable', 'integer', 'between:1,100000'],
            'packing_notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'certification_ids' => ['sometimes', 'array', 'max:20'],
            'certification_ids.*' => ['integer', 'distinct', 'exists:certifications,id'],
        ];
    }
}
