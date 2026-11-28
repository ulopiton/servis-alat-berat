@extends('layouts.master')

@section('title', 'Tambah User')

@section('content')
    <section class="bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-3xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Tambah User</h1>
                <p class="mt-1 text-sm text-gray-500">Masukkan informasi akun pengguna baru.</p>
            </div>

            <form method="POST" action="{{ route('users.store') }}"
                class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @include('users._form', ['submitLabel' => 'Simpan user', 'roles' => $roles])
            </form>
        </div>
    </section>
@endsection
