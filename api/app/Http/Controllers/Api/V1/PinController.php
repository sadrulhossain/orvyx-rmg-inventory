<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Station;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PinController extends Controller
{
    /** Remove a user's store PIN */
    public function destroy(User $user): Response
    {
        Gate::authorize('update', $user);
        Station::removePin($user);

        return response()->noContent();
    }
}
