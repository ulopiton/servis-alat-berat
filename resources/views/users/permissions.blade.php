@extends('layouts.master')

@section('title', 'Permission Matrix')

@section('content')
    @php($adminRole = $roles->firstWhere('name', 'admin'))
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Permission Matrix</h1>
                <p class="mt-1 text-sm text-gray-500">Atur hak akses per role dan aksi aplikasi.</p>
            </div>
            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}</div>
            @endif
            @foreach ($roles as $role)
                <form method="POST" action="{{ route('permissions.update', $role->name) }}" class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                        <h2 class="text-lg font-semibold text-gray-900">{{ ['super_admin' => 'Super Admin'][$role->name] ?? ucfirst(str_replace('_', ' ', $role->name)) }}</h2>
                        <button class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">Simpan matriks</button>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @foreach ($permissions as $module => $modulePermissions)
                            <fieldset class="grid gap-3 px-6 py-4 sm:grid-cols-[12rem_1fr]">
                                <legend class="font-medium capitalize text-gray-800">{{ str_replace('-', ' ', $module) }}</legend>
                                <div class="flex flex-wrap gap-x-6 gap-y-3">
                                    @foreach ($modulePermissions as $permission)
                                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission)) @disabled($role->name === 'admin' && $permission->name === 'roles.manage') class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                                            {{ ucfirst(str_replace('-', ' ', Str::after($permission->name, '.'))) }}
                                        </label>
                                    @endforeach
                                    @if ($role->name === 'admin')
                                        <input type="hidden" name="permissions[]" value="roles.manage">
                                    @endif
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </form>
            @endforeach
        </div>
    </section>
@endsection
