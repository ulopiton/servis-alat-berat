@extends('layouts.master')

@section('title', 'Work Order Servis')

@section('content')
<section class="flex-1 bg-gray-100 p-4 sm:p-5">
    <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Pencatatan work order servis</h1>
                <p class="mt-1 text-sm text-gray-500">Masukkan data dari kertas yang diserahkan mekanik. Catatan langsung siap diproses menjadi work order.</p>
            </div>
            @if (auth()->user()->can('service-requests.create'))
                <a href="{{ route('pengajuan.create') }}" class="rounded-lg bg-teal-600 px-4 py-2.5 text-center text-sm font-medium text-white hover:bg-teal-700">+ Catat servis</a>
            @endif
        </div>
        @if (session('success'))<div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>@endif
        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ([['', 'Semua catatan', $counts->total], ['proses', 'Dalam proses', $counts->proses], ['selesai', 'Selesai', $counts->selesai]] as [$key, $label, $count])
                <a href="{{ route('pengajuan', $key ? ['status' => $key] : []) }}" class="rounded-xl border bg-white p-4 shadow-sm {{ $status === $key ? 'border-teal-500 ring-1 ring-teal-500' : 'border-gray-200' }}">
                    <span class="text-sm text-gray-500">{{ $label }}</span><span class="mt-2 block text-2xl font-semibold text-gray-900">{{ number_format($count) }}</span>
                </a>
            @endforeach
        </div>
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <form method="GET" action="{{ route('pengajuan') }}" class="flex gap-3 border-b border-gray-100 p-5">
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <input name="search" type="search" value="{{ $search }}" placeholder="Cari nomor, plat, atau keluhan" class="w-full max-w-md rounded-lg border border-gray-200 px-3 py-2.5 text-sm">
                <button class="rounded-lg border border-gray-200 px-4 py-2.5 text-sm">Cari</button>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500"><tr>
                        <th class="px-5 py-3">Nomor / tanggal</th><th class="px-4 py-3">Kendaraan</th><th class="px-4 py-3">Driver</th><th class="px-4 py-3">KM terakhir</th><th class="px-4 py-3">Keluhan</th><th class="px-4 py-3">Status servis</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @forelse ($requests as $serviceRequest)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-5 py-4"><a href="{{ route('pengajuan.show', $serviceRequest->request_number) }}" class="font-semibold text-teal-700 hover:underline">{{ $serviceRequest->request_number }}</a><span class="mt-1 block text-xs text-gray-400">{{ $serviceRequest->created_at ? \Illuminate\Support\Carbon::parse($serviceRequest->created_at)->format('d M Y H:i') : '—' }}</span></td>
                            <td class="px-4 py-4"><span class="font-medium text-gray-800">{{ $serviceRequest->plat_kendaraan }}</span><span class="mt-1 block text-xs text-gray-500">Body {{ $serviceRequest->nomor_body }}</span></td>
                            <td class="px-4 py-4">{{ $serviceRequest->driver_name ?: $serviceRequest->current_driver_name ?: '—' }}</td>
                            <td class="px-4 py-4">{{ $serviceRequest->last_km !== null ? number_format($serviceRequest->last_km).' km' : '—' }}</td>
                            <td class="max-w-md px-4 py-4">{{ \Illuminate\Support\Str::limit($serviceRequest->complaint, 100) }}</td>
                            <td class="px-4 py-4"><span class="rounded-md px-2 py-1 text-xs font-medium {{ $serviceRequest->servis_status === 'selesai' ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-700' }}">{{ ucfirst($serviceRequest->servis_status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada catatan servis.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($requests->hasPages())<div class="border-t border-gray-100 px-5 py-4">{{ $requests->links() }}</div>@endif
        </section>
    </div>
</section>
@endsection
