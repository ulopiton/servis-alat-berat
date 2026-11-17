@extends('layouts.master')

@section('title', 'Work Order')

@section('content')
    @php
        $statusLabels = [
            'in_progress' => ['Dalam proses', 'bg-amber-50 text-amber-700'],
            'completed' => ['Selesai', 'bg-teal-50 text-teal-700'],
        ];
        $editMode = $editWorkOrder !== null;
        $autoOpenModal = $errors->any() && old('work_order_form') === '1';
    @endphp
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Work Order</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola pekerjaan servis dan pemakaian suku cadang.</p>
                </div>
                <button type="button" data-work-order-create
                    class="inline-flex items-center rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                    + Buat Work Order
                </button>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any() && ! $autoOpenModal)
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <form method="GET" action="{{ route('work_orders.index') }}"
                    class="flex flex-col gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
                    <label for="work-order-search" class="sr-only">Cari work order</label>
                    <input id="work-order-search" name="search" type="search" value="{{ $search }}"
                        placeholder="Cari nomor WO, pengajuan, kendaraan, atau mekanik"
                        class="block w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm text-gray-700 sm:max-w-md">
                    <button type="submit"
                        class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cari
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-240 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Work Order</th>
                                <th scope="col" class="px-4 py-3">Pengajuan / kendaraan</th>
                                <th scope="col" class="px-4 py-3">Mekanik</th>
                                <th scope="col" class="px-4 py-3">Waktu</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($workOrders as $workOrder)
                                @php
                                    [$statusLabel, $statusClass] = $statusLabels[$workOrder->status] ?? ['Tidak diketahui', 'bg-gray-100 text-gray-700'];
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="font-semibold text-gray-900">{{ $workOrder->wo_number }}</span>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $workOrder->item_count }} item diminta</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('pengajuan.show', $workOrder->request_number) }}"
                                            class="font-medium text-teal-700 hover:underline">{{ $workOrder->request_number }}</a>
                                        <span class="mt-1 block text-xs text-gray-500">{{ $workOrder->plat_kendaraan }} · {{ $workOrder->complaint }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="font-medium text-gray-800">{{ $workOrder->assigned_mechanic }}</span>
                                        <span class="mt-1 block text-xs text-gray-500">
                                            By: {{ $workOrder->completing_admin ?? ($workOrder->status === 'completed' ? 'Data lama tidak tercatat' : 'Belum selesai') }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs">
                                        <span>Mulai: {{ $workOrder->started_at ? \Illuminate\Support\Carbon::parse($workOrder->started_at)->format('d M Y H:i') : '—' }}</span>
                                        <span class="mt-1 block">Selesai: {{ $workOrder->completed_at ? \Illuminate\Support\Carbon::parse($workOrder->completed_at)->format('d M Y H:i') : '—' }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($workOrder->status === 'in_progress')
                                            <div class="flex justify-end gap-3">
                                                <button type="button"
                                                    data-work-order-edit
                                                    data-action="{{ route('work_orders.update', $workOrder->wo_number) }}"
                                                    data-wo-number="{{ $workOrder->wo_number }}"
                                                    data-request-number="{{ $workOrder->request_number }}"
                                                    data-request-label="{{ $workOrder->request_number }} · {{ $workOrder->plat_kendaraan }} · {{ $workOrder->complaint }}"
                                                    data-mechanic="{{ $workOrder->mechanic_name }}"
                                                    data-started-at="{{ $workOrder->started_at ? \Illuminate\Support\Carbon::parse($workOrder->started_at)->format('Y-m-d\TH:i') : '' }}"
                                                    data-status="{{ $workOrder->status }}"
                                                    class="font-medium text-teal-700 hover:underline">
                                                    Edit / Selesaikan
                                                </button>
                                                <form method="POST" action="{{ route('work_orders.destroy', $workOrder->wo_number) }}"
                                                    onsubmit="return confirm('Hapus work order ini? Riwayat yang sudah menggunakan stok tidak dapat dihapus.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-medium text-red-700 hover:underline">Hapus</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="block text-right text-xs text-gray-500">Terkunci setelah selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada work order.</td>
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
        data-modal-backdrop="static" data-bs-backdrop="static" data-bs-keyboard="false"
        data-auto-open="{{ $autoOpenModal ? 'true' : 'false' }}"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
        <div class="flex items-start justify-between border-b border-gray-200 p-6">
            <div>
                <h2 id="work-order-modal-title" data-work-order-modal-title class="text-xl font-semibold text-gray-900">
                    {{ $editMode ? 'Edit Work Order' : 'Buat Work Order' }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">Pilih pengajuan servis yang telah disetujui dan mekanik pelaksana.</p>
            </div>
            <button type="button" data-work-order-close aria-label="Tutup"
                class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                &times;
            </button>
        </div>

        <form id="work-order-form" method="POST"
            action="{{ $editMode ? route('work_orders.update', $editWorkOrder->wo_number) : route('work_orders.store') }}"
            data-store-action="{{ route('work_orders.store') }}"
            class="space-y-5 p-6">
            @csrf
            @if ($editMode)
                @method('PUT')
            @endif
            <input type="hidden" name="work_order_form" value="1">
            <input type="hidden" name="editing_wo_number" value="{{ old('editing_wo_number', $editWorkOrder->wo_number ?? '') }}">

            @if ($autoOpenModal)
                <div role="alert" data-validation-errors class="rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="work-order-request" class="mb-2 block text-sm font-medium text-gray-900">Pengajuan servis</label>
                <select id="work-order-request" name="request_number" required
                    @disabled($editMode)
                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                    <option value="">Pilih pengajuan servis</option>
                    @if ($editMode)
                        <option value="{{ $editWorkOrder->request_number }}" data-current-request
                            @selected(old('request_number', $editWorkOrder->request_number) === $editWorkOrder->request_number)>
                            {{ $editWorkOrder->request_number }}
                        </option>
                    @else
                        @foreach ($validRequests as $serviceRequest)
                            <option value="{{ $serviceRequest->request_number }}"
                                @selected(old('request_number') === $serviceRequest->request_number)>
                                {{ $serviceRequest->request_number }} · {{ $serviceRequest->plat_kendaraan }} · {{ $serviceRequest->complaint }}
                            </option>
                        @endforeach
                    @endif
                </select>
                @if (! $editMode && $validRequests->isEmpty())
                    <p class="mt-1 text-sm text-amber-700">Tidak ada pengajuan disetujui yang belum memiliki work order.</p>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="work-order-mechanic" class="mb-2 block text-sm font-medium text-gray-900">Mekanik</label>
                    <select id="work-order-mechanic" name="mechanic_name" required
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                        <option value="">Pilih mekanik</option>
                        @foreach ($mechanics as $mechanic)
                            <option value="{{ $mechanic->id_mechanic }}"
                                @selected((string) old('mechanic_name', $editWorkOrder->mechanic_name ?? '') === (string) $mechanic->id_mechanic)>
                                {{ $mechanic->mechanic_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="work-order-started-at" class="mb-2 block text-sm font-medium text-gray-900">Waktu mulai</label>
                    <input id="work-order-started-at" name="started_at" type="datetime-local"
                        value="{{ old('started_at', $editWorkOrder?->started_at ? \Illuminate\Support\Carbon::parse($editWorkOrder->started_at)->format('Y-m-d\TH:i') : '') }}"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                </div>
                <div>
                    <label for="work-order-status" class="mb-2 block text-sm font-medium text-gray-900">Status</label>
                    <select id="work-order-status" name="status" data-work-order-status
                        @disabled(! $editMode)
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900">
                        <option value="in_progress" @selected(old('status', $editWorkOrder->status ?? 'in_progress') === 'in_progress')>Dalam proses</option>
                        <option value="completed" @selected(old('status', $editWorkOrder->status ?? '') === 'completed')>Selesai</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Saat diselesaikan, kebutuhan suku cadang pengajuan akan dipotong otomatis.</p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                <button type="button" data-work-order-close
                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit"
                    class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                    Simpan Work Order
                </button>
            </div>
        </form>
    </dialog>

    <script>
        const workOrderModal = document.getElementById('work-order-modal');
        const workOrderForm = document.getElementById('work-order-form');
        const requestSelect = document.getElementById('work-order-request');
        const statusSelect = document.getElementById('work-order-status');
        const title = document.querySelector('[data-work-order-modal-title]');
        const editingNumber = workOrderForm.elements.editing_wo_number;

        const setWorkOrderMethod = (method) => {
            let methodInput = workOrderForm.querySelector('input[name="_method"]');

            if (method === null) {
                methodInput?.remove();
                return;
            }

            if (!methodInput) {
                methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                workOrderForm.append(methodInput);
            }

            methodInput.value = method;
        };

        const prepareCreateWorkOrder = () => {
            workOrderForm.reset();
            workOrderForm.action = workOrderForm.dataset.storeAction;
            setWorkOrderMethod(null);
            editingNumber.value = '';
            requestSelect.disabled = false;
            requestSelect.querySelectorAll('[data-current-request], [data-edit-request]').forEach((option) => option.remove());
            requestSelect.value = '';
            statusSelect.disabled = true;
            statusSelect.value = 'in_progress';
            title.textContent = 'Buat Work Order';
            workOrderForm.querySelector('[data-validation-errors]')?.remove();
        };

        document.querySelector('[data-work-order-create]')?.addEventListener('click', () => {
            prepareCreateWorkOrder();
            workOrderModal.showModal();
        });

        document.querySelectorAll('[data-work-order-edit]').forEach((button) => {
            button.addEventListener('click', () => {
                prepareCreateWorkOrder();
                workOrderForm.action = button.dataset.action;
                setWorkOrderMethod('PUT');
                editingNumber.value = button.dataset.woNumber;

                const currentRequest = new Option(button.dataset.requestLabel, button.dataset.requestNumber, true, true);
                currentRequest.dataset.editRequest = 'true';
                requestSelect.add(currentRequest, requestSelect.options[1] || null);
                requestSelect.value = button.dataset.requestNumber;
                requestSelect.disabled = true;

                workOrderForm.elements.mechanic_name.value = button.dataset.mechanic;
                workOrderForm.elements.started_at.value = button.dataset.startedAt;
                statusSelect.disabled = false;
                statusSelect.value = button.dataset.status;
                title.textContent = `Edit Work Order ${button.dataset.woNumber}`;
                workOrderModal.showModal();
            });
        });

        document.querySelectorAll('[data-work-order-close]').forEach((button) => {
            button.addEventListener('click', () => workOrderModal.close());
        });

        workOrderModal.addEventListener('cancel', (event) => event.preventDefault());

        if (workOrderModal.dataset.autoOpen === 'true') {
            workOrderModal.showModal();
        }
    </script>
@endsection
