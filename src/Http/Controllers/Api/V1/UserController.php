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
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    protected const PRIVILEGED_ROLES = ['super_admin', 'super-admin', 'admin'];

    /**
     * List all users with roles (Admin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $rawSearch = $request->input('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : null;
        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        $actor = $request->user();
        $isSuperAdmin = $actor && method_exists($actor, 'hasAnyRole') && $actor->hasAnyRole(['super_admin', 'super-admin']);

        $users = User::query()
            ->with('roles')
            ->when(! $isSuperAdmin, function ($q) {
                $q->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['super_admin', 'super-admin']));
            })
            ->when($search !== null && $search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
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

        $actor = $request->user();
        $isSelf = $actor !== null && (int) $actor->getKey() === (int) $user->getKey();

        // Prevent self-deactivation or stripping own super_admin role
        if ($isSelf && array_key_exists('status', $validated) && ! $validated['status']) {
            abort(403, 'You cannot deactivate your own account.');
        }

        if ($roles !== null) {
            $this->assertCanAssignRoles($actor, $roles, $user);
        }

        $passwordChanged = ! empty($validated['password']);
        if (! $passwordChanged) {
            unset($validated['password']);
        }

        $user->update($validated);

        if ($roles !== null) {
            $user->syncRoles($roles);
        }

        if ($passwordChanged || $roles !== null || (array_key_exists('status', $validated) && ! $validated['status'])) {
            $user->tokens()->delete();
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

        $isSelf = $target !== null && is_object($actor) && (int) $actor->getKey() === (int) $target->getKey();

        if ($isSuperAdmin) {
            if ($isSelf && ! array_intersect($roles, ['super_admin', 'super-admin'])) {
                abort(403, 'You cannot remove your own super administrator role.');
            }

            return;
        }

        if ($isSelf) {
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

        // Non-admin actors cannot assign roles holding permissions they do not personally possess
        $isAdmin = is_object($actor) && method_exists($actor, 'hasRole') && $actor->hasRole('admin');
        if (! $isAdmin && is_object($actor) && method_exists($actor, 'can')) {
            $roleModels = Role::query()->whereIn('name', $roles)->with('permissions')->get();
            foreach ($roleModels as $roleModel) {
                foreach ($roleModel->permissions as $permission) {
                    if (! $actor->can($permission->name)) {
                        abort(403, 'You cannot assign roles with permissions you do not hold.');
                    }
                }
            }
        }
    }
}
