@extends('layouts.master')

@section('title', 'Work Order')

@section('content')
    @php
        $approvalLabels = [
            'draft' => ['Draft', 'bg-gray-100 text-gray-700'],
            'submitted' => ['Menunggu approval', 'bg-amber-50 text-amber-700'],
            'approved' => ['Disetujui', 'bg-teal-50 text-teal-700'],
            'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
        ];
        $statusLabels = ['in_progress' => 'Dalam proses', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
        $resubmitMode = $editWorkOrder !== null && old('resubmit') === '1';
        $editMode = $editWorkOrder !== null && !$resubmitMode;
        $autoOpenModal = $errors->any() && old('work_order_form') === '1';
        $oldItems = old('items', [['code_item' => '', 'serial_number' => '', 'quantity' => 1]]);
        if (!is_array($oldItems) || $oldItems === []) {
            $oldItems = [['code_item' => '', 'serial_number' => '', 'quantity' => 1]];
        }
        $itemCatalogPayload = $itemCatalog
            ->map(
                fn($item) => [
                    'code' => $item->code_item,
                    'name' => $item->nama_item,
                    'serialized' => (bool) $item->is_serialized,
                    'unit' => $item->satuan_item,
                ],
            )
            ->values();
    @endphp

    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Work Order</h1>
                    <p class="mt-1 text-sm text-gray-500">Buat work order dari catatan servis dan kirim untuk approval.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-guide-modal id="work-order-guide" title="Petunjuk Work Order">
                        <ol class="list-decimal space-y-2 pl-5">
                            <li>Klik <strong>Buat Work Order</strong>, lalu pilih <strong>nomor pengajuan servis</strong>. Data kendaraan terisi otomatis.</li>
                            <li>Isi tanggal pengajuan, lalu tambahkan <strong>suku cadang</strong>: pilih item, pilih nomor seri untuk item berseri (quantity 1), atau isi quantity.</li>
                            <li>Lampirkan dokumen/foto bila ada, lalu simpan. Work order dikirim untuk <strong>approval</strong>.</li>
                            <li>Status approval: <em>Menunggu approval</em> &rarr; <em>Disetujui</em> atau <em>Ditolak</em>. Alasan penolakan tampil di kolom status.</li>
                            <li>Jika <strong>ditolak</strong>, klik <strong>Edit &amp; ajukan ulang</strong>, perbaiki data, lalu kirim kembali.</li>
                            <li>Setelah <strong>disetujui</strong> dan pekerjaan selesai, klik <strong>Selesaikan</strong> dan ubah status menjadi Selesai.</li>
                            <li><strong>Batalkan</strong> memerlukan alasan. Data tidak dihapus dan alasan tampil di laporan.</li>
                        </ol>
                    </x-guide-modal>
                    @can('work-orders.create')
                        <button type="button" data-work-order-create
                            class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">
                            Buat Work Order
                        </button>
                    @endcan
                </div>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            @if ($errors->cancel->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->cancel->first() }}</div>
            @endif
            @if ($errors->any() && !$autoOpenModal)
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <form method="GET" action="{{ route('work_orders.index') }}"
                    class="flex flex-col gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
                    <label for="work-order-search" class="sr-only">Cari work order</label>
                    <x-icon name="search" class="hidden h-6 w-6 shrink-0 stroke-1 fill-gray-500 sm:block" />
                    <input id="work-order-search" name="search" type="search" value="{{ $search }}"
                        placeholder="Cari nomor WO, pengajuan, keluhan, atau plat kendaraan"
                        class="block w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm text-gray-700 sm:max-w-md">
                    <button type="submit"
                        class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Cari</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-237.5 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Work Order</th>
                                <th class="px-4 py-3">Pengajuan / kendaraan</th>
                                <th class="px-4 py-3">Tanggal pengajuan</th>
                                <th class="px-4 py-3">Suku cadang</th>
                                <th class="px-4 py-3">Approval</th>
                                <th class="px-4 py-3">Status kerja</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($workOrders as $workOrder)
                                @php
                                    [$approvalLabel, $approvalClass] = $approvalLabels[
                                        $workOrder->wo_status_approval
                                    ] ?? ['Tidak diketahui', 'bg-gray-100 text-gray-700'];
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-gray-900">
                                        {{ $workOrder->wo_number }}</td>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('pengajuan.show', $workOrder->request_number) }}"
                                            class="font-medium text-teal-700 hover:underline">{{ $workOrder->request_number }}</a>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $workOrder->plat_kendaraan }} ·
                                            {{ $workOrder->complaint }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        {{ \Illuminate\Support\Carbon::parse($workOrder->created_at)->format('d F Y') }}
                                    </td>
                                    <td class="px-4 py-4">{{ $workOrder->item_count }} unit</td>
                                    <td class="px-4 py-4"><span
                                            class="inline-flex rounded-md px-2.5 py-1 text-xs font-medium {{ $approvalClass }}">{{ $approvalLabel }}</span>
                                    </td>
                                    <td class="px-4 py-4">{{ $statusLabels[$workOrder->status] ?? $workOrder->status }}
                                        @if ($workOrder->status === 'cancelled' && $workOrder->cancel_reason)
                                            <span class="mt-1 block text-xs text-red-700">Alasan: {{ $workOrder->cancel_reason }}</span>
                                        @endif
                                        @if ($workOrder->wo_status_approval === 'rejected' && ($rejectionReasons[$workOrder->wo_number] ?? null))
                                            <span class="mt-1 block text-xs text-red-700">Ditolak: {{ $rejectionReasons[$workOrder->wo_number] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex justify-end gap-3">
                                            @if ($workOrder->wo_status_approval === 'rejected')
                                                @can('work-orders.update')
                                                    @php($rejectedItems = $rejectedWorkOrderItems->get($workOrder->wo_number, collect())->values())
                                                    <button type="button" data-work-order-resubmit
                                                        data-action="{{ route('work_orders.update', $workOrder->wo_number) }}"
                                                        data-wo-number="{{ $workOrder->wo_number }}"
                                                        data-request-number="{{ $workOrder->request_number }}"
                                                        data-request-label="{{ $workOrder->request_number }} Â· {{ $workOrder->plat_kendaraan }}"
                                                        data-date="{{ \Illuminate\Support\Carbon::parse($workOrder->created_at)->format('Y-m-d') }}"
                                                        data-items="{{ base64_encode(json_encode($rejectedItems)) }}"
                                                        class="font-medium text-amber-700 hover:underline">Edit &amp; ajukan
                                                        ulang</button>
                                                @endcan
                                            @endif
                                            @if ($workOrder->status === 'in_progress' && $workOrder->wo_status_approval === 'approved')
                                                @can('work-orders.update')
                                                    <button type="button" data-work-order-edit
                                                        data-action="{{ route('work_orders.update', $workOrder->wo_number) }}"
                                                        data-wo-number="{{ $workOrder->wo_number }}"
                                                        data-request-label="{{ $workOrder->request_number }} · {{ $workOrder->plat_kendaraan }}"
                                                        data-status="{{ $workOrder->status }}"
                                                        class="btn-success">Selesaikan</button>
                                                @endcan
                                            @endif
                                            @if (! in_array($workOrder->status, ['completed', 'cancelled'], true))
                                                @can('work-orders.cancel')
                                                    <button type="button" data-cancel-open="work-order-cancel-modal"
                                                        data-cancel-action="{{ route('work_orders.cancel', $workOrder->wo_number) }}"
                                                        data-cancel-label="{{ $workOrder->wo_number }}"
                                                        class="btn-hapus">Batalkan</button>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-gray-500">Belum ada work order.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($workOrders->hasPages())
                    <div class="border-t border-gray-100 px-5 py-4">{{ $workOrders->links() }}</div>
                @endif
            </section>
        </div>
    </section>

    <dialog id="work-order-modal" aria-labelledby="work-order-modal-title"
        data-auto-open="{{ $autoOpenModal ? 'true' : 'false' }}"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
        <div class="flex items-start justify-between border-b border-gray-200 p-6">
            <div>
                <h2 id="work-order-modal-title" class="text-xl font-semibold text-gray-900">
                    {{ $editMode ? 'Selesaikan Work Order' : 'Buat Work Order' }}</h2>
                <p class="mt-1 text-sm text-gray-500">Data kendaraan dan pengajuan akan terisi otomatis dari catatan servis.
                </p>
            </div>
            <button type="button" data-work-order-close aria-label="Tutup"
                class="rounded-lg p-2 text-gray-500 hover:bg-gray-100">&times;</button>
        </div>

        <form id="work-order-form" method="POST" enctype="multipart/form-data"
            action="{{ $editWorkOrder !== null && !$resubmitMode
                ? route('work_orders.update', $editWorkOrder->wo_number)
                : route('work_orders.store') }}"
            data-store-action="{{ route('work_orders.store') }}"
            data-details-url="{{ route('work_orders.service-request-details', ['serviceRequest' => '__REQUEST__']) }}"
            class="space-y-5 p-6">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif
            <input type="hidden" name="work_order_form" value="1">
            <input type="hidden" name="editing_wo_number"
                value="{{ old('editing_wo_number', $editWorkOrder?->wo_number ?? '') }}">
            <input type="hidden" name="resubmit" value="{{ old('resubmit', '0') }}" data-resubmit-flag>
            <input type="hidden" name="request_number"
                value="{{ old('request_number', $editWorkOrder?->request_number ?? '') }}" data-resubmit-request disabled>

            @if ($autoOpenModal)
                <div role="alert" data-validation-errors class="rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div data-create-fields @class(['hidden' => $editMode])>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="work-order-request" class="mb-2 block text-sm font-medium text-gray-900">Nomor
                            pengajuan</label>
                        <select id="work-order-request" name="request_number"
                            @if (!$editMode) required @endif @disabled($editMode)
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                            <option value="">Pilih pengajuan servis</option>
                            @foreach ($validRequests as $serviceRequest)
                                <option value="{{ $serviceRequest->request_number }}" @selected(old('request_number') === $serviceRequest->request_number)>
                                    {{ $serviceRequest->request_number }} · {{ $serviceRequest->plat_kendaraan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tanggal-pengajuan" class="mb-2 block text-sm font-medium text-gray-900">Tanggal
                            pengajuan</label>
                        <input id="tanggal-pengajuan" name="tanggal_pengajuan" type="date" required
                            value="{{ old('tanggal_pengajuan', now()->format('Y-m-d')) }}"
                            class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-2 block text-sm font-medium text-gray-900" for="auto-plate">Plat
                            kendaraan</label><input id="auto-plate" readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"
                            placeholder="Terisi otomatis"></div>
                    <div><label class="mb-2 block text-sm font-medium text-gray-900" for="auto-body">Nomor body /
                            merek</label><input id="auto-body" readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"
                            placeholder="Terisi otomatis"></div>
                    <div><label class="mb-2 block text-sm font-medium text-gray-900"
                            for="auto-driver">Driver</label><input id="auto-driver" readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"
                            placeholder="Terisi otomatis"></div>
                    <div><label class="mb-2 block text-sm font-medium text-gray-900" for="auto-km">KM
                            terakhir</label><input id="auto-km" readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"
                            placeholder="Terisi otomatis"></div>
                    <div class="sm:col-span-2"><label class="mb-2 block text-sm font-medium text-gray-900"
                            for="auto-complaint">Keluhan</label>
                        <textarea id="auto-complaint" rows="3" readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm" placeholder="Terisi otomatis"></textarea>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-900">Suku cadang</h3>
                        <button type="button" data-add-item @disabled($itemCatalog->isEmpty())
                            class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">Tambah
                            item</button>
                    </div>
                    <div data-items-container class="space-y-3">
                        @foreach ($oldItems as $rowIndex => $oldItem)
                            @php($selectedCatalogItem = $itemCatalog->firstWhere('code_item', $oldItem['code_item'] ?? ''))
                            <div data-item-row
                                class="grid gap-3 rounded-lg border border-gray-200 p-3 sm:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_170px_auto]">
                                <select name="items[{{ $rowIndex }}][code_item]" data-item-code required
                                    class="w-full min-w-0 truncate rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    <option value="">Pilih suku cadang</option>
                                    @foreach ($itemCatalog as $item)
                                        <option value="{{ $item->code_item }}"
                                            data-serialized="{{ (int) $item->is_serialized }}"
                                            data-unit="{{ $item->satuan_item }}"
                                            @selected(($oldItem['code_item'] ?? '') === $item->code_item)>{{ $item->code_item }} — {{ $item->nama_item }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="items[{{ $rowIndex }}][serial_number]" data-item-serial
                                    data-serial-url="{{ route('work_orders.item-serials', '__ITEM__') }}"
                                    @if (!$selectedCatalogItem?->is_serialized) hidden @endif
                                    class="w-full min-w-0 truncate rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                    <option value="">Pilih nomor seri</option>
                                    @if ($selectedCatalogItem?->is_serialized && ($oldItem['serial_number'] ?? '') !== '')
                                        <option value="{{ $oldItem['serial_number'] }}" selected>{{ $oldItem['serial_number'] }}</option>
                                    @endif
                                </select>
                                <div class="flex items-center gap-2" data-quantity-wrap>
                                    <input name="items[{{ $rowIndex }}][quantity]" data-item-quantity type="number"
                                        min="1" value="{{ $oldItem['quantity'] ?? 1 }}" required
                                        class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm" aria-label="Jumlah">
                                    <span data-item-unit class="whitespace-nowrap text-sm text-gray-500"></span>
                                </div>
                                <button type="button" data-remove-item
                                    class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 sm:col-start-4">Hapus</button>
                            </div>
                        @endforeach
                    </div>
                    @if ($itemCatalog->isEmpty())
                        <p class="mt-2 text-sm text-amber-700">Belum ada data suku cadang.</p>
                    @endif
                </div>

                <div class="mt-5">
                    <label for="work-order-attachments"
                        class="mb-2 block text-sm font-medium text-gray-900">Lampiran</label>
                    <div data-attachment-dropzone
                        class="rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 p-4 transition-colors hover:bg-gray-100">
                        <div data-attachment-prompt tabindex="0" role="button"
                            aria-label="Pilih atau seret file lampiran"
                            class="flex cursor-pointer flex-col items-center justify-center rounded-md p-2 text-center focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <span class="text-sm font-medium text-gray-700"
                                data-attachment-prompt-title>Klik untuk memilih file atau seret ke sini</span>
                            <span class="mt-1 text-xs text-gray-500">PDF, gambar, Word, atau Excel · Maksimal 10 file, 10 MB per
                                file</span>
                        </div>
                        <ul data-attachment-list class="mt-3 hidden grid-cols-2 gap-3 sm:grid-cols-3"></ul>
                    </div>
                    <input id="work-order-attachments" name="attachments[]" type="file" multiple
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="sr-only" tabindex="-1">
                    <p data-attachment-error class="mt-2 hidden text-sm text-red-600" role="alert"></p>
                </div>
            </div>

            <div data-edit-fields @class(['hidden' => !$editMode])>
                <p class="text-sm font-medium text-gray-700">Pengajuan servis</p>
                <p data-edit-request class="mt-1 rounded-lg bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                    {{ $editWorkOrder?->request_number ?? '' }}</p>
                <label for="work-order-status" class="mb-2 mt-4 block text-sm font-medium text-gray-900">Status
                    kerja</label>
                <select id="work-order-status" name="status" data-work-order-status @disabled(!$editMode)
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm">
                    <option value="in_progress" @selected(old('status', $editWorkOrder?->status ?? 'in_progress') === 'in_progress')>Dalam proses</option>
                    <option value="completed" @selected(old('status', $editWorkOrder?->status ?? '') === 'completed')>Selesai</option>
                </select>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                <button type="button" data-work-order-close
                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700">Batal</button>
                <button type="submit" data-work-order-submit
                    class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">{{ $editMode ? 'Selesaikan WO' : 'Kirim ke approval' }}</button>
            </div>
        </form>
    </dialog>

    <script nonce="{{ $cspNonce }}">
        (() => {
            const modal = document.getElementById('work-order-modal');
            const form = document.getElementById('work-order-form');
            const requestSelect = document.getElementById('work-order-request');
            const attachmentInput = document.getElementById('work-order-attachments');
            const attachmentList = document.querySelector('[data-attachment-list]');
            const attachmentDropzone = document.querySelector('[data-attachment-dropzone]');
            const attachmentPrompt = attachmentDropzone.querySelector('[data-attachment-prompt]');
            const attachmentPromptTitle = attachmentDropzone.querySelector('[data-attachment-prompt-title]');
            const attachmentError = document.querySelector('[data-attachment-error]');
            const allowedAttachmentExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
            const imageExtensions = ['jpg', 'jpeg', 'png'];
            const maxAttachments = 10;
            const maxAttachmentBytes = 10 * 1024 * 1024;
            let previewUrls = [];

            const extensionOf = (file) => file.name.split('.').pop().toLowerCase();
            const formatSize = (file) => file.size >= 1048576
                ? `${(file.size / 1048576).toFixed(1)} MB`
                : `${Math.max(1, Math.round(file.size / 1024))} KB`;
            const setAttachmentFiles = (files) => {
                const transfer = new DataTransfer();
                files.forEach((file) => transfer.items.add(file));
                attachmentInput.files = transfer.files;
            };
            const showAttachmentError = (messages) => {
                attachmentError.textContent = messages.join(' ');
                attachmentError.classList.toggle('hidden', messages.length === 0);
            };

            const renderAttachments = () => {
                previewUrls.forEach((url) => URL.revokeObjectURL(url));
                previewUrls = [];
                attachmentList.replaceChildren();
                const hasFiles = attachmentInput.files.length > 0;
                attachmentList.classList.toggle('hidden', !hasFiles);
                attachmentList.classList.toggle('grid', hasFiles);
                attachmentPromptTitle.textContent = hasFiles
                    ? 'Klik atau seret untuk menambah file'
                    : 'Klik untuk memilih file atau seret ke sini';
                Array.from(attachmentInput.files).forEach((file, index) => {
                    const item = document.createElement('li');
                    item.className = 'relative overflow-hidden rounded-lg border border-gray-200 bg-white';

                    const preview = document.createElement('div');
                    preview.className = 'flex h-24 items-center justify-center bg-gray-50';
                    if (imageExtensions.includes(extensionOf(file))) {
                        const url = URL.createObjectURL(file);
                        previewUrls.push(url);
                        const image = document.createElement('img');
                        image.src = url;
                        image.alt = `Pratinjau ${file.name}`;
                        image.className = 'h-full w-full object-cover';
                        preview.append(image);
                    } else {
                        preview.textContent = extensionOf(file).toUpperCase();
                        preview.classList.add('text-sm', 'font-semibold', 'text-gray-500');
                    }

                    const caption = document.createElement('p');
                    caption.className = 'truncate px-2 py-1.5 text-xs text-gray-700';
                    caption.title = file.name;
                    caption.textContent = `${file.name} (${formatSize(file)})`;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.dataset.removeAttachment = String(index);
                    remove.setAttribute('aria-label', `Hapus ${file.name}`);
                    remove.className = 'absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-white/90 text-sm font-bold text-red-600 shadow hover:bg-red-50';
                    remove.textContent = '×';

                    item.append(preview, caption, remove);
                    attachmentList.append(item);
                });
            };

            const addAttachments = (incoming) => {
                const errors = [];
                const accepted = [...attachmentInput.files];
                incoming.forEach((file) => {
                    if (!allowedAttachmentExtensions.includes(extensionOf(file))) {
                        errors.push(`${file.name}: format tidak didukung.`);
                    } else if (file.size > maxAttachmentBytes) {
                        errors.push(`${file.name}: ukuran melebihi 10 MB.`);
                    } else if (accepted.length >= maxAttachments) {
                        errors.push(`Maksimal ${maxAttachments} file.`);
                    } else if (!accepted.some((existing) => existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified)) {
                        accepted.push(file);
                    }
                });
                setAttachmentFiles(accepted);
                showAttachmentError([...new Set(errors)]);
                renderAttachments();
            };

            // The native picker replaces the selection, so merge it with what is already staged.
            let stagedBeforePicker = [];
            const openAttachmentPicker = () => {
                stagedBeforePicker = [...attachmentInput.files];
                attachmentInput.click();
            };
            // Only the prompt opens the picker; clicks on thumbnails or their remove buttons must not.
            attachmentDropzone.addEventListener('click', (event) => {
                if (!event.target.closest('[data-attachment-list]')) {
                    openAttachmentPicker();
                }
            });
            attachmentPrompt.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openAttachmentPicker();
                }
            });
            attachmentInput.addEventListener('change', () => {
                const picked = [...attachmentInput.files];
                setAttachmentFiles(stagedBeforePicker);
                addAttachments(picked);
                stagedBeforePicker = [];
            });
            ['dragenter', 'dragover'].forEach((name) => attachmentDropzone.addEventListener(name, (event) => {
                event.preventDefault();
                attachmentDropzone.classList.add('border-teal-600', 'bg-teal-50');
            }));
            ['dragleave', 'drop'].forEach((name) => attachmentDropzone.addEventListener(name, (event) => {
                event.preventDefault();
                attachmentDropzone.classList.remove('border-teal-600', 'bg-teal-50');
            }));
            attachmentDropzone.addEventListener('drop', (event) => addAttachments([...(event.dataTransfer?.files ?? [])]));
            attachmentList.addEventListener('click', (event) => {
                const button = event.target.closest('[data-remove-attachment]');
                if (!button) return;
                setAttachmentFiles([...attachmentInput.files].filter((_, index) => index !== Number(button.dataset.removeAttachment)));
                showAttachmentError([]);
                renderAttachments();
            });
            // Dropping a file outside the zone must not make the browser navigate away from the form.
            ['dragover', 'drop'].forEach((name) => window.addEventListener(name, (event) => {
                if (event.dataTransfer?.types?.includes('Files')) event.preventDefault();
            }));
            form.addEventListener('reset', () => setTimeout(() => {
                showAttachmentError([]);
                renderAttachments();
            }));
            modal.addEventListener('close', () => {
                setAttachmentFiles([]);
                showAttachmentError([]);
                renderAttachments();
            });
            const createFields = document.querySelector('[data-create-fields]');
            const editFields = document.querySelector('[data-edit-fields]');
            const statusSelect = document.getElementById('work-order-status');
            const title = document.getElementById('work-order-modal-title');
            const submitButton = form.querySelector('[data-work-order-submit]');
            const editingNumber = form.elements.editing_wo_number;
            const resubmitFlag = form.querySelector('[data-resubmit-flag]');
            const resubmitRequest = form.querySelector('[data-resubmit-request]');
            const itemCatalog = @js($itemCatalogPayload);
            const itemRowTemplate = document.querySelector('[data-item-row]')?.cloneNode(true);
            let activeDetailsRequest;

            const setPanelEnabled = (panel, enabled) => {
                panel.querySelectorAll('input, select, textarea').forEach((control) => {
                    control.disabled = !enabled;
                });
            };

            const fillRequestDetails = async () => {
                const selectedRequest = requestSelect.value;
                ['auto-plate', 'auto-body', 'auto-driver', 'auto-km', 'auto-complaint'].forEach((id) => document
                    .getElementById(id).value = '');
                if (activeDetailsRequest) activeDetailsRequest.abort();
                if (!selectedRequest) return;
                activeDetailsRequest = new AbortController();
                try {
                    const url = form.dataset.detailsUrl.replace('__REQUEST__', encodeURIComponent(
                        selectedRequest));
                    const response = await fetch(url, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: activeDetailsRequest.signal
                    });
                    if (!response.ok) throw new Error('Gagal mengambil data catatan servis.');
                    const data = await response.json();
                    if (requestSelect.value !== selectedRequest) return;
                    document.getElementById('auto-plate').value = data.plat_kendaraan || '';
                    document.getElementById('auto-body').value = [data.nomor_body, data.merek_kendaraan].filter(
                        Boolean).join(' · ');
                    document.getElementById('auto-driver').value = data.driver_name || data
                        .current_driver_name || 'Belum dicatat';
                    document.getElementById('auto-km').value = data.last_km ? `${data.last_km} km` :
                        'Tidak dicatat';
                    document.getElementById('auto-complaint').value = data.complaint || '';
                } catch (error) {
                    if (error.name !== 'AbortError') window.alert(error.message);
                }
            };

            const configureItemRow = (row) => {
                const code = row.querySelector('[data-item-code]');
                const serial = row.querySelector('[data-item-serial]');
                const quantity = row.querySelector('[data-item-quantity]');
                const unit = row.querySelector('[data-item-unit]');
                const previousSerial = serial.value;
                const selected = code.selectedOptions[0];
                const serialized = selected?.dataset.serialized === '1';
                unit.textContent = serialized ? '' : (selected?.dataset.unit || '');
                serial.replaceChildren(new Option('Pilih nomor seri', ''));
                serial.hidden = !serialized;
                serial.required = serialized;
                quantity.hidden = serialized;
                quantity.required = !serialized;
                if (serialized) quantity.value = '1';
                if (!serialized) serial.value = '';
                serial.dataset.currentItem = serialized ? code.value : '';
                if (serialized && code.value) loadSerials(code.value, serial, previousSerial);
            };

            const serialCache = new Map();
            const loadSerials = async (itemCode, serialSelect, previousSerial) => {
                if (!itemCode) return;
                let serials;
                if (serialCache.has(itemCode)) {
                    serials = serialCache.get(itemCode);
                } else {
                    try {
                        const url = serialSelect.dataset.serialUrl.replace('__ITEM__', encodeURIComponent(itemCode));
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!response.ok) throw new Error('Gagal mengambil nomor seri.');
                        serials = (await response.json()).serials || [];
                        serialCache.set(itemCode, serials);
                    } catch (error) {
                        window.alert(error.message);
                        return;
                    }
                }
                if (serialSelect.dataset.currentItem !== itemCode) return;
                serialSelect.replaceChildren(new Option('Pilih nomor seri', ''));
                serials.forEach((number) => serialSelect.add(new Option(number, number, false, number === previousSerial)));
            };

            const attachItemRow = (row) => {
                row.querySelector('[data-item-code]').addEventListener('change', () => configureItemRow(row));
                row.querySelector('[data-remove-item]').addEventListener('click', () => {
                    const rows = document.querySelectorAll('[data-item-row]');
                    if (rows.length === 1) {
                        row.querySelector('[data-item-code]').value = '';
                        row.querySelector('[data-item-serial]').value = '';
                        row.querySelector('[data-item-quantity]').value = '1';
                        configureItemRow(row);
                        return;
                    }
                    row.remove();
                    reindexItemRows();
                });
                configureItemRow(row);
            };

            const reindexItemRows = () => document.querySelectorAll('[data-item-row]').forEach((row, index) => {
                row.querySelector('[data-item-code]').name = `items[${index}][code_item]`;
                row.querySelector('[data-item-serial]').name = `items[${index}][serial_number]`;
                row.querySelector('[data-item-quantity]').name = `items[${index}][quantity]`;
            });

            document.querySelectorAll('[data-item-row]').forEach(attachItemRow);
            requestSelect.addEventListener('change', fillRequestDetails);
            if (requestSelect.value) fillRequestDetails();

            document.querySelector('[data-add-item]')?.addEventListener('click', () => {
                const row = document.createElement('div');
                row.className =
                    'grid gap-3 rounded-lg border border-gray-200 p-3 sm:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_170px_auto]';
                row.dataset.itemRow = '';
                const code = document.createElement('select');
                code.dataset.itemCode = '';
                code.required = true;
                code.className = 'w-full min-w-0 truncate rounded-lg border border-gray-300 px-3 py-2 text-sm';
                code.add(new Option('Pilih suku cadang', ''));
                itemCatalog.forEach((item) => {
                    const option = new Option(`${item.code} — ${item.name}`, item.code);
                    option.dataset.serialized = item.serialized ? '1' : '0';
                    option.dataset.unit = item.unit || '';
                    code.add(option);
                });
                const serial = document.createElement('select');
                serial.dataset.itemSerial = '';
                serial.dataset.serialUrl = '{{ route('work_orders.item-serials', '__ITEM__') }}';
                serial.className = 'w-full min-w-0 truncate rounded-lg border border-gray-300 px-3 py-2 text-sm';
                serial.hidden = true;
                serial.add(new Option('Pilih nomor seri', ''));
                const quantity = document.createElement('input');
                quantity.dataset.itemQuantity = '';
                quantity.type = 'number';
                quantity.min = '1';
                quantity.value = '1';
                quantity.required = true;
                quantity.className = 'min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm';
                quantity.setAttribute('aria-label', 'Jumlah');
                const unit = document.createElement('span');
                unit.dataset.itemUnit = '';
                unit.className = 'whitespace-nowrap text-sm text-gray-500';
                const quantityWrap = document.createElement('div');
                quantityWrap.className = 'flex items-center gap-2';
                quantityWrap.dataset.quantityWrap = '';
                quantityWrap.append(quantity, unit);
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.dataset.removeItem = '';
                remove.textContent = 'Hapus';
                remove.className = 'rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 sm:col-start-4';
                row.append(code, serial, quantityWrap, remove);
                document.querySelector('[data-items-container]').append(row);
                attachItemRow(row);
                reindexItemRows();
            });

            const setMethod = (method) => {
                let methodInput = form.querySelector('input[name="_method"]');
                if (!method) {
                    methodInput?.remove();
                    return;
                }
                if (!methodInput) {
                    methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    form.append(methodInput);
                }
                methodInput.value = method;
            };

            document.querySelector('[data-work-order-create]')?.addEventListener('click', () => {
                form.reset();
                form.action = form.dataset.storeAction;
                setMethod(null);
                editingNumber.value = '';
                resubmitFlag.value = '0';
                resubmitRequest.disabled = true;
                requestSelect.disabled = false;
                createFields.classList.remove('hidden');
                editFields.classList.add('hidden');
                setPanelEnabled(createFields, true);
                setPanelEnabled(editFields, false);
                title.textContent = 'Buat Work Order';
                submitButton.textContent = 'Kirim ke approval';
                const rows = [...document.querySelectorAll('[data-item-row]')];
                rows.slice(1).forEach((row) => row.remove());
                const firstRow = document.querySelector('[data-item-row]');
                if (firstRow) {
                    firstRow.querySelector('[data-item-code]').value = '';
                    firstRow.querySelector('[data-item-serial]').value = '';
                    firstRow.querySelector('[data-item-quantity]').value = '1';
                    configureItemRow(firstRow);
                }
                reindexItemRows();
                fillRequestDetails();
                document.querySelector('[data-validation-errors]')?.remove();
                modal.showModal();
            });

            document.querySelectorAll('[data-work-order-resubmit]').forEach((button) => button.addEventListener('click',
                () => {
                    form.reset();
                    setMethod('PUT');
                    form.action = button.dataset.action;
                    editingNumber.value = button.dataset.woNumber;
                    resubmitFlag.value = '1';
                    createFields.classList.remove('hidden');
                    editFields.classList.add('hidden');
                    setPanelEnabled(createFields, true);
                    setPanelEnabled(editFields, false);
                    requestSelect.disabled = true;
                    requestSelect.value = button.dataset.requestNumber;
                    resubmitRequest.value = button.dataset.requestNumber;
                    resubmitRequest.disabled = false;
                    document.getElementById('tanggal-pengajuan').value = button.dataset.date;
                    editFields.querySelector('[data-edit-request]').textContent = button.dataset.requestLabel;

                    const lines = JSON.parse(atob(button.dataset.items));
                    const container = document.querySelector('[data-items-container]');
                    container.replaceChildren();
                    (lines.length ? lines : [{}]).forEach((line) => {
                        const row = itemRowTemplate.cloneNode(true);
                        const code = row.querySelector('[data-item-code]');
                        const serial = row.querySelector('[data-item-serial]');
                        const quantity = row.querySelector('[data-item-quantity]');
                        code.value = line.code_item || '';
                        serial.value = '';
                        quantity.value = line.quantity || 1;
                        attachItemRow(row);
                        serial.value = line.serial_number || '';
                        quantity.value = line.quantity || 1;
                        container.append(row);
                    });
                    reindexItemRows();
                    fillRequestDetails();
                    title.textContent = `Edit Work Order ${button.dataset.woNumber}`;
                    submitButton.textContent = 'Ajukan ulang ke approval';
                    document.querySelector('[data-validation-errors]')?.remove();
                    modal.showModal();
                }));

            document.querySelectorAll('[data-work-order-edit]').forEach((button) => button.addEventListener('click',
                () => {
                    form.reset();
                    setMethod('PUT');
                    form.action = button.dataset.action;
                    editingNumber.value = button.dataset.woNumber;
                    resubmitFlag.value = '0';
                    resubmitRequest.disabled = true;
                    requestSelect.disabled = true;
                    createFields.classList.add('hidden');
                    editFields.classList.remove('hidden');
                    setPanelEnabled(createFields, false);
                    setPanelEnabled(editFields, true);
                    statusSelect.value = 'completed';
                    editFields.querySelector('[data-edit-request]').textContent = button.dataset.requestLabel;
                    title.textContent = `Selesaikan ${button.dataset.woNumber}`;
                    submitButton.textContent = 'Selesaikan WO';
                    modal.showModal();
                }));

            document.querySelectorAll('[data-work-order-close]').forEach((button) => button.addEventListener('click',
                () => modal.close()));
            modal.addEventListener('cancel', (event) => event.preventDefault());
            if (modal.dataset.autoOpen === 'true') {
                createFields.classList.toggle('hidden', @json($editMode));
                editFields.classList.toggle('hidden', !@json($editMode));
                setPanelEnabled(createFields, !@json($editMode));
                setPanelEnabled(editFields, @json($editMode));
                requestSelect.disabled = @json($editMode || $resubmitMode);
                resubmitRequest.disabled = !@json($resubmitMode);
                submitButton.textContent = @json($editMode ? 'Selesaikan WO' : ($resubmitMode ? 'Ajukan ulang ke approval' : 'Kirim ke approval'));
                modal.showModal();
            } else {
                setPanelEnabled(createFields, true);
                setPanelEnabled(editFields, false);
                resubmitRequest.disabled = true;
            }
        })();
    </script>

    @can('work-orders.cancel')
        <x-cancel-modal id="work-order-cancel-modal" title="Batalkan work order" />
    @endcan
@endsection
