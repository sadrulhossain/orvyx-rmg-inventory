<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Station;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits what a shared station account may change, whatever its roles: only the store's entry routes,
 * never an approval, and only with an open PIN batch. Reading follows the roles as usual.
 */
class EnsureStationBatch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->getAttribute('is_station') || $request->isMethodSafe()
            || $request->is('api/v1/station/batches', 'api/v1/logout', 'api/v1/me/notifications/*')) {
            return $next($request);
        }

        $allowed = $request->is(...array_map(fn (string $path) => "api/v1/{$path}", (array) config('inventory.station.writes')));
        abort_unless($allowed && ! in_array($request->input('status'), ['approved', 'rejected'], true), 403, 'A shared computer cannot do this.');

        $staff = Station::resolve($user, $request->header(Station::HEADER));

        if ($staff === null) {
            throw ValidationException::withMessages(['station_pin' => 'Enter your PIN first, then save again.']);
        }

        $request->attributes->set(Station::STAFF, $staff);

        return $next($request);
    }
}
