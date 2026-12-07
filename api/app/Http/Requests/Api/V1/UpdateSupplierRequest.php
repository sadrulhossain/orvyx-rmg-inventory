<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Supplier::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $supplier = $this->route('supplier');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreSupplierRequest::fields($supplier instanceof Supplier ? $supplier->id : null));
    }
}
