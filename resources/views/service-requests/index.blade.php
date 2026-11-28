@extends('layouts.master')

@section('title', 'Pengajuan Servis')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Pencatatan pengajuan servis</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Masukkan data dari kertas yang diserahkan mekanik. Catatan langsung siap diproses menjadi work order.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-guide-modal id="service-request-guide" title="Petunjuk Pengajuan Servis">
                        <ol class="list-decimal space-y-2 pl-5">
                            <li>Klik <strong>Catat Pengajuan</strong> untuk memasukkan data dari kertas yang diserahkan mekanik.</li>
                            <li>Pilih <strong>plat kendaraan / nomor body</strong>. Driver dan detail kendaraan akan menyesuaikan.</li>
                            <li>Isi <strong>KM terakhir</strong> dan tulis <strong>keluhan mekanik</strong> dengan jelas.</li>
                            <li>Simpan. Nomor pengajuan dibuat otomatis dan catatan siap diproses menjadi work order.</li>
                            <li>Gunakan kartu status (Semua, Dalam proses, Selesai, Dibatalkan) dan kolom pencarian untuk memfilter data.</li>
                            <li>Klik <strong>Lihat detail</strong> untuk melihat riwayat pengajuan.</li>
                            <li>Tombol <strong>Buat pengajuan lanjutan</strong> hanya muncul pada pengajuan berstatus Selesai.</li>
                        </ol>
                    </x-guide-modal>
                    @if (auth()->user()->can('service-requests.create'))
                        <button type="button" data-service-request-open
                            class="rounded-lg bg-teal-700 px-4 py-2.5 text-center text-sm font-medium text-white hover:bg-teal-800">
                            Catat Pengajuan
                        </button>
                    @endif
                </div>
            </div>
            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-4">
                @foreach ([['', 'Semua catatan', $counts->total], ['proses', 'Dalam proses', $counts->proses], ['selesai', 'Selesai', $counts->selesai], ['dibatalkan', 'Dibatalkan', $counts->dibatalkan]] as [$key, $label, $count])
                    <a href="{{ route('pengajuan', $key ? ['status' => $key] : []) }}"
                        class="rounded-xl border bg-white p-4 shadow-sm {{ $status === $key ? 'border-teal-500 ring-1 ring-teal-500' : 'border-gray-200' }}">
                        <span class="text-sm text-gray-500">{{ $label }}</span><span
                            class="mt-2 block text-2xl font-semibold text-gray-900">{{ number_format($count) }}</span>
                    </a>
                @endforeach
            </div>
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <form method="GET" action="{{ route('pengajuan') }}" class="flex items-center gap-3 border-b border-gray-100 p-5">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <x-icon name="search" class="h-6 w-6 shrink-0 stroke-1 fill-gray-500" />
                    <input name="search" type="search" value="{{ $search }}"
                        placeholder="Cari nomor, plat, atau keluhan"
                        class="w-full max-w-md rounded-lg border border-gray-200 px-3 py-2.5 text-sm">
                    <button class="rounded-lg border border-gray-200 px-4 py-2.5 text-sm">Cari</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-212.5 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Nomor / tanggal</th>
                                <th class="px-4 py-3">Kendaraan</th>
                                <th class="px-4 py-3">Driver</th>
                                <th class="px-4 py-3">KM terakhir</th>
                                <th class="px-4 py-3">Keluhan</th>
                                <th class="px-4 py-3">Status servis</th>
                                <th class="px-4 py-3">Riwayat / aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($requests as $serviceRequest)
                                <tr class="hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-5 py-4"><a
                                            href="{{ route('pengajuan.show', $serviceRequest->request_number) }}"
                                            class="font-semibold text-teal-700 hover:underline">{{ $serviceRequest->request_number }}</a><span
                                            class="mt-1 block text-xs text-gray-400">{{ $serviceRequest->created_at ? \Illuminate\Support\Carbon::parse($serviceRequest->created_at)->format('d M Y') : '—' }}</span>
                                    </td>
                                    <td class="px-4 py-4"><span
                                            class="font-medium text-gray-800">{{ $serviceRequest->plat_kendaraan }}</span><span
                                            class="mt-1 block text-xs text-gray-500">Body
                                            {{ $serviceRequest->nomor_body }}</span></td>
                                    <td class="px-4 py-4">
                                        {{ $serviceRequest->driver_name ?: $serviceRequest->current_driver_name ?: '—' }}
                                    </td>
                                    <td class="px-4 py-4">
                                        {{ $serviceRequest->last_km !== null ? number_format($serviceRequest->last_km) . ' km' : '—' }}
                                    </td>
                                    <td class="max-w-md px-4 py-4">
                                        {{ \Illuminate\Support\Str::limit($serviceRequest->complaint, 100) }}</td>
                                    <td class="px-4 py-4"><span
                                            class="rounded-md px-2 py-1 text-xs font-medium {{ ['selesai' => 'bg-teal-50 text-teal-700', 'dibatalkan' => 'bg-red-50 text-red-700'][$serviceRequest->servis_status] ?? 'bg-amber-50 text-amber-700' }}">{{ ucfirst($serviceRequest->servis_status) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <div class="flex gap-2">
                                            <a href="{{ route('pengajuan.show', $serviceRequest->request_number) }}"
                                                class="inline-flex items-center gap-1 rounded-lg bg-gray-700 px-3 py-2 text-xs font-semibold text-white hover:bg-gray-800">
                                                <x-icon name="search" class="h-4 w-4 fill-white" /> Lihat detail
                                            </a>
                                            @if ($serviceRequest->servis_status === 'selesai' && auth()->user()->can('service-requests.create'))
                                                <a href="{{ route('pengajuan.create', ['parent_request_number' => $serviceRequest->request_number]) }}"
                                                    class="inline-flex rounded-lg bg-teal-700 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                                                    Buat pengajuan lanjutan
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-gray-500">Belum ada pengajuan
                                        servis.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($requests->hasPages())
                    <div class="border-t border-gray-100 px-5 py-4">{{ $requests->links() }}</div>
                @endif
            </section>
        </div>
    </section>

    @if (auth()->user()->can('service-requests.create'))
        @php($serviceRequestModalOpen = request()->boolean('create') || $errors->any())
        <dialog id="service-request-modal" aria-labelledby="service-request-modal-title"
            data-auto-open="{{ $serviceRequestModalOpen ? 'true' : 'false' }}"
            class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-4xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-white p-5">
                <div>
                    <h2 id="service-request-modal-title" class="text-lg font-semibold text-gray-900">Pengajuan servis dari mekanik</h2>
                    <p class="mt-1 text-sm text-gray-500">Data ini menjadi dasar pembuatan work order.</p>
                </div>
                <button type="button" data-service-request-close
                    class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="p-5">
                @include('service-requests._form-fields', [
                    'serviceRequest' => null,
                    'insideModal' => true,
                ])
            </div>
        </dialog>
        <script nonce="{{ $cspNonce }}">
            (() => {
                const modal = document.getElementById('service-request-modal');
                if (!modal) return;

                document.querySelectorAll('[data-service-request-open]').forEach((button) => {
                    button.addEventListener('click', () => modal.showModal());
                });
                document.querySelectorAll('[data-service-request-close]').forEach((button) => {
                    button.addEventListener('click', () => modal.close());
                });
                modal.addEventListener('cancel', (event) => event.preventDefault());
                if (modal.dataset.autoOpen === 'true') modal.showModal();
            })();
        </script>
    @endif
@endsection
