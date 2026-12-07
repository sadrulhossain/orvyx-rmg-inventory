<?php

namespace App\Rules;

use App\Models\SupplierMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** A supplier lists a material once per quality and certification. */
final class CatalogueLine
{
    public function __invoke(Validator $validator): void
    {
        /** @var FormRequest $request */
        $request = request();
        $current = $request->route('supplierMaterial');
        $current = $current instanceof SupplierMaterial ? $current : null;

        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $value = fn (string $key) => $request->exists($key) ? $request->input($key) : $current?->getAttribute($key);

        if (self::exists((int) $value('supplier_id'), (int) $value('material_id'), $value('quality'), $value('certification_id'), $current?->id)) {
            $validator->errors()->add('material_id', 'This supplier already lists the material with this quality and certification.');
        }
    }

    public static function exists(int $supplier, int $material, mixed $quality, mixed $certification, ?int $ignore = null): bool
    {
        return SupplierMaterial::query()
            ->where(['supplier_id' => $supplier, 'material_id' => $material])
            ->whereRaw("lower(coalesce(quality, '')) = ?", [mb_strtolower((string) $quality)])
            ->whereRaw('coalesce(certification_id, 0) = ?', [(int) $certification])
            ->when($ignore, fn ($q, $id) => $q->whereKeyNot($id))
            ->exists();
    }
}
