<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        return view('auth.login');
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
            $this->provisionSuperAdminAccess($user);
        } elseif (! $user->hasRole($user->role)) {
            $user->syncRoles([$user->role]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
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
