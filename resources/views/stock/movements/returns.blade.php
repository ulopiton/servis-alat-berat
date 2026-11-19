@extends('layouts.master')

@section('title', 'Retur Suku Cadang')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Retur suku cadang</h1>
                <p class="mt-1 text-sm text-gray-500">Catat pengembalian dari work order untuk laporan pergerakan suku cadang. Pencatatan ini tidak mengubah stok.</p>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if ($errors->return->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->return->first() }}</div>
            @endif

            <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-gray-900">Catat retur</h2>
                @if (auth()->user()->can('stock-movements.create'))
                    <form method="POST" action="{{ route('stock-returns.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @csrf
                        <div>
                            <label for="return-wo" class="mb-2 block text-sm font-medium text-gray-900">Work order</label>
                            <select id="return-wo" name="wo_number" required class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Pilih work order</option>
                                @foreach ($workOrders as $workOrder)
                                    <option value="{{ $workOrder->wo_number }}" @selected(old('wo_number') === $workOrder->wo_number)>
                                        {{ $workOrder->wo_number }} · {{ $workOrder->request_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="return-item" class="mb-2 block text-sm font-medium text-gray-900">Suku cadang</label>
                            <select id="return-item" name="code_item" required class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                                <option value="">Pilih suku cadang</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->code_item }}" data-serialized="{{ (int) $item->is_serialized }}" @selected(old('code_item') === $item->code_item)>
                                        {{ $item->code_item }} · {{ $item->nama_item }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="return-quantity" class="mb-2 block text-sm font-medium text-gray-900">Jumlah retur</label>
                            <input id="return-quantity" name="quantity" type="number" min="1" step="1" value="{{ old('quantity', 1) }}" required class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                        </div>
                        <div>
                            <label for="return-serial" class="mb-2 block text-sm font-medium text-gray-900">Nomor serial <span class="text-gray-400">(untuk item berserial)</span></label>
                            <input id="return-serial" name="serial_number" type="text" maxlength="30" value="{{ old('serial_number') }}" class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                            <p class="mt-1 text-xs text-gray-500">Untuk item berserial, isi serial yang dikembalikan dan jumlah harus 1.</p>
                        </div>
                        <div class="md:col-span-2 flex justify-end border-t border-gray-100 pt-4">
                            <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">Simpan catatan retur</button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Anda memiliki akses untuk melihat catatan retur.</p>
                @endif
            </section>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h2 class="text-base font-semibold text-gray-900">Riwayat retur</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-max text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-5 py-3">Tanggal</th>
                                <th class="px-4 py-3">Work order</th>
                                <th class="px-4 py-3">Kode / suku cadang</th>
                                <th class="px-4 py-3">Serial</th>
                                <th class="px-4 py-3">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($returns as $return)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4">{{ \Illuminate\Support\Carbon::parse($return->created_at)->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-4">{{ $return->wo_number }}</td>
                                    <td class="px-4 py-4"><span class="font-medium text-gray-900">{{ $return->nama_item }}</span><span class="mt-1 block text-xs text-gray-400">{{ $return->code_item }}</span></td>
                                    <td class="px-4 py-4">{{ $return->serial_number ?: '—' }}</td>
                                    <td class="px-4 py-4">{{ $return->quantity }} {{ $return->satuan_item }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">Belum ada catatan retur.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($returns->hasPages())
                    <div class="border-t border-gray-100 px-5 py-4">{{ $returns->links() }}</div>
                @endif
            </section>
        </div>
    </section>
@endsection
