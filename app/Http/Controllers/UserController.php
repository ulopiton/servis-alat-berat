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

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = DB::table('users')
            ->select('id_user', 'username', 'role', 'created_at', 'updated_at')
            ->when($search !== '', fn($query) => $query->where('username', 'like', "%{$search}%"))
            ->orderBy('username')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:20', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::in(['admin', 'accounting', 'it_support'])],
        ]);

        $actorId = Auth::id();

        DB::transaction(function () use ($validated, $actorId): void {
            $now = now();
            $userId = DB::table('users')->insertGetId([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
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
        });

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(int $user): View
    {
        $user = DB::table('users')->where('id_user', $user)->first([
            'id_user',
            'username',
            'role',
        ]);

        abort_if($user === null, 404);

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        abort_unless(DB::table('users')->where('id_user', $user)->exists(), 404);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'username')->ignore($user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'role' => ['required', Rule::in(['admin', 'accounting', 'it_support'])],
        ]);

        $changes = [
            'username' => $validated['username'],
            'role' => $validated['role'],
            'updated_by' => Auth::id() ?? $user,
            'updated_at' => now(),
        ];

        if (!empty($validated['password'])) {
            $changes['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $changes): void {
            $current = DB::table('users')
                ->where('id_user', $user)
                ->lockForUpdate()
                ->first(['id_user']);
            abort_if($current === null, 404);

            DB::table('users')->where('id_user', $user)->update($changes);
        });

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(int $user): RedirectResponse
    {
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
}
