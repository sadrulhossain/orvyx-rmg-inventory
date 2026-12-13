<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

/** What every numbered document shares: its number, its status flow and telling the approvers. */
final class Documents
{
    /** The next number from a database sequence: PO-000001. */
    public static function number(string $prefix, string $sequence): string
    {
        return $prefix.'-'.str_pad((string) DB::scalar("select nextval('{$sequence}')"), 6, '0', STR_PAD_LEFT);
    }

    /** @return list<string> */
    public static function next(string $flow, string $status): array
    {
        return array_values((array) config("inventory.flows.{$flow}.{$status}", []));
    }

    /**
     * Moves a document along its flow. Approving or rejecting needs the module's `approve` permission and records who did.
     *
     * @param  list<string>  $manual  statuses a person may choose (others are set by the system)
     */
    public static function move(Model $document, string $flow, string $module, string $to, array $manual): void
    {
        $from = (string) $document->getAttribute('status');

        if (! in_array($to, $manual, true) || ! in_array($to, self::next($flow, $from), true)) {
            throw ValidationException::withMessages(['status' => "A {$from} document cannot be moved to {$to}."]);
        }

        $decision = in_array($to, ['approved', 'rejected'], true);
        $governed = Approvals::governs($flow);

        if ($decision) {
            Gate::authorize("{$module}.approve");

            if ($governed) {
                Approvals::assertMay($document, $flow, $to);
            }

            $document->forceFill(['decided_by' => Auth::id(), 'decided_at' => now()]);
        }

        $document->forceFill(['status' => $to])->save();

        if ($governed && $to === 'submitted') {
            Approvals::requested($document, $flow);
        } elseif ($governed && $decision) {
            Approvals::decided($document, $flow, $to);
        }
    }

    /** Notifies everyone who may approve this kind of document. */
    public static function askApproval(string $module, string $template, string $number, string $url): void
    {
        // A permission nobody has been given yet has no row; there is nobody to tell.
        if (Permission::query()->where('name', "{$module}.approve")->doesntExist()) {
            return;
        }

        $approvers = User::permission("{$module}.approve")->whereNull('suspended_at')->get()->reject(fn (User $u) => $u->id === Auth::id());

        Notify::send($approvers, $template, ['number' => $number], $url);
    }
}
