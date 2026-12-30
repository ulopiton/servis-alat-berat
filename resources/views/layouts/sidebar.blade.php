@php
    $item = fn(string $label, string $icon, string $url, string $permission, bool $active) => (object) compact('label', 'icon', 'url', 'permission', 'active');
    $isReport = fn(string $report) => request()->routeIs('reports.*') && request()->route('report') === $report;

    $menuGroups = [
        ['id' => 'dropdown-master', 'label' => 'Master Data', 'icon' => 'master-data', 'items' => [
            $item('Pengguna', 'users', route('users.index'), 'users.view', request()->routeIs('users.*')),
            $item('Sopir', 'drivers', route('drivers.index'), 'drivers.view', request()->routeIs('drivers.*')),
            $item('Kendaraan', 'vehicles', route('vehicles.index'), 'vehicles.view', request()->routeIs('vehicles.*')),
            $item('Mekanik', 'mechanics', route('mechanics.index'), 'mechanics.view', request()->routeIs('mechanics.*')),
            $item('Suku Cadang', 'items', route('items.index'), 'items.view', request()->routeIs('items.*')),
        ]],
        ['id' => 'dropdown-transaksi', 'label' => 'Transaksi', 'icon' => 'transaksi', 'items' => [
            $item('Pengajuan Servis', 'service-request', route('pengajuan'), 'service-requests.view', request()->routeIs('pengajuan', 'pengajuan.*')),
            $item('Work Order', 'work-order', route('work_orders.index'), 'work-orders.view', request()->routeIs('work_orders.*')),
            $item('Retur Suku Cadang', 'stock-return', route('stock-returns.index'), 'stock-movements.view', request()->routeIs('stock-returns.*')),
            $item('Approval Work Order', 'approval', route('approvals.index'), 'approvals.view', request()->routeIs('approvals.*')),
        ]],
        ['id' => 'dropdown-report', 'label' => 'Report', 'icon' => 'report', 'items' => [
            $item('Pengajuan Servis', 'report-service', route('reports.show', 'service-requests'), 'reports.view', $isReport('service-requests')),
            $item('Work Order', 'report-work-order', route('reports.show', 'work-orders'), 'reports.view', $isReport('work-orders')),
            $item('Pergerakan Suku Cadang', 'report-stock', route('reports.show', 'stock-movements'), 'reports.view', $isReport('stock-movements')),
        ]],
        ['id' => 'dropdown-setting', 'label' => 'User Setting', 'icon' => 'user-setting', 'items' => [
            $item('Permission Matrix', 'permission', route('permissions.index'), 'roles.manage', request()->routeIs('permissions.*')),
        ]],
    ];

    $dashboardActive = request()->routeIs('home', 'dashboard');
    $rowClass = 'flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors';
    $idleClass = 'text-gray-700 hover:bg-gray-100 hover:text-gray-900';
    $activeClass = 'bg-teal-50 text-teal-700';
@endphp
<!-- Sidebar follows the Flowbite drawer pattern on mobile and stays visible on desktop. -->
<aside id="drawer-navigation"
    class="fixed left-0 top-0 z-50 flex h-dvh w-64 -translate-x-full flex-col border-r border-gray-200 bg-white transition-transform md:translate-x-0"
    tabindex="-1" aria-labelledby="drawer-navigation-label">
    <h2 id="drawer-navigation-label" class="sr-only">Navigasi utama</h2>
    <div class="box-content flex h-16 shrink-0 items-center justify-between border-b border-gray-200 px-4">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <x-icon name="logo" class="h-9 w-9 rounded-lg bg-teal-700 p-1.5 text-white" />
            <span class="whitespace-nowrap text-base font-semibold text-gray-900">Alat Berat</span>
        </a>
        <button type="button" data-drawer-hide="drawer-navigation"
            class="inline-flex items-center rounded-lg p-2 text-gray-500 hover:bg-gray-100 md:hidden"
            aria-controls="drawer-navigation" aria-label="Tutup menu navigasi">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    </div>

    <nav aria-label="Menu utama" class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-1">
            @can('dashboard.view')
                <li>
                    <a href="{{ route('dashboard') }}" @if ($dashboardActive) aria-current="page" @endif
                        class="{{ $rowClass }} {{ $dashboardActive ? $activeClass : $idleClass }}">
                        <x-icon name="dashboard" class="h-5 w-5 shrink-0" />
                        Dashboard
                    </a>
                </li>
            @endcan
            @foreach ($menuGroups as $group)
                @php
                    $visibleItems = collect($group['items'])->filter(fn($link) => auth()->user()->can($link->permission));
                    $groupOpen = $visibleItems->contains('active', true);
                @endphp
                @continue($visibleItems->isEmpty())
                <li>
                    <button type="button" class="{{ $rowClass }} {{ $idleClass }} group"
                        aria-expanded="{{ $groupOpen ? 'true' : 'false' }}" aria-controls="{{ $group['id'] }}"
                        data-collapse-toggle="{{ $group['id'] }}">
                        <x-icon :name="$group['icon']" class="h-5 w-5 shrink-0" />
                        <span class="flex-1 text-left">{{ $group['label'] }}</span>
                        <x-icon name="chevron-down"
                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform group-aria-expanded:rotate-180" />
                    </button>
                    <ul id="{{ $group['id'] }}" @class(['ml-5 mt-1 space-y-1 border-l border-gray-200 pl-2', 'hidden' => !$groupOpen])>
                        @foreach ($visibleItems as $link)
                            <li>
                                <a href="{{ $link->url }}" @if ($link->active) aria-current="page" @endif
                                    class="{{ $rowClass }} {{ $link->active ? $activeClass : $idleClass }}">
                                    <x-icon :name="$link->icon" class="h-5 w-5 shrink-0" />
                                    {{ $link->label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </nav>
</aside>
