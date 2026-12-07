<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Size;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreSizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Size::class) ?? false;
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
            'name' => ['required', 'string', 'max:30', new UniqueInsensitive('sizes', 'name', $ignore)],
            'sort' => ['sometimes', 'integer', 'between:0,10000'],
        ];
    }
}
