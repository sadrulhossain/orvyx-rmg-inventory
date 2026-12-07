<?php

namespace App\Http\Requests\Api\V1;

use App\Models\MaterialCategory;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MaterialCategory::class) ?? false;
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
            'name' => ['required', 'string', 'max:80', new UniqueInsensitive('material_categories', 'name', $ignore)],
            'division' => ['required', Rule::in(array_keys((array) config('inventory.store_divisions')))],
        ];
    }
}
