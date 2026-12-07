<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $materials_due
 * @property Carbon|null $production_start
 * @property Carbon|null $production_end
 */
#[Fillable(['materials_due', 'production_start', 'production_end'])]
class OrderPlan extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['materials_due' => 'date', 'production_start' => 'date', 'production_end' => 'date'];
    }

    /** @return HasMany<PlanMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(PlanMaterial::class)->orderBy('id');
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class)->orderBy('number');
    }
}
