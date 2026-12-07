<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Style;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStyleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Style::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $style = $this->route('style');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreStyleRequest::fields($style instanceof Style ? $style->id : null));
    }
}
