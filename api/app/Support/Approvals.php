<?php

namespace App\Support;

use App\Models\ApprovalStep;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Who may approve what. Four documents are governed (requisition, purchase order, stock adjustment, stock-count
 * variances): nobody approves their own request, a rejection needs a reason, and an amount above the limit set
 * in Settings needs the senior role. Below the limit, or with no limit set, the module's `.approve` permission is enough.
 * Every step is kept in approval_steps and written to the audit log.
 */
final class Approvals
{
    /** Flow name => the approval_<flow>_limit / approval_<flow>_role settings. */
    public const FLOWS = ['requisition', 'purchase_order', 'adjustment', 'stock_count'];

    public static function governs(string $flow): bool
    {
        return in_array($flow, self::FLOWS, true);
    }

    /** Paisa above which the senior role must approve; null = no limit. */
    public static function limit(string $flow): ?int
    {
        $limit = Settings::get("approval_{$flow}_limit");

        return $limit === null || $limit === '' ? null : (int) $limit;
    }

    public static function role(string $flow): ?string
    {
        $role = Settings::get("approval_{$flow}_role");

        return is_string($role) && $role !== '' ? $role : null;
    }

    /** The document was submitted: remember who asked, so they cannot also approve. */
    public static function requested(Model $document, string $flow): void
    {
        self::step($document, $flow, 'requested', null, Station::actorId());
    }

    /** Called before an approval or rejection is saved, after the permission check. */
    public static function assertMay(Model $document, string $flow, string $to): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $requester = self::requester($document, $flow);

        if ($requester !== null && $requester === (int) $user->getKey()) {
            throw new AuthorizationException('Nobody approves their own request.');
        }

        if ($to === 'rejected' && self::reason() === null) {
            throw ValidationException::withMessages(['reason' => 'Give the reason for rejecting.']);
        }

        if ($to !== 'approved') {
            return;
        }

        $limit = self::limit($flow);
        $role = self::role($flow);

        if ($limit !== null && $role !== null && self::amount($document, $flow) > $limit && ! $user->isSuperadmin() && ! $user->hasRole($role)) {
            throw new AuthorizationException("This is over the limit; it needs approval by {$role}.");
        }
    }

    /** Records an approval or rejection. */
    public static function decided(Model $document, string $flow, string $to): void
    {
        self::step($document, $flow, $to, self::reason(), (int) Auth::id());
    }

    /** What the document is worth, in paisa, at the prices on hand. */
    public static function amount(Model $document, string $flow): int
    {
        $id = $document->getKey();

        $sql = match ($flow) {
            'requisition' => 'select coalesce(round(sum(rl.quantity * coalesce((select l.unit_price from lots l where l.material_id = rl.material_id order by l.id desc limit 1), 0))), 0)::bigint
                from requisition_lines rl where rl.requisition_id = ?',
            'purchase_order' => 'select coalesce(round(sum(quantity * unit_price)), 0)::bigint from purchase_order_lines where purchase_order_id = ?',
            'adjustment' => 'select coalesce(round(abs(a.quantity) * l.unit_price), 0)::bigint from adjustments a join lots l on l.id = a.lot_id where a.id = ?',
            'stock_count' => 'select coalesce(round(sum(abs(s.counted_quantity - s.expected_quantity) * l.unit_price)), 0)::bigint
                from stock_count_lines s join lots l on l.id = s.lot_id where s.stock_count_id = ? and s.counted_quantity is not null',
            default => null,
        };

        return $sql === null ? 0 : (int) DB::scalar($sql, [$id]);
    }

    private static function requester(Model $document, string $flow): ?int
    {
        $asked = ApprovalStep::query()->where('subject_type', $flow)->where('subject_id', $document->getKey())->where('step', 'requested')->latest('id')->value('actor_id');
        $asked ??= $document->getAttribute('requested_by') ?? $document->getAttribute('created_by');

        return $asked === null ? null : (int) $asked;
    }

    private static function reason(): ?string
    {
        $reason = trim((string) request()->input('reason', ''));

        return $reason === '' ? null : mb_substr($reason, 0, 500);
    }

    private static function step(Model $document, string $flow, string $step, ?string $reason, ?int $actor): void
    {
        $amount = self::amount($document, $flow);
        $limit = self::limit($flow);
        $role = $limit !== null && $amount > $limit ? self::role($flow) : null;

        ApprovalStep::query()->create([
            'subject_type' => $flow, 'subject_id' => $document->getKey(), 'step' => $step,
            'actor_id' => $actor, 'reason' => $reason, 'amount' => $amount, 'required_role' => $role,
        ]);
        Audit::record("approval.{$step}", $document, [], array_filter(['amount' => $amount, 'reason' => $reason, 'required_role' => $role], fn ($v) => $v !== null));
    }
}
