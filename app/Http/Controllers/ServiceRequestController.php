<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['proses', 'selesai'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $requests = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->when($status !== '', fn ($query) => $query->where('sr.servis_status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sr.request_number', 'like', "%{$search}%")
                ->orWhere('v.plat_kendaraan', 'like', "%{$search}%")
                ->orWhere('v.nomor_body', 'like', "%{$search}%")
                ->orWhere('sr.complaint', 'like', "%{$search}%")
                ->orWhere('sr.driver_name', 'like', "%{$search}%")
                ->orWhere('d.nama_driver', 'like', "%{$search}%")))
            ->select('sr.request_number', 'sr.complaint', 'sr.last_km', 'sr.driver_name', 'sr.servis_status', 'sr.created_at',
                'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan', 'd.nama_driver as current_driver_name')
            ->orderByDesc('sr.created_at')->orderByDesc('sr.request_number')
            ->paginate(15)->withQueryString();

        $counts = DB::table('service_requests')->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN servis_status = 'proses' THEN 1 ELSE 0 END) as proses")
            ->selectRaw("SUM(CASE WHEN servis_status = 'selesai' THEN 1 ELSE 0 END) as selesai")
            ->first();

        $parentRequest = null;
        $parentNumber = $request->query('parent_request_number', old('parent_request_number'));
        if ($parentNumber) {
            $parentRequest = $this->findRequest((string) $parentNumber);
            abort_unless($parentRequest->servis_status === 'selesai', 409, 'Pengajuan lanjutan hanya dapat merujuk pengajuan yang sudah selesai.');
        }
        $vehicles = $this->vehicles();

        return view('service-requests.index', compact('requests', 'counts', 'search', 'status', 'vehicles', 'parentRequest'));
    }

    public function create(Request $request): RedirectResponse
    {
        $parentNumber = $request->query('parent_request_number');
        if ($parentNumber) {
            $parentRequest = $this->findRequest((string) $parentNumber);
            abort_unless($parentRequest->servis_status === 'selesai', 409, 'Pengajuan lanjutan hanya dapat merujuk pengajuan yang sudah selesai.');
        }

        return redirect()->route('pengajuan', array_filter([
            'create' => 1,
            'parent_request_number' => $parentNumber,
        ], static fn ($value) => $value !== null));
    }

    public function vehicleDetails(int $vehicle)
    {
        $details = DB::table('vehicles as v')
            ->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->where('v.id_vehicle', $vehicle)
            ->first(['v.id_vehicle', 'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan', 'd.nama_driver']);

        abort_if($details === null, 404);

        return response()->json($details);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request, creating: true);
        $requestNumber = $this->newRequestNumber();
        $userId = (int) $request->user()->id_user;
        $now = now();

        DB::table('service_requests')->insert([
            'request_number' => $requestNumber,
            'parent_request_number' => $validated['parent_request_number'] ?? null,
            'id_vehicle' => $validated['id_vehicle'],
            'driver_name' => $this->driverForVehicle((int) $validated['id_vehicle']),
            'complaint' => $validated['complaint'],
            'last_km' => $validated['last_km'] ?? null,
            'servis_request_status' => 'diterima',
            'servis_status' => 'proses',
            'created_by' => $userId,
            'posted_by' => $userId,
            'posted_at' => $now,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('pengajuan.show', $requestNumber)
            ->with('success', 'Catatan servis berhasil disimpan dan siap dibuatkan work order.');
    }

    public function show(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $hasWorkOrder = DB::table('work_orders')->where('request_number', $serviceRequest->request_number)->exists();
        $canEdit = auth()->user()->can('service-requests.update') && ! $hasWorkOrder && $serviceRequest->servis_status === 'proses';
        $canDelete = auth()->user()->can('service-requests.delete') && ! $hasWorkOrder && $serviceRequest->servis_status === 'proses';

        return view('service-requests.show', compact('serviceRequest', 'canEdit', 'canDelete'));
    }

    public function edit(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $this->assertEditable($serviceRequest);

        return view('service-requests.form', [
            'serviceRequest' => $serviceRequest,
            'parentRequest' => null,
            'vehicles' => $this->vehicles(),
        ]);
    }

    public function update(Request $request, string $serviceRequest): RedirectResponse
    {
        $current = $this->findRequest($serviceRequest);
        $this->assertEditable($current);
        $validated = $this->validateRequest($request);

        DB::table('service_requests')->where('request_number', $serviceRequest)->update([
            'id_vehicle' => $validated['id_vehicle'],
            'driver_name' => $this->driverForVehicle((int) $validated['id_vehicle']),
            'complaint' => $validated['complaint'],
            'last_km' => $validated['last_km'] ?? null,
            'updated_by' => $request->user()->id_user,
            'updated_at' => now(),
        ]);

        return redirect()->route('pengajuan.show', $serviceRequest)->with('success', 'Catatan servis berhasil diperbarui.');
    }

    public function destroy(string $serviceRequest): RedirectResponse
    {
        abort_unless(auth()->user()->can('service-requests.delete'), 403);
        $current = DB::table('service_requests')->where('request_number', $serviceRequest)->first();
        abort_if($current === null, 404);
        $this->assertEditable($current);
        DB::table('service_requests')->where('request_number', $serviceRequest)->delete();

        return redirect()->route('pengajuan')->with('success', 'Catatan servis berhasil dihapus.');
    }

    private function validateRequest(Request $request, bool $creating = false): array
    {
        $rules = [
            'id_vehicle' => ['required', 'integer', Rule::exists('vehicles', 'id_vehicle')],
            'last_km' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'complaint' => ['required', 'string', 'max:5000'],
        ];
        if ($creating) {
            $rules['parent_request_number'] = [
                'nullable', 'string', 'max:20',
                Rule::exists('service_requests', 'request_number')
                    ->where(fn ($query) => $query->where('servis_status', 'selesai')),
            ];
        }

        return $request->validate($rules);
    }

    private function findRequest(string $requestNumber): object
    {
        $record = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->leftJoin('users as u', 'u.id_user', '=', 'sr.created_by')
            ->where('sr.request_number', $requestNumber)
            ->first(['sr.*', 'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan', 'd.nama_driver as current_driver_name', 'u.username as creator_name']);
        abort_if($record === null, 404);

        return $record;
    }

    private function assertEditable(object $serviceRequest): void
    {
        abort_unless($serviceRequest->servis_status === 'proses'
            && ! DB::table('work_orders')->where('request_number', $serviceRequest->request_number)->exists(), 403);
    }

    private function vehicles()
    {
        return DB::table('vehicles as v')->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->orderBy('v.plat_kendaraan')
            ->get(['v.id_vehicle', 'v.plat_kendaraan', 'v.merek_kendaraan', 'v.nomor_body', 'd.nama_driver']);
    }

    private function driverForVehicle(int $vehicleId): ?string
    {
        return DB::table('vehicles as v')->join('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->where('v.id_vehicle', $vehicleId)->value('d.nama_driver');
    }

    private function newRequestNumber(): string
    {
        do {
            $requestNumber = 'SRV-'.now()->format('ymd').'-'.Str::upper(Str::random(9));
        } while (DB::table('service_requests')->where('request_number', $requestNumber)->exists());

        return $requestNumber;
    }
}
