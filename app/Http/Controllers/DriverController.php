<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('drivers.view'), 403);
        $search = trim((string) $request->query('search', ''));
        $drivers = DB::table('drivers')
            ->select('id_driver', 'nama_driver', 'nik_driver', 'is_active')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('nama_driver', 'like', "%{$search}%")
                    ->orWhere('nik_driver', 'like', "%{$search}%");
            }))
            ->orderBy('nama_driver')
            ->paginate(10)
            ->withQueryString();

        return view('drivers.index', compact('drivers', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('drivers.create'), 403);
        $validated = $request->validateWithBag('driver', [
            'nama_driver' => ['required', 'string', 'max:255', 'unique:drivers,nama_driver'],
            'nik_driver' => ['required', 'string', 'max:255', 'unique:drivers,nik_driver'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::table('drivers')->insert([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('drivers.index')->with('success', 'Driver berhasil ditambahkan.');
    }

    public function update(Request $request, int $driver): RedirectResponse
    {
        abort_unless($request->user()->can('drivers.update'), 403);
        $validated = $request->validateWithBag('driver', [
            'nama_driver' => ['required', 'string', 'max:255', Rule::unique('drivers', 'nama_driver')->ignore($driver, 'id_driver')],
            'nik_driver' => ['required', 'string', 'max:16', Rule::unique('drivers', 'nik_driver')->ignore($driver, 'id_driver')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updated = DB::table('drivers')->where('id_driver', $driver)->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);
        abort_if($updated === 0 && ! DB::table('drivers')->where('id_driver', $driver)->exists(), 404);

        return redirect()->route('drivers.index')->with('success', 'Data driver berhasil diperbarui.');
    }

    public function destroy(Request $request, int $driver): RedirectResponse
    {
        abort_unless($request->user()->can('drivers.delete'), 403);
        abort_unless(DB::table('drivers')->where('id_driver', $driver)->exists(), 404);

        if (Schema::hasTable('vehicles') && DB::table('vehicles')->where('id_driver', $driver)->exists()) {
            return redirect()->route('drivers.index')->with('error', 'Driver tidak dapat dihapus karena masih dipakai kendaraan.');
        }

        DB::table('drivers')->where('id_driver', $driver)->delete();

        return redirect()->route('drivers.index')->with('success', 'Driver berhasil dihapus.');
    }
}
