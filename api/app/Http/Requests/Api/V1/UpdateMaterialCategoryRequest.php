<?php

namespace App\Http\Requests\Api\V1;

use App\Models\MaterialCategory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMaterialCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', MaterialCategory::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $materialCategory = $this->route('materialCategory');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreMaterialCategoryRequest::fields($materialCategory instanceof MaterialCategory ? $materialCategory->id : null));
    }
}
