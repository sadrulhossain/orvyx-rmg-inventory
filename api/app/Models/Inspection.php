<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $inspected_date
 */
#[Fillable(['inspected_date', 'result', 'inspected_quantity', 'defect_points', 'note', 'inspected_by'])]
class Inspection extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['inspected_date' => 'date', 'inspected_quantity' => 'decimal:4', 'defect_points' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
