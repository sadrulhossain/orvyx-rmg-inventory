<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Size;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Size::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $size = $this->route('size');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreSizeRequest::fields($size instanceof Size ? $size->id : null));
    }
}
