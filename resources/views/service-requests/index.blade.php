@extends('layouts.master')

@section('title', 'Pengajuan Servis')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Pengajuan servis kendaraan</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        @if (auth()->user()->canAccessRole('accounting'))
                            Pantau dan berikan keputusan untuk pengajuan servis yang menunggu persetujuan.
                        @else
                            Buat dan kelola pengajuan servis kendaraan serta kebutuhan suku cadang.
                        @endif
                    </p>
                </div>
                @if (auth()->user()->canAccessRole('admin'))
                    <a href="{{ route('pengajuan.create') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                        + Buat pengajuan
                    </a>
                @endif
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
                <a href="{{ route('pengajuan') }}"
                    class="rounded-xl border bg-white p-4 shadow-sm {{ $status === '' ? 'border-teal-500 ring-1 ring-teal-500' : 'border-gray-200' }}">
                    <span class="text-sm text-gray-500">Semua</span>
                    <span class="mt-2 block text-2xl font-semibold text-gray-900">{{ number_format($counts->total) }}</span>
                </a>
                @foreach ([
                    'draft' => ['Draft', $counts->drafts],
                    'diajukan' => ['Menunggu persetujuan', $counts->pending],
                    'diterima' => ['Disetujui', $counts->approved],
                    'ditolak' => ['Ditolak', $counts->rejected],
                ] as $key => [$label, $count])
                    <a href="{{ route('pengajuan', ['status' => $key]) }}"
                        class="rounded-xl border bg-white p-4 shadow-sm {{ $status === $key ? 'border-teal-500 ring-1 ring-teal-500' : 'border-gray-200' }}">
                        <span class="text-sm text-gray-500">{{ $label }}</span>
                        <span class="mt-2 block text-2xl font-semibold text-gray-900">{{ number_format($count) }}</span>
                    </a>
                @endforeach
            </div>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <form method="GET" action="{{ route('pengajuan') }}"
                    class="flex flex-col gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
                    @if ($status !== '')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <label for="request-search" class="sr-only">Cari pengajuan</label>
                    <input id="request-search" name="search" type="search" value="{{ $search }}"
                        placeholder="Cari nomor, kendaraan, atau keluhan"
                        class="block w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm text-gray-700 sm:max-w-md">
                    <button type="submit"
                        class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cari
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-212.5 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Nomor / tanggal</th>
                                <th scope="col" class="px-4 py-3">Kendaraan</th>
                                <th scope="col" class="px-4 py-3">Departemen / keluhan</th>
                                <th scope="col" class="px-4 py-3">Suku cadang</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($requests as $serviceRequest)
                                @php
                                    $statusLabels = [
                                        'draft' => ['Draft', 'bg-gray-100 text-gray-700'],
                                        'diajukan' => ['Menunggu Accounting', 'bg-amber-50 text-amber-700'],
                                        'diterima' => ['Disetujui', 'bg-teal-50 text-teal-700'],
                                        'ditolak' => ['Ditolak', 'bg-red-50 text-red-700'],
                                    ];
                                    [$statusLabel, $statusClass] = $statusLabels[$serviceRequest->servis_request_status];
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('pengajuan.show', $serviceRequest->request_number) }}"
                                            class="font-semibold text-teal-700 hover:underline">{{ $serviceRequest->request_number }}</a>
                                        <span class="mt-1 block text-xs text-gray-400">
                                            {{ $serviceRequest->created_at ? \Illuminate\Support\Carbon::parse($serviceRequest->created_at)->format('d M Y H:i') : 'Tanggal tidak tersedia' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="font-medium text-gray-800">{{ $serviceRequest->plat_kendaraan }}</span>
                                        <span class="mt-1 block text-xs text-gray-400">{{ $serviceRequest->merek_kendaraan }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="font-medium text-gray-800">{{ $serviceRequest->department ?? '—' }}</span>
                                        <span class="mt-1 block max-w-sm truncate text-xs text-gray-500">{{ $serviceRequest->complaint ?? $serviceRequest->note }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">{{ number_format($serviceRequest->item_count) }} item</td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-md px-2 py-1 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <a href="{{ route('pengajuan.show', $serviceRequest->request_number) }}"
                                            class="font-medium text-teal-700 hover:underline">
                                            {{ auth()->user()->canAccessRole('accounting') && $serviceRequest->servis_request_status === 'diajukan' ? 'Tinjau' : 'Detail' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada pengajuan servis.</td>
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
@endsection
