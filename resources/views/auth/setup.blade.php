<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Buat Super Admin Pertama | Alat Berat</title>
</head>

<body class="min-h-screen bg-gray-100">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-semibold text-gray-900">Buat Super Admin Pertama</h1>
                <p class="mt-2 text-sm text-gray-500">Form ini hanya tersedia selama belum ada akun.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('setup.store') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="username" class="mb-2 block text-sm font-medium text-gray-900">Username super admin</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="20"
                        required autofocus autocomplete="username"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-gray-900">Password</label>
                    <input id="password" name="password" type="password" required minlength="8" maxlength="72"
                        autocomplete="new-password"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium text-gray-900">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                        maxlength="72" autocomplete="new-password"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500">
                </div>
                <button type="submit"
                    class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-4 focus:ring-teal-200">
                    Buat akun super admin
                </button>
            </form>
        </div>
    </main>
</body>

</html>
