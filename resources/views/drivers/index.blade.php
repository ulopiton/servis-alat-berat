@extends('layouts.master')

@section('title', 'Manajemen Driver')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Master Driver</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola data pengemudi kendaraan.</p>
                </div>
                @can('drivers.create')
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-modal-open="driver-create"
                            class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                            <span aria-hidden="true" class="text-lg leading-none">+</span> Tambah driver
                        </button>
                        <x-masterdata-import-modal entity="drivers" title="Driver"
                            endpoint="{{ route('masterdata.import', 'drivers') }}"
                            :columns="[
                                ['key' => 'nama_driver', 'label' => 'Nama', 'aliases' => ['Nama driver'], 'required' => true, 'type' => 'string', 'example' => 'Budi Santoso'],
                                ['key' => 'nik_driver', 'label' => 'NIK', 'required' => true, 'type' => 'string', 'example' => '3174000000000001'],
                                ['key' => 'is_active', 'label' => 'Status', 'aliases' => ['Aktif'], 'required' => true, 'type' => 'boolean', 'example' => 'Aktif'],
                            ]" />
                    </div>
                @endcan
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 p-4">
                    <form method="GET" action="{{ route('drivers.index') }}" class="flex max-w-xl gap-2">
                        <label for="driver-search" class="sr-only">Cari driver</label>
                        <x-icon name="search" class="w-8 h-10 stroke-1 fill-gray-500"/>
                        <input id="driver-search" name="search" value="{{ $search }}" type="search"
                            placeholder="Cari nama atau NIK driver"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                        <button type="submit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Cari</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-160 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3">No.</th>
                                <th scope="col" class="px-6 py-3">Nama driver</th>
                                <th scope="col" class="px-6 py-3">NIK</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                @if (auth()->user()->can('drivers.update') || auth()->user()->can('drivers.delete'))
                                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($drivers as $driver)
                                <tr class="border-b border-gray-100">
                                    <td class="px-6 py-4">{{ $drivers->firstItem() + $loop->index }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $driver->nama_driver }}</td>
                                    <td class="px-6 py-4">{{ $driver->nik_driver }}</td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $driver->is_active ? 'bg-teal-50 text-teal-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $driver->is_active ? 'Aktif' : 'Tidak aktif' }}
                                        </span>
                                    </td>
                                    @if (auth()->user()->can('drivers.update') || auth()->user()->can('drivers.delete'))
                                        <td class="px-6 py-4">
                                            <div class="flex justify-end gap-3">
                                                @can('drivers.update')
                                                    <button type="button" data-modal-open="driver-edit-{{ $driver->id_driver }}" class="btn-edit">
                                                        <x-icon name="edit" class="h-4 w-4" /> Edit
                                                    </button>
                                                @endcan
                                                @can('drivers.update')
                                                    <form method="POST" action="{{ route('drivers.toggle-active', $driver->id_driver) }}"
                                                        data-confirm="{{ $driver->is_active ? 'Nonaktifkan driver ini?' : 'Aktifkan driver ini?' }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-edit">
                                                            @if ($driver->is_active)<x-icon name="disable" class="h-4 w-4" />@endif
                                                            {{ $driver->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('drivers.delete')
                                                    <form method="POST" action="{{ route('drivers.destroy', $driver->id_driver) }}"
                                                        data-confirm="Hapus driver ini?">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-hapus"><x-icon name="hapus" class="h-4 w-4" /> Hapus</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->can('drivers.update') || auth()->user()->can('drivers.delete') ? 5 : 4 }}" class="px-6 py-10 text-center text-gray-500">Belum ada data driver yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($drivers->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">{{ $drivers->links() }}</div>
                @endif
            </div>
        </div>

        @php
            $editingDriverId = old('editing_driver_id');
            $createHasErrors = $errors->driver->any() && blank($editingDriverId);
        @endphp

        @can('drivers.create')
            <dialog id="driver-create" aria-labelledby="driver-create-title"
                data-auto-open="{{ $createHasErrors ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-start justify-between border-b border-gray-200 p-6">
                    <div>
                        <h2 id="driver-create-title" class="text-xl font-semibold text-gray-900">Tambah driver</h2>
                        <p class="mt-1 text-sm text-gray-500">Masukkan data pengemudi baru.</p>
                    </div>
                    <button type="button" data-modal-close="driver-create" aria-label="Tutup" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100">&times;</button>
                </div>
                <form method="POST" action="{{ route('drivers.store') }}" class="space-y-5 p-6">
                    @csrf
                    <input type="hidden" name="editing_driver_id" value="">
                    @include('drivers._form', ['driver' => null, 'formKey' => 'create', 'useOldInput' => $createHasErrors, 'showErrors' => $createHasErrors])
                    <div class="flex justify-end gap-3">
                        <button type="button" data-modal-close="driver-create" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-700">Batal</button>
                        <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Simpan driver</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('drivers.update')
            @foreach ($drivers as $driver)
                @php
                    $isEditError = $errors->driver->any() && (string) $editingDriverId === (string) $driver->id_driver;
                    $editModalId = 'driver-edit-' . $driver->id_driver;
                @endphp
                <dialog id="{{ $editModalId }}" aria-labelledby="{{ $editModalId }}-title"
                    data-auto-open="{{ $isEditError ? 'true' : 'false' }}"
                    class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                    <div class="flex items-start justify-between border-b border-gray-200 p-6">
                        <div>
                            <h2 id="{{ $editModalId }}-title" class="text-xl font-semibold text-gray-900">Edit driver</h2>
                            <p class="mt-1 text-sm text-gray-500">Perbarui data {{ $driver->nama_driver }}.</p>
                        </div>
                        <button type="button" data-modal-close="{{ $editModalId }}" aria-label="Tutup" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('drivers.update', $driver->id_driver) }}" class="space-y-5 p-6">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="editing_driver_id" value="{{ $driver->id_driver }}">
                        @include('drivers._form', ['driver' => $driver, 'formKey' => (string) $driver->id_driver, 'useOldInput' => $isEditError, 'showErrors' => $isEditError])
                        <div class="flex justify-end gap-3">
                            <button type="button" data-modal-close="{{ $editModalId }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-700">Batal</button>
                            <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Simpan perubahan</button>
                        </div>
                    </form>
                </dialog>
            @endforeach
        @endcan

        <script nonce="{{ $cspNonce }}">
            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', () => document.getElementById(button.dataset.modalOpen)?.showModal());
            });
            document.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', () => document.getElementById(button.dataset.modalClose)?.close());
            });
            document.querySelectorAll('dialog[data-auto-open="true"]').forEach((dialog) => dialog.showModal());
            document.querySelectorAll('dialog').forEach((dialog) => {
                // Keep the modal open until the user chooses an explicit close action.
                dialog.addEventListener('cancel', (event) => event.preventDefault());
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) event.preventDefault();
                });
            });
        </script>
    </section>
@endsection
