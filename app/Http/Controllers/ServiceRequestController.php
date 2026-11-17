<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'diajukan', 'diterima', 'ditolak'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $itemCounts = DB::table('service_request_items')
            ->select('request_number')
            ->selectRaw('COUNT(*) as item_count')
            ->groupBy('request_number');

        $requests = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('users as u', 'u.id_user', '=', 'sr.created_by')
            ->leftJoinSub($itemCounts, 'requested_items', 'requested_items.request_number', '=', 'sr.request_number')
            ->when($status !== '', fn ($query) => $query->where('sr.servis_request_status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('sr.request_number', 'like', "%{$search}%")
                        ->orWhere('v.plat_kendaraan', 'like', "%{$search}%")
                        ->orWhere('v.merek_kendaraan', 'like', "%{$search}%")
                        ->orWhere('sr.complaint', 'like', "%{$search}%");
                });
            })
            ->select(
                'sr.request_number',
                'sr.department',
                'sr.complaint',
                'sr.servis_request_status',
                'sr.servis_status',
                'sr.created_at',
                'v.plat_kendaraan',
                'v.merek_kendaraan',
                'u.username as creator_name',
                DB::raw('COALESCE(requested_items.item_count, 0) as item_count'),
            )
            ->orderByDesc('sr.created_at')
            ->orderByDesc('sr.request_number')
            ->paginate(15)
            ->withQueryString();

        $counts = DB::table('service_requests')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN servis_request_status = 'draft' THEN 1 ELSE 0 END) as drafts")
            ->selectRaw("SUM(CASE WHEN servis_request_status = 'diajukan' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN servis_request_status = 'diterima' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN servis_request_status = 'ditolak' THEN 1 ELSE 0 END) as rejected")
            ->first();

        return view('service-requests.index', compact('requests', 'counts', 'search', 'status'));
    }

    public function create(): View
    {
        return view('service-requests.form', [
            'serviceRequest' => null,
            'vehicles' => $this->vehicles(),
            'items' => $this->items(),
            'requestJobs' => collect(),
            'requestItems' => collect(),
            'attachments' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request);
        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);

        $requestNumber = $this->newRequestNumber();
        $userId = (int) $request->user()->id_user;
        $now = now();
        $status = $validated['request_action'] === 'submit' ? 'diajukan' : 'draft';

        DB::transaction(function () use ($validated, $attachments, $requestNumber, $userId, $now, $status): void {
            DB::table('service_requests')->insert([
                'request_number' => $requestNumber,
                'parent_request_number' => null,
                'id_vehicle' => $validated['id_vehicle'],
                'department' => $validated['department'],
                'complaint' => $validated['complaint'],
                'last_km' => $validated['last_km'] ?? null,
                'servis_request_status' => $status,
                'servis_status' => 'proses',
                'note' => $validated['note'] ?? '',
                'created_by' => $userId,
                'posted_by' => $status === 'diajukan' ? $userId : null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncRequestDetails($requestNumber, $validated['jobs'] ?? [], $validated['items'] ?? []);
            $this->storeAttachments($requestNumber, $attachments);
        });

        return redirect()->route('pengajuan.show', $requestNumber)
            ->with('success', $status === 'draft' ? 'Draft pengajuan servis berhasil disimpan.' : 'Pengajuan servis berhasil diajukan.');
    }

    public function show(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $requestJobs = DB::table('service_request_jobs')
            ->where('request_number', $serviceRequest->request_number)
            ->orderBy('id_sj')
            ->get();
        $requestItems = DB::table('service_request_items as sri')
            ->join('items as i', 'i.code_item', '=', 'sri.item_code')
            ->where('sri.request_number', $serviceRequest->request_number)
            ->orderBy('i.nama_item')
            ->get([
                'sri.item_code',
                'sri.item_code as code_item',
                'sri.jumlah_request',
                'sri.jumlah_request as qty',
                'i.nama_item',
                'i.satuan_item',
            ]);
        $attachments = DB::table('attachments')
            ->where('request_number', $serviceRequest->request_number)
            ->orderBy('id')
            ->get(['id', 'file_name', 'file_path'])
            ->map(function (object $attachment): object {
                $attachment->available = $attachment->file_path
                    && Storage::disk('local')->exists($attachment->file_path);
                $attachment->mime_type = $attachment->available
                    ? Storage::disk('local')->mimeType($attachment->file_path)
                    : null;
                $attachment->is_image = in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
                $attachment->is_pdf = $attachment->mime_type === 'application/pdf';

                return $attachment;
            });
        $approval = DB::table('approval as a')
            ->leftJoin('users as u', 'u.id_user', '=', 'a.accounting_id')
            ->where('a.request_number', $serviceRequest->request_number)
            ->orderByDesc('a.decided_at')
            ->orderByDesc('a.id')
            ->first(['a.approval_decision', 'a.alasan', 'a.decided_at', 'u.username as accountant_name']);
        $canEdit = auth()->user()->canAccessRole('admin')
            && in_array($serviceRequest->servis_request_status, ['draft', 'ditolak'], true);
        $vehicles = $canEdit ? $this->vehicles() : collect();
        $items = $canEdit ? $this->items() : collect();
        $canDelete = $serviceRequest->servis_request_status === 'draft'
            && ! DB::table('approval')->where('request_number', $serviceRequest->request_number)->exists()
            && ! DB::table('work_orders')->where('request_number', $serviceRequest->request_number)->exists();

        return view('service-requests.show', compact(
            'serviceRequest',
            'requestJobs',
            'requestItems',
            'attachments',
            'approval',
            'canEdit',
            'canDelete',
            'vehicles',
            'items',
        ));
    }

    public function edit(string $serviceRequest): View
    {
        $serviceRequest = $this->findRequest($serviceRequest);
        $this->assertEditable($serviceRequest);

        return view('service-requests.form', [
            'serviceRequest' => $serviceRequest,
            'vehicles' => $this->vehicles(),
            'items' => $this->items(),
            'requestJobs' => DB::table('service_request_jobs')
                ->where('request_number', $serviceRequest->request_number)
                ->orderBy('id_sj')
                ->pluck('job_description'),
            'requestItems' => DB::table('service_request_items')
                ->where('request_number', $serviceRequest->request_number)
                ->orderBy('id_sri')
                ->get(['item_code as code_item', 'jumlah_request as qty']),
            'attachments' => DB::table('attachments')
                ->where('request_number', $serviceRequest->request_number)
                ->orderBy('id')
                ->get(['id', 'file_name']),
        ]);
    }

    public function update(Request $request, string $serviceRequest): RedirectResponse
    {
        $current = $this->findRequest($serviceRequest);
        $this->assertEditable($current);
        $validated = $this->validateRequest($request, $current->request_number);
        $attachments = $validated['attachments'] ?? [];
        $attachmentsToDelete = $validated['attachments_to_delete'] ?? [];
        unset($validated['attachments'], $validated['attachments_to_delete']);

        $userId = (int) $request->user()->id_user;
        $status = $validated['request_action'] === 'submit' ? 'diajukan' : 'draft';

        DB::transaction(function () use (
            $validated,
            $attachments,
            $attachmentsToDelete,
            $current,
            $userId,
            $status,
        ): void {
            $locked = DB::table('service_requests')
                ->where('request_number', $current->request_number)
                ->lockForUpdate()
                ->first();
            abort_if($locked === null, 404);
            $this->assertEditable($locked);

            DB::table('service_requests')->where('request_number', $current->request_number)->update([
                'id_vehicle' => $validated['id_vehicle'],
                'department' => $validated['department'],
                'complaint' => $validated['complaint'],
                'last_km' => $validated['last_km'] ?? null,
                'servis_request_status' => $status,
                'note' => $validated['note'] ?? '',
                'posted_by' => $status === 'diajukan'
                    ? $userId
                    : ($locked->servis_request_status === 'ditolak' ? null : $locked->posted_by),
                'updated_by' => $userId,
                'updated_at' => now(),
            ]);

            $this->syncRequestDetails($current->request_number, $validated['jobs'] ?? [], $validated['items'] ?? []);
            $this->deleteAttachments($current->request_number, $attachmentsToDelete);
            $this->storeAttachments($current->request_number, $attachments);
        });

        return redirect()->route('pengajuan.show', $current->request_number)
            ->with('success', $status === 'draft' ? 'Draft pengajuan servis berhasil diperbarui.' : 'Pengajuan servis berhasil diajukan.');
    }

    public function submitDraft(Request $request, string $serviceRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $serviceRequest): void {
            $current = DB::table('service_requests')
                ->where('request_number', $serviceRequest)
                ->lockForUpdate()
                ->first();
            abort_if($current === null, 404);

            if ($current->servis_request_status !== 'draft') {
                throw ValidationException::withMessages([
                    'service_request' => 'Hanya draft yang dapat diajukan.',
                ]);
            }

            DB::table('service_requests')->where('request_number', $serviceRequest)->update([
                'servis_request_status' => 'diajukan',
                'posted_by' => $request->user()->id_user,
                'updated_by' => $request->user()->id_user,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('pengajuan.show', $serviceRequest)
            ->with('success', 'Pengajuan servis berhasil diajukan.');
    }

    public function destroy(string $serviceRequest): RedirectResponse
    {
        $paths = DB::transaction(function () use ($serviceRequest): array {
            $current = DB::table('service_requests')
                ->where('request_number', $serviceRequest)
                ->lockForUpdate()
                ->first();
            abort_if($current === null, 404);

            if ($current->servis_request_status !== 'draft'
                || DB::table('approval')->where('request_number', $serviceRequest)->exists()
                || DB::table('work_orders')->where('request_number', $serviceRequest)->exists()) {
                throw ValidationException::withMessages([
                    'service_request' => 'Hanya draft yang belum diproses Accounting atau bengkel yang dapat dihapus.',
                ]);
            }

            $paths = DB::table('attachments')
                ->where('request_number', $serviceRequest)
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->all();

            DB::table('attachments')->where('request_number', $serviceRequest)->delete();
            DB::table('service_request_items')->where('request_number', $serviceRequest)->delete();
            DB::table('service_request_jobs')->where('request_number', $serviceRequest)->delete();
            DB::table('service_requests')->where('request_number', $serviceRequest)->delete();

            return $paths;
        });

        if ($paths !== [] && ! Storage::disk('local')->delete($paths)) {
            throw new RuntimeException('Pengajuan terhapus tetapi berkas lampirannya gagal dibersihkan.');
        }

        return redirect()->route('pengajuan')->with('success', 'Draft pengajuan servis berhasil dihapus.');
    }

    public function decide(Request $request, string $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'approval_decision' => ['required', Rule::in(['approved', 'rejected'])],
            'alasan' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $serviceRequest, $validated): void {
            $current = DB::table('service_requests')
                ->where('request_number', $serviceRequest)
                ->lockForUpdate()
                ->first();
            abort_if($current === null, 404);

            if ($current->servis_request_status !== 'diajukan') {
                throw ValidationException::withMessages([
                    'approval_decision' => 'Pengajuan ini tidak lagi menunggu persetujuan.',
                ]);
            }

            $now = now();
            DB::table('approval')->insert([
                'accounting_id' => $request->user()->id_user,
                'request_number' => $serviceRequest,
                'approval_decision' => $validated['approval_decision'],
                'alasan' => $validated['alasan'] ?? null,
                'decided_at' => $now,
            ]);
            DB::table('service_requests')->where('request_number', $serviceRequest)->update([
                'servis_request_status' => $validated['approval_decision'] === 'approved' ? 'diterima' : 'ditolak',
                'updated_by' => $request->user()->id_user,
                'updated_at' => $now,
            ]);
        });

        return redirect()->route('pengajuan.show', $serviceRequest)
            ->with('success', $validated['approval_decision'] === 'approved'
                ? 'Pengajuan servis berhasil disetujui.'
                : 'Pengajuan servis berhasil ditolak.');
    }

    public function downloadAttachment(string $serviceRequest, int $attachment)
    {
        $record = DB::table('attachments')
            ->where('request_number', $serviceRequest)
            ->where('id', $attachment)
            ->first(['file_path', 'file_name']);
        abort_if(
            $record === null || ! $record->file_path || ! Storage::disk('local')->exists($record->file_path),
            404,
        );

        return Storage::disk('local')->download($record->file_path, $record->file_name ?: basename($record->file_path));
    }

    public function previewAttachment(string $serviceRequest, int $attachment)
    {
        $record = DB::table('attachments')
            ->where('request_number', $serviceRequest)
            ->where('id', $attachment)
            ->first(['file_path', 'file_name']);
        abort_if(
            $record === null || ! $record->file_path || ! Storage::disk('local')->exists($record->file_path),
            404,
        );

        $disk = Storage::disk('local');
        $mimeType = $disk->mimeType($record->file_path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true), 415);

        return $disk->response(
            $record->file_path,
            $record->file_name ?: basename($record->file_path),
            ['X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }

    private function validateRequest(Request $request, ?string $requestNumber = null): array
    {
        $request->merge([
            'department' => trim((string) $request->input('department', '')),
            'complaint' => trim((string) $request->input('complaint', '')),
            'note' => trim((string) $request->input('note', '')),
        ]);

        return $request->validate([
            'id_vehicle' => ['required', 'integer', Rule::exists('vehicles', 'id_vehicle')],
            'department' => ['required', 'string', 'max:255'],
            'complaint' => ['required', 'string', 'max:255'],
            'last_km' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'note' => ['nullable', 'string', 'max:5000'],
            'request_action' => ['required', Rule::in(['draft', 'submit'])],
            'jobs' => ['nullable', 'array', 'max:30'],
            'jobs.*' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array', 'max:30'],
            'items.*.code_item' => ['required', 'string', 'distinct', Rule::exists('items', 'code_item')],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'attachments_to_delete' => ['nullable', 'array'],
            'attachments_to_delete.*' => [
                'integer',
                Rule::exists('attachments', 'id')->where('request_number', $requestNumber ?? ''),
            ],
        ]);
    }

    private function findRequest(string $requestNumber): object
    {
        $serviceRequest = DB::table('service_requests as sr')
            ->join('vehicles as v', 'v.id_vehicle', '=', 'sr.id_vehicle')
            ->leftJoin('users as u', 'u.id_user', '=', 'sr.created_by')
            ->where('sr.request_number', $requestNumber)
            ->first([
                'sr.*',
                'v.plat_kendaraan',
                'v.nomor_body',
                'v.merek_kendaraan',
                'v.owner_kendaraan',
                'u.username as creator_name',
            ]);
        abort_if($serviceRequest === null, 404);

        return $serviceRequest;
    }

    private function assertEditable(object $serviceRequest): void
    {
        abort_unless(in_array($serviceRequest->servis_request_status, ['draft', 'ditolak'], true), 403);
    }

    private function vehicles()
    {
        return DB::table('vehicles')
            ->orderBy('plat_kendaraan')
            ->get(['id_vehicle', 'plat_kendaraan', 'merek_kendaraan', 'nomor_body']);
    }

    private function items()
    {
        return DB::table('items')
            ->orderBy('nama_item')
            ->get(['code_item', 'nama_item', 'satuan_item', 'stock', 'reserved_stock']);
    }

    private function newRequestNumber(): string
    {
        do {
            $requestNumber = 'SRV-'.now()->format('ymd').'-'.Str::upper(Str::random(9));
        } while (DB::table('service_requests')->where('request_number', $requestNumber)->exists());

        return $requestNumber;
    }

    private function syncRequestDetails(string $requestNumber, array $jobs, array $items): void
    {
        DB::table('service_request_jobs')->where('request_number', $requestNumber)->delete();
        DB::table('service_request_items')->where('request_number', $requestNumber)->delete();

        $jobRows = array_map(static fn (string $job): array => [
            'request_number' => $requestNumber,
            'job_description' => trim($job),
        ], $jobs);
        if ($jobRows !== []) {
            DB::table('service_request_jobs')->insert($jobRows);
        }

        $itemRows = array_map(static fn (array $item): array => [
            'request_number' => $requestNumber,
            'item_code' => $item['code_item'],
            'serial_number' => null,
            'jumlah_request' => $item['qty'],
            'jumlah_pakai' => 0,
            'jumlah_kembali' => 0,
        ], $items);
        if ($itemRows !== []) {
            DB::table('service_request_items')->insert($itemRows);
        }
    }

    private function storeAttachments(string $requestNumber, array $files): void
    {
        $attachmentRows = [];
        foreach ($files as $file) {
            $path = $file->store('service-requests/'.$requestNumber, 'local');
            if ($path === false) {
                throw new RuntimeException('Gagal menyimpan berkas lampiran pengajuan.');
            }

            $attachmentRows[] = [
                'request_number' => $requestNumber,
                'file_path' => $path,
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            ];
        }

        if ($attachmentRows !== []) {
            DB::table('attachments')->insert($attachmentRows);
        }
    }

    private function deleteAttachments(string $requestNumber, array $attachmentIds): void
    {
        if ($attachmentIds === []) {
            return;
        }

        $attachments = DB::table('attachments')
            ->where('request_number', $requestNumber)
            ->whereIn('id', $attachmentIds)
            ->get(['id', 'file_path']);

        if ($attachments->count() !== count(array_unique($attachmentIds))) {
            throw ValidationException::withMessages([
                'attachments_to_delete' => 'Satu atau lebih lampiran bukan milik pengajuan ini.',
            ]);
        }

        foreach ($attachments as $attachment) {
            if ($attachment->file_path
                && Storage::disk('local')->exists($attachment->file_path)
                && ! Storage::disk('local')->delete($attachment->file_path)) {
                throw new RuntimeException('Gagal menghapus berkas lampiran pengajuan.');
            }
        }

        DB::table('attachments')->whereIn('id', $attachmentIds)->delete();
    }
}
