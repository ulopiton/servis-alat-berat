<!-- drawer init and show -->
@php
    $pageTitle = trim($__env->yieldContent('title'));
    $reportName = request()->route('report');
    $reportTitle = match ($reportName) {
        'stock-movements' => 'Laporan Pergerakan Stok',
        'service-requests' => 'Laporan Pengajuan Servis',
        'work-orders' => 'Laporan Work Order',
        default => 'Report',
    };

    $breadcrumbs = match (true) {
        request()->routeIs('home', 'dashboard') => [['Dashboard', null]],
        request()->routeIs('pengajuan.create') => [
            ['Transaksi', null],
            ['Pengajuan Servis', route('pengajuan')],
            ['Buat Pengajuan', null],
        ],
        request()->routeIs('pengajuan.show') => [
            ['Transaksi', null],
            ['Pengajuan Servis', route('pengajuan')],
            [$serviceRequest->request_number ?? 'Detail Pengajuan', null],
        ],
        request()->routeIs('pengajuan.edit') => [
            ['Transaksi', null],
            ['Pengajuan Servis', route('pengajuan')],
            ['Edit Pengajuan', null],
        ],
        request()->routeIs('pengajuan*') => [['Transaksi', null], ['Pengajuan Servis', null]],
        request()->routeIs('stock-movements.edit', 'stock.movements.edit') => [
            ['Transaksi', null],
            ['Stok Suku Cadang', route('stock-movements.index')],
            [$pageTitle ?: 'Edit Pergerakan Stok', null],
        ],
        request()->routeIs('stock-returns.*') => [
            ['Transaksi', null],
            [$pageTitle ?: 'Retur Suku Cadang', null],
        ],
        request()->routeIs('stock-movements.*', 'stock.movements.*', 'stock') => [
            ['Transaksi', null],
            [$pageTitle ?: 'Stok Suku Cadang', null],
        ],
        request()->routeIs('work_orders.*') => [['Transaksi', null], [$pageTitle ?: 'Work Order', null]],
        request()->routeIs('approvals.*') => [['Transaksi', null], [$pageTitle ?: 'Approval Work Order', null]],
        request()->routeIs('drivers.*') => [
            ['Master Data', null],
            [$pageTitle ?: 'Driver', null],
        ],
        request()->routeIs('users.*') => [['Master Data', null], [$pageTitle ?: 'Manajemen User', null]],
        request()->routeIs('permissions.*') => [['User Setting', null], [$pageTitle ?: 'Permission Matrix', null]],
        request()->routeIs('vehicles.*') => [
            ['Master Data', null],
            [$pageTitle ?: 'Kendaraan', null],
        ],
        request()->routeIs('mechanics.*') => [
            ['Master Data', null],
            [$pageTitle ?: 'Mekanik', null],
        ],
        request()->routeIs('items.*') => [
            ['Master Data', null],
            [$pageTitle ?: 'Suku Cadang', null],
        ],
        request()->routeIs('reports.index') => [['Report', null]],
        request()->routeIs('reports.detail') => [
            ['Report', route('reports.index')],
            [$reportTitle, route('reports.show', $reportName)],
            [$pageTitle ?: 'Detail Laporan', null],
        ],
        request()->routeIs('reports.show') => [
            ['Report', route('reports.index')],
            [$pageTitle ?: $reportTitle, null],
        ],
        request()->routeIs('history') => [['Riwayat Servis', null]],
        default => [],
    };
@endphp
<header>
    <nav class="fixed top-0 z-40 w-full border-b border-gray-200 bg-white md:left-64 md:w-[calc(100%-16rem)]">
        <div class="mx-auto flex h-16 w-full max-w-screen-2xl items-center gap-2 px-4 lg:px-12">
            <button
                class="inline-flex items-center rounded-lg p-2 text-sm text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 md:hidden"
                type="button" data-drawer-target="drawer-navigation" data-drawer-show="drawer-navigation"
                aria-controls="drawer-navigation" aria-label="Buka menu navigasi">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                    <path fill="currentColor"
                        d="M3 17h18a1 1 0 0 1 .117 1.993L21 19H3a1 1 0 0 1-.117-1.993zh18zm0-6l18-.002a1 1 0 0 1 .117 1.993l-.117.007L3 13a1 1 0 0 1-.117-1.993zl18-.002zm0-6h18a1 1 0 0 1 .117 1.993L21 7H3a1 1 0 0 1-.117-1.993zh18z" />
                </svg>
            </button>
            <a href="{{ route('home') }}" class="text-sm font-medium text-gray-500 hover:text-teal-700">
                Alat Berat
            </a>
            @if ($breadcrumbs !== [])
                <nav aria-label="Breadcrumb" class="hidden min-w-0 items-center gap-2 text-sm sm:flex">
                    <span aria-hidden="true" class="text-gray-500">></span>
                    @foreach ($breadcrumbs as $breadcrumb)
                        @if (!$loop->last && $breadcrumb[1])
                            <a href="{{ $breadcrumb[1] }}" class="truncate text-gray-500 hover:text-teal-700">
                                {{ $breadcrumb[0] }}
                            </a>
                        @else
                            <span
                                @if ($loop->last) aria-current="page" class="truncate font-medium text-gray-900" @else class="truncate text-gray-500" @endif>
                                {{ $breadcrumb[0] }}
                            </span>
                        @endif
                        @if (!$loop->last)
                            <span aria-hidden="true" class="text-gray-500 hover:text-teal-700">></span>
                        @endif
                    @endforeach
                </nav>
            @endif
            @auth
                <div class="ml-auto flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-medium text-gray-900">{{ auth()->user()->username }}</p>
                        <p class="text-xs text-gray-500">
                            {{ auth()->user()->getRoleNames()->map(fn($role) => ucfirst(str_replace('_', ' ', $role)))->join(', ') ?: 'Tanpa role' }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>
</header>
