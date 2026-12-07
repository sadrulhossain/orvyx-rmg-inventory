<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Unit;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Unit::class) ?? false;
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
            'code' => ['required', 'string', 'max:12', new UniqueInsensitive('units', 'code', $ignore)],
            'name' => ['required', 'string', 'max:60', new UniqueInsensitive('units', 'name', $ignore)],
        ];
    }
}
