<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Style;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreStyleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Style::class) ?? false;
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
            'code' => ['required', 'string', 'max:40', new UniqueInsensitive('styles', 'code', $ignore)],
            'name' => ['required', 'string', 'max:160'],
            'buyer_id' => ['nullable', 'integer', 'exists:buyers,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
