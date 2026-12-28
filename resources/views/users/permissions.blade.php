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
            'delete' => 'Hapus',
            'import' => 'Import',
            'cancel' => 'Batalkan',
            'approve' => 'Setujui',
            'export' => 'Ekspor',
            'manage' => 'Kelola',
        ];
        $roleLabels = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'accounting' => 'Accounting'];
        $isSuperAdminRole = $role?->name === 'super_admin';
        $actionOf = static fn ($permission): string => \Illuminate\Support\Str::after($permission->name, '.');
        $existingActions = $permissions->flatten()->map($actionOf)->unique();
        $columns = collect(array_keys($actionLabels))
            ->intersect($existingActions)
            ->merge($existingActions->diff(array_keys($actionLabels)));
    @endphp

    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Permission Matrix</h1>
                <p class="mt-1 text-sm text-gray-500">Atur hak akses setiap role berdasarkan menu dan tindakan aplikasi.</p>
            </div>

            <nav aria-label="Pilih role" class="mb-6 flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <span class="mr-2 text-sm font-medium text-gray-900">Role</span>
                @foreach ($roles as $roleOption)
                    @php
                        $isSelected = $role?->is($roleOption) ?? false;
                    @endphp
                    <a href="{{ route('permissions.index', ['role' => $roleOption->name]) }}"
                        @if ($isSelected) aria-current="page" @endif
                        class="rounded-lg border px-4 py-2 text-sm font-medium {{ $isSelected ? 'border-teal-600 bg-teal-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                        {{ $roleLabels[$roleOption->name] }}
                    </a>
                @endforeach
            </nav>

            @if ($role === null)
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center text-sm text-gray-500">
                    Pilih role di atas untuk menampilkan hak aksesnya.
                </div>
            @else
                <form method="POST" action="{{ route('permissions.update', $role->name) }}"
                    class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-5 py-4 sm:px-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $roleLabels[$role->name] }}</h2>
                            @if ($isSuperAdminRole)
                                <p class="mt-1 text-sm text-gray-500">Super Admin selalu memiliki akses penuh, sehingga hak aksesnya tidak dapat diubah.</p>
                            @endif
                        </div>
                        @unless ($isSuperAdminRole)
                            <button type="submit"
                                class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-4 focus:ring-teal-200">
                                Simpan matriks
                            </button>
                        @endunless
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-200 text-sm text-gray-700">
                            <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                                <tr>
                                    <th scope="col" class="sticky left-0 z-10 bg-gray-50 px-5 py-3 text-left sm:px-6">Menu</th>
                                    @foreach ($columns as $action)
                                        <th scope="col" class="w-24 px-2 py-3 text-center">
                                            {{ $actionLabels[$action] ?? ucfirst(str_replace('-', ' ', $action)) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            @foreach ($sections as $sectionTitle => $modules)
                                @php
                                    $hasSectionPermissions = collect(array_keys($modules))
                                        ->intersect($permissions->keys())
                                        ->isNotEmpty();
                                @endphp
                                @if ($hasSectionPermissions)
                                    <tbody class="divide-y divide-gray-100 border-b border-gray-200">
                                        <tr class="bg-gray-100">
                                            <th scope="rowgroup" colspan="{{ $columns->count() + 1 }}"
                                                class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 sm:px-6">
                                                <span class="sticky left-5 sm:left-6">{{ $sectionTitle }}</span></th>
                                        </tr>
                                        @foreach ($modules as $module => $moduleLabel)
                                            @if (isset($permissions[$module]))
                                                @php
                                                    $modulePermissions = $permissions[$module]->keyBy($actionOf);
                                                @endphp
                                                <tr class="group hover:bg-gray-50">
                                                    <th scope="row"
                                                        class="sticky left-0 z-10 bg-white px-5 py-3 text-left font-medium text-gray-800 group-hover:bg-gray-50 sm:px-6">
                                                        {{ $moduleLabel }}</th>
                                                    @foreach ($columns as $action)
                                                        <td class="px-2 py-3 text-center">
                                                            @if ($permission = $modulePermissions->get($action))
                                                                @php
                                                                    $locked =
                                                                        $isSuperAdminRole ||
                                                                        $permission->name === 'roles.manage';
                                                                @endphp
                                                                <label
                                                                    class="relative inline-flex align-middle {{ $locked ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}">
                                                                    <input type="checkbox" name="permissions[]"
                                                                        value="{{ $permission->name }}"
                                                                        @checked($isSuperAdminRole || $role->hasPermissionTo($permission))
                                                                        @disabled($locked) class="peer sr-only">
                                                                    <span aria-hidden="true"
                                                                        class="relative h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-teal-600 peer-focus-visible:outline-none peer-focus-visible:ring-4 peer-focus-visible:ring-teal-200 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-transform peer-checked:after:translate-x-4 peer-checked:after:border-white"></span>
                                                                    <span class="sr-only">{{ $actionLabels[$action] ?? ucfirst(str_replace('-', ' ', $action)) }}
                                                                        {{ $moduleLabel }}</span>
                                                                </label>
                                                            @else
                                                                <span aria-hidden="true" class="text-gray-300">–</span>
                                                                <span class="sr-only">Tidak tersedia</span>
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                @endif
                            @endforeach
                        </table>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
