<?php

namespace App\Http\Controllers;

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
            ->select('id_mechanic', 'mechanic_name', 'mechanic_nik')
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
            'mechanic_name' => ['required', 'string', 'max:255', 'unique:mechanics,mechanic_name'],
            'mechanic_nik' => ['nullable', 'string', 'digits:16', 'unique:mechanics,mechanic_nik'],
        ]);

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
                Rule::unique('mechanics', 'mechanic_name')->ignore($mechanic, 'id_mechanic'),
            ],
            'mechanic_nik' => [
                'nullable',
                'string',
                'digits:16',
                Rule::unique('mechanics', 'mechanic_nik')->ignore($mechanic, 'id_mechanic'),
            ],
        ]);

        DB::transaction(function () use ($mechanic, $validated): void {
            $current = DB::table('mechanics')
                ->where('id_mechanic', $mechanic)
                ->lockForUpdate()
                ->first(['id_mechanic']);
            abort_if($current === null, 404);

            DB::table('mechanics')->where('id_mechanic', $mechanic)->update([
                ...$validated,
            ]);
        });

        return redirect()->route('mechanics.index')->with('success', 'Mekanik berhasil diperbarui.');
    }

    public function destroy(int $mechanic): RedirectResponse
    {
        abort_unless(auth()->user()->can('mechanics.delete'), 403);
        $deleted = DB::transaction(function () use ($mechanic): bool {
            $current = DB::table('mechanics')
                ->where('id_mechanic', $mechanic)
                ->lockForUpdate()
                ->first(['id_mechanic']);
            abort_if($current === null, 404);

            if (Schema::hasTable('work_orders')) {
                $workOrders = DB::table('work_orders')->where('mechanic_name', $mechanic);
                if (Schema::hasColumn('work_orders', 'completed_by_mechanic_id')) {
                    $workOrders->orWhere('completed_by_mechanic_id', $mechanic);
                }

                if ($workOrders->exists()) {
                    return false;
                }
            }

            DB::table('mechanics')->where('id_mechanic', $mechanic)->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('mechanics.index')
                ->with('error', 'Mekanik tidak dapat dihapus karena sudah digunakan pada work order.');
        }

        return redirect()->route('mechanics.index')->with('success', 'Mekanik berhasil dihapus.');
    }
}
