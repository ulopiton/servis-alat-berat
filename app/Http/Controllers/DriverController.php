<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'nama_driver' => ['required', 'string', 'max:255', 'regex:/^[\pL ]+$/u', 'unique:drivers,nama_driver'],
            'nik_driver' => ['required', 'string', 'max:16', 'regex:/^[0-9]+$/', 'unique:drivers,nik_driver'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_driver.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'nik_driver.regex' => 'NIK hanya boleh berisi angka.',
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
            'nama_driver' => ['required', 'string', 'max:255', 'regex:/^[\pL ]+$/u', Rule::unique('drivers', 'nama_driver')->ignore($driver, 'id_driver')],
            'nik_driver' => ['required', 'string', 'max:16', 'regex:/^[0-9]+$/', Rule::unique('drivers', 'nik_driver')->ignore($driver, 'id_driver')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_driver.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'nik_driver.regex' => 'NIK hanya boleh berisi angka.',
        ]);

        $updated = DB::table('drivers')->where('id_driver', $driver)->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);
        abort_if($updated === 0 && ! DB::table('drivers')->where('id_driver', $driver)->exists(), 404);

        return redirect()->route('drivers.index')->with('success', 'Data driver berhasil diperbarui.');
    }

    public function toggleActive(Request $request, int $driver): RedirectResponse
    {
        abort_unless($request->user()->can('drivers.update'), 403);

        $active = DB::transaction(function () use ($driver): bool {
            $current = DB::table('drivers')->where('id_driver', $driver)->lockForUpdate()->first(['is_active']);
            abort_if($current === null, 404);
            DB::table('drivers')->where('id_driver', $driver)->update(['is_active' => ! $current->is_active]);

            return ! $current->is_active;
        });
        AuditLog::record('driver.active_toggled', 'driver', $driver, 'success', ['is_active' => $active]);

        return redirect()->route('drivers.index')->with('success', $active ? 'Driver diaktifkan.' : 'Driver dinonaktifkan.');
    }

    public function destroy(Request $request, int $driver): RedirectResponse
    {
        abort_unless($request->user()->can('drivers.delete'), 403);
        $result = DB::transaction(function () use ($driver): array {
            $record = DB::table('drivers')->where('id_driver', $driver)->lockForUpdate()->first(['id_driver', 'is_active']);
            abort_if($record === null, 404);

            if ($record->is_active) {
                return ['deleted' => false, 'unassigned_vehicles' => 0];
            }

            $unassignedVehicles = DB::table('vehicles')
                ->where('id_driver', $driver)
                ->update(['id_driver' => null]);

            DB::table('drivers')->where('id_driver', $driver)->delete();

            return ['deleted' => true, 'unassigned_vehicles' => $unassignedVehicles];
        });

        if (! $result['deleted']) {
            AuditLog::record('driver.deleted', 'driver', $driver, 'blocked', ['reason' => 'active']);

            return redirect()->route('drivers.index')
                ->with('error', 'Driver masih aktif. Nonaktifkan driver terlebih dahulu sebelum menghapusnya.');
        }

        AuditLog::record('driver.deleted', 'driver', $driver, 'success', ['unassigned_vehicles' => $result['unassigned_vehicles']]);

        $message = 'Driver berhasil dihapus.';
        if ($result['unassigned_vehicles'] > 0) {
            $message .= " {$result['unassigned_vehicles']} kendaraan kini tidak memiliki driver.";
        }

        return redirect()->route('drivers.index')->with('success', $message);
    }
}
