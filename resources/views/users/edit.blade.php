@extends('layouts.master')

@section('title', 'Edit User')

@section('content')
    <section class="bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-3xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Edit User</h1>
                <p class="mt-1 text-sm text-gray-500">Perbarui username, role, atau password.</p>
            </div>

            <form method="POST" action="{{ route('users.update', $user->id_user) }}"
                class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                @include('users._form', ['submitLabel' => 'Simpan perubahan', 'roles' => $roles])
            </form>
        </div>
    </section>
@endsection
