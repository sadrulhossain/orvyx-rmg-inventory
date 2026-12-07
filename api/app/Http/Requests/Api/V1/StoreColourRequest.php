<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Colour;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreColourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Colour::class) ?? false;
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
            'name' => ['required', 'string', 'max:80', new UniqueInsensitive('colours', 'name', $ignore)],
            'code' => ['nullable', 'string', 'max:40'],
        ];
    }
}
