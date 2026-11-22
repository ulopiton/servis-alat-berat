@extends('layouts.master')

@section('title', 'Detail Pengajuan Servis')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-4xl px-4 lg:px-12">
            <a href="{{ route('pengajuan') }}" class="inline-flex items-center gap-2 text-sm font-medium text-teal-700 hover:underline">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24">
                    <path fill="currentColor"
                        d="M10.733 19.79a.75.75 0 0 0 1.034-1.086L5.516 12.75H20.25a.75.75 0 0 0 0-1.5H5.516l6.251-5.955a.75.75 0 0 0-1.034-1.086l-7.42 7.067a1 1 0 0 0-.3.58a.8.8 0 0 0 .001.289a1 1 0 0 0 .3.579z" />
                </svg>
                <span>Daftar pengajuan servis</span>
            </a>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">{{ $serviceRequest->request_number }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Dicatat oleh {{ $serviceRequest->creator_name ?? 'Pengguna' }} ·
                        {{ \Illuminate\Support\Carbon::parse($serviceRequest->created_at)->format('d M Y') }}</p>
                </div>
                <span
                    class="rounded-md px-2.5 py-1 text-xs font-medium {{ ['selesai' => 'bg-teal-50 text-teal-700', 'dibatalkan' => 'bg-red-50 text-red-700'][$serviceRequest->servis_status] ?? 'bg-amber-50 text-amber-700' }}">{{ ucfirst($serviceRequest->servis_status) }}</span>
            </div>
            @if (session('success'))
                <div role="status" class="mt-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif
            @if ($errors->cancel->any())
                <div role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->cancel->first() }}</div>
            @endif
            <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-gray-900">Data dari kertas mekanik</h2>
                <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-gray-500">Plat kendaraan</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $serviceRequest->plat_kendaraan }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Nomor body</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $serviceRequest->nomor_body }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Driver</dt>
                        <dd class="mt-1 font-medium text-gray-900">
                            {{ $serviceRequest->driver_name ?: $serviceRequest->current_driver_name ?: 'Tidak dicatat' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">KM terakhir</dt>
                        <dd class="mt-1 font-medium text-gray-900">
                            {{ $serviceRequest->last_km !== null ? number_format($serviceRequest->last_km) . ' km' : 'Tidak dicatat' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Pengajuan sebelumnya</dt>
                        <dd class="mt-1 font-medium text-gray-900">
                            @if ($serviceRequest->parent_request_number)
                                <a class="text-teal-700 hover:underline"
                                    href="{{ route('pengajuan.show', $serviceRequest->parent_request_number) }}">{{ $serviceRequest->parent_request_number }}</a>
                            @else
                                Tidak ada
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-gray-500">Keluhan</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-900">{{ $serviceRequest->complaint }}</dd>
                    </div>
                </dl>
                <div class="mt-6 flex justify-end gap-3">
                    @if ($canEdit)
                        <a href="{{ route('pengajuan.edit', $serviceRequest->request_number) }}"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700">Edit</a>
                    @endif
                    @if ($serviceRequest->servis_status === 'selesai' && auth()->user()->can('service-requests.create'))
                        <a href="{{ route('pengajuan.create', ['parent_request_number' => $serviceRequest->request_number]) }}"
                            class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">Buat
                            pengajuan lanjutan</a>
                    @endif
                    @if ($canCancel)
                        <button type="button" data-cancel-open="service-request-cancel-modal"
                            data-cancel-action="{{ route('pengajuan.cancel', $serviceRequest->request_number) }}"
                            data-cancel-label="{{ $serviceRequest->request_number }}"
                            class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-medium text-red-700">Batalkan</button>
                    @endif
                </div>
            </section>
            @if ($serviceRequest->servis_status === 'dibatalkan')
                <div role="status" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-medium">Pengajuan ini dibatalkan.</p>
                    <p class="mt-1 whitespace-pre-line">Alasan: {{ $serviceRequest->cancel_reason }}</p>
                </div>
            @elseif ($serviceRequest->servis_status === 'selesai')
                <p class="mt-4 rounded-lg bg-gray-100 p-3 text-sm text-gray-600">Pengajuan selesai dikunci sebagai histori.
                    Untuk pekerjaan lanjutan, buat pengajuan baru dari tombol di atas. Work order dari pengajuan baru akan
                    mengikuti alur approval yang berlaku.</p>
            @else
                <p class="mt-4 text-sm text-gray-500">Catatan ini tersedia untuk dibuatkan work order; work order tetap
                    mengikuti alur approval yang berlaku.</p>
            @endif
        </div>
    </section>

    @if ($canCancel)
        <x-cancel-modal id="service-request-cancel-modal" title="Batalkan pengajuan" />
    @endif
@endsection
