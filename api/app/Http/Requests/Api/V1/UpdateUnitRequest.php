<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Unit::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unit = $this->route('unit');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreUnitRequest::fields($unit instanceof Unit ? $unit->id : null));
    }
}
