@extends('layouts.master')

@section('title', 'Manajemen User')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12 ">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Manajemen User</h1>
                    <p class="mt-1 text-sm text-gray-500">Kelola akun, role, dan hak akses pengguna aplikasi.</p>
                </div>
                <button type="button" data-modal-open="create-user-modal"
                    class="inline-flex items-center rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
                    Tambah user
                </button>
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
                    <form method="GET" action="{{ route('users.index') }}" class="flex max-w-lg gap-2">
                        <label for="search" class="sr-only">Cari username</label>
                        <x-icon name="search" class="w-8 h-10 stroke-1 fill-gray-500" />
                        <input id="search" name="search" type="search" value="{{ $search }}"
                            placeholder="Cari username"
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
                                <th scope="col" class="px-6 py-3">Username</th>
                                <th scope="col" class="px-6 py-3">Role</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                <th scope="col" class="px-6 py-3">Dibuat</th>
                                <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr class="border-b border-gray-100">
                                    <td class="px-6 py-4">{{ $loop->iteration }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $user->username }}</td>
                                    <td class="px-6 py-4">
                                        {{ $user->roles->pluck('name')->map(fn($role) => ucfirst(str_replace('_', ' ', $role)))->join(', ') ?: 'Belum ada role' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $user->is_active ? 'bg-teal-50 text-teal-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        {{ $user->created_at ? \Illuminate\Support\Carbon::parse($user->created_at)->format('d M Y H:i') : '-' }}
                                    </td>
                                    @php
                                        $isManageable = $user->role !== 'super_admin' || $canManageSuperAdmin;
                                    @endphp
                                    <td class="px-6 py-4">
                                        <div class="flex justify-end gap-3">
                                            @unless ($isManageable)
                                                <span class="text-gray-400">—</span>
                                            @endunless
                                            @if ($isManageable)
                                            @can('users.update')
                                                <button type="button" data-modal-open="edit-user-modal-{{ $user->id_user }}"
                                                    class="btn-edit"><x-icon name="edit" class="h-4 w-4" /> Edit
                                                </button>
                                            @endcan
                                            @can('users.update')
                                                <form method="POST" action="{{ route('users.toggle-active', $user->id_user) }}"
                                                    data-confirm="{{ $user->is_active ? 'Nonaktifkan user ini?' : 'Aktifkan user ini?' }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn-edit">
                                                        @if ($user->is_active)<x-icon name="disable" class="h-4 w-4" />@endif
                                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endcan
                                            @can('users.delete')
                                                <form method="POST" action="{{ route('users.destroy', $user->id_user) }}"
                                                    data-confirm="Hapus user ini?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-hapus"><x-icon name="hapus"
                                                            class="h-4 w-4" /> Hapus</button>
                                                </form>
                                            @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                        Belum ada user yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="border-t border-gray-200 px-4 py-3">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>

        <dialog id="create-user-modal" aria-labelledby="create-user-modal-title"
            data-auto-open="{{ $errors->any() && !old('editing_user_id') ? 'true' : 'false' }}"
            class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
            <div class="flex items-start justify-between border-b border-gray-200 p-6">
                <div>
                    <h2 id="create-user-modal-title" class="text-xl font-semibold text-gray-900">Tambah User</h2>
                    <p class="mt-1 text-sm text-gray-500">Masukkan informasi akun pengguna baru.</p>
                </div>
                <button type="button" data-modal-close="create-user-modal" aria-label="Tutup"
                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                    &times;
                </button>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-5 p-6">
                @csrf
                <input type="hidden" name="editing_user_id" value="">
                @include('users._form', [
                    'submitLabel' => 'Simpan user',
                    'formIdPrefix' => 'create',
                    'inModal' => true,
                    'modalId' => 'create-user-modal',
                    'user' => null,
                    'roles' => $roles,
                ])
            </form>
        </dialog>

        @php
            $manageableUsers = $users->filter(fn($listedUser) => $listedUser->role !== 'super_admin' || $canManageSuperAdmin);
        @endphp
        @foreach ($manageableUsers as $user)
            @php
                $isEditError = (int) old('editing_user_id') === (int) $user->id_user;
                $editModalId = 'edit-user-modal-' . $user->id_user;
            @endphp
            <dialog id="{{ $editModalId }}" aria-labelledby="{{ $editModalId }}-title"
                data-auto-open="{{ $errors->any() && $isEditError ? 'true' : 'false' }}"
                class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
                <div class="flex items-start justify-between border-b border-gray-200 p-6">
                    <div>
                        <h2 id="{{ $editModalId }}-title" class="text-xl font-semibold text-gray-900">Edit User</h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui username, role, atau password.</p>
                    </div>
                    <button type="button" data-modal-close="{{ $editModalId }}" aria-label="Tutup"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900">
                        &times;
                    </button>
                </div>
                <form method="POST" action="{{ route('users.update', $user->id_user) }}" class="space-y-5 p-6"
                    data-original-username="{{ $user->username }}"
                    data-original-role="{{ $user->roles->first()?->name ?? '' }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="editing_user_id" value="{{ $user->id_user }}">
                    @include('users._form', [
                        'submitLabel' => 'Simpan perubahan',
                        'formIdPrefix' => 'edit-' . $user->id_user,
                        'inModal' => true,
                        'modalId' => $editModalId,
                        'useOldInput' => $isEditError,
                        'user' => $user,
                        'roles' => $roles,
                    ])
                </form>
            </dialog>
        @endforeach

        <script nonce="{{ $cspNonce }}">
            const resetModalForm = (dialog) => {
                const form = dialog.querySelector('form');

                if (!form) {
                    return;
                }

                form.reset();

                if (form.dataset.originalUsername !== undefined) {
                    form.elements.username.value = form.dataset.originalUsername;
                    form.elements.role.value = form.dataset.originalRole;
                } else {
                    form.elements.username.value = '';
                    form.elements.password.value = '';
                    form.elements.role.value = '';
                }

                form.querySelectorAll('[data-validation-error]').forEach((message) => {
                    message.hidden = true;
                });
            };

            document.querySelectorAll('[data-modal-open]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = document.getElementById(button.dataset.modalOpen);

                    if (dialog) {
                        resetModalForm(dialog);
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
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });

                dialog.addEventListener('close', () => resetModalForm(dialog));
            });
        </script>
    </section>
@endsection
