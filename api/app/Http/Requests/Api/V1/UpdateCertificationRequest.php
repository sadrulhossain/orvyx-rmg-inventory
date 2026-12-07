<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Certification;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Certification::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $certification = $this->route('certification');

        return array_map(fn (array $rules) => ['sometimes', ...$rules], StoreCertificationRequest::fields($certification instanceof Certification ? $certification->id : null));
    }
}
