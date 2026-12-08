<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Changing the password or the store PIN needs the current password. Email is not editable here.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'current_password' => ['required_with:password,pin', 'string', 'current_password:api'],
            'pin' => ['sometimes', 'string', 'regex:/^\d{4,6}$/'],
            'password' => ['sometimes', 'string', 'min:12', 'max:255', 'confirmed', 'different:current_password'],
        ];
    }
}
