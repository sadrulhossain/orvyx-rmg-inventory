<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Material;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Material::class) ?? false;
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
            'code' => ['required', 'string', 'max:40', new UniqueInsensitive('materials', 'code', $ignore)],
            'name' => ['required', 'string', 'max:160'],
            'material_category_id' => ['required', 'integer', 'exists:material_categories,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'colour_id' => ['nullable', 'integer', 'exists:colours,id'],
            'size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'reorder_level' => ['nullable', 'numeric', 'decimal:0,4', 'gte:0', 'lt:10000000000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
