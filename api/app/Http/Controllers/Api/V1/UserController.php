<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignableRoles;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\Audit;
use App\Support\ListQuery;
use App\Support\Notify;
use App\Support\Station;
use App\Support\UserList;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * List users
     *
     * Paginated, 15 per page, oldest first. `search` matches name and email; `sort` takes `name`, `email` or
     * `created_at` (prefix `-` for descending); `status` is `active` or `suspended`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(
            UserList::query($request)->with('roles')->paginate(ListQuery::perPage($request))->withQueryString(),
        );
    }

    /** Show a user */
    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user->load('roles'));
    }

    /** Create a user */
    public function store(StoreUserRequest $request): UserResource
    {
        $data = $request->validated();
        $user = User::query()->create(collect($data)->only(['name', 'email', 'password', 'is_station'])->all());
        $this->applyPin($user, $data);
        $user->syncRoles($data['roles'] ?? []);
        Audit::record('roles_changed', $user, [], ['roles' => $user->roles->pluck('name')->sort()->values()->all()]);

        return new UserResource($user->load('roles'));
    }

    /**
     * Update a user
     *
     * A blank password keeps the current one. `roles` replaces the user's roles (roles you may not assign, such as the superadmin role, are kept as they are); a new password signs the user out everywhere.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();
        // A shared computer account has no PIN and is never the account you are working in.
        if (($data['is_station'] ?? false) && $user->is($request->user())) {
            throw ValidationException::withMessages(['is_station' => 'You cannot turn your own account into a shared computer.']);
        }

        $fields = collect($data)->only(['name', 'email', 'password', 'is_station'])->all();

        if (($fields['password'] ?? null) === null) {
            unset($fields['password']);
        }

        $user->update($fields);
        $this->applyPin($user, $data);

        if (isset($fields['password'])) {
            $user->revokeSessions();

            if ($user->isNot($request->user())) {
                Notify::send([$user], 'account.password_changed', ['name' => $user->name]);
            }
        }

        if (array_key_exists('roles', $data)) {
            // Roles the actor may not assign (the superadmin role, roles above their own permissions) stay as they are.
            $keep = $user->roles->pluck('name')->diff(AssignableRoles::names($request->user()))->all();
            $before = $user->roles->pluck('name')->sort()->values()->all();
            $user->syncRoles([...$data['roles'], ...$keep]);
            $after = $user->load('roles')->roles->pluck('name')->sort()->values()->all();

            if ($before !== $after) {
                Audit::record('roles_changed', $user, ['roles' => $before], ['roles' => $after]);
            }
        }

        return new UserResource($user->load('roles'));
    }

    /** Delete a user (never yourself) */
    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }

    /** @param  array<string, mixed>  $data */
    private function applyPin(User $user, array $data): void
    {
        if ($user->is_station) {
            Station::removePin($user);
        }

        if (! empty($data['pin'])) {
            Station::setPin($user, (string) $data['pin']);
        }
    }
}
