<?php

namespace Celios\Core\Http\Controllers\Api\V1;

use Celios\Core\Http\Controllers\Controller;
use Celios\Core\Http\Resources\V1\UserResource;
use Celios\Core\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserController extends Controller
{
    protected const PRIVILEGED_ROLES = ['super_admin', 'super-admin', 'admin'];

    /**
     * List all users with roles (Admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $search = $request->input('search');
        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $users = User::query()
            ->with('roles')
            ->when($search, fn ($q, $search) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * Create a new user account (Admin).
     */
    public function store(Request $request): UserResource
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', PasswordRule::defaults()],
            'status' => ['boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $roles = $validated['roles'] ?? null;
        unset($validated['roles']);

        if ($roles !== null) {
            $this->assertCanAssignRoles($request->user(), $roles);
        }

        $user = User::create($validated);

        if ($roles !== null) {
            $user->syncRoles($roles);
        }

        return new UserResource($user->load('roles'));
    }

    /**
     * Show user details (Admin).
     */
    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user->load('roles'));
    }

    /**
     * Update an existing user account and roles (Admin).
     */
    public function update(Request $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', PasswordRule::defaults()],
            'status' => ['boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $roles = $validated['roles'] ?? null;
        unset($validated['roles']);

        if ($roles !== null) {
            $this->assertCanAssignRoles($request->user(), $roles, $user);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        if ($roles !== null) {
            $user->syncRoles($roles);
        }

        return new UserResource($user->load('roles'));
    }

    /**
     * Delete a user account (Admin).
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }

    /**
     * Prevent non-super-admins from assigning/removing privileged roles or escalating their own roles.
     *
     * @param  array<int, string>  $roles
     */
    protected function assertCanAssignRoles(mixed $actor, array $roles, ?User $target = null): void
    {
        $isSuperAdmin = is_object($actor)
            && method_exists($actor, 'hasAnyRole')
            && $actor->hasAnyRole(['super_admin', 'super-admin']);

        if ($isSuperAdmin) {
            return;
        }

        if ($target !== null && is_object($actor) && (int) $actor->getKey() === (int) $target->getKey()) {
            abort(403, 'You cannot modify your own roles.');
        }

        foreach ($roles as $role) {
            if (in_array($role, self::PRIVILEGED_ROLES, true)) {
                abort(403, 'Only super administrators can assign privileged roles.');
            }
        }

        if ($target !== null && $target->hasAnyRole(self::PRIVILEGED_ROLES)) {
            abort(403, 'Only super administrators can modify roles of privileged accounts.');
        }
    }
}
