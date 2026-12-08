<?php

namespace App\Support;

use App\Models\StationPin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared store computers. A computer signs in once as a station account; a staff member then enters a PIN,
 * which opens a short batch. Entries made in the batch are recorded as that person. The PIN never signs
 * anyone in and never adds a permission.
 */
final class Station
{
    /** The request header that carries the open batch. */
    public const HEADER = 'X-Station-Batch';

    /** Request attribute holding the staff member of this request. */
    public const STAFF = 'station_staff';

    /** Who an entry is recorded as: the staff member of the batch, otherwise the signed-in user. */
    public static function actorId(): ?int
    {
        $staff = request()->attributes->get(self::STAFF);

        return $staff instanceof User ? $staff->id : (Auth::id() === null ? null : (int) Auth::id());
    }

    public static function setPin(User $user, string $pin): void
    {
        if ($user->getAttribute('is_station')) {
            throw ValidationException::withMessages(['pin' => 'A shared computer account has no PIN.']);
        }

        StationPin::query()->updateOrCreate(['user_id' => $user->id], ['pin_hash' => Hash::make($pin), 'failed_attempts' => 0, 'locked_until' => null]);
    }

    public static function removePin(User $user): void
    {
        StationPin::query()->where('user_id', $user->id)->get()->each->delete();
    }

    /**
     * Staff who can enter a PIN.
     *
     * @return list<array{id: int, name: string}>
     */
    public static function staff(): array
    {
        $users = User::query()->whereNull('suspended_at')->where('is_station', false)
            ->whereIn('id', StationPin::query()->select('user_id'))->orderBy('name')->get();

        return array_values($users->map(fn (User $u) => ['id' => $u->id, 'name' => (string) $u->name])->all());
    }

    /**
     * Checks the PIN and opens a batch. Wrong tries are counted per person and lock the PIN for a while.
     *
     * @return array{token: string, staff: string, expires_at: string}
     */
    public static function open(User $station, int $staffId, string $pin): array
    {
        // Counted inside a lock, so parallel guesses cannot share one attempt. The failure is thrown after commit.
        [$staff, $record, $error] = DB::transaction(function () use ($staffId, $pin): array {
            $record = StationPin::query()->where('user_id', $staffId)->lockForUpdate()->first();
            $staff = $record?->user;

            if ($record === null || $staff === null || $staff->isSuspended() || $staff->getAttribute('is_station')) {
                return [null, null, 'Wrong name or PIN.'];
            }

            if ($record->locked_until?->isFuture()) {
                return [$staff, $record, 'Too many wrong tries. Wait, or ask an administrator to set a new PIN.'];
            }

            if (! Hash::check($pin, $record->pin_hash)) {
                $tries = $record->failed_attempts + 1;
                $locked = $tries >= (int) config('inventory.station.max_attempts');
                self::count($record, $locked ? 0 : $tries, $locked);
                Audit::record($locked ? 'pin_locked' : 'pin_failed', $staff);

                return [$staff, $record, 'Wrong name or PIN.'];
            }

            self::count($record, 0, false);

            return [$staff, $record, null];
        });

        if ($error !== null || $staff === null || $record === null) {
            throw ValidationException::withMessages(['pin' => $error ?? 'Wrong name or PIN.']);
        }

        $token = Str::random(48);
        $expires = now()->addMinutes((int) config('inventory.station.batch_minutes'));
        Cache::put(self::key($token), ['station' => $station->id, 'staff' => $staff->id, 'pin' => hash('sha256', $record->pin_hash)], $expires);
        Audit::record('station_batch_opened', $staff);

        return ['token' => $token, 'staff' => (string) $staff->name, 'expires_at' => $expires->toIso8601String()];
    }

    /** The staff member of a live batch opened on this station; null once it ends or their PIN or account changes. */
    public static function resolve(User $station, ?string $token): ?User
    {
        $batch = $token === null || $token === '' ? null : Cache::get(self::key($token));

        if (! is_array($batch) || $batch['station'] !== $station->id) {
            return null;
        }

        $record = StationPin::query()->where('user_id', $batch['staff'])->first();
        $staff = $record?->user;

        return $record !== null && $staff !== null && ! $staff->isSuspended() && hash('sha256', $record->pin_hash) === $batch['pin'] ? $staff : null;
    }

    public static function close(?string $token): void
    {
        if ($token !== null && $token !== '') {
            Cache::forget(self::key($token));
        }
    }

    /** Not through the model: counting tries is not a change worth an audit line of its own. */
    private static function count(StationPin $record, int $tries, bool $lock): void
    {
        DB::table('station_pins')->where('id', $record->id)->update([
            'failed_attempts' => $tries,
            'locked_until' => $lock ? now()->addMinutes((int) config('inventory.station.lock_minutes')) : null,
        ]);
    }

    private static function key(string $token): string
    {
        return 'station-batch:'.hash('sha256', $token);
    }
}
