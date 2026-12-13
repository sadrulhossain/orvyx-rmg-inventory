<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One step of an approval trail. Append-only; each step is also written to the audit log. */
#[Fillable(['subject_type', 'subject_id', 'step', 'actor_id', 'reason', 'amount', 'required_role'])]
class ApprovalStep extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Approval steps are append-only.'));
        static::deleting(fn () => throw new LogicException('Approval steps are append-only.'));
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
