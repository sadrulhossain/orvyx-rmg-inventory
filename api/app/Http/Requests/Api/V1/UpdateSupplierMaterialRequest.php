<?php

namespace App\Http\Requests\Api\V1;

use App\Models\SupplierMaterial;
use App\Rules\CatalogueLine;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SupplierMaterial::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $supplierMaterial = $this->route('supplierMaterial');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreSupplierMaterialRequest::fields($supplierMaterial instanceof SupplierMaterial ? $supplierMaterial->id : null));
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [new CatalogueLine];
    }
}
