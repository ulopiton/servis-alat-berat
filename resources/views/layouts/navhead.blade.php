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
        request()->routeIs('stock-movements.*') => [
            ['Transaksi', null],
            ['Stok Suku Cadang', route('stock-movements.index')],
            [$pageTitle ?: 'Riwayat Pergerakan', null],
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
                <x-icon name="menu" class="w-5 h-5" />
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
                @php
                    $usernameWords = preg_split('/[\s_.\-]+/', trim((string) auth()->user()->username), -1, PREG_SPLIT_NO_EMPTY);
                    $userInitials = count($usernameWords) > 1
                        ? mb_substr($usernameWords[0], 0, 1).mb_substr($usernameWords[1], 0, 1)
                        : mb_substr($usernameWords[0] ?? '?', 0, 2);
                    $userInitials = mb_strtoupper($userInitials);
                    $userRoleLabel = auth()->user()->getRoleNames()->map(fn($role) => ucfirst(str_replace('_', ' ', $role)))->join(', ') ?: 'Tanpa role';
                @endphp
                <div class="ml-auto flex items-center gap-3">
                    @can('approvals.view')
                        @php
                            $pendingApprovalCount = \Illuminate\Support\Facades\DB::table('work_orders')
                                ->where('wo_status_approval', 'submitted')
                                ->where('wo_status', 'proccessed')
                                ->count();
                        @endphp
                        <div data-approval-notifications data-endpoint="{{ route('approvals.pending-summary') }}">
                            <button type="button" id="notification-button" data-dropdown-toggle="notif-dropdown"
                                data-dropdown-placement="bottom-end" aria-haspopup="true"
                                aria-label="Notifikasi approval"
                                class="relative flex h-9 w-9 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                                <x-icon name="bell" class="h-5 w-5" />
                                <x-notification-badge :count="$pendingApprovalCount" class="absolute -right-1 -top-1" />
                            </button>
                            <div id="notif-dropdown"
                                class="z-50 hidden w-80 divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white shadow-lg">
                                <div class="px-4 py-3 text-sm font-medium text-gray-900">Menunggu Approval</div>
                                <ul data-notification-list class="max-h-72 divide-y divide-gray-100 overflow-y-auto"></ul>
                                <p data-notification-empty
                                    class="px-4 py-4 text-sm text-gray-500 {{ $pendingApprovalCount > 0 ? 'hidden' : '' }}">
                                    Tidak ada approval yang menunggu.</p>
                                <a href="{{ route('approvals.index') }}"
                                    class="block px-4 py-2 text-center text-sm font-medium text-teal-700 hover:bg-gray-100">Lihat
                                    semua</a>
                            </div>
                        </div>
                    @endcan
                    <button type="button" data-theme-toggle aria-label="Mode gelap" title="Mode gelap"
                        aria-pressed="{{ request()->cookie('theme') === 'dark' ? 'true' : 'false' }}"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                        <x-icon name="moon" class="h-5 w-5 dark:hidden" />
                        <x-icon name="sun" class="hidden h-5 w-5 dark:block" />
                    </button>
                    <button type="button" id="user-menu-button" data-dropdown-toggle="user-dropdown"
                        data-dropdown-placement="bottom-end" aria-haspopup="true" aria-label="Menu pengguna"
                        class="flex items-center rounded-full focus:outline-none focus:ring-2 focus:ring-gray-200">
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-700 text-sm font-semibold text-white">{{ $userInitials }}</span>
                    </button>
                    <div id="user-dropdown"
                        class="z-50 hidden w-56 divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white shadow-lg">
                        <div class="px-4 py-3">
                            <p class="truncate text-sm font-medium text-gray-900">{{ auth()->user()->username }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $userRoleLabel }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="py-1">
                            @csrf
                            <button type="submit"
                                class="w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-100">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>
    </nav>
</header>
