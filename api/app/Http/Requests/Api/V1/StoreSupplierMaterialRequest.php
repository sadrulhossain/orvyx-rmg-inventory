<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SupplierMaterial;
use App\Rules\CatalogueLine;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SupplierMaterial::class) ?? false;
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
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'quality' => ['nullable', 'string', 'max:120'],
            'certification_id' => ['nullable', 'integer', 'exists:certifications,id'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [new CatalogueLine];
    }
}
