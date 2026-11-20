@extends('layouts.master')

@section('title', 'Edit Pergerakan Stok')

@section('content')
    <section class="bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-3xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Edit pergerakan stok</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Perubahan akan membalik lalu menerapkan kembali pergerakan dalam satu transaksi.
                </p>
            </div>

            @if ($errors->movement->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    {{ $errors->movement->first() }}</div>
            @endif

            <form method="POST" action="{{ route('stock-movements.update', $movement->id_sm) }}"
                class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="code_item" value="{{ $movement->code_item }}">
                <input type="hidden" value="{{ $movement->is_serialized ? '1' : '0' }}" data-item-serialized>
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-900">Suku cadang</label>
                    <p class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700">
                        {{ $movement->nama_item }} ({{ $movement->code_item }})
                    </p>
                </div>
                <div data-work-order-fields>
                    <label for="edit-wo" class="mb-2 block text-sm font-medium text-gray-900">Work order</label>
                    <select id="edit-wo" name="wo_number" data-movement-work-order
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                        <option value="">Pilih work order</option>
                        @foreach ($workOrders as $workOrder)
                            <option value="{{ $workOrder->wo_number }}" @selected(old('wo_number', $movement->wo_number) === $workOrder->wo_number)>
                                {{ $workOrder->wo_number }} · {{ $workOrder->request_number }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="edit-type" class="mb-2 block text-sm font-medium text-gray-900">Jenis pergerakan</label>
                    <select id="edit-type" name="tipe" required data-movement-type
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                        <option value="in" @selected(old('tipe', $movement->tipe) === 'in')>Stok masuk</option>
                        <option value="out" @selected(old('tipe', $movement->tipe) === 'out')>Stok keluar</option>
                        <option value="returned" @selected(old('tipe', $movement->tipe) === 'returned')>Stok dikembalikan</option>
                    </select>
                </div>
                <div>
                    <label for="edit-qty" class="mb-2 block text-sm font-medium text-gray-900">Jumlah</label>
                    <input id="edit-qty" name="qty" type="number" min="1" step="1"
                        value="{{ old('qty', $movement->qty) }}" required data-movement-qty
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                </div>
                @if ($movement->is_serialized)
                    <p class="rounded-lg bg-teal-50 p-3 text-sm text-teal-800">
                        Unit serial dipilih otomatis berdasarkan status dan work order. Setiap pergerakan mewakili satu
                        unit.
                    </p>
                @endif
                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('stock-movements.index') }}"
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                        Simpan perubahan
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
