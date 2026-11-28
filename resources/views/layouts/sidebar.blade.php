<!-- Sidebar follows the Flowbite drawer pattern on mobile and stays visible on desktop. -->
<aside id="drawer-navigation"
    class="fixed left-0 top-0 z-50 h-screen w-64 -translate-x-full overflow-y-auto border-r border-gray-200 bg-white transition-transform md:translate-x-0"
    tabindex="-1" aria-labelledby="drawer-navigation-label">
    <h2 id="drawer-navigation-label" class="sr-only">Navigasi utama</h2>
    <button type="button" data-drawer-hide="drawer-navigation"
        class="absolute right-3 top-3 inline-flex items-center rounded-lg p-2 text-sm text-gray-500 hover:bg-gray-100 md:hidden"
        aria-controls="drawer-navigation" aria-label="Tutup menu navigasi">
        <x-icon name="close" class="h-5 w-5" />
    </button>
    <div class="flex h-16 items-center px-2">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 rtl:space-x-reverse">
            <x-icon name="logo" class="bg-teal-700 text-white rounded-base p-1 w-10 h-10" />
            <span class="self-center text-lg font-semibold whitespace-nowrap text-stone-900">Alat Berat</span>
        </a>
    </div>

    <div class="py-5 overflow-y-auto">
        <ul class="space-y-2 font-medium">
            @can('dashboard.view')
                <li>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-teal-700' : '' }}">
                        <x-icon name="dashboard" class="w-6 h-6" />
                        <span class="flex-1 ms-3 whitespace-nowrap">Dashboard</span>
                    </a>
                </li>
            @endcan
            @if (auth()->user()->can('drivers.view') ||
                    auth()->user()->can('vehicles.view') ||
                    auth()->user()->can('mechanics.view') ||
                    auth()->user()->can('items.view') ||
                    auth()->user()->can('users.view'))
                <li>
                    <button type="button"
                        class="flex items-center w-full justify-between px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group"
                        aria-controls="dropdown-master" data-collapse-toggle="dropdown-master">
                        <x-icon name="master-data" class="w-6 h-6" />
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Master Data</span>
                        <x-icon name="chevron-down" class="w-5 h-5" />
                    </button>
                    <ul id="dropdown-master" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('users.view'))
                                <a href="{{ route('users.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('users.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <x-icon name="users" class="w-5 h-5" />
                                    Pengguna
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('drivers.view'))
                                <a href="{{ route('drivers.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="drivers" class="w-5 h-5" />
                                    Sopir
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('vehicles.view'))
                                <a href="{{ route('vehicles.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="vehicles" class="w-5 h-5" />
                                    Kendaraan
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('mechanics.view'))
                                <a href="{{ route('mechanics.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="mechanics" class="w-5 h-5" />
                                    Mekanik
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('items.view'))
                                <a href="{{ route('items.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="items" class="w-5 h-5" />
                                    Suku Cadang
                                </a>
                            @endif
                        </li>
                    </ul>
                </li>
            @endif
            @if (auth()->user()->can('service-requests.view') ||
                    auth()->user()->can('work-orders.view') ||
                    auth()->user()->can('stock-movements.view') ||
                    auth()->user()->can('approvals.view'))
                <li>
                    <button type="button"
                        class="flex items-center w-full justify-between px-2 py-1 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group"
                        aria-controls="dropdown-transaksi" data-collapse-toggle="dropdown-transaksi">
                        <x-icon name="transaksi" class="w-6 h-6" />
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Transaksi</span>
                        <x-icon name="chevron-down" class="w-5 h-5" />
                    </button>
                    <ul id="dropdown-transaksi" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('service-requests.view'))
                                <a href="{{ route('pengajuan') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="service-request" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pengajuan Servis</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('work-orders.view'))
                                <a href="{{ route('work_orders.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('work_orders.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <x-icon name="work-order" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Work Order</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('stock-movements.view'))
                                <a href="{{ route('stock-returns.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('stock-returns.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <x-icon name="stock-return" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Retur Suku Cadang</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('approvals.view'))
                                <a href="{{ route('approvals.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('approvals.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <x-icon name="approval" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Approval Work Order</span>
                                </a>
                            @endif
                        </li>
                    </ul>
            @endif
            @can('reports.view')
                <li>
                    <button type="button"
                        class="flex items-center w-full justify-between px-2 py-1 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group"
                        aria-controls="dropdown-report" data-collapse-toggle="dropdown-report">
                        <x-icon name="report" class="w-6 h-6" />
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Report</span>
                        <x-icon name="chevron-down" class="w-5 h-5" />
                    </button>
                    <ul id="dropdown-report" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'service-requests') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="report-service" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pengajuan Servis</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'work-orders') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="report-work-order" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Work Order</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'stock-movements') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="report-stock" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pergerakan Suku Cadang</span>
                                </a>
                            @endif
                        </li>
                    </ul>
                </li>
            @endcan
            @can('roles.manage')
                <li>
                    <button type="button"
                        class="flex items-center w-full justify-between px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group"
                        aria-controls="dropdown-setting" data-collapse-toggle="dropdown-setting">
                        <x-icon name="user-setting" class="w-6 h-6" />
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">User Setting</span>
                        <x-icon name="chevron-down" class="w-5 h-5" />
                    </button>
                    <ul id="dropdown-setting" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('roles.manage'))
                                <a href="{{ route('permissions.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <x-icon name="permission" class="w-5 h-5" />
                                    <span class="flex-1 ms-3 whitespace-nowrap">Permission Matrix</span>
                                </a>
                            @endif
                        </li>
                    </ul>
                </li>
            @endcan
        </ul>
    </div>
</aside>
