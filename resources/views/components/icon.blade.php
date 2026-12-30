@props(['name', 'class' => 'svg'])

@php
    $strokeIcons = ['edit', 'hapus', 'search', 'disable', 'enable', 'eye', 'eye-off', 'close', 'chevron-down', 'chevron-right', 'bell', 'moon', 'sun',
        'dashboard', 'master-data', 'users', 'drivers', 'vehicles', 'mechanics', 'items', 'transaksi', 'service-request', 'work-order', 'stock-return', 'approval', 'report', 'report-service', 'report-work-order', 'report-stock', 'user-setting', 'permission'];
    $viewBox = ['close' => '0 0 14 14'][$name] ?? '0 0 24 24';
@endphp

@if ($name === 'spinner')
    <svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" fill="none"
        viewBox="0 0 24 24" aria-hidden="true">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
    </svg>
@elseif (in_array($name, $strokeIcons, true))
    <svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" fill="none"
        viewBox="{{ $viewBox }}" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
        stroke-width="2" aria-hidden="true">
        @switch($name)
            @case('edit')
                <path d="M21.17 6.83a1 1 0 0 0-3.99-3.99L3.84 16.18a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z" />
                <path d="m15 5 4 4" />
            @break

            @case('hapus')
                <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            @break

            @case('search')
                <path
                    d="M16.102 17.162a8 8 0 1 1 1.06-1.06l4.618 4.618a.75.75 0 1 1-1.06 1.06zM17.5 11a6.5 6.5 0 1 0-13 0a6.5 6.5 0 0 0 13 0" />
            @break

            @case('enable')
                <circle cx="12" cy="12" r="10" />
                <path d="m9 12 2 2 4-4" />
            @break

            @case('eye')
                <path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7S2 12 2 12" />
                <circle cx="12" cy="12" r="3" />
            @break

            @case('eye-off')
                <path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7S2 12 2 12" />
                <circle cx="12" cy="12" r="3" />
                <path d="m4 4 16 16" />
            @break

            @case('disable')
                <circle cx="12" cy="12" r="10" />
                <path d="m4.9 4.9 14.2 14.2" />
            @break

            @case('close')
                <path d="m1 1 12 12M13 1 1 13" />
            @break

            @case('chevron-down')
                <path d="m19 9-7 7-7-7" />
            @break

            @case('chevron-right')
                <path d="m9 5 7 7-7 7" />
            @break

            @case('moon')
                <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8" />
            @break

            @case('sun')
                <path
                    d="M16 12a4 4 0 1 1-8 0a4 4 0 0 1 8 0M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
            @break

            @case('bell')
                <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0" />
            @break

            @case('dashboard')
                <rect x="3" y="3" width="7" height="9" rx="1" />
                <rect x="14" y="3" width="7" height="5" rx="1" />
                <rect x="14" y="12" width="7" height="9" rx="1" />
                <rect x="3" y="16" width="7" height="5" rx="1" />
            @break

            @case('master-data')
                <ellipse cx="12" cy="5" rx="9" ry="3" />
                <path d="M3 5v14a9 3 0 0 0 18 0V5" />
                <path d="M3 12a9 3 0 0 0 18 0" />
            @break

            @case('users')
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            @break

            @case('drivers')
                <rect x="2" y="5" width="20" height="14" rx="2" />
                <circle cx="8" cy="11" r="2" />
                <path d="M5.17 15a3 3 0 0 1 5.66 0M15 10h3M15 14h3" />
            @break

            @case('vehicles')
                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2M15 18H9" />
                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                <circle cx="17" cy="18" r="2" />
                <circle cx="7" cy="18" r="2" />
            @break

            @case('mechanics')
                <path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5" />
                <path d="M14 6a6 6 0 0 1 6 6v3M4 15v-3a6 6 0 0 1 6-6" />
                <rect x="2" y="15" width="20" height="4" rx="1" />
            @break

            @case('items')
                <path d="M12 20a8 8 0 1 0 0-16a8 8 0 0 0 0 16Z" />
                <path d="M12 14a2 2 0 1 0 0-4a2 2 0 0 0 0 4Z" />
                <path d="M12 2v2m0 18v-2m5 .66-1-1.73m-5-8.66L7 3.34m13.66 13.66-1.73-1M3.34 7l1.73 1M14 12h8M2 12h2m16.66-5-1.73 1M3.34 17l1.73-1M17 3.34l-1 1.73m-5 8.66-4 6.93" />
            @break

            @case('transaksi')
                <path d="M8 3 4 7l4 4M4 7h16M16 21l4-4-4-4M20 17H4" />
            @break

            @case('service-request')
                <rect x="8" y="2" width="8" height="4" rx="1" />
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                <path d="M9 14h6M12 17v-6" />
            @break

            @case('work-order')
                <rect x="8" y="2" width="8" height="4" rx="1" />
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                <path d="M12 11h4M12 16h4M8 11h.01M8 16h.01" />
            @break

            @case('stock-return')
                <path d="M9 14 4 9l5-5" />
                <path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11" />
            @break

            @case('approval')
                <rect x="8" y="2" width="8" height="4" rx="1" />
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                <path d="m9 14 2 2 4-4" />
            @break

            @case('report')
                <path d="M3 3v16a2 2 0 0 0 2 2h16" />
                <path d="M18 17V9M13 17V5M8 17v-3" />
            @break

            @case('report-service')
                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
                <path d="M14 2v4a2 2 0 0 0 2 2h4" />
                <path d="M10 9H8M16 13H8M16 17H8" />
            @break

            @case('report-work-order')
                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
                <path d="M14 2v4a2 2 0 0 0 2 2h4" />
                <path d="m9 15 2 2 4-4" />
            @break

            @case('report-stock')
                <path d="m3 16 4 4 4-4M7 20V4M21 8l-4-4-4 4M17 4v16" />
            @break

            @case('user-setting')
                <circle cx="9" cy="7" r="4" />
                <path d="M10 15H6a4 4 0 0 0-4 4v2" />
                <circle cx="18" cy="15" r="3" />
                <path d="m21.7 16.4-.9-.3m-5.6-2.2-.9-.3m2.3 5.1.3-.9m2.200-5.600.3-.9m.2 7.4-.4-1m-2.400-5.400-.4-1m-2.1 5.300 1-.4m5.400-2.400 1-.4" />
            @break

            @case('permission')
                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.500-1.200 6.24-2.72a1.170 1.170 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                <path d="m9 12 2 2 4-4" />
            @break
        @endswitch
    </svg>
@else
    <svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" fill="currentColor"
        viewBox="{{ $viewBox }}" aria-hidden="true">
        @switch($name)
            @case('logo')
                <path
                    d="M11 7.5a5.5 5.5 0 0 1 7.664-5.058a.75.75 0 0 1 .235 1.22L16.311 6.25l1.44 1.44l2.587-2.59a.75.75 0 0 1 1.22.236a5.5 5.5 0 0 1-6.344 7.512L6.902 21.16A2.871 2.871 0 1 1 2.84 17.1l8.311-8.312A5.5 5.5 0 0 1 11 7.5m5.5-4a4 4 0 0 0-3.794 5.27a.75.75 0 0 1-.181.768L3.902 18.16A1.371 1.371 0 0 0 5.84 20.1l8.624-8.625a.75.75 0 0 1 .768-.18a4 4 0 0 0 5.246-4.213l-1.845 1.844a1.25 1.25 0 0 1-1.767 0l-1.793-1.793a1.25 1.25 0 0 1 0-1.768l1.844-1.844A4 4 0 0 0 16.5 3.5" />
            @break

            @case('menu')
                <path
                    d="M3 17h18a1 1 0 0 1 .117 1.993L21 19H3a1 1 0 0 1-.117-1.993zh18zm0-6l18-.002a1 1 0 0 1 .117 1.993l-.117.007L3 13a1 1 0 0 1-.117-1.993zl18-.002zm0-6h18a1 1 0 0 1 .117 1.993L21 7H3a1 1 0 0 1-.117-1.993zh18z" />
            @break

            @case('arrow-left')
                <path
                    d="M10.733 19.79a.75.75 0 0 0 1.034-1.086L5.516 12.75H20.25a.75.75 0 0 0 0-1.5H5.516l6.251-5.955a.75.75 0 0 0-1.034-1.086l-7.42 7.067a1 1 0 0 0-.3.58a.8.8 0 0 0 .001.289a1 1 0 0 0 .3.579z" />
            @break
        @endswitch
    </svg>
@endif
