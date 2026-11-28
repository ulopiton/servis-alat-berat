<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MechanicController extends Controller
{
    public function create(Request $request): View
    {
        abort_unless($request->user()->can('mechanics.create'), 403);

        return $this->index($request);
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('mechanics.view'), 403);
        $search = trim((string) $request->query('search', ''));

        $mechanics = DB::table('mechanics')
            ->select('id_mechanic', 'mechanic_name', 'mechanic_nik', 'is_active')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('mechanic_name', 'like', "%{$search}%")
                        ->orWhere('mechanic_nik', 'like', "%{$search}%");
                });
            })
            ->orderBy('mechanic_name')
            ->paginate(10)
            ->withQueryString();

        return view('mechanics.index', compact('mechanics', 'search'));
    }

    public function edit(Request $request, int $mechanic): View
    {
        abort_unless($request->user()->can('mechanics.update'), 403);
        abort_unless(DB::table('mechanics')->where('id_mechanic', $mechanic)->exists(), 404);

        return $this->index($request);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('mechanics.create'), 403);
        $validated = $request->validate([
            'mechanic_name' => ['required', 'string', 'max:255', 'regex:/^[\pL ]+$/u', 'unique:mechanics,mechanic_name'],
            'mechanic_nik' => ['required', 'string', 'digits:16', 'unique:mechanics,mechanic_nik'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'mechanic_name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'mechanic_nik.digits' => 'NIK hanya boleh berisi 16 digit angka.',
        ]);
        $validated['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($validated): void {
            DB::table('mechanics')->insert([
                ...$validated,
            ]);
        });

        return redirect()->route('mechanics.index')->with('success', 'Mekanik berhasil ditambahkan.');
    }

    public function update(Request $request, int $mechanic): RedirectResponse
    {
        abort_unless($request->user()->can('mechanics.update'), 403);
        $validated = $request->validate([
            'mechanic_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[\pL ]+$/u',
                Rule::unique('mechanics', 'mechanic_name')->ignore($mechanic, 'id_mechanic'),
            ],
            'mechanic_nik' => [
                'required',
                'string',
                'digits:16',
                Rule::unique('mechanics', 'mechanic_nik')->ignore($mechanic, 'id_mechanic'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'mechanic_name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'mechanic_nik.digits' => 'NIK hanya boleh berisi 16 digit angka.',
        ]);

        DB::transaction(function () use ($mechanic, $validated): void {
            $current = DB::table('mechanics')
                ->where('id_mechanic', $mechanic)
                ->lockForUpdate()
                ->first(['id_mechanic']);
            abort_if($current === null, 404);

            DB::table('mechanics')->where('id_mechanic', $mechanic)->update([
                ...$validated,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);
        });

        return redirect()->route('mechanics.index')->with('success', 'Mekanik berhasil diperbarui.');
    }

    public function toggleActive(Request $request, int $mechanic): RedirectResponse
    {
        abort_unless($request->user()->can('mechanics.update'), 403);

        $active = DB::transaction(function () use ($mechanic): bool {
            $current = DB::table('mechanics')->where('id_mechanic', $mechanic)->lockForUpdate()->first(['is_active']);
            abort_if($current === null, 404);
            DB::table('mechanics')->where('id_mechanic', $mechanic)->update(['is_active' => ! $current->is_active]);

            return ! $current->is_active;
        });
        AuditLog::record('mechanic.active_toggled', 'mechanic', $mechanic, 'success', ['is_active' => $active]);

        return redirect()->route('mechanics.index')->with('success', $active ? 'Mekanik diaktifkan.' : 'Mekanik dinonaktifkan.');
    }

    public function destroy(Request $request, int $mechanic): RedirectResponse
    {
        abort_unless($request->user()->can('mechanics.delete'), 403);
        $result = DB::transaction(function () use ($mechanic): array {
            $current = DB::table('mechanics')
                ->where('id_mechanic', $mechanic)
                ->lockForUpdate()
                ->first(['id_mechanic', 'is_active']);
            abort_if($current === null, 404);

            if ($current->is_active) {
                return ['deleted' => false, 'reason' => 'active'];
            }

            if (Schema::hasTable('work_orders')) {
                $workOrders = null;
                if (Schema::hasColumn('work_orders', 'mechanic_name')) {
                    $workOrders = DB::table('work_orders')->where('mechanic_name', $mechanic);
                }
                if (Schema::hasColumn('work_orders', 'completed_by_mechanic_id')) {
                    $workOrders = $workOrders
                        ? $workOrders->orWhere('completed_by_mechanic_id', $mechanic)
                        : DB::table('work_orders')->where('completed_by_mechanic_id', $mechanic);
                }

                if ($workOrders && $workOrders->exists()) {
                    return ['deleted' => false, 'reason' => 'used'];
                }
            }

            DB::table('mechanics')->where('id_mechanic', $mechanic)->delete();

            return ['deleted' => true, 'reason' => null];
        });

        if (! $result['deleted']) {
            AuditLog::record('mechanic.deleted', 'mechanic', $mechanic, 'blocked', ['reason' => $result['reason']]);

            if ($result['reason'] === 'active') {
                return redirect()->route('mechanics.index')
                    ->with('error', 'Mekanik masih aktif. Nonaktifkan mekanik terlebih dahulu sebelum menghapusnya.');
            }

            return redirect()->route('mechanics.index')
                ->with('error', 'Mekanik tidak dapat dihapus karena sudah digunakan pada work order.');
        }

        AuditLog::record('mechanic.deleted', 'mechanic', $mechanic);

        return redirect()->route('mechanics.index')->with('success', 'Mekanik berhasil dihapus.');
    }
}
