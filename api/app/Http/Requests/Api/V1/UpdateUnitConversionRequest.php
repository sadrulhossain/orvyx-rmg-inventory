<?php

namespace App\Http\Requests\Api\V1;

use App\Models\UnitConversion;
use App\Rules\ConversionPair;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', UnitConversion::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unitConversion = $this->route('unitConversion');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreUnitConversionRequest::fields($unitConversion instanceof UnitConversion ? $unitConversion->id : null));
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [new ConversionPair];
    }
}
