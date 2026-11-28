@extends('layouts.master')

@section('title', 'Permission Matrix')

@section('content')
    @php
        $sections = [
            'Navigasi' => [
                'dashboard' => 'Dashboard',
            ],
            'Master Data' => [
                'drivers' => 'Sopir',
                'vehicles' => 'Kendaraan',
                'mechanics' => 'Mekanik',
                'items' => 'Suku Cadang',
                'users' => 'Pengguna',
            ],
            'Transaksi' => [
                'service-requests' => 'Pengajuan Servis',
                'work-orders' => 'Work Order',
                'approvals' => 'Approval Work Order',
                'stock-movements' => 'Pergerakan / Retur Suku Cadang',
            ],
            'Laporan' => [
                'reports' => 'Laporan',
            ],
            'User Setting' => [
                'roles' => 'Permission Matrix',
            ],
        ];
        $actionLabels = [
            'view' => 'Lihat',
            'create' => 'Tambah',
            'update' => 'Ubah',
            'submit' => 'Ajukan',
            'delete' => 'Hapus',
            'approve' => 'Setujui',
            'export' => 'Ekspor',
            'manage' => 'Kelola',
        ];
    @endphp

    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Permission Matrix</h1>
                <p class="mt-1 text-sm text-gray-500">Atur hak akses setiap role berdasarkan menu dan tindakan aplikasi.</p>
            </div>

            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-teal-50 p-4 text-sm text-teal-800">{{ session('success') }}
                </div>
            @endif

            @foreach ($roles as $role)
                <form method="POST" action="{{ route('permissions.update', $role->name) }}"
                    class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 sm:px-6">
                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'accounting' => 'Accounting'][$role->name] ?? ucfirst(str_replace('_', ' ', $role->name)) }}
                        </h2>
                        <button type="submit"
                            class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-4 focus:ring-teal-200">
                            Simpan matriks
                        </button>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach ($sections as $sectionTitle => $modules)
                            @php
                                $hasSectionPermissions = collect(array_keys($modules))
                                    ->intersect($permissions->keys())
                                    ->isNotEmpty();
                            @endphp
                            @if ($hasSectionPermissions)
                                <section class="px-5 py-4 sm:px-6">
                                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        {{ $sectionTitle }}</h3>
                                    <div class="space-y-3">
                                        @foreach ($modules as $module => $moduleLabel)
                                            @if (isset($permissions[$module]))
                                                <fieldset
                                                    class="flex flex-col gap-3 rounded-lg bg-gray-50 p-3 sm:flex-row sm:items-center sm:gap-5">
                                                    <legend class="sr-only">{{ $moduleLabel }}</legend>
                                                    <div class="w-full shrink-0 font-medium text-gray-800 sm:w-56">
                                                        {{ $moduleLabel }}</div>
                                                    <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                                                        @foreach ($permissions[$module] as $permission)
                                                            @php
                                                                $action = \Illuminate\Support\Str::after(
                                                                    $permission->name,
                                                                    '.',
                                                                );
                                                                $locked =
                                                                    $permission->name === 'roles.manage' &&
                                                                    $role->name !== 'super_admin';
                                                            @endphp
                                                            <label
                                                                class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700 {{ $locked ? 'cursor-not-allowed opacity-60' : '' }}">
                                                                <input type="checkbox" name="permissions[]"
                                                                    value="{{ $permission->name }}"
                                                                    @checked($role->hasPermissionTo($permission))
                                                                    @disabled($locked) class="peer sr-only">
                                                                <span aria-hidden="true"
                                                                    class="relative h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-teal-600 peer-focus-visible:outline-none peer-focus-visible:ring-4 peer-focus-visible:ring-teal-200 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-transform peer-checked:after:translate-x-4 peer-checked:after:border-white"></span>
                                                                <span>{{ $actionLabels[$action] ?? ucfirst(str_replace('-', ' ', $action)) }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                            @endif
                                        @endforeach
                                    </div>
                                </section>
                            @endif
                        @endforeach
                    </div>
                </form>
            @endforeach
        </div>
    </section>
@endsection
