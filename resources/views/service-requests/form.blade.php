@extends('layouts.master')

@section('title', $serviceRequest ? 'Edit Pengajuan Servis' : 'Catat Pengajuan Servis')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-5xl px-4 lg:px-12">
            <div class="mb-6">
                <a href="{{ $serviceRequest ? route('pengajuan.show', $serviceRequest->request_number) : route('pengajuan') }}"
                    class="text-sm font-medium text-teal-700 hover:underline">← Kembali ke daftar work order</a>
                <h1 class="mt-3 text-2xl font-semibold text-gray-900">
                    {{ $serviceRequest ? 'Edit pengajuan servis' : 'Catat pengajuan servis dari mekanik' }}</h1>
                <p class="mt-1 text-sm text-gray-500">Masukkan data kendaraan, driver, kilometer terakhir jika tersedia, dan
                    keluhan.</p>
            </div>
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-medium">Periksa kembali data catatan servis.</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @include('service-requests._form-fields')
        </div>
    </section>
@endsection
