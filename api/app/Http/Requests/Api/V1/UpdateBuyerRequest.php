<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Buyer;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBuyerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Buyer::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $buyer = $this->route('buyer');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreBuyerRequest::fields($buyer instanceof Buyer ? $buyer->id : null));
    }
}
