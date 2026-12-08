<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $issued_date
 */
#[Fillable(['number', 'issue_request_id', 'order_id', 'destination_type', 'destination', 'issued_date', 'note', 'issued_by'])]
class Issue extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['issued_date' => 'date'];
    }

    /** @return BelongsTo<IssueRequest, $this> */
    public function request(): BelongsTo
    {
        return $this->belongsTo(IssueRequest::class, 'issue_request_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return HasMany<IssueLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(IssueLine::class)->orderBy('id');
    }
}
