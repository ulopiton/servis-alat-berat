@php
    $formIdPrefix = $formIdPrefix ?? '';
    $useOldInput = $useOldInput ?? true;
@endphp

<div>
    <label for="{{ $formIdPrefix }}-username" class="mb-2 block text-sm font-medium text-gray-900">Username</label>
    <input id="{{ $formIdPrefix }}-username" name="username" type="text" maxlength="20" required
        value="{{ $useOldInput ? old('username', $user->username ?? '') : ($user->username ?? '') }}"
        @unless (isset($user)) placeholder="Masukkan username" @endunless
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
    @if ($useOldInput)
        @error('username')
            <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div>
    <label for="{{ $formIdPrefix }}-password" class="mb-2 block text-sm font-medium text-gray-900">Password</label>
    <div class="relative">
        <input id="{{ $formIdPrefix }}-password" name="password" type="password" autocomplete="new-password"
            placeholder="{{ isset($user) ? 'Kosongkan jika tidak diubah' : 'Masukkan password' }}"
            @required(! isset($user))
            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 pr-24 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        <button type="button" data-toggle-password="{{ $formIdPrefix }}-password"
            class="absolute inset-y-0 right-0 px-3 text-sm font-medium text-teal-700 hover:text-teal-800">
            Tampilkan
        </button>
    </div>
    @if (isset($user))
        <p class="mt-1 text-xs text-gray-500">Isi password yang baru untuk mengubah password.</p>
    @else
        <p class="mt-1 text-xs text-gray-500">Password minimal 8 karakter.</p>
    @endif
    @if ($useOldInput)
        @error('password')
            <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div>
    <label for="{{ $formIdPrefix }}-role" class="mb-2 block text-sm font-medium text-gray-900">Role</label>
    <select id="{{ $formIdPrefix }}-role" name="role" required
        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
        <option value="">Pilih role</option>
        <option value="admin" @selected(($useOldInput ? old('role', $user->role ?? '') : $user->role ?? '') === 'admin')>Admin</option>
        <option value="accounting" @selected(($useOldInput ? old('role', $user->role ?? '') : $user->role ?? '') === 'accounting')>Accounting</option>
        <option value="it_support" @selected(($useOldInput ? old('role', $user->role ?? '') : $user->role ?? '') === 'it_support')>IT Support</option>
    </select>
    @if ($useOldInput)
        @error('role')
            <p data-validation-error class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>

<div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
    @if ($inModal ?? false)
        <button type="button" data-modal-close="{{ $modalId }}" data-modal-cancel
            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Batal
        </button>
    @else
        <a href="{{ route('users.index') }}"
            class="rounded-lg border border-gray-300 px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
            Batal
        </a>
    @endif
    <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">
        Submit
    </button>
</div>
