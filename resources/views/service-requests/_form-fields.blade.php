@php
    $editing = $serviceRequest !== null;
    $formJobs = old('jobs', $requestJobs->pluck('job_description')->all());
    $formItems = old('items', $requestItems->map(fn ($item) => [
        'code_item' => $item->code_item,
        'qty' => $item->qty,
    ])->all());
@endphp

<form method="POST" enctype="multipart/form-data"
    action="{{ $editing ? route('pengajuan.update', $serviceRequest->request_number) : route('pengajuan.store') }}"
    class="{{ ($inModal ?? false) ? 'space-y-6 p-6' : 'space-y-6' }}">
    @csrf
    @if ($editing)
        @method('PUT')
        <input type="hidden" name="editing_service_request_id" value="{{ $serviceRequest->request_number }}">
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-semibold text-gray-900">Data kendaraan & pengajuan</h2>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="id_vehicle" class="mb-2 block text-sm font-medium text-gray-900">Kendaraan</label>
                <select id="id_vehicle" name="id_vehicle" required
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                    <option value="">Pilih kendaraan</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id_vehicle }}"
                            @selected((string) old('id_vehicle', $serviceRequest->id_vehicle ?? '') === (string) $vehicle->id_vehicle)>
                            {{ $vehicle->plat_kendaraan }} · {{ $vehicle->merek_kendaraan }} · {{ $vehicle->nomor_body }}
                        </option>
                    @endforeach
                </select>
                @if ($vehicles->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">Tambahkan kendaraan terlebih dahulu sebelum membuat pengajuan.</p>
                @endif
            </div>
            <div>
                <label for="department" class="mb-2 block text-sm font-medium text-gray-900">Departemen</label>
                <input id="department" name="department" value="{{ old('department', $serviceRequest->department ?? '') }}"
                    maxlength="255" required
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Contoh: Operasional">
            </div>
            <div>
                <label for="complaint" class="mb-2 block text-sm font-medium text-gray-900">Keluhan servis</label>
                <input id="complaint" name="complaint"
                    value="{{ old('complaint', $serviceRequest->complaint ?? '') }}" maxlength="255" required
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Contoh: Servis berkala">
            </div>
            <div>
                <label for="last_km" class="mb-2 block text-sm font-medium text-gray-900">KM terakhir</label>
                <input id="last_km" name="last_km" type="number" min="0"
                    value="{{ old('last_km', $serviceRequest->last_km ?? '') }}"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Contoh: 45200">
            </div>
            <div class="sm:col-span-2">
                <label for="note" class="mb-2 block text-sm font-medium text-gray-900">Catatan tambahan</label>
                <textarea id="note" name="note" rows="4" maxlength="5000"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Informasi tambahan untuk Accounting">{{ old('note', $serviceRequest->note ?? '') }}</textarea>
            </div>
        </div>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Pekerjaan servis</h2>
                <p class="mt-1 text-sm text-gray-500">Tambahkan pekerjaan yang perlu dilakukan.</p>
            </div>
            <button type="button" data-add-request-job
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                + Tambah pekerjaan
            </button>
        </div>
        <div class="mt-4 space-y-3" data-request-job-rows>
            @foreach ($formJobs as $job)
                <div class="flex gap-2" data-request-row>
                    <input name="jobs[]" value="{{ $job }}" maxlength="255"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                        placeholder="Deskripsi pekerjaan servis">
                    <button type="button" data-remove-request-row
                        class="rounded-lg border border-red-200 px-3 text-sm text-red-700 hover:bg-red-50"
                        aria-label="Hapus pekerjaan">×</button>
                </div>
            @endforeach
        </div>
        <template data-request-job-template>
            <div class="flex gap-2" data-request-row>
                <input name="jobs[]" maxlength="255"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                    placeholder="Deskripsi pekerjaan servis">
                <button type="button" data-remove-request-row
                    class="rounded-lg border border-red-200 px-3 text-sm text-red-700 hover:bg-red-50"
                    aria-label="Hapus pekerjaan">×</button>
            </div>
        </template>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Kebutuhan suku cadang</h2>
                <p class="mt-1 text-sm text-gray-500">Permintaan ini tidak mengurangi stok sebelum pemakaian aktual dicatat.</p>
            </div>
            <button type="button" data-add-request-item
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                + Tambah suku cadang
            </button>
        </div>
        <div class="mt-4 space-y-3" data-request-item-rows>
            @foreach ($formItems as $formItem)
                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_auto]" data-request-row>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Suku cadang</label>
                        <select name="items[{{ $loop->index }}][code_item]"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                            <option value="">Pilih suku cadang</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->code_item }}"
                                    @selected(($formItem['code_item'] ?? '') === $item->code_item)>
                                    {{ $item->nama_item }} · {{ $item->code_item }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700">Jumlah</label>
                        <input name="items[{{ $loop->index }}][qty]" type="number" min="1"
                            value="{{ $formItem['qty'] ?? 1 }}"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                    </div>
                    <button type="button" data-remove-request-row
                        class="rounded-lg border border-red-200 px-3 py-2.5 text-sm text-red-700 hover:bg-red-50"
                        aria-label="Hapus suku cadang">Hapus</button>
                </div>
            @endforeach
        </div>
        <template data-request-item-template>
            <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_10rem_auto]" data-request-row>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700">Suku cadang</label>
                    <select data-item-code
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                        <option value="">Pilih suku cadang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->code_item }}">{{ $item->nama_item }} · {{ $item->code_item }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700">Jumlah</label>
                    <input data-item-qty type="number" min="1" value="1"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                </div>
                <button type="button" data-remove-request-row
                    class="rounded-lg border border-red-200 px-3 py-2.5 text-sm text-red-700 hover:bg-red-50"
                    aria-label="Hapus suku cadang">Hapus</button>
            </div>
        </template>
        @if ($items->isEmpty())
            <p class="mt-3 text-sm text-amber-700">Belum ada data suku cadang untuk diminta.</p>
        @endif
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-semibold text-gray-900">Lampiran</h2>
        <p class="mt-1 text-sm text-gray-500">Format PDF, JPG, JPEG, PNG, atau WEBP. Maksimal 5 file, 5 MB per file.</p>
        <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp"
            class="mt-4 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-teal-50 file:px-4 file:py-2 file:font-medium file:text-teal-700 hover:file:bg-teal-100">
        @if ($editing && $attachments->isNotEmpty())
            <div class="mt-4 space-y-2">
                @foreach ($attachments as $attachment)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="attachments_to_delete[]" value="{{ $attachment->id }}"
                            class="rounded border-gray-300 text-red-600">
                        <span>Hapus lampiran: {{ $attachment->file_name ?? 'Berkas' }}</span>
                    </label>
                @endforeach
            </div>
        @endif
    </section>

    <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
        @if ($inModal ?? false)
            <button type="button" data-modal-close="{{ $modalId }}"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Batal
            </button>
        @else
            <a href="{{ $editing ? route('pengajuan.show', $serviceRequest->request_number) : route('pengajuan') }}"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                Batal
            </a>
        @endif
        <button type="submit" name="request_action" value="draft"
            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Simpan draft
        </button>
        <button type="submit" name="request_action" value="submit"
            class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
            Ajukan servis
        </button>
    </div>
</form>
