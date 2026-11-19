<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\View\View;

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
        $role = match ($user->role) {
            'admin', 'accounting' => $user->role,
            default => 'super_admin',
        };
        if (! $user->hasRole($role)) {
            $user->syncRoles([$role]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showSetup(): View|RedirectResponse
    {
        if (DB::table('users')->exists()) {
            return redirect()->route('login');
        }

        return view('auth.setup');
    }

    public function setup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:20', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $userId = DB::transaction(function () use ($validated): ?int {
            $existingUser = DB::table('users')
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
                'role' => 'super_admin',
                'created_by' => null,
                'updated_by' => null,
                'posted_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ], 'id_user');

            return $userId;
        }, 3);

        if ($userId === null) {
            return redirect()->route('login')
                ->withErrors(['username' => 'Akun pertama sudah dibuat. Silakan login.']);
        }

        $user = User::query()->findOrFail($userId);
        $superAdminRole = Role::findOrCreate('super_admin', 'web');
        $rolePermission = Permission::query()->where('name', 'roles.manage')->where('guard_name', 'web')->first();
        if ($rolePermission === null) {
            return redirect()->route('setup')->withErrors(['username' => 'Jalankan migrasi RBAC sebelum membuat akun super admin.']);
        }
        $superAdminRole->givePermissionTo($rolePermission);
        $user->assignRole($superAdminRole);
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
}
