<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Style;
use App\Support\Bom;
use Illuminate\Foundation\Http\FormRequest;

class SyncStyleBomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Style::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return Bom::rules();
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [Bom::noRepeats(...)];
    }
}
