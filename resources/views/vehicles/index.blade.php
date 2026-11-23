@extends('layouts.master')

@section('title', 'Manajemen Kendaraan')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Manajemen Kendaraan</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola kendaraan dan penugasan driver bila tersedia.</p>
                </div>
                @can('vehicles.create')
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-modal-open="create-vehicle-modal"
                            class="inline-flex items-center rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700 gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24">
                                <path fill="currentColor"
                                    d="M11.883 3.007L12 3a1 1 0 0 1 .993.883L13 4v7h7a1 1 0 0 1 .993.883L21 12a1 1 0 0 1-.883.993L20 13h-7v7a1 1 0 0 1-.883.993L12 21a1 1 0 0 1-.993-.883L11 20v-7H4a1 1 0 0 1-.993-.883L3 12a1 1 0 0 1 .883-.993L4 11h7V4a1 1 0 0 1 .883-.993L12 3z" />
                            </svg>
                            Tambah kendaraan
                        </button>
                        <x-masterdata-import-modal entity="vehicles" title="Kendaraan"
                            endpoint="{{ route('masterdata.import', 'vehicles') }}"
                            :columns="[
                                ['key' => 'plat_kendaraan', 'label' => 'Plat Kendaraan', 'aliases' => ['Plat', 'Nomor Polisi'], 'required' => true, 'type' => 'string', 'example' => 'BE 6234 USW'],
                                ['key' => 'nomor_body', 'label' => 'Nomor Body', 'required' => true, 'type' => 'string', 'example' => 'BD-TYT-001'],
                                ['key' => 'merek_kendaraan', 'label' => 'Merek Kendaraan', 'aliases' => ['Merek', 'Kendaraan'], 'required' => false, 'type' => 'string', 'example' => 'Toyota Innova Reborn'],
                                ['key' => 'nama_driver', 'label' => 'Driver', 'aliases' => ['Nama Driver'], 'required' => false, 'type' => 'string', 'example' => '-'],
                            ]" />
                    </div>
                @endcan
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 p-4">
                    <form method="GET" action="{{ route('vehicles.index') }}" class="flex max-w-lg gap-2">
                        <label for="search" class="sr-only">Cari kendaraan</label>
                        <x-icon name="search" class="w-8 h-10 stroke-1 fill-gray-500" />
                        <input id="search" name="search" type="search" value="{{ $search }}"
                            placeholder="Cari plat, nomor body, merek, atau driver"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                        <button type="submit"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-190 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3">No.</th>
                                <th scope="col" class="px-6 py-3">Plat kendaraan</th>
                                <th scope="col" class="px-6 py-3">Nomor body</th>
                                <th scope="col" class="px-6 py-3">Merek</th>
                                <th scope="col" class="px-6 py-3">Driver</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                @if (auth()->user()->can('vehicles.update') || auth()->user()->can('vehicles.delete'))
                                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vehicles as $vehicle)
                                <tr class="border-b border-gray-100">
                                    <td class="px-6 py-4">{{ $vehicles->firstItem() + $loop->index }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $vehicle->plat_kendaraan }}</td>
                                    <td class="px-6 py-4">{{ $vehicle->nomor_body }}</td>
                                    <td class="px-6 py-4">{{ $vehicle->merek_kendaraan }}</td>
                                    <td class="px-6 py-4">{{ $vehicle->nama_driver ?: 'Tidak ditetapkan' }}</td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $vehicle->is_active ? 'bg-teal-50 text-teal-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $vehicle->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    @if (auth()->user()->can('vehicles.update') || auth()->user()->can('vehicles.delete'))
                                        <td class="px-6 py-4">
                                            <div class="flex justify-end gap-3">
                                                @can('vehicles.update')
                                                    <button type="button"
                                                        data-modal-open="edit-vehicle-modal-{{ $vehicle->id_vehicle }}"
                                                        class="btn-edit">
                                                        <x-icon name="edit" class="w-4 h-4" />
                                                        Edit
                                                    </button>
                                                @endcan
                                                @can('vehicles.update')
                                                    <form method="POST" action="{{ route('vehicles.toggle-active', $vehicle->id_vehicle) }}"
                                                        data-confirm="{{ $vehicle->is_active ? 'Nonaktifkan kendaraan ini?' : 'Aktifkan kendaraan ini?' }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-edit">
                                                            @if ($vehicle->is_active)<x-icon name="disable" class="h-4 w-4" />@endif
                                                            {{ $vehicle->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('vehicles.delete')
                                                    <form method="POST"
                                                        action="{{ route('vehicles.destroy', $vehicle->id_vehicle) }}"
                                                        data-confirm="Hapus kendaraan ini?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-hapus">
                                                            <x-icon name="hapus" class="w-4 h-4" />
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->can('vehicles.update') || auth()->user()->can('vehicles.delete') ? 7 : 6 }}"
                                        class="px-6 py-10 text-center text-gray-500">
                                        Belum ada kendaraan yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($vehicles->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $vehicles->links() }}
                    </div>
                @endif
            </div>
        </div>

        @php
            $isCreateError = !old('editing_vehicle_id');
        @endphp
        <dialog id="create-vehicle-modal" aria-labelledby="create-vehicle-modal-title"
            data-auto-open="{{ $errors->any() && $isCreateError ? 'true' : 'false' }}"
            class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
            <div class="flex items-start justify-between border-b border-gray-200 p-6">
                <div>
                    <h2 id="create-vehicle-modal-title" class="text-xl font-semibold text-gray-900">Tambah Kendaraan</h2>
                    <p class="mt-1 text-sm text-gray-500">Masukkan informasi kendaraan baru.</p>
                </div>
                <button type="button" data-modal-close="create-vehicle-modal" aria-label="Tutup"
                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                    &times;
                </button>
            </div>
            <form method="POST" action="{{ route('vehicles.store') }}" class="space-y-5 p-6">
                @csrf
                <input type="hidden" name="editing_vehicle_id" value="">
                @include('vehicles._form', [
                    'submitLabel' => 'Simpan kendaraan',
                    'formIdPrefix' => 'create-vehicle',
                    'inModal' => true,
                    'modalId' => 'create-vehicle-modal',
                    'useOldInput' => $isCreateError,
                ])
            </form>
        </dialog>

        @foreach ($vehicles as $vehicle)
            @php
                $isEditError = (int) old('editing_vehicle_id') === (int) $vehicle->id_vehicle;
                $editModalId = 'edit-vehicle-modal-' . $vehicle->id_vehicle;
            @endphp
            <dialog id="{{ $editModalId }}" aria-labelledby="{{ $editModalId }}-title"
                data-auto-open="{{ $errors->any() && $isEditError ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-start justify-between border-b border-gray-200 p-6">
                    <div>
                        <h2 id="{{ $editModalId }}-title" class="text-xl font-semibold text-gray-900">Edit Kendaraan
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui informasi kendaraan.</p>
                    </div>
                    <button type="button" data-modal-close="{{ $editModalId }}" aria-label="Tutup"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        &times;
                    </button>
                </div>
                <form method="POST" action="{{ route('vehicles.update', $vehicle->id_vehicle) }}"
                    class="space-y-5 p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="editing_vehicle_id" value="{{ $vehicle->id_vehicle }}">
                    @include('vehicles._form', [
                        'submitLabel' => 'Simpan perubahan',
                        'formIdPrefix' => 'edit-vehicle-' . $vehicle->id_vehicle,
                        'inModal' => true,
                        'modalId' => $editModalId,
                        'useOldInput' => $isEditError,
                        'vehicle' => $vehicle,
                    ])
                </form>
            </dialog>
        @endforeach

        <script nonce="{{ $cspNonce }}">
            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    const modal = document.getElementById(button.dataset.modalOpen);

                    if (!modal) {
                        return;
                    }

                    if (button.dataset.modalOpen === 'create-vehicle-modal') {
                        modal.querySelectorAll('input:not([type="hidden"])').forEach((input) => {
                            input.value = '';
                        });
                        modal.querySelectorAll('[data-validation-error]').forEach((error) => {
                            error.remove();
                        });
                    }

                    if (button.dataset.modalOpen.startsWith('edit-vehicle-modal-')) {
                        resetEditForm(modal);
                    }

                    modal.showModal();
                });
            });

            const resetEditForm = (modal) => {
                modal.querySelectorAll('input[data-original-value]').forEach((input) => {
                    input.value = input.dataset.originalValue;
                });
                modal.querySelectorAll('[data-validation-error]').forEach((error) => {
                    error.remove();
                });
            };

            document.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.modalClose)?.close();
                });
            });

            document.querySelectorAll('dialog[data-auto-open="true"]').forEach((dialog) => {
                dialog.showModal();
            });

            document.querySelectorAll('dialog[id^="edit-vehicle-modal-"]').forEach((dialog) => {
                dialog.addEventListener('close', () => {
                    resetEditForm(dialog);
                });
            });

            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });
        </script>
    </section>
@endsection
