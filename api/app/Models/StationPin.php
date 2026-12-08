<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A staff member's PIN for the shared store computers. Only the hash is kept.
 *
 * @property int $user_id
 * @property string $pin_hash
 * @property int $failed_attempts
 * @property Carbon|null $locked_until
 */
#[Fillable(['user_id', 'pin_hash', 'failed_attempts', 'locked_until'])]
#[Hidden(['pin_hash'])]
class StationPin extends Model
{
    use Auditable;

    /** @return list<string> */
    public function auditRedacted(): array
    {
        return ['pin_hash'];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['failed_attempts' => 'integer', 'locked_until' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
