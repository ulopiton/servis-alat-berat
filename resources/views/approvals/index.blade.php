@extends('layouts.master')

@section('title', 'Approval Work Order')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Approval Work Order</h1>
                <p class="mt-1 text-sm text-gray-500">Periksa kendaraan, keluhan, dan suku cadang sebelum menyetujui work order.</p>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <div class="space-y-4">
                @forelse ($workOrders as $workOrder)
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <header class="flex flex-col justify-between gap-2 border-b border-gray-100 pb-4 sm:flex-row sm:items-start">
                            <div>
                                <h2 class="font-semibold text-gray-900">{{ $workOrder->wo_number }}</h2>
                                <p class="mt-1 text-sm text-gray-600">Pengajuan {{ $workOrder->request_number }} · {{ $workOrder->created_at ? \Illuminate\Support\Carbon::parse($workOrder->created_at)->format('d F Y') : 'Tanggal tidak tersedia' }}</p>
                            </div>
                            <span class="inline-flex w-fit rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Menunggu approval</span>
                        </header>

                        <dl class="grid gap-3 py-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                            <div><dt class="text-gray-500">Plat kendaraan</dt><dd class="font-medium text-gray-900">{{ $workOrder->plat_kendaraan }}</dd></div>
                            <div><dt class="text-gray-500">Nomor body</dt><dd class="font-medium text-gray-900">{{ $workOrder->nomor_body }}</dd></div>
                            <div><dt class="text-gray-500">Merek</dt><dd class="font-medium text-gray-900">{{ $workOrder->merek_kendaraan }}</dd></div>
                            <div><dt class="text-gray-500">Driver</dt><dd class="font-medium text-gray-900">{{ $workOrder->driver_name ?: 'Belum dicatat' }}</dd></div>
                            <div><dt class="text-gray-500">KM terakhir</dt><dd class="font-medium text-gray-900">{{ $workOrder->last_km !== null ? number_format($workOrder->last_km) . ' km' : 'Tidak dicatat' }}</dd></div>
                            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-gray-500">Keluhan</dt><dd class="whitespace-pre-line font-medium text-gray-900">{{ $workOrder->complaint }}</dd></div>
                        </dl>

                        <div class="border-t border-gray-100 py-4">
                            <h3 class="text-sm font-semibold text-gray-900">Suku cadang</h3>
                            @php($workOrderItems = $items->get($workOrder->wo_number, collect()))
                            @if ($workOrderItems->isEmpty())
                                <p class="mt-2 text-sm text-gray-500">Tidak ada suku cadang tercatat.</p>
                            @else
                                <ul class="mt-2 space-y-1 text-sm text-gray-700">
                                    @foreach ($workOrderItems as $item)
                                        <li>{{ $item->nama_item }} ({{ $item->code_item }}) · {{ $item->quantity }} {{ $item->satuan_item }}@if($item->serial_number) · Serial: {{ $item->serial_number }}@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="border-t border-gray-100 py-4">
                            <h3 class="text-sm font-semibold text-gray-900">Lampiran</h3>
                            @php($workOrderAttachments = $attachments->get($workOrder->wo_number, collect()))
                            @if ($workOrderAttachments->isEmpty())
                                <p class="mt-2 text-sm text-gray-500">Tidak ada lampiran.</p>
                            @else
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    @foreach ($workOrderAttachments as $attachment)
                                        <figure class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                                            @if (! $attachment['exists'])
                                                <div class="flex h-40 items-center justify-center bg-red-50 px-3 text-center text-xs text-red-700">File tidak ditemukan di penyimpanan.</div>
                                            @elseif ($attachment['is_image'])
                                                <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener" class="block bg-gray-50">
                                                    <img src="{{ $attachment['url'] }}" alt="Lampiran {{ $attachment['name'] }}" loading="lazy" class="h-40 w-full object-contain">
                                                </a>
                                            @else
                                                <div class="flex h-40 items-center justify-center bg-gray-50 px-3 text-center text-xs text-gray-500">Pratinjau tidak tersedia untuk format ini.</div>
                                            @endif
                                            <figcaption class="flex items-center justify-between gap-2 p-2 text-xs">
                                                <span class="truncate text-gray-700" title="{{ $attachment['name'] }}">{{ $attachment['name'] }}</span>
                                                @if ($attachment['exists'])
                                                    <a href="{{ $attachment['download_url'] }}" class="shrink-0 font-medium text-teal-700 hover:underline">Unduh</a>
                                                @endif
                                            </figcaption>
                                        </figure>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('approvals.decide', $workOrder->wo_number) }}" class="border-t border-gray-100 pt-4">
                            @csrf
                            <label for="reason-{{ $workOrder->wo_number }}" class="mb-2 block text-sm font-medium text-gray-900">Alasan penolakan <span class="font-normal text-gray-500">(wajib jika menolak)</span></label>
                            <textarea id="reason-{{ $workOrder->wo_number }}" name="alasan" rows="2" maxlength="5000"
                                class="block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900"
                                placeholder="Isi alasan jika work order ditolak"></textarea>
                            <div class="mt-3 flex flex-wrap justify-end gap-3">
                                <button type="submit" name="approval_decision" value="rejected"
                                    class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">Tolak</button>
                                <button type="submit" name="approval_decision" value="approved"
                                    class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Setujui</button>
                            </div>
                        </form>
                    </article>
                @empty
                    <div class="rounded-xl border border-gray-200 bg-white px-5 py-12 text-center text-sm text-gray-500">Tidak ada work order yang menunggu approval.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
