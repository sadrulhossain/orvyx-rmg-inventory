<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Material::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $material = $this->route('material');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreMaterialRequest::fields($material instanceof Material ? $material->id : null));
    }
}
