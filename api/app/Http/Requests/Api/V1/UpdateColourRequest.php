<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Colour;
use Illuminate\Foundation\Http\FormRequest;

class UpdateColourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Colour::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $colour = $this->route('colour');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreColourRequest::fields($colour instanceof Colour ? $colour->id : null));
    }
}
