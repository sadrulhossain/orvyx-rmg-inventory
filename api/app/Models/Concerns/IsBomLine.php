<?php

namespace App\Models\Concerns;

use App\Models\Colour;
use App\Models\Material;
use App\Models\Size;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A material used by a style or planned for an order: consumption per piece in the material's stock unit. */
trait IsBomLine
{
    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** @return BelongsTo<Colour, $this> */
    public function colour(): BelongsTo
    {
        return $this->belongsTo(Colour::class);
    }

    /** @return BelongsTo<Size, $this> */
    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    protected function initializeIsBomLine(): void
    {
        $this->mergeFillable(['material_id', 'colour_id', 'size_id', 'consumption', 'wastage_percent']);
        $this->mergeCasts(['consumption' => 'decimal:4', 'wastage_percent' => 'decimal:2']);
    }
}
