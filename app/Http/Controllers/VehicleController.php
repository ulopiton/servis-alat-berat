<?php

namespace App\Http\Controllers;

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
        $search = trim((string) $request->query('search', ''));

        $vehicles = DB::table('vehicles')
            ->select('id_vehicle', 'plat_kendaraan', 'nomor_body', 'merek_kendaraan', 'owner_kendaraan', 'created_at')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('plat_kendaraan', 'like', "%{$search}%")
                        ->orWhere('nomor_body', 'like', "%{$search}%")
                        ->orWhere('merek_kendaraan', 'like', "%{$search}%")
                        ->orWhere('owner_kendaraan', 'like', "%{$search}%");
                });
            })
            ->orderBy('plat_kendaraan')
            ->paginate(10)
            ->withQueryString();

        return view('vehicles.index', compact('vehicles', 'search'));
    }

    public function create(): View
    {
        return view('vehicles.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'plat_kendaraan' => $this->formatLicensePlate((string) $request->input('plat_kendaraan', '')),
        ]);

        $validated = $request->validate([
            'plat_kendaraan' => ['required', 'string', 'max:11', $this->uniqueLicensePlateRule()],
            'nomor_body' => ['required', 'string', 'max:11', 'unique:vehicles,nomor_body'],
            'merek_kendaraan' => ['required', 'string', 'max:255'],
            'owner_kendaraan' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            DB::table('vehicles')->insert([
                ...$validated,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(int $vehicle): View
    {
        $vehicle = DB::table('vehicles')->where('id_vehicle', $vehicle)->first([
            'id_vehicle',
            'plat_kendaraan',
            'nomor_body',
            'merek_kendaraan',
            'owner_kendaraan',
        ]);

        abort_if($vehicle === null, 404);

        return view('vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, int $vehicle): RedirectResponse
    {
        $request->merge([
            'plat_kendaraan' => $this->formatLicensePlate((string) $request->input('plat_kendaraan', '')),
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
            'owner_kendaraan' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($vehicle, $validated): void {
            $current = DB::table('vehicles')
                ->where('id_vehicle', $vehicle)
                ->lockForUpdate()
                ->first(['id_vehicle']);
            abort_if($current === null, 404);

            DB::table('vehicles')->where('id_vehicle', $vehicle)->update([
                ...$validated,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan berhasil diperbarui.');
    }

    public function destroy(int $vehicle): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($vehicle): bool {
            $current = DB::table('vehicles')
                ->where('id_vehicle', $vehicle)
                ->lockForUpdate()
                ->first(['id_vehicle']);
            abort_if($current === null, 404);

            if (Schema::hasTable('service_requests')
                && DB::table('service_requests')->where('id_vehicle', $vehicle)->exists()) {
                return false;
            }

            DB::table('vehicles')->where('id_vehicle', $vehicle)->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('vehicles.index')
                ->with('error', 'Kendaraan tidak dapat dihapus karena sudah digunakan pada pengajuan servis.');
        }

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
