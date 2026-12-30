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
        request()->routeIs('reports.detail') => [
            ['Report', null],
            [$reportTitle, route('reports.show', $reportName)],
            [$pageTitle ?: 'Detail Laporan', null],
        ],
        request()->routeIs('reports.show') => [
            ['Report', null],
            [$pageTitle ?: $reportTitle, null],
        ],
        request()->routeIs('history') => [['Riwayat Servis', null]],
        default => [],
    };
@endphp
<header>
    <nav class="fixed top-0 z-40 w-full border-b border-gray-200 bg-white sm:px-5 md:left-64 md:w-[calc(100%-16rem)]">
        <div class="mx-auto flex h-16 w-full max-w-screen-2xl items-center gap-2 px-4 lg:px-12">
            <button
                class="inline-flex items-center rounded-lg p-2 text-sm text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 md:hidden"
                type="button" data-drawer-target="drawer-navigation" data-drawer-show="drawer-navigation"
                aria-controls="drawer-navigation" aria-label="Buka menu navigasi">
                <x-icon name="menu" class="w-5 h-5" />
            </button>
            <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-sm">
                <a href="{{ route('home') }}"
                    class="hidden shrink-0 text-gray-500 transition-colors hover:text-teal-700 sm:block">Alat Berat</a>
                @foreach ($breadcrumbs as [$crumbLabel, $crumbUrl])
                    <x-icon name="chevron-right" class="hidden h-3.5 w-3.5 shrink-0 text-gray-400 sm:block" />
                    @if ($loop->last)
                        <span aria-current="page" class="truncate font-medium text-gray-900">{{ $crumbLabel }}</span>
                    @elseif ($crumbUrl)
                        <a href="{{ $crumbUrl }}"
                            class="hidden truncate text-gray-500 transition-colors hover:text-teal-700 sm:block">{{ $crumbLabel }}</a>
                    @else
                        <span class="hidden truncate text-gray-500 sm:block">{{ $crumbLabel }}</span>
                    @endif
                @endforeach
            </nav>
            @auth
                @php
                    $usernameWords = preg_split('/[\s_.\-]+/', trim((string) auth()->user()->username), -1, PREG_SPLIT_NO_EMPTY);
                    $userInitials = count($usernameWords) > 1
                        ? mb_substr($usernameWords[0], 0, 1).mb_substr($usernameWords[1], 0, 1)
                        : mb_substr($usernameWords[0] ?? '?', 0, 2);
                    $userInitials = mb_strtoupper($userInitials);
                    $userRoleLabel = auth()->user()->getRoleNames()->map(fn($role) => ucfirst(str_replace('_', ' ', $role)))->join(', ') ?: 'Tanpa role';
                @endphp
                <div class="ml-auto flex shrink-0 items-center gap-1">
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
                                class="relative flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-900">
                                <x-icon name="bell" class="h-5 w-5" />
                                <x-notification-badge :count="$pendingApprovalCount" class="absolute -right-0.5 -top-0.5" />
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
                        class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-900">
                        <x-icon name="moon" class="h-5 w-5 dark:hidden" />
                        <x-icon name="sun" class="hidden h-5 w-5 dark:block" />
                    </button>
                    <button type="button" id="user-menu-button" data-dropdown-toggle="user-dropdown"
                        data-dropdown-placement="bottom-end" aria-haspopup="true" aria-label="Menu pengguna"
                        class="ml-2 flex items-center gap-3 rounded-lg p-1 text-left transition-colors hover:bg-gray-100">
                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-700 text-xs font-semibold text-white">{{ $userInitials }}</span>
                        <span class="hidden max-w-40 pr-2 lg:block">
                            <span class="block truncate text-sm font-medium leading-5 text-gray-900">{{ auth()->user()->username }}</span>
                            <span class="block truncate text-xs leading-4 text-gray-500">{{ $userRoleLabel }}</span>
                        </span>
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
                                class="link-hapus w-full px-4 py-2 text-left text-sm">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>
    </nav>
</header>
