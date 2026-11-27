<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login', [
            'setupAvailable' => ! $this->adminExists(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);
        $remember = $request->boolean('remember');
        unset($credentials['remember']);

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['username' => 'Username atau password tidak sesuai.'])
                ->onlyInput('username');
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return back()
                ->withErrors(['username' => 'Akun dinonaktifkan. Hubungi administrator.'])
                ->onlyInput('username');
        }

        if (! in_array($user->role, ['super_admin', 'admin', 'accounting'], true)) {
            report(new \RuntimeException(sprintf(
                'Login ditolak: pengguna "%s" memiliki role tak dikenal "%s".',
                $user->username,
                $user->role
            )));
            Auth::logout();
            $request->session()->invalidate();

            return back()
                ->withErrors(['username' => 'Role akun tidak dikenal. Hubungi administrator.'])
                ->onlyInput('username');
        }

        if ($user->role === 'super_admin') {
            if (! $user->hasRole('super_admin')) {
                $user->syncRoles(['super_admin']);
            }
            $this->provisionSuperAdminAccess($user);
        } elseif (! $user->hasRole($user->role)) {
            $user->syncRoles([$user->role]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showSetup(): View|RedirectResponse
    {
        if ($this->adminExists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function setup(Request $request): RedirectResponse
    {
        if ($this->adminExists()) {
            return redirect()->route('login')
                ->with('status', 'Akun sudah dibuat. Silakan login.');
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:20', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $lock = Cache::lock('setup:admin', 30);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            return back()
                ->withErrors(['username' => 'Proses setup sedang berjalan. Coba beberapa saat lagi.'])
                ->onlyInput('username');
        }

        try {
            $userId = DB::transaction(function () use ($validated): ?int {
                $existingUser = DB::table('users')
                    ->where('role', 'admin')
                    ->orderBy('id_user')
                    ->lockForUpdate()
                    ->first(['id_user']);

                if ($existingUser !== null) {
                    return null;
                }

                $now = now();
                $userId = DB::table('users')->insertGetId([
                    'username' => $validated['username'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'admin',
                    'created_by' => null,
                    'updated_by' => null,
                    'posted_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'id_user');

                $this->provisionAdminAccess(User::query()->findOrFail($userId));

                return $userId;
            }, 3);
        } finally {
            $lock->release();
        }

        if ($userId === null) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Akun pertama sudah dibuat. Silakan login.']);
        }

        $user = User::query()->findOrFail($userId);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function adminExists(): bool
    {
        return DB::table('users')->where('role', 'admin')->exists();
    }

    /**
     * Seeds all roles and permissions so a Super Admin can later add admin and accounting users,
     * then makes the new account an admin.
     */
    private function provisionAdminAccess(User $user): void
    {
        app(RolePermissionSeeder::class)->run();

        $user->syncRoles(['admin']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function provisionSuperAdminAccess(User $user): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(RolePermissionSeeder::MATRIX)
            ->flatMap(fn (array $actions, string $resource) => collect($actions)
                ->map(fn (string $action) => Permission::findOrCreate("{$resource}.{$action}", 'web')));
        $superAdminRole = Role::findOrCreate('super_admin', 'web');
        $superAdminRole->syncPermissions($permissions);
        $user->syncRoles([$superAdminRole]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
