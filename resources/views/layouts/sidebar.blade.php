<!-- Sidebar follows the Flowbite drawer pattern on mobile and stays visible on desktop. -->
<aside id="drawer-navigation"
    class="fixed left-0 top-0 z-50 h-screen w-64 -translate-x-full overflow-y-auto border-r border-gray-200 bg-white transition-transform md:translate-x-0"
    tabindex="-1" aria-labelledby="drawer-navigation-label">
    <h2 id="drawer-navigation-label" class="sr-only">Navigasi utama</h2>
    <button type="button" data-drawer-hide="drawer-navigation"
        class="absolute right-3 top-3 inline-flex items-center rounded-lg p-2 text-sm text-gray-500 hover:bg-gray-100 md:hidden"
        aria-controls="drawer-navigation" aria-label="Tutup menu navigasi">
        <svg class="h-5 w-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="m1 1 12 12M13 1 1 13" />
        </svg>
    </button>
    <div class="flex h-16 items-center px-2">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 rtl:space-x-reverse">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                class="bg-teal-700 text-white rounded-base p-1 w-10 h-10">
                <path fill="currentColor"
                    d="M11 7.5a5.5 5.5 0 0 1 7.664-5.058a.75.75 0 0 1 .235 1.22L16.311 6.25l1.44 1.44l2.587-2.59a.75.75 0 0 1 1.22.236a5.5 5.5 0 0 1-6.344 7.512L6.902 21.16A2.871 2.871 0 1 1 2.84 17.1l8.311-8.312A5.5 5.5 0 0 1 11 7.5m5.5-4a4 4 0 0 0-3.794 5.27a.75.75 0 0 1-.181.768L3.902 18.16A1.371 1.371 0 0 0 5.84 20.1l8.624-8.625a.75.75 0 0 1 .768-.18a4 4 0 0 0 5.246-4.213l-1.845 1.844a1.25 1.25 0 0 1-1.767 0l-1.793-1.793a1.25 1.25 0 0 1 0-1.768l1.844-1.844A4 4 0 0 0 16.5 3.5" />
            </svg>
            <span class="self-center text-lg font-semibold whitespace-nowrap text-stone-900">Workshop</span>
        </a>
    </div>

    <div class="py-5 overflow-y-auto">
        <ul class="space-y-2 font-medium">
            @can('dashboard.view')
                <li>
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-teal-700' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="currentColor"
                                d="M13.25 3a2.25 2.25 0 0 1 2.25 2.25V7h3.25A2.25 2.25 0 0 1 21 9.25v11a.75.75 0 0 1-.75.75H3.75a.75.75 0 0 1-.75-.75v-8A2.25 2.25 0 0 1 5.25 10H8.5V5.25A2.25 2.25 0 0 1 10.75 3zm-8 8.5a.75.75 0 0 0-.75.75v7.25h4v-8zm5.5-7a.75.75 0 0 0-.75.75V19.5h4V5.25a.75.75 0 0 0-.75-.75zm4.75 15h4V9.25a.75.75 0 0 0-.75-.75H15.5z" />
                        </svg>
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
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="currentColor"
                                d="M7 6a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1zm1.5 1.5h7v-1h-7zM4 4.5A2.5 2.5 0 0 1 6.5 2H18a2.5 2.5 0 0 1 2.5 2.5v6.799a9 9 0 0 0-.845-.172q-.32-.05-.655-.082V4.5a1 1 0 0 0-1-1H6.5a1 1 0 0 0-1 1V18H12v1.5H5.5a1 1 0 0 0 1 1H12c0 .576.216 1.084.534 1.5H6.5A2.5 2.5 0 0 1 4 19.5zm15.5 7.614a7.7 7.7 0 0 1 1.5.386c1.214.456 2 1.182 2 2s-.786 1.544-2 2a7.7 7.7 0 0 1-1.5.386A10 10 0 0 1 18 17c-2.761 0-5-1.12-5-2.5s2.239-2.5 5-2.5c.523 0 1.026.04 1.5.114m0 5.782a9 9 0 0 0 1.5-.338q.527-.169.983-.396a5 5 0 0 0 1.017-.67V20.5c0 1.38-2.239 2.5-5 2.5c-2.05 0-3.812-.617-4.584-1.5c-.268-.306-.416-.644-.416-1v-4.008c.31.27.663.493 1.017.67c1.071.536 2.48.838 3.983.838c.514 0 1.017-.035 1.5-.104" />
                        </svg>
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Master Data</span>
                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <ul id="dropdown-master" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('users.view'))
                                <a href="{{ route('users.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('users.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="m11.91 13.999l7.843.001a2.25 2.25 0 0 1 2.25 2.25v.905A3.75 3.75 0 0 1 20.696 20C19.13 21.345 16.89 22.002 14 22.002h-.179a1.76 1.76 0 0 0 .026-1.502l.153.002c2.56 0 4.458-.556 5.719-1.639a2.25 2.25 0 0 0 .784-1.707v-.905a.75.75 0 0 0-.75-.75h-7.776A5.6 5.6 0 0 0 11.91 14M6.5 10.5a4.5 4.5 0 0 1 3.46 7.377l2.823 2.814a.75.75 0 0 1-.975 1.134l-.085-.072l-2.903-2.896A4.5 4.5 0 1 1 6.5 10.5m0 1.5a3 3 0 1 0 0 6a3 3 0 0 0 0-6M14 2.005a5 5 0 1 1 0 10a5 5 0 0 1 0-10m0 1.5a3.5 3.5 0 1 0 0 7a3.5 3.5 0 0 0 0-7" />
                                    </svg>
                                    Pengguna
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('drivers.view'))
                                <a href="{{ route('drivers.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M12 4.5A1.75 1.75 0 1 0 12 8a1.75 1.75 0 0 0 0-3.5M8.75 6.25a3.25 3.25 0 1 1 6.5 0a3.25 3.25 0 0 1-6.5 0M5 6.5a1.5 1.5 0 1 0 0 3a1.5 1.5 0 0 0 0-3M2 8a3 3 0 1 1 6 0a3 3 0 0 1-6 0m15.5 0a1.5 1.5 0 1 1 3 0a1.5 1.5 0 0 1-3 0M19 5a3 3 0 1 0 0 6a3 3 0 0 0 0-6M7.5 12.75c0-.966.784-1.75 1.75-1.75h5.5c.966 0 1.75.784 1.75 1.75v3.75a4.5 4.5 0 1 1-9 0zm1.75-.25a.25.25 0 0 0-.25.25v3.75a3 3 0 1 0 6 0v-3.75a.25.25 0 0 0-.25-.25zm-2.64-.522q-.109.369-.11.772v.81l-2.814.754a.25.25 0 0 0-.177.306l.712 2.657a3 3 0 0 0 3.161 2.212c.315.486.705.919 1.153 1.282a4.5 4.5 0 0 1-5.763-3.107l-.712-2.656a1.75 1.75 0 0 1 1.237-2.143zm8.855 8.793q.125.042.253.076a4.5 4.5 0 0 0 5.511-3.182l.712-2.656a1.75 1.75 0 0 0-1.237-2.144l-3.314-.888q.109.37.11.773v.81l2.816.754a.25.25 0 0 1 .176.306l-.712 2.657a3 3 0 0 1-3.162 2.212a5.5 5.5 0 0 1-1.153 1.282" />
                                    </svg>
                                    Sopir
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('vehicles.view'))
                                <a href="{{ route('vehicles.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M4.25 3A2.25 2.25 0 0 0 2 5.25v12a2.25 2.25 0 0 0 2.04 2.24a3 3 0 0 0 5.919.01h2.082a3 3 0 0 0 5.918 0h1.791A2.25 2.25 0 0 0 22 17.25v-5.413a2.25 2.25 0 0 0-.217-.963l-1.699-3.587A2.25 2.25 0 0 0 18.051 6H16.5v-.75A2.25 2.25 0 0 0 14.25 3zm13.58 15a3 3 0 0 0-1.33-1.599V12.5h4v3h-1.25a.75.75 0 1 0 0 1.5h1.25v.25a.75.75 0 0 1-.75.75zM15 16a3 3 0 0 0-2.83 2H9.83a3.001 3.001 0 0 0-5.658-.004a.75.75 0 0 1-.672-.746v-12a.75.75 0 0 1 .75-.75h10a.75.75 0 0 1 .75.75zm1.5-8.5h1.55a.75.75 0 0 1 .679.429L20.183 11H16.5zM7 20.5a1.5 1.5 0 1 1 0-3a1.5 1.5 0 0 1 0 3m9.5-1.5a1.5 1.5 0 1 1-3 0a1.5 1.5 0 0 1 3 0" />
                                    </svg>
                                    Kendaraan
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('mechanics.view'))
                                <a href="{{ route('mechanics.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20">
                                        <path fill="currentColor"
                                            d="M6.75 3.5a2.25 2.25 0 1 0 0 4.5a2.25 2.25 0 0 0 0-4.5M3.5 5.75a3.25 3.25 0 1 1 6.5 0a3.25 3.25 0 0 1-6.5 0M14.5 9a2.5 2.5 0 1 1 0-5a2.5 2.5 0 0 1 0 5m-3.26 1.43A2 2 0 0 0 10 10H3.5a2 2 0 0 0-2 2v.084a2 2 0 0 0 .012.175a3.95 3.95 0 0 0 .67 1.806C2.883 15.08 4.237 16 6.75 16c.887 0 1.63-.115 2.25-.307v-1.059c-.564.221-1.297.366-2.25.366c-2.237 0-3.258-.799-3.745-1.503a2.95 2.95 0 0 1-.498-1.336l-.006-.083l-.001-.017V12a1 1 0 0 1 1-1H10c.212 0 .409.066.57.178q.226-.09.472-.136q.06-.323.198-.611M14.5 5a1.5 1.5 0 1 0 0 3a1.5 1.5 0 0 0 0-3M12 12v-.5a1.5 1.5 0 0 1 1.5-1.5h2a1.5 1.5 0 0 1 1.5 1.5v.5h.5a1.5 1.5 0 0 1 1.5 1.5V15h-2v-.5a.5.5 0 0 0-1 0v.5h-3v-.5a.5.5 0 0 0-1 0v.5h-2v-1.5a1.5 1.5 0 0 1 1.5-1.5zm1-.5v.5h3v-.5a.5.5 0 0 0-.5-.5h-2a.5.5 0 0 0-.5.5m4 4.5h2v1.5a1.5 1.5 0 0 1-1.5 1.5h-6a1.5 1.5 0 0 1-1.5-1.5V16h2v.5a.5.5 0 0 0 1 0V16h3v.5a.5.5 0 0 0 1 0z" />
                                    </svg>
                                    Mekanik
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('items.view'))
                                <a href="{{ route('items.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 gap-3 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M7 6.253V7H4.25A2.25 2.25 0 0 0 2 9.25v8.497a2.25 2.25 0 0 0 2.25 2.25h15.5a2.25 2.25 0 0 0 2.25-2.25V9.25A2.25 2.25 0 0 0 19.75 7H17v-.747a2.25 2.25 0 0 0-2.25-2.25h-5.5A2.25 2.25 0 0 0 7 6.253m2.25-.75h5.5a.75.75 0 0 1 .75.75V7h-7v-.747a.75.75 0 0 1 .75-.75m-2.25 3h1.5V8.5h7v.003H17V8.5h2.75a.75.75 0 0 1 .75.75v2.25h-3v-.75a.75.75 0 0 0-1.5 0v.75H8v-.75a.75.75 0 0 0-1.5 0v.75h-3V9.25a.75.75 0 0 1 .75-.75H7zM16 13v1.25a.75.75 0 0 0 1.5 0V13h3v4.747a.75.75 0 0 1-.75.75H4.25a.75.75 0 0 1-.75-.75V13h3v1.25a.75.75 0 0 0 1.5 0V13z" />
                                    </svg>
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
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="currentColor"
                                d="M3 3.75A.75.75 0 0 1 3.75 3h16.5a.75.75 0 0 1 0 1.5h-1.042l2.737 6.717A.8.8 0 0 1 22 11.5a3.5 3.5 0 1 1-7 0a.8.8 0 0 1 .055-.283L17.792 4.5H12.75v12h4a2.25 2.25 0 0 1 0 4.5H7.253a2.25 2.25 0 0 1 0-4.5h3.997v-12H6.208l2.737 6.717A.8.8 0 0 1 9 11.5a3.5 3.5 0 1 1-7 0a.8.8 0 0 1 .055-.283L4.792 4.5H3.75A.75.75 0 0 1 3 3.75m3.503 15c0 .414.336.75.75.75h9.497a.75.75 0 0 0 0-1.5H7.253a.75.75 0 0 0-.75.75m.852-6.5h-3.71a2 2 0 0 0 3.71 0m-.22-1.5L5.5 6.738L3.865 10.75zM18.5 13.5a2 2 0 0 0 1.855-1.25h-3.71A2 2 0 0 0 18.5 13.5m-1.635-2.75h3.27L18.5 6.738z" />
                        </svg>
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Transaksi</span>
                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <ul id="dropdown-transaksi" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('service-requests.view'))
                                <a href="{{ route('pengajuan') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M3 6.25A3.25 3.25 0 0 1 6.25 3h11.5A3.25 3.25 0 0 1 21 6.25v5.658a1.4 1.4 0 0 0-.988-.791a5 5 0 0 0-.512-.085V8.5h-15v9.25c0 .966.784 1.75 1.75 1.75h5.676l-.186.186A2.5 2.5 0 0 0 11.044 21H6.25A3.25 3.25 0 0 1 3 17.75zm16.5 0a1.75 1.75 0 0 0-1.75-1.75H6.25A1.75 1.75 0 0 0 4.5 6.25V7h15zM12.075 21a1.5 1.5 0 0 1 .372-.607l2.73-2.73a4.074 4.074 0 0 1 4.622-5.57a.414.414 0 0 1 .332.417a.5.5 0 0 1-.147.346l-1.905 1.904a1.527 1.527 0 0 0 2.16 2.16l1.905-1.904c.255-.255.685-.168.762.185a4.075 4.075 0 0 1-5.57 4.622l-2.729 2.73A1.527 1.527 0 0 1 12.075 21m5.499 0h.146l-.116-.03z" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pengajuan Servis</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('work-orders.view'))
                                <a href="{{ route('work_orders.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('work_orders.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M16.25 2a.75.75 0 0 0-.67.415l-1 2a.75.75 0 0 0 .019.707L15.5 6.7V12h-.75a.75.75 0 0 0-.75.75v5.75a3.5 3.5 0 1 0 7 0v-5.75a.75.75 0 0 0-.75-.75h-.75V6.7l.901-1.578a.75.75 0 0 0 .02-.707l-1-2A.75.75 0 0 0 18.75 2zM18 12h-1V6.5a.75.75 0 0 0-.099-.372l-.8-1.402l.613-1.226h1.573l.613 1.226l-.801 1.402A.75.75 0 0 0 18 6.5zm-2.5 6.5V16h4v2.5a2 2 0 1 1-4 0m4-4h-4v-1h4zM9.526 2.136a.75.75 0 0 0-1.026.697V6.5a1 1 0 0 1-2 0V2.833a.75.75 0 0 0-1.027-.697a5.502 5.502 0 0 0-.509 9.996v7.332a2.536 2.536 0 0 0 5.072 0v-7.332a5.502 5.502 0 0 0-.51-9.996M10 6.5V4.127a4.002 4.002 0 0 1-.996 6.831a.75.75 0 0 0-.468.695v7.811a1.036 1.036 0 0 1-2.072 0v-7.811a.75.75 0 0 0-.468-.695A4.002 4.002 0 0 1 5 4.128V6.5a2.5 2.5 0 1 0 5 0" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Work Order</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('stock-movements.view'))
                                <a href="{{ route('stock-returns.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('stock-returns.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M12 3a9 9 0 0 1 4.977 16.5h1.773a.75.75 0 0 1 .102 1.493L18.75 21h-4a.75.75 0 0 1-.743-.648L14 20.25v-4a.75.75 0 0 1 1.493-.102l.007.102l.001 2.385A7.501 7.501 0 0 0 12 4.5A7.5 7.5 0 0 0 4.5 12A.75.75 0 0 1 3 12a9 9 0 0 1 9-9m0 6.25a2.75 2.75 0 1 1 0 5.5a2.75 2.75 0 0 1 0-5.5m0 1.5a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 0 0 0-2.5" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Retur Suku Cadang</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('approvals.view'))
                                <a href="{{ route('approvals.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group {{ request()->routeIs('approvals.*') ? 'bg-teal-50 text-teal-700' : '' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5"
                                        viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M11.78 1.72a.75.75 0 1 0-1.06 1.06L11.94 4a9 9 0 1 0 9.023 9.82a.75.75 0 0 0-1.494-.135A7.5 7.5 0 1 1 11.94 5.5l-1.22 1.22a.75.75 0 0 0 1.061 1.06l2.5-2.5a.75.75 0 0 0 0-1.06zm4.004 8.5a.75.75 0 0 1 0 1.06l-4.504 4.504a.75.75 0 0 1-1.06 0l-2-2a.75.75 0 0 1 1.06-1.06l1.47 1.469l3.973-3.973a.75.75 0 0 1 1.06 0" />
                                    </svg>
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
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="currentColor"
                                d="M5.25 3A3.25 3.25 0 0 0 2 6.25v11.5A3.25 3.25 0 0 0 5.25 21H17v-.022a5.48 5.48 0 0 1-4.275-1.478H5.25a1.75 1.75 0 0 1-1.75-1.75V9.5h4.629a2.25 2.25 0 0 0 1.59-.659L11.562 7h7.189c.966 0 1.75.784 1.75 1.75v2.975A5.48 5.48 0 0 1 21.978 15H22V8.75a3.25 3.25 0 0 0-3.25-3.25h-7.19L9.72 3.659A2.25 2.25 0 0 0 8.129 3zM3.5 8V6.25c0-.966.784-1.75 1.75-1.75h2.879a.75.75 0 0 1 .53.22l1.53 1.53l-1.53 1.53a.75.75 0 0 1-.53.22zm13 12a4.5 4.5 0 0 0 2.607-.832l2.613 2.612a.75.75 0 1 0 1.06-1.06l-2.612-2.613A4.5 4.5 0 1 0 16.5 20m0-1.5a3 3 0 1 1 0-6a3 3 0 0 1 0 6" />
                        </svg>
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Report</span>
                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <ul id="dropdown-report" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'stock-movements') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M10 12.25a.75.75 0 0 1 .75-.75h5.5a.75.75 0 0 1 0 1.5h-5.5a.763.763 0 0 1-.75-.75M12 16v-.75c0-.258-.04-.511-.115-.75h4.365a.75.75 0 0 1 0 1.5zm0 3v-1.5h4.25a.75.75 0 0 1 0 1.5zm-6.5-7.95q-.32.066-.618.214l-.882.44V4a2 2 0 0 1 2-2h6.172c.515 0 1.047.22 1.413.586l5.829 5.828A2 2 0 0 1 20 9.828V20a2 2 0 0 1-2 2h-7.404l.022-.011a2.5 2.5 0 0 0 1.268-1.489H18a.5.5 0 0 0 .5-.5V10H14a2 2 0 0 1-2-2V3.5H6a.5.5 0 0 0-.5.5zM17.378 8.5L13.5 4.621V8a.5.5 0 0 0 .5.5zm-7.207 5.408l-3.5-1.75a1.5 1.5 0 0 0-1.342 0l-3.5 1.75A1.5 1.5 0 0 0 1 15.25v4.503a1.5 1.5 0 0 0 .83 1.342l3.5 1.75a1.5 1.5 0 0 0 1.34 0l3.5-1.75a1.5 1.5 0 0 0 .83-1.342V15.25a1.5 1.5 0 0 0-.83-1.342m-7.618 1.368a.5.5 0 0 1 .67-.223L6 16.44l2.776-1.388a.5.5 0 1 1 .448.894L6.5 17.31v3.19a.5.5 0 1 1-1 0v-3.19l-2.724-1.363a.5.5 0 0 1-.223-.67" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pergerakan Suku Cadang</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'service-requests') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M18 20.5h-5.013a2.37 2.37 0 0 1-.756 1.5H18a2 2 0 0 0 2-2V9.828a2 2 0 0 0-.586-1.414l-5.829-5.828A2.05 2.05 0 0 0 12.172 2H6a2 2 0 0 0-2 2v7h1.5V4a.5.5 0 0 1 .5-.5h6V8a2 2 0 0 0 2 2h4.5v10a.5.5 0 0 1-.5.5m-.622-12H14a.5.5 0 0 1-.5-.5V4.621zM13 17.5V19h2.25A1.75 1.75 0 0 0 17 17.25v-4a1.75 1.75 0 0 0-1.75-1.75H9.18c.466.34.814.83.973 1.399a2.38 2.38 0 0 1 1.347.884V13h3.75a.25.25 0 0 1 .25.25v1.25h-3.599l.75 1.5H15.5v1.25a.25.25 0 0 1-.25.25zM2.604 12C1.718 12 1 12.718 1 13.604v6.417c0 .65.387 1.21.944 1.462a1.834 1.834 0 0 0 3.582.142h1.032a1.834 1.834 0 0 0 3.55 0h.517c.76 0 1.375-.616 1.375-1.375v-2.992c0-.213-.05-.424-.145-.615l-1.025-2.05a1.38 1.38 0 0 0-1.23-.76h-.35v-.229c0-.886-.718-1.604-1.604-1.604zm6.646 4.583V14.75h.35c.174 0 .332.098.41.253l.79 1.58zm-6.417 4.584a.917.917 0 1 1 1.834 0a.917.917 0 0 1-1.834 0m5.5.916a.917.917 0 1 1 0-1.833a.917.917 0 0 1 0 1.833" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Pengajuan Servis</span>
                                </a>
                            @endif
                        </li>
                        <li>
                            @if (auth()->user()->can('reports.view'))
                                <a href="{{ route('reports.show', 'work-orders') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M5.5 4.25a.75.75 0 0 1 .75-.75H12V8a2 2 0 0 0 2 2h4.5v9.75a.75.75 0 0 1-.75.75H13V22h4.75A2.25 2.25 0 0 0 20 19.75V9.664c0-.464-.184-.909-.513-1.237l-5.914-5.914A1.75 1.75 0 0 0 12.336 2H6.25A2.25 2.25 0 0 0 4 4.25v8.018c.294-.17.636-.268 1-.268h.5zM17.44 8.5H14a.5.5 0 0 1-.5-.5V4.56zM4 16v-1.5A1.5 1.5 0 0 1 5.5 13h2A1.5 1.5 0 0 1 9 14.5V16h1.5a1.5 1.5 0 0 1 1.5 1.5V19H9v-.5a.5.5 0 0 0-1 0v.5H5v-.5a.5.5 0 0 0-1 0v.5H1v-1.5A1.5 1.5 0 0 1 2.5 16zm1-1.5V16h3v-1.5a.5.5 0 0 0-.5-.5h-2a.5.5 0 0 0-.5.5M9 20h3v1.5a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 1 21.5V20h3v.5a.5.5 0 0 0 1 0V20h3v.5a.5.5 0 0 0 1 0z" />
                                    </svg>
                                    <span class="flex-1 ms-3 whitespace-nowrap">Work Order</span>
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
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="currentColor"
                                d="M17.996 13q.252 0 .498.024c.298.03.528.263.59.555l.267 1.243a.56.56 0 0 0 .718.415l1.21-.391a.69.69 0 0 1 .774.233q.29.403.498.86a.69.69 0 0 1-.185.788l-.944.853a.56.56 0 0 0 0 .83l.947.855c.222.2.308.515.186.788a5 5 0 0 1-.495.86a.69.69 0 0 1-.776.233l-1.215-.393a.56.56 0 0 0-.718.415l-.268 1.252a.69.69 0 0 1-.59.556a5 5 0 0 1-.99 0a.69.69 0 0 1-.59-.555l-.268-1.253a.56.56 0 0 0-.718-.415l-1.219.393a.69.69 0 0 1-.775-.234a5 5 0 0 1-.495-.856a.69.69 0 0 1 .186-.788l.95-.858a.56.56 0 0 0 0-.83l-.947-.855a.69.69 0 0 1-.185-.79q.208-.455.497-.858a.69.69 0 0 1 .775-.232l1.213.392a.56.56 0 0 0 .718-.415l.266-1.243a.69.69 0 0 1 .59-.555q.245-.024.495-.024m.001 3.5a1.5 1.5 0 1 0 0 3a1.5 1.5 0 0 0 0-3M9.007 1.498q.51.001 1 .067l.323.051l.11.029a.75.75 0 0 1 .493.56l.365 1.781l.02.075a.69.69 0 0 0 .877.443l1.728-.576l.11-.029a.75.75 0 0 1 .7.255a7.5 7.5 0 0 1 1.332 2.302a.75.75 0 0 1-.208.815l-1.365 1.211a.692.692 0 0 0 0 1.036l1.363 1.209c.23.203.313.527.208.816a7.5 7.5 0 0 1-1.334 2.302a.75.75 0 0 1-.81.226l-1.724-.575a.69.69 0 0 0-.878.444l-.02.074l-.364 1.777a.75.75 0 0 1-.602.588c-.427.076-.87.119-1.323.119a7.5 7.5 0 0 1-1.34-.121a.75.75 0 0 1-.6-.588l-.363-1.775a.692.692 0 0 0-.897-.518l-1.716.571a.75.75 0 0 1-.81-.227a7.5 7.5 0 0 1-1.335-2.307a.75.75 0 0 1 .21-.815l1.355-1.2a.692.692 0 0 0 0-1.036L2.155 7.28a.75.75 0 0 1-.209-.814A7.5 7.5 0 0 1 3.28 4.158l.08-.08a.75.75 0 0 1 .73-.147l1.719.573a.692.692 0 0 0 .897-.518l.363-1.78l.03-.11a.75.75 0 0 1 .572-.478a7.5 7.5 0 0 1 1.338-.12m0 1.5q-.291 0-.576.028l-.257 1.261a2.192 2.192 0 0 1-2.841 1.64l-1.216-.406q-.33.465-.57.989l.959.85a2.193 2.193 0 0 1 0 3.28l-.958.848q.24.523.572.988l1.213-.404a2.192 2.192 0 0 1 2.84 1.64l.257 1.256q.285.029.578.03q.284 0 .563-.028l.258-1.257l.062-.236a2.193 2.193 0 0 1 2.779-1.405l1.222.408q.33-.463.57-.984l-.965-.855a2.193 2.193 0 0 1-.001-3.282l.967-.858a6 6 0 0 0-.57-.983l-1.223.409a2.19 2.19 0 0 1-2.78-1.405l-.061-.235l-.259-1.262a6 6 0 0 0-.562-.027M9 6.248a2.75 2.75 0 1 1 0 5.5a2.75 2.75 0 0 1 0-5.5m0 1.5a1.25 1.25 0 1 0 0 2.5a1.25 1.25 0 0 0 0-2.5" />
                        </svg>
                        <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">User Setting</span>
                        <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <ul id="dropdown-setting" class="hidden py-2 space-y-2">
                        <li>
                            @if (auth()->user()->can('roles.manage'))
                                <a href="{{ route('permissions.index') }}"
                                    class="flex items-center pl-4 px-2 py-1.5 text-stone-900 rounded-base hover:bg-teal-50 hover:text-teal-700 group">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                                        <path fill="currentColor"
                                            d="M6.25 3A3.25 3.25 0 0 0 3 6.25v11.5A3.25 3.25 0 0 0 6.25 21h6.922A3.7 3.7 0 0 1 13 19.875v-.103q0-.137.013-.272H6.25a1.75 1.75 0 0 1-1.75-1.75V6.25c0-.966.784-1.75 1.75-1.75h11.5c.966 0 1.75.784 1.75 1.75v4.895a3.5 3.5 0 0 1 1.5.906V6.25A3.25 3.25 0 0 0 17.75 3zm11.03 6.28a.75.75 0 1 0-1.06-1.06l-6.223 6.216L7.78 12.22a.75.75 0 0 0-1.06 1.06l2.745 2.746a.75.75 0 0 0 1.06 0zM21 14.5a2.5 2.5 0 1 1-5 0a2.5 2.5 0 0 1 5 0m2 5.375C23 21.431 21.714 23 18.5 23S14 21.437 14 19.875v-.103c0-.98.794-1.772 1.773-1.772h5.454c.98 0 1.773.793 1.773 1.772z" />
                                    </svg>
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
