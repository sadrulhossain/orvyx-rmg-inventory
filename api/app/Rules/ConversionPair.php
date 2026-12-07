<?php

namespace App\Rules;

use App\Models\UnitConversion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Two different units, defined once in one direction only, so two conversions can never disagree. */
final class ConversionPair
{
    public function __invoke(Validator $validator): void
    {
        /** @var FormRequest $request */
        $request = request();
        $current = $request->route('unitConversion');
        $current = $current instanceof UnitConversion ? $current : null;
        $from = (int) $request->input('from_unit_id', $current?->from_unit_id);
        $to = (int) $request->input('to_unit_id', $current?->to_unit_id);

        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        if ($from === $to) {
            $validator->errors()->add('to_unit_id', 'Choose two different units.');

            return;
        }

        $defined = UnitConversion::query()
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->where(fn ($q) => $q->where(['from_unit_id' => $from, 'to_unit_id' => $to])->orWhere(fn ($r) => $r->where(['from_unit_id' => $to, 'to_unit_id' => $from])))
            ->exists();

        if ($defined) {
            $validator->errors()->add('to_unit_id', 'A conversion between these units already exists.');
        }
    }
}
