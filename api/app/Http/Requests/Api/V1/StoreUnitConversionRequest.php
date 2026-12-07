<?php

namespace App\Http\Requests\Api\V1;

use App\Models\UnitConversion;
use App\Rules\ConversionPair;
use Illuminate\Foundation\Http\FormRequest;

class StoreUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', UnitConversion::class) ?? false;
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
            'from_unit_id' => ['required', 'integer', 'exists:units,id'],
            'to_unit_id' => ['required', 'integer', 'exists:units,id'],
            'factor' => ['required', 'numeric', 'decimal:0,6', 'gt:0', 'lt:1000000000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [new ConversionPair];
    }
}
