@extends('layouts.master')

@section('title', 'Detail Pengajuan Servis')

@section('content')
    @php
        $statusLabels = [
            'draft' => ['Draft', 'bg-gray-100 text-gray-700'],
            'diajukan' => ['Menunggu Accounting', 'bg-amber-50 text-amber-700'],
            'diterima' => ['Disetujui', 'bg-teal-50 text-teal-700'],
            'ditolak' => ['Ditolak', 'bg-red-50 text-red-700'],
        ];
        [$statusLabel, $statusClass] = $statusLabels[$serviceRequest->servis_request_status];
    @endphp
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-5xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <a href="{{ route('pengajuan') }}" class="text-sm font-medium text-teal-700 hover:underline">← Daftar pengajuan</a>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-semibold text-gray-900">{{ $serviceRequest->request_number }}</h1>
                        <span class="rounded-md px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        Dibuat oleh {{ $serviceRequest->creator_name ?? 'Pengguna' }}
                        @if ($serviceRequest->created_at)
                            · {{ \Illuminate\Support\Carbon::parse($serviceRequest->created_at)->format('d M Y H:i') }}
                        @endif
                    </p>
                </div>
                @if ($canEdit)
                    <div class="flex gap-2">
                        @if ($serviceRequest->servis_request_status === 'draft')
                            <form method="POST" action="{{ route('pengajuan.submit', $serviceRequest->request_number) }}"
                                onsubmit="return confirm('Ajukan draft ini ke Accounting sekarang?')">
                                @csrf
                                <button type="submit"
                                    class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                                    Ajukan servis
                                </button>
                            </form>
                        @endif
                        <button type="button" data-modal-open="edit-service-request-modal"
                            class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Edit
                        </button>
                        @if ($canDelete)
                            <form method="POST" action="{{ route('pengajuan.destroy', $serviceRequest->request_number) }}"
                                onsubmit="return confirm('Hapus draft pengajuan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Hapus draft
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="space-y-5 lg:col-span-2">
                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Data pengajuan</h2>
                        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-gray-500">Kendaraan</dt>
                                <dd class="mt-1 font-medium text-gray-900">{{ $serviceRequest->plat_kendaraan }} · {{ $serviceRequest->merek_kendaraan }}</dd>
                                <dd class="text-xs text-gray-500">Nomor body: {{ $serviceRequest->nomor_body }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Departemen</dt>
                                <dd class="mt-1 font-medium text-gray-900">{{ $serviceRequest->department ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Keluhan servis</dt>
                                <dd class="mt-1 font-medium text-gray-900">{{ $serviceRequest->complaint ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">KM terakhir</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $serviceRequest->last_km !== null ? number_format($serviceRequest->last_km).' km' : '—' }}
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-gray-500">Catatan tambahan</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $serviceRequest->note !== '' ? $serviceRequest->note : 'Tidak ada catatan tambahan.' }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Pekerjaan servis</h2>
                        @if ($requestJobs->isEmpty())
                            <p class="mt-3 text-sm text-gray-500">Belum ada rincian pekerjaan.</p>
                        @else
                            <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-gray-700">
                                @foreach ($requestJobs as $job)
                                    <li>{{ $job->job_description }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="border-b border-gray-100 p-5">
                            <h2 class="text-base font-semibold text-gray-900">Kebutuhan suku cadang</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-gray-600">
                                <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                                    <tr>
                                        <th class="px-5 py-3">Suku cadang</th>
                                        <th class="px-4 py-3">Jumlah diminta</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($requestItems as $item)
                                        <tr>
                                            <td class="px-5 py-3">
                                                <span class="font-medium text-gray-800">{{ $item->nama_item }}</span>
                                                <span class="mt-1 block text-xs text-gray-400">{{ $item->item_code }}</span>
                                            </td>
                                            <td class="px-4 py-3">{{ number_format($item->jumlah_request) }} {{ $item->satuan_item }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="px-5 py-6 text-center text-gray-500">Tidak meminta suku cadang.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Lampiran</h2>
                        @if ($attachments->isEmpty())
                            <p class="mt-3 text-sm text-gray-500">Tidak ada lampiran.</p>
                        @else
                            <ul class="mt-3 space-y-4">
                                @foreach ($attachments as $attachment)
                                    <li class="rounded-lg border border-gray-200 p-3">
                                        @if (! $attachment->available)
                                            <p class="text-sm text-amber-700">Lampiran tidak tersedia: {{ $attachment->file_name ?? 'Berkas' }}</p>
                                        @else
                                            @if ($attachment->is_image)
                                                <button type="button" data-image-preview
                                                    data-image-src="{{ route('pengajuan.attachments.preview', [$serviceRequest->request_number, $attachment->id]) }}"
                                                    data-image-alt="{{ $attachment->file_name ?? 'Foto lampiran' }}"
                                                    class="block overflow-hidden rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-teal-600">
                                                    <img src="{{ route('pengajuan.attachments.preview', [$serviceRequest->request_number, $attachment->id]) }}"
                                                        alt="{{ $attachment->file_name ?? 'Foto lampiran' }}"
                                                        loading="lazy" class="h-32 w-48 object-cover">
                                                </button>
                                            @elseif ($attachment->is_pdf)
                                                <iframe
                                                    src="{{ route('pengajuan.attachments.preview', [$serviceRequest->request_number, $attachment->id]) }}"
                                                    title="Pratinjau {{ $attachment->file_name ?? 'PDF lampiran' }}"
                                                    class="mb-3 h-80 w-full rounded-lg border border-gray-200"></iframe>
                                            @endif
                                        @endif
                                        @if ($attachment->available)
                                        <a href="{{ route('pengajuan.attachments.download', [$serviceRequest->request_number, $attachment->id]) }}"
                                            class="mt-2 inline-block text-sm font-medium text-teal-700 hover:underline">
                                            {{ $attachment->file_name ?? 'Unduh lampiran' }}
                                        </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <dialog id="attachment-image-preview" aria-label="Pratinjau foto lampiran"
                        class="m-auto max-h-[calc(100dvh-2rem)] max-w-[calc(100%-2rem)] rounded-xl border-0 bg-gray-950 p-3 shadow-xl backdrop:bg-gray-950/80">
                        <div class="flex justify-end pb-2">
                            <button type="button" data-image-preview-close aria-label="Tutup pratinjau"
                                class="rounded-lg px-3 py-1 text-2xl leading-none text-white hover:bg-white/10">&times;</button>
                        </div>
                        <img data-image-preview-full alt="" class="max-h-[calc(100dvh-5rem)] max-w-full object-contain">
                    </dialog>
                    <script>
                        const attachmentPreview = document.getElementById('attachment-image-preview');
                        const attachmentPreviewImage = attachmentPreview.querySelector('[data-image-preview-full]');

                        document.querySelectorAll('[data-image-preview]').forEach((button) => {
                            button.addEventListener('click', () => {
                                attachmentPreviewImage.src = button.dataset.imageSrc;
                                attachmentPreviewImage.alt = button.dataset.imageAlt;
                                attachmentPreview.showModal();
                            });
                        });

                        attachmentPreview.querySelector('[data-image-preview-close]').addEventListener('click', () => {
                            attachmentPreview.close();
                        });
                        attachmentPreview.addEventListener('click', (event) => {
                            if (event.target === attachmentPreview) attachmentPreview.close();
                        });
                        attachmentPreview.addEventListener('close', () => {
                            attachmentPreviewImage.removeAttribute('src');
                        });
                    </script>
                </div>

                <aside class="space-y-5">
                    @if (auth()->user()->canAccessRole('accounting') && $serviceRequest->servis_request_status === 'diajukan')
                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <h2 class="text-base font-semibold text-gray-900">Keputusan Accounting</h2>
                            <p class="mt-1 text-sm text-gray-500">Berikan keputusan untuk pengajuan ini.</p>
                            <form method="POST" action="{{ route('pengajuan.decide', $serviceRequest->request_number) }}"
                                class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <label for="approval_decision" class="mb-2 block text-sm font-medium text-gray-900">Keputusan</label>
                                    <select id="approval_decision" name="approval_decision" required
                                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
                                        <option value="approved">Setujui</option>
                                        <option value="rejected">Tolak</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="alasan" class="mb-2 block text-sm font-medium text-gray-900">Alasan / catatan (opsional)</label>
                                    <textarea id="alasan" name="alasan" rows="4" maxlength="5000"
                                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900"
                                        placeholder="Opsional: tuliskan alasan keputusan"></textarea>
                                </div>
                                <button type="submit"
                                    class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                                    Simpan keputusan
                                </button>
                            </form>
                        </section>
                    @elseif ($approval)
                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <h2 class="text-base font-semibold text-gray-900">Keputusan Accounting</h2>
                            <p class="mt-2 text-sm font-medium {{ $approval->approval_decision === 'approved' ? 'text-teal-700' : 'text-red-700' }}">
                                {{ $approval->approval_decision === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                @if ($approval->accountant_name)
                                    oleh {{ $approval->accountant_name }}
                                @endif
                            </p>
                            <p class="mt-1 text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($approval->decided_at)->format('d M Y H:i') }}</p>
                            <p class="mt-3 whitespace-pre-line text-sm text-gray-700">{{ $approval->alasan }}</p>
                        </section>
                    @endif

                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Informasi stok</h2>
                        <p class="mt-2 text-sm text-gray-600">Permintaan ini tidak mengurangi stok. Pengurangan dicatat saat pemakaian aktual melalui pergerakan stok.</p>
                    </section>
                </aside>
            </div>
        </div>

        @if ($canEdit)
            @php
                $editModalId = 'edit-service-request-modal';
                $editModalHasErrors = $errors->any()
                    && old('editing_service_request_id') === $serviceRequest->request_number;
            @endphp
            <dialog id="{{ $editModalId }}" aria-labelledby="{{ $editModalId }}-title"
                data-auto-open="{{ $editModalHasErrors ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-5xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-start justify-between border-b border-gray-200 p-6">
                    <div>
                        <h2 id="{{ $editModalId }}-title" class="text-xl font-semibold text-gray-900">Edit Pengajuan Servis</h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui data draft pengajuan servis.</p>
                    </div>
                    <button type="button" data-modal-close="{{ $editModalId }}" aria-label="Tutup"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        &times;
                    </button>
                </div>
                @include('service-requests._form-fields', [
                    'serviceRequest' => $serviceRequest,
                    'vehicles' => $vehicles,
                    'items' => $items,
                    'requestJobs' => $requestJobs,
                    'requestItems' => $requestItems,
                    'attachments' => $attachments,
                    'inModal' => true,
                    'modalId' => $editModalId,
                ])
            </dialog>

            <script>
                const editServiceRequestModal = document.getElementById('edit-service-request-modal');

                document.querySelectorAll('[data-modal-open="edit-service-request-modal"]').forEach((button) => {
                    button.addEventListener('click', () => editServiceRequestModal.showModal());
                });

                document.querySelectorAll('[data-modal-close="edit-service-request-modal"]').forEach((button) => {
                    button.addEventListener('click', () => editServiceRequestModal.close());
                });

                if (editServiceRequestModal.dataset.autoOpen === 'true') {
                    editServiceRequestModal.showModal();
                }
            </script>
        @endif
    </section>
@endsection
