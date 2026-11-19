@extends('layouts.master')

@section('title', 'Report')

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900">Report</h1>
                <p class="mt-1 text-sm text-gray-500">Pilih jenis laporan yang ingin dilihat.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <a href="{{ route('reports.show', 'stock-movements') }}"
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                    <h2 class="text-base font-semibold text-gray-900">Pergerakan Suku Cadang</h2>
                    <p class="mt-2 text-sm text-gray-500">Laporan Suku Cadang yang terpakai dan dikembalikan.</p>
                    <span class="mt-4 inline-block text-sm font-medium text-teal-700">Buka laporan &rarr;</span>
                </a>

                <a href="{{ route('reports.show', 'service-requests') }}"
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                    <h2 class="text-base font-semibold text-gray-900">Pengajuan Servis</h2>
                    <p class="mt-2 text-sm text-gray-500">Laporan kendaraan, keluhan, dan status servis.</p>
                    <span class="mt-4 inline-block text-sm font-medium text-teal-700">Buka laporan &rarr;</span>
                </a>

                <a href="{{ route('reports.show', 'work-orders') }}"
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                    <h2 class="text-base font-semibold text-gray-900">Work Order</h2>
                    <p class="mt-2 text-sm text-gray-500">Laporan work order, status approval, dan status pekerjaan.</p>
                    <span class="mt-4 inline-block text-sm font-medium text-teal-700">Buka laporan &rarr;</span>
                </a>
            </div>
        </div>
    </section>
@endsection
