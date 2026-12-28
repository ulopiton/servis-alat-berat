<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        abort_unless(auth()->user()->can('users.view'), 403);
        $users = User::query()
            ->with('roles:id,name')
            ->select('id_user', 'username', 'role', 'is_active', 'created_at', 'updated_at')
            ->when($search !== '', fn ($query) => $query->where('username', 'like', "%{$search}%"))
            ->orderBy('username')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'roles' => $this->assignableRoles(),
            'canManageSuperAdmin' => $this->actorIsSuperAdmin(),
        ]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('users.create'), 403);

        return view('users.create', ['roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.create'), 403);
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:20', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::in($this->assignableRoles()->pluck('name')->all())],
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

            User::query()->findOrFail($userId)->syncRoles([$validated['role']]);
        });

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(int $user): View
    {
        abort_unless(auth()->user()->can('users.update'), 403);
        $this->assertManageable($user);
        $user = User::query()->with('roles:id,name')->where('id_user', $user)->firstOrFail();

        return view('users.edit', ['user' => $user, 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.update'), 403);
        $this->assertManageable($user);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'username')->ignore($user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::in($this->assignableRoles()->pluck('name')->all())],
        ]);

        if ($validated['role'] !== 'super_admin' && $this->isLastSuperAdmin($user)) {
            return back()->withInput()->withErrors(['role' => 'Super Admin terakhir tidak dapat diubah rolenya.']);
        }

        $changes = [
            'username' => $validated['username'],
            'role' => $this->legacyRoleValue($validated['role']),
            'updated_by' => Auth::id() ?? $user,
            'updated_at' => now(),
        ];

        if (! empty($validated['password'])) {
            $changes['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $changes, $validated): void {
            $current = DB::table('users')
                ->where('id_user', $user)
                ->lockForUpdate()
                ->first(['id_user']);
            abort_if($current === null, 404);

            DB::table('users')->where('id_user', $user)->update($changes);
            User::query()->findOrFail($user)->syncRoles([$validated['role']]);
        });

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function toggleActive(int $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.update'), 403);
        $this->assertManageable($user);

        $isActive = (bool) DB::table('users')->where('id_user', $user)->value('is_active');

        if ($isActive && $user === (int) Auth::id()) {
            AuditLog::record('user.active_toggled', 'user', $user, 'blocked', ['reason' => 'self']);

            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if ($isActive && $this->isLastSuperAdmin($user)) {
            AuditLog::record('user.active_toggled', 'user', $user, 'blocked', ['reason' => 'last_super_admin']);

            return redirect()->route('users.index')->with('error', 'Super Admin terakhir tidak dapat dinonaktifkan.');
        }

        $active = DB::transaction(function () use ($user): bool {
            $current = DB::table('users')->where('id_user', $user)->lockForUpdate()->first(['is_active']);
            abort_if($current === null, 404);
            DB::table('users')->where('id_user', $user)->update([
                'is_active' => ! $current->is_active,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);

            return ! $current->is_active;
        });
        AuditLog::record('user.active_toggled', 'user', $user, 'success', ['is_active' => $active]);

        return redirect()->route('users.index')->with('success', $active ? 'User diaktifkan.' : 'User dinonaktifkan.');
    }

    public function destroy(int $user): RedirectResponse
    {
        abort_unless(auth()->user()->can('users.delete'), 403);
        $this->assertManageable($user);

        if ($user === (int) Auth::id()) {
            AuditLog::record('user.deleted', 'user', $user, 'blocked', ['reason' => 'self']);

            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($this->isLastSuperAdmin($user)) {
            AuditLog::record('user.deleted', 'user', $user, 'blocked', ['reason' => 'last_super_admin']);

            return redirect()->route('users.index')->with('error', 'Super Admin terakhir tidak dapat dihapus.');
        }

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

        if (! $deleted) {
            AuditLog::record('user.deleted', 'user', $user, 'blocked', ['reason' => 'referenced']);

            return redirect()->route('users.index')
                ->with('error', 'User tidak dapat dihapus karena masih digunakan pada data operasional.');
        }

        AuditLog::record('user.deleted', 'user', $user);

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }

    private function actorIsSuperAdmin(): bool
    {
        return (string) auth()->user()?->role === 'super_admin' || auth()->user()?->hasRole('super_admin') === true;
    }

    /**
     * Roles the current actor may assign. Only a Super Admin may grant or manage Super Admin.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->when(! $this->actorIsSuperAdmin(), fn ($query) => $query->whereIn('name', ['admin', 'accounting']))
            ->orderBy('name')
            ->get();
    }

    /** 404 for missing users, 403 when a non-Super Admin targets a Super Admin account. */
    private function assertManageable(int $user): void
    {
        $role = DB::table('users')->where('id_user', $user)->value('role');
        abort_if($role === null, 404);
        abort_if($role === 'super_admin' && ! $this->actorIsSuperAdmin(), 403);
    }

    private function isLastSuperAdmin(int $user): bool
    {
        $isSuperAdmin = DB::table('users')->where('id_user', $user)->where('role', 'super_admin')->exists();

        return $isSuperAdmin && DB::table('users')->where('role', 'super_admin')->where('id_user', '!=', $user)->doesntExist();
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

    public function permissions(Request $request): View
    {
        $roles = Role::query()
            ->whereIn('name', ['admin', 'accounting', 'super_admin'])
            ->where('guard_name', 'web')
            ->with('permissions')
            ->orderBy('name')
            ->get();
        $selectedRole = $request->query('role');
        $role = $roles->firstWhere('name', $selectedRole);
        abort_if($selectedRole !== null && $role === null, 404);
        $permissions = Permission::query()->orderBy('name')->get()->groupBy(fn (Permission $permission) => explode('.', $permission->name, 2)[0]);

        return view('users.permissions', compact('roles', 'role', 'permissions'));
    }

    public function updatePermissions(Request $request, string $role): RedirectResponse
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
        abort_unless(in_array($role, ['admin', 'accounting', 'super_admin'], true), 404);
        abort_if($role === 'super_admin', 403, 'Super Admin selalu memiliki akses penuh.');
        $roleModel = Role::query()->where('name', $role)->where('guard_name', 'web')->firstOrFail();
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
        $permissions = array_values(array_filter(
            $validated['permissions'] ?? [],
            static fn (string $permission): bool => $permission !== 'roles.manage',
        ));
        $roleModel->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('permissions.index', ['role' => $role])->with('success', "Permission role {$roleModel->name} berhasil diperbarui.");
    }
}
