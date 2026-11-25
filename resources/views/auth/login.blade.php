<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Login | Alat Berat</title>
</head>

<body class="min-h-screen bg-gray-100">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
            <div class="mb-8 text-center">
                <div
                    class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-teal-600 text-xl font-bold text-white">
                    AB
                </div>
                <h1 class="text-2xl font-semibold text-gray-900">Masuk ke Alat Berat</h1>
                <p class="mt-2 text-sm text-gray-500">Masuk menggunakan akun admin atau accounting.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('status'))
                <div role="status" class="mb-5 rounded-lg bg-teal-50 p-3 text-sm text-teal-700">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" autocomplete="on" class="space-y-5">
                @csrf
                <div>
                    <label for="username" class="mb-2 block text-sm font-medium text-gray-900">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required
                        autocomplete="username" autocapitalize="none" spellcheck="false"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-gray-900">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <label for="remember" class="flex items-center gap-2 text-sm text-gray-700">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                        class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                    Ingat saya
                </label>
                <button type="submit"
                    class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-4 focus:ring-teal-200">
                    Masuk
                </button>
            </form>

            @if ($setupAvailable)
                <p class="mt-6 text-center text-sm text-gray-500">
                    Belum ada akun ?
                    <a href="{{ route('setup') }}" class="font-medium text-teal-700 hover:underline">Buat Super Admin pertama</a>
                </p>
            @endif
        </div>
    </main>
</body>

</html>
