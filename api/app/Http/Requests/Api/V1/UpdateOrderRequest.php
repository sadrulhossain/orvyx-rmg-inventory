<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Order::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $order = $this->route('order');
        $rules = StoreOrderRequest::fields($order instanceof Order ? $order->id : null);

        // The ship date is checked against the stored order date when only the ship date is sent.
        if (! $this->has('order_date') && $order instanceof Order) {
            $rules['ship_date'] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$order->order_date->toDateString()];
        }

        return array_map(fn (array $r) => ['sometimes', ...$r], $rules);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $order = $this->route('order');

            if (! $order instanceof Order) {
                return;
            }

            if ($order->isLocked()) {
                $validator->errors()->add('status', "A {$order->status} order cannot be changed.");
            } elseif ($order->status !== 'draft' && $this->has('style_id') && $this->integer('style_id') !== $order->style_id) {
                $validator->errors()->add('style_id', 'The style can be changed only while the order is a draft.');
            }
        }];
    }
}
