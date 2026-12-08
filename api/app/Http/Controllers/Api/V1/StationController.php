<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Station;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StationController extends Controller
{
    /**
     * Staff who can work on this shared computer
     *
     * @return array{data: list<array{id: int, name: string}>}
     */
    public function staff(): array
    {
        Gate::authorize('use-station');

        return ['data' => Station::staff()];
    }

    /**
     * Enter a PIN to open an entry batch
     *
     * Send the returned `token` in the `X-Station-Batch` header with each entry.
     *
     * @return array{data: array{token: string, staff: string, expires_at: string}}
     */
    public function open(Request $request): array
    {
        Gate::authorize('use-station');
        $data = $request->validate(['user_id' => ['required', 'integer'], 'pin' => ['required', 'string', 'max:10']]);
        /** @var User $station */
        $station = $request->user();

        return ['data' => Station::open($station, (int) $data['user_id'], $data['pin'])];
    }

    /** End the batch */
    public function close(Request $request): Response
    {
        Gate::authorize('use-station');
        Station::close($request->header(Station::HEADER));

        return response()->noContent();
    }
}
