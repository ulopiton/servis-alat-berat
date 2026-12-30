<!DOCTYPE html>
<html lang="en" @class(['dark' => request()->cookie('theme') === 'dark'])>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title')</title>
</head>

<body class="min-h-screen">
    <div class="min-h-screen flex flex-col">
        @include('layouts.navhead')
        @include('layouts.sidebar')
        <main class="flex flex-1 flex-col pt-16 md:ml-64">
            <div data-page-content class="flex flex-1 flex-col">
                @yield('content')
            </div>
            <x-page-skeleton />
        </main>

        <footer class="md:ml-64">
            @include('layouts.footer')
        </footer>
        @stack('scripts')
    </div>

    <x-toast-notifications />
    <x-confirm-dialog />

</body>


</html>
