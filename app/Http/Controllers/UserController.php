<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = \App\Models\User::query()
            ->with('roles:id,name')
            ->select('id_user', 'username', 'role', 'created_at', 'updated_at')
            ->when($search !== '', fn($query) => $query->where('username', 'like', "%{$search}%"))
            ->orderBy('username')
            ->paginate(10)
            ->withQueryString();
        abort_unless(auth()->user()->can('users.view'), 403);

        return view('users.index', ['users' => $users, 'search' => $search, 'roles' => Role::query()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('users.create'), 403);
        return view('users.create', ['roles' => Role::query()->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.create'), 403);
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:20', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        $actorId = Auth::id();

        DB::transaction(function () use ($validated, $actorId): void {
            $now = now();
            $userId = DB::table('users')->insertGetId([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'role' => $this->legacyRoleValue($validated['role']),
                'created_by' => $actorId ?? 0,
                'updated_by' => $actorId ?? 0,
                'posted_by' => $actorId ?? 0,
                'created_at' => $now,
                'updated_at' => $now,
            ], 'id_user');

            if ($actorId === null) {
                DB::table('users')->where('id_user', $userId)->update([
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'posted_by' => $userId,
                ]);
            }

            \App\Models\User::query()->findOrFail($userId)->syncRoles([$validated['role']]);
        });

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(int $user): View
    {
        abort_unless(auth()->user()->can('users.update'), 403);
        $user = \App\Models\User::query()->with('roles:id,name')->where('id_user', $user)->firstOrFail();

        return view('users.edit', ['user' => $user, 'roles' => Role::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.update'), 403);
        abort_unless(DB::table('users')->where('id_user', $user)->exists(), 404);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'username')->ignore($user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        $changes = [
            'username' => $validated['username'],
            'role' => $this->legacyRoleValue($validated['role']),
            'updated_by' => Auth::id() ?? $user,
            'updated_at' => now(),
        ];

        if (!empty($validated['password'])) {
            $changes['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $changes, $validated): void {
            $current = DB::table('users')
                ->where('id_user', $user)
                ->lockForUpdate()
                ->first(['id_user']);
            abort_if($current === null, 404);

            DB::table('users')->where('id_user', $user)->update($changes);
            \App\Models\User::query()->findOrFail($user)->syncRoles([$validated['role']]);
        });

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(int $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.delete'), 403);
        $deleted = DB::transaction(function () use ($user): bool {
            $current = DB::table('users')
                ->where('id_user', $user)
                ->lockForUpdate()
                ->first(['id_user']);
            abort_if($current === null, 404);

            if ($this->isReferencedByOperationalData($user)) {
                return false;
            }

            DB::table('users')->where('id_user', $user)->delete();

            return true;
        });

        if (!$deleted) {
            return redirect()->route('users.index')
                ->with('error', 'User tidak dapat dihapus karena masih digunakan pada data operasional.');
        }

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }

    private function isReferencedByOperationalData(int $user): bool
    {
        if (
            Schema::hasTable('service_requests') && DB::table('service_requests')
                ->where('created_by', $user)
                ->orWhere('posted_by', $user)
                ->orWhere('updated_by', $user)
                ->exists()
        ) {
            return true;
        }

        if (Schema::hasTable('approval') && DB::table('approval')->where('accounting_id', $user)->exists()) {
            return true;
        }

        return Schema::hasTable('work_orders')
            && DB::table('work_orders')->where('completed_by', $user)->exists();
    }

    private function legacyRoleValue(string $role): string
    {
        return match ($role) {
            'admin', 'accounting' => $role,
            default => 'super_admin',
        };
    }

    public function permissions(): View
    {
        $roles = Role::query()
            ->whereIn('name', ['admin', 'accounting', 'super_admin'])
            ->where('guard_name', 'web')
            ->with('permissions')
            ->orderBy('name')
            ->get();
        $permissions = Permission::query()->orderBy('name')->get()->groupBy(fn (Permission $permission) => explode('.', $permission->name, 2)[0]);

        return view('users.permissions', compact('roles', 'permissions'));
    }

    public function updatePermissions(Request $request, string $role): RedirectResponse
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
        abort_unless(in_array($role, ['admin', 'accounting', 'super_admin'], true), 404);
        $roleModel = Role::query()->where('name', $role)->where('guard_name', 'web')->firstOrFail();
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
        $permissions = $validated['permissions'] ?? [];
        if ($role !== 'super_admin') {
            $permissions = array_values(array_filter($permissions, static fn (string $permission): bool => $permission !== 'roles.manage'));
        }
        $roleModel->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('permissions.index')->with('success', "Permission role {$roleModel->name} berhasil diperbarui.");
    }
}
