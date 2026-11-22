<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('vehicles.view'), 403);
        $search = trim((string) $request->query('search', ''));

        $vehicles = DB::table('vehicles')
            ->leftJoin('drivers', 'drivers.id_driver', '=', 'vehicles.id_driver')
            ->select('vehicles.id_vehicle', 'vehicles.plat_kendaraan', 'vehicles.nomor_body', 'vehicles.merek_kendaraan', 'vehicles.id_driver', 'vehicles.is_active', 'drivers.nama_driver')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('plat_kendaraan', 'like', "%{$search}%")
                        ->orWhere('nomor_body', 'like', "%{$search}%")
                        ->orWhere('merek_kendaraan', 'like', "%{$search}%")
                        ->orWhere('drivers.nama_driver', 'like', "%{$search}%");
                });
            })
            ->orderBy('plat_kendaraan')
            ->paginate(10)
            ->withQueryString();

        $drivers = $this->driversForAssignments(
            $vehicles->getCollection()->pluck('id_driver')->filter()->all(),
        );

        return view('vehicles.index', compact('vehicles', 'search', 'drivers'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('vehicles.create'), 403);

        return view('vehicles.create', ['drivers' => $this->activeDrivers()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('vehicles.create'), 403);
        $request->merge([
            'plat_kendaraan' => $this->formatLicensePlate((string) $request->input('plat_kendaraan', '')),
            'nomor_body' => strtoupper(trim((string) $request->input('nomor_body', '')
            )),
        ]);

        $validated = $request->validate([
            'plat_kendaraan' => ['required', 'string', 'max:11', $this->uniqueLicensePlateRule()],
            'nomor_body' => ['required', 'string', 'max:11', 'unique:vehicles,nomor_body'],
            'merek_kendaraan' => ['required', 'string', 'max:255'],
            'id_driver' => ['nullable', 'integer', Rule::exists('drivers', 'id_driver')->where('is_active', true)],
        ]);

        DB::transaction(function () use ($validated): void {
            DB::table('vehicles')->insert([
                ...$validated,
            ]);
        });

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(int $vehicle): View
    {
        abort_unless(auth()->user()->can('vehicles.update'), 403);
        $vehicle = DB::table('vehicles')->where('id_vehicle', $vehicle)->first([
            'id_vehicle',
            'plat_kendaraan',
            'nomor_body',
            'merek_kendaraan',
            'id_driver',
        ]);

        abort_if($vehicle === null, 404);

        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'drivers' => $this->driversForAssignments([$vehicle->id_driver]),
        ]);
    }

    public function update(Request $request, int $vehicle): RedirectResponse
    {
        abort_unless($request->user()->can('vehicles.update'), 403);
        $request->merge([
            'plat_kendaraan' => $this->formatLicensePlate((string) $request->input('plat_kendaraan', '')),
            'nomor_body' => strtoupper(trim((string) $request->input('nomor_body', '')
            )),
        ]);

        $validated = $request->validate([
            'plat_kendaraan' => [
                'required',
                'string',
                'max:11',
                $this->uniqueLicensePlateRule($vehicle),
            ],
            'nomor_body' => [
                'required',
                'string',
                'max:11',
                Rule::unique('vehicles', 'nomor_body')->ignore($vehicle, 'id_vehicle'),
            ],
            'merek_kendaraan' => ['required', 'string', 'max:255'],
            'id_driver' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($vehicle): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $driver = DB::table('drivers')->where('id_driver', $value)->first(['id_driver', 'is_active']);
                    $isCurrentAssignment = DB::table('vehicles')
                        ->where('id_vehicle', $vehicle)
                        ->where('id_driver', $value)
                        ->exists();

                    if ($driver === null || (! $driver->is_active && ! $isCurrentAssignment)) {
                        $fail('Pilih driver aktif atau kosongkan penugasan driver.');
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($vehicle, $validated): void {
            $current = DB::table('vehicles')
                ->where('id_vehicle', $vehicle)
                ->lockForUpdate()
                ->first(['id_vehicle']);
            abort_if($current === null, 404);

            DB::table('vehicles')->where('id_vehicle', $vehicle)->update([
                ...$validated,
            ]);
        });

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil diperbarui.');
    }

    public function toggleActive(int $vehicle): RedirectResponse
    {
        abort_unless(auth()->user()->can('vehicles.update'), 403);

        $active = DB::transaction(function () use ($vehicle): bool {
            $current = DB::table('vehicles')->where('id_vehicle', $vehicle)->lockForUpdate()->first(['is_active']);
            abort_if($current === null, 404);
            DB::table('vehicles')->where('id_vehicle', $vehicle)->update(['is_active' => ! $current->is_active]);

            return ! $current->is_active;
        });
        AuditLog::record('vehicle.active_toggled', 'vehicle', $vehicle, 'success', ['is_active' => $active]);

        return redirect()->route('vehicles.index')->with('success', $active ? 'Kendaraan diaktifkan.' : 'Kendaraan dinonaktifkan.');
    }

    public function destroy(int $vehicle): RedirectResponse
    {
        abort_unless(auth()->user()->can('vehicles.delete'), 403);
        $deleted = DB::transaction(function () use ($vehicle): bool {
            $current = DB::table('vehicles')
                ->where('id_vehicle', $vehicle)
                ->lockForUpdate()
                ->first(['id_vehicle', 'id_driver']);
            abort_if($current === null, 404);

            if ($current->id_driver !== null) {
                return false;
            }

            if (
                Schema::hasTable('service_requests')
                && DB::table('service_requests')->where('id_vehicle', $vehicle)->exists()
            ) {
                return false;
            }

            DB::table('vehicles')->where('id_vehicle', $vehicle)->delete();

            return true;
        });

        if (! $deleted) {
            $hasDriver = DB::table('vehicles')->where('id_vehicle', $vehicle)->whereNotNull('id_driver')->exists();
            AuditLog::record('vehicle.deleted', 'vehicle', $vehicle, 'blocked', ['reason' => $hasDriver ? 'has_driver' : 'referenced']);
            if ($hasDriver) {
                return redirect()->route('vehicles.index')
                    ->with('error', 'Kendaraan masih memiliki driver. Edit kendaraan dan pilih “Tidak ditetapkan” sebelum menghapusnya.');
            }

            return redirect()->route('vehicles.index')
                ->with('error', 'Kendaraan tidak dapat dihapus karena sudah digunakan pada pengajuan servis.');
        }

        AuditLog::record('vehicle.deleted', 'vehicle', $vehicle);

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil dihapus.');
    }

    private function formatLicensePlate(string $plate): string
    {
        $plate = strtoupper(trim($plate));
        $unformatted = preg_replace('/\s+/', '', $plate);

        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $unformatted, $matches)) {
            return trim(implode(' ', array_filter(
                [$matches[1], $matches[2], $matches[3]],
                fn (string $part): bool => $part !== '',
            )));
        }

        return $plate;
    }

    private function activeDrivers(): object
    {
        return DB::table('drivers')->where('is_active', true)->orderBy('nama_driver')
            ->get(['id_driver', 'nama_driver', 'is_active']);
    }

    private function driversForAssignments(array $driverIds): object
    {
        return DB::table('drivers')
            ->where(function ($query) use ($driverIds): void {
                $query->where('is_active', true);
                if ($driverIds !== []) {
                    $query->orWhereIn('id_driver', $driverIds);
                }
            })
            ->orderBy('nama_driver')
            ->get(['id_driver', 'nama_driver', 'is_active']);
    }

    private function uniqueLicensePlateRule(?int $ignoreVehicle = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreVehicle): void {
            $normalizedPlate = preg_replace('/\s+/', '', strtoupper((string) $value));
            $query = DB::table('vehicles')
                ->whereRaw("REPLACE(UPPER(plat_kendaraan), ' ', '') = ?", [$normalizedPlate]);

            if ($ignoreVehicle !== null) {
                $query->where('id_vehicle', '!=', $ignoreVehicle);
            }

            if ($query->exists()) {
                $fail('Plat kendaraan sudah digunakan.');
            }
        };
    }
}
