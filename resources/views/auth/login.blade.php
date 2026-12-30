<!DOCTYPE html>
<html lang="id" @class(['dark' => request()->cookie('theme') === 'dark'])>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Login | Alat Berat</title>
</head>

<body class="min-h-screen bg-teal-50">
    <x-loading-screen />
    <main class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="grid w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm lg:max-w-5xl lg:grid-cols-2">
            <div class="m-3 hidden min-h-150 flex-col justify-between overflow-hidden rounded-xl bg-teal-700 lg:flex">
                <div class="p-8 text-white">
                    <div class="flex items-center gap-3">
                        <x-icon name="logo" class="h-10 w-10 rounded-xl bg-white/15 p-2" />
                        <span class="text-lg font-semibold">Alat Berat</span>
                    </div>
                    <p class="mt-8 max-w-xs text-xl font-semibold leading-snug">
                        Kelola servis, work order, dan suku cadang di satu tempat.
                    </p>
                </div>
                <img src="{{ asset('images/login-bengkel.svg') }}" alt="" width="480" height="340" class="block w-full">
            </div>

            <div class="flex flex-col justify-center p-8 sm:p-10 lg:px-14">
                <div class="mb-8 text-center">
                    <x-icon name="logo" class="mx-auto mb-4 h-12 w-12 rounded-xl bg-teal-700 p-2 text-white lg:hidden" />
                    <h1 class="text-2xl font-semibold text-gray-900">Selamat datang</h1>
                    <p class="mt-2 text-sm text-gray-500">Masuk menggunakan akun admin atau accounting.</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" autocomplete="on" class="space-y-5"
                    data-login-form>
                    @csrf
                    <div>
                        <label for="username" class="mb-2 block text-sm font-medium text-gray-900">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required
                            autocomplete="username" autocapitalize="none" spellcheck="false"
                            placeholder="Masukkan username"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-gray-900">Password</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required
                                autocomplete="current-password" placeholder="Masukkan password"
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 pr-11 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                            <button type="button" data-toggle-password="password" aria-pressed="false"
                                aria-label="Tampilkan password"
                                class="link-success group absolute inset-y-0 right-0 flex items-center px-3">
                                <x-icon name="eye-off" class="h-5 w-5 group-aria-pressed:hidden" />
                                <x-icon name="eye" class="hidden h-5 w-5 group-aria-pressed:block" />
                            </button>
                        </div>
                    </div>
                    <label for="remember" class="flex items-center gap-2 text-sm text-gray-700">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                            class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                        Ingat saya
                    </label>
                    <button type="submit" class="btn w-full border-teal-700 bg-teal-700 text-white hover:bg-teal-800">
                        Masuk
                    </button>
                </form>
            </div>
        </div>
    </main>
    <x-toast-notifications />
</body>

</html>
