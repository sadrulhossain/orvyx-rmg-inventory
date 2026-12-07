<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Buyer;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreBuyerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Buyer::class) ?? false;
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
            'code' => ['required', 'string', 'max:30', new UniqueInsensitive('buyers', 'code', $ignore)],
            'name' => ['required', 'string', 'max:160'],
            'country' => ['nullable', 'string', 'max:80'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
