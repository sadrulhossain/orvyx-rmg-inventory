<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Certification;
use App\Rules\UniqueInsensitive;
use Illuminate\Foundation\Http\FormRequest;

class StoreCertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Certification::class) ?? false;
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
            'name' => ['required', 'string', 'max:80', new UniqueInsensitive('certifications', 'name', $ignore)],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
