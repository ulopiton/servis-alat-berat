@extends('layouts.master')

@section('title', 'Manajemen Mekanik')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Manajemen Mekanik</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola data mekanik.</p>
                </div>
                @can('mechanics.create')
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-modal-open="create-mechanic-modal"
                            class="inline-flex items-center rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                            Tambah mekanik
                        </button>
                        <x-masterdata-import-modal entity="mechanics" title="Mekanik"
                            endpoint="{{ route('masterdata.import', 'mechanics') }}"
                            :columns="[
                                ['key' => 'mechanic_name', 'label' => 'Nama', 'aliases' => ['Nama Mekanik'], 'required' => true, 'type' => 'string', 'example' => 'Eko Tri Kurniawan'],
                                ['key' => 'mechanic_nik', 'label' => 'NIK', 'required' => true, 'type' => 'string', 'example' => '1671010405893897'],
                                ['key' => 'is_active', 'label' => 'Status', 'aliases' => ['Aktif'], 'required' => false, 'type' => 'boolean', 'example' => 'Aktif'],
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
                    <form method="GET" action="{{ route('mechanics.index') }}" class="flex max-w-lg gap-2">
                        <label for="search" class="sr-only">Cari mekanik</label>
                        <x-icon name="search" class="w-8 h-10 stroke-1 fill-gray-500"/>
                        <input id="search" name="search" type="search" value="{{ $search }}"
                            placeholder="Cari nama atau NIK mekanik"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                        <button type="submit"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-160 text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3">No.</th>
                                <th scope="col" class="px-6 py-3">Nama mekanik</th>
                                <th scope="col" class="px-6 py-3">NIK</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                @if (auth()->user()->can('mechanics.update') || auth()->user()->can('mechanics.delete'))
                                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($mechanics as $mechanic)
                                <tr class="border-b border-gray-100">
                                    <td class="px-6 py-4">{{ $mechanics->firstItem() + $loop->index }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $mechanic->mechanic_name }}</td>
                                    <td class="px-6 py-4">{{ $mechanic->mechanic_nik ?: '-' }}</td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $mechanic->is_active ? 'bg-teal-50 text-teal-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $mechanic->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    @if (auth()->user()->can('mechanics.update') || auth()->user()->can('mechanics.delete'))
                                        <td class="px-6 py-4">
                                            <div class="flex justify-end gap-3">
                                                @can('mechanics.update')
                                                    <button type="button"
                                                        data-modal-open="edit-mechanic-modal-{{ $mechanic->id_mechanic }}"
                                                        class="btn-edit">
                                                        <x-icon name="edit" class="w-4 h-4" />
                                                        Edit
                                                    </button>
                                                @endcan
                                                @can('mechanics.update')
                                                    <form method="POST" action="{{ route('mechanics.toggle-active', $mechanic->id_mechanic) }}"
                                                        data-confirm="{{ $mechanic->is_active ? 'Nonaktifkan mekanik ini?' : 'Aktifkan mekanik ini?' }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-edit">
                                                            @if ($mechanic->is_active)<x-icon name="disable" class="h-4 w-4" />@endif
                                                            {{ $mechanic->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('mechanics.delete')
                                                    <form method="POST"
                                                        action="{{ route('mechanics.destroy', $mechanic->id_mechanic) }}"
                                                        data-confirm="Hapus mekanik ini?">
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
                                    <td colspan="{{ auth()->user()->can('mechanics.update') || auth()->user()->can('mechanics.delete') ? 5 : 4 }}" class="px-6 py-10 text-center text-gray-500">
                                        Belum ada mekanik yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($mechanics->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $mechanics->links() }}
                    </div>
                @endif
            </div>
        </div>

        @php
            $isCreateError = !old('editing_mechanic_id');
        @endphp
        <dialog id="create-mechanic-modal" aria-labelledby="create-mechanic-modal-title"
            data-auto-open="{{ $errors->any() && $isCreateError ? 'true' : 'false' }}"
            data-reset-on-load="{{ session('success') ? 'true' : 'false' }}"
            class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
            <div class="flex items-start justify-between border-b border-gray-200 p-6">
                <div>
                    <h2 id="create-mechanic-modal-title" class="text-xl font-semibold text-gray-900">Tambah Mekanik</h2>
                    <p class="mt-1 text-sm text-gray-500">Masukkan informasi mekanik baru.</p>
                </div>
                <button type="button" data-modal-close="create-mechanic-modal" aria-label="Tutup"
                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                    &times;
                </button>
            </div>
            <form method="POST" action="{{ route('mechanics.store') }}" class="space-y-5 p-6" data-reset-to-empty="true">
                @csrf
                <input type="hidden" name="editing_mechanic_id" value="">
                @include('mechanics._form', [
                    'submitLabel' => 'Simpan mekanik',
                    'formIdPrefix' => 'create-mechanic',
                    'modalId' => 'create-mechanic-modal',
                    'useOldInput' => $isCreateError,
                ])
            </form>
        </dialog>

        @foreach ($mechanics as $mechanic)
            @php
                $isEditError = (int) old('editing_mechanic_id') === (int) $mechanic->id_mechanic;
                $editModalId = 'edit-mechanic-modal-' . $mechanic->id_mechanic;
            @endphp
            <dialog id="{{ $editModalId }}" aria-labelledby="{{ $editModalId }}-title"
                data-auto-open="{{ $errors->any() && $isEditError ? 'true' : 'false' }}"
                data-reset-on-load="{{ session('success') ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-start justify-between border-b border-gray-200 p-6">
                    <div>
                        <h2 id="{{ $editModalId }}-title" class="text-xl font-semibold text-gray-900">Edit Mekanik</h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui informasi mekanik.</p>
                    </div>
                    <button type="button" data-modal-close="{{ $editModalId }}" aria-label="Tutup"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        &times;
                    </button>
                </div>
                <form method="POST" action="{{ route('mechanics.update', $mechanic->id_mechanic) }}"
                    class="space-y-5 p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="editing_mechanic_id" value="{{ $mechanic->id_mechanic }}">
                    @include('mechanics._form', [
                        'submitLabel' => 'Simpan perubahan',
                        'formIdPrefix' => 'edit-mechanic-' . $mechanic->id_mechanic,
                        'modalId' => $editModalId,
                        'useOldInput' => $isEditError,
                        'mechanic' => $mechanic,
                    ])
                </form>
            </dialog>
        @endforeach

        <script nonce="{{ $cspNonce }}">
            const resetMechanicForm = (dialog) => {
                const form = dialog.querySelector('form');

                if (!form) {
                    return;
                }

                form.reset();
                if (form.dataset.resetToEmpty === 'true') {
                    form.querySelectorAll('input:not([type="hidden"])').forEach((input) => {
                        if (input.type === 'checkbox' || input.type === 'radio') {
                            input.checked = input.name === 'is_active';
                        } else {
                            input.value = '';
                        }
                    });
                    form.querySelectorAll('select').forEach((select) => {
                        select.value = '';
                    });
                    form.querySelectorAll('textarea').forEach((textarea) => {
                        textarea.value = '';
                    });
                } else {
                    form.querySelectorAll('[data-original-value]').forEach((field) => {
                        field.value = field.dataset.originalValue;
                    });
                    form.querySelectorAll('[data-original-checked]').forEach((field) => {
                        field.checked = field.dataset.originalChecked === 'true';
                    });
                }
                form.querySelectorAll('[data-validation-error]').forEach((message) => {
                    message.remove();
                });
            };

            document.querySelectorAll('dialog[data-reset-on-load="true"]').forEach((dialog) => {
                resetMechanicForm(dialog);
            });

            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = document.getElementById(button.dataset.modalOpen);

                    if (dialog) {
                        resetMechanicForm(dialog);
                        dialog.showModal();
                    }
                });
            });

            document.querySelectorAll('[data-modal-close]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.modalClose)?.close();
                });
            });

            document.querySelectorAll('dialog[data-auto-open="true"]').forEach((dialog) => {
                dialog.showModal();
            });

            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.addEventListener('cancel', (event) => event.preventDefault());
                dialog.addEventListener('close', () => resetMechanicForm(dialog));
            });
        </script>
    </section>
@endsection
