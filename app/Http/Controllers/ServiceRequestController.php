<?php

namespace App\Http\Controllers;

use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    private const ACTIVE_REQUEST_MESSAGE = 'Kendaraan ini masih memiliki pengajuan servis yang sedang diproses.';

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['proses', 'selesai', 'dibatalkan'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $requests = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->when($status !== '', fn ($query) => $query->where('sr.servis_status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('sr.request_number', 'like', "{$search}%")
                ->orWhere('v.plat_kendaraan', 'like', "%{$search}%")
                ->orWhere('v.nomor_body', 'like', "%{$search}%")
                ->orWhere('sr.complaint', 'like', "%{$search}%")
                ->orWhere('sr.driver_name', 'like', "%{$search}%")
                ->orWhere('d.nama_driver', 'like', "%{$search}%")))
            ->select('sr.request_number', 'sr.complaint', 'sr.last_km', 'sr.driver_name', 'sr.servis_status', 'sr.created_at',
                'v.plat_kendaraan', 'v.nomor_body', 'v.merek_kendaraan', 'd.nama_driver as current_driver_name')
            ->orderByRaw('SUBSTR(sr.request_number, 5, 8) DESC')->orderByRaw('SUBSTR(sr.request_number, -2) DESC')
            ->paginate(15)->withQueryString();

        $counts = DB::table('service_requests')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(servis_status = 'proses') as proses")
            ->selectRaw("SUM(servis_status = 'selesai') as selesai")
            ->selectRaw("SUM(servis_status = 'dibatalkan') as dibatalkan")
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
        $userId = (int) $request->user()->id_user;
        $now = now();

        $requestNumber = DB::transaction(function () use ($validated, $userId, $now): string {
            DB::table('vehicles')->where('id_vehicle', $validated['id_vehicle'])->lockForUpdate()->first();

            if ($this->vehicleHasActiveRequest((int) $validated['id_vehicle'])) {
                throw ValidationException::withMessages(['id_vehicle' => self::ACTIVE_REQUEST_MESSAGE]);
            }

            $requestNumber = $this->newRequestNumber();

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

            return $requestNumber;
        });

        return redirect()->route('pengajuan.show', $requestNumber)
            ->with('success', 'Catatan servis berhasil disimpan dan siap dibuatkan work order.');
    }

    public function show(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $hasWorkOrder = DB::table('work_orders')->where('request_number', $serviceRequest->request_number)->exists();
        $canEdit = auth()->user()->can('service-requests.update') && ! $hasWorkOrder && $serviceRequest->servis_status === 'proses';
        $hasActiveWorkOrder = DB::table('work_orders')->where('request_number', $serviceRequest->request_number)->where('wo_status', '!=', 'cancelled')->exists();
        $canCancel = auth()->user()->can('service-requests.cancel') && ! $hasActiveWorkOrder && $serviceRequest->servis_status === 'proses';

        return view('service-requests.show', compact('serviceRequest', 'canEdit', 'canCancel'));
    }

    public function edit(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $this->assertEditable($serviceRequest);

        return view('service-requests.form', [
            'serviceRequest' => $serviceRequest,
            'parentRequest' => null,
            'vehicles' => $this->vehicles($serviceRequest->request_number),
        ]);
    }

    public function update(Request $request, string $serviceRequest): RedirectResponse
    {
        $current = $this->findRequest($serviceRequest);
        $this->assertEditable($current);
        $validated = $this->validateRequest($request);

        if ($this->vehicleHasActiveRequest((int) $validated['id_vehicle'], $serviceRequest)) {
            throw ValidationException::withMessages(['id_vehicle' => self::ACTIVE_REQUEST_MESSAGE]);
        }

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

    /**
     * Cancel instead of delete so the reason stays visible in reports. A request that already
     * has a work order is cancelled by cancelling that work order.
     */
    public function cancel(Request $request, string $serviceRequest): RedirectResponse
    {
        abort_unless($request->user()->can('service-requests.cancel'), 403);
        $validated = $request->validateWithBag('cancel', [
            'cancel_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $cancelled = DB::transaction(function () use ($request, $serviceRequest, $validated): bool {
            $current = DB::table('service_requests')->where('request_number', $serviceRequest)->lockForUpdate()->first();
            abort_if($current === null, 404);

            if ($current->servis_status === 'dibatalkan') {
                return false;
            }
            abort_unless($current->servis_status === 'proses', 403, 'Pengajuan yang sudah selesai tidak dapat dibatalkan.');
            abort_if(DB::table('work_orders')->where('request_number', $serviceRequest)->where('wo_status', '!=', 'cancelled')->exists(), 409, 'Pengajuan ini masih memiliki work order aktif. Batalkan work order-nya terlebih dahulu.');

            $now = now();
            DB::table('service_requests')->where('request_number', $serviceRequest)->update([
                'servis_status' => 'dibatalkan',
                'cancel_reason' => $validated['cancel_reason'],
                'cancelled_by' => $request->user()->getAuthIdentifier(),
                'cancelled_at' => $now,
                'updated_at' => $now,
            ]);

            return true;
        });

        if ($cancelled) {
            AuditLog::record('service_request.cancelled', 'service_request', $serviceRequest, 'success', ['to_status' => 'dibatalkan']);
        }

        return redirect()->route('pengajuan.show', $serviceRequest)->with('success', 'Catatan servis dibatalkan.');
    }

    private function validateRequest(Request $request, bool $creating = false): array
    {
        $rules = [
            'id_vehicle' => ['required', 'integer', Rule::exists('vehicles', 'id_vehicle')],
            'last_km' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'complaint' => ['required', 'string', 'max:5000'],
        ];
        if ($creating) {
            $rules['id_vehicle'] = ['required', 'integer', Rule::exists('vehicles', 'id_vehicle')->where('is_active', true)];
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

    private function vehicleHasActiveRequest(int $vehicleId, ?string $exceptRequestNumber = null): bool
    {
        return DB::table('service_requests')
            ->where('id_vehicle', $vehicleId)
            ->where('servis_status', 'proses')
            ->when($exceptRequestNumber !== null, fn ($query) => $query->where('request_number', '!=', $exceptRequestNumber))
            ->exists();
    }

    private function vehicles(?string $exceptRequestNumber = null)
    {
        return DB::table('vehicles as v')->leftJoin('drivers as d', 'd.id_driver', '=', 'v.id_driver')
            ->where('v.is_active', true)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('service_requests as active_sr')
                ->whereColumn('active_sr.id_vehicle', 'v.id_vehicle')
                ->where('active_sr.servis_status', 'proses')
                ->when($exceptRequestNumber !== null, fn ($inner) => $inner->where('active_sr.request_number', '!=', $exceptRequestNumber)))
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
        $prefix = 'SRV-'.now()->format('Ymd').'-';
        $sequence = DB::table('service_requests')->where('request_number', 'like', "{$prefix}%")->count() + 1;

        abort_if($sequence > 99, 422, 'Batas 99 pengajuan servis per hari sudah tercapai.');

        do {
            $requestNumber = $prefix
                .Str::upper(Str::random(5))
                .str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
        } while (DB::table('service_requests')->where('request_number', $requestNumber)->exists());

        return $requestNumber;
    }
}
