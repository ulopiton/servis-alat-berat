@extends('layouts.master')

@section('title', $title)

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-5">
                <a href="{{ route('reports.index') }}" class="text-sm font-medium text-teal-700 hover:underline">Report</a>
                <span class="mx-2 text-gray-400">/</span>
                <a href="{{ route('reports.show', $report) }}"
                    class="text-sm font-medium text-teal-700 hover:underline">Kembali ke laporan</a>
                <span class="mx-2 text-gray-400">/</span>
                <span class="text-sm text-gray-600">Detail</span>
            </div>

            <div class="mb-5">
                <h1 class="text-2xl font-semibold text-gray-900">{{ $title }}</h1>
                <p class="mt-1 text-sm text-gray-500">Rincian data dari laporan terpilih.</p>
            </div>

            <section class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <h2 class="border-b border-gray-100 px-5 py-4 text-base font-semibold text-gray-900">Informasi</h2>
                <dl class="grid grid-cols-1 divide-y divide-gray-100 sm:grid-cols-2 sm:divide-y-0">
                    @foreach ($details as $label => $value)
                        <div class="border-b border-gray-100 px-5 py-4 sm:even:border-l">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                            <dd class="mt-1 whitespace-pre-line wrap-break-word text-sm text-gray-900">{{ $value ?: '—' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @foreach ($sections as $heading => $rows)
                <section class="mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <h2 class="border-b border-gray-100 px-5 py-4 text-base font-semibold text-gray-900">{{ $heading }}
                    </h2>
                    @if ($heading === 'Lampiran')
                        @if (count($rows))
                            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($rows as $attachment)
                                    <article class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                                        @if ($attachment['exists'] && $attachment['is_image'])
                                            <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener"
                                                class="block bg-gray-50">
                                                <img src="{{ $attachment['url'] }}" alt="Lampiran {{ $attachment['name'] }}"
                                                    loading="lazy" class="h-56 w-full object-contain">
                                            </a>
                                        @elseif (!$attachment['exists'])
                                            <div
                                                class="flex h-32 items-center justify-center bg-red-50 px-4 text-center text-sm text-red-700">
                                                File tidak ditemukan di penyimpanan.</div>
                                        @else
                                            <div
                                                class="flex h-32 items-center justify-center bg-gray-50 px-4 text-center text-sm text-gray-500">
                                                Pratinjau tidak tersedia untuk format ini.</div>
                                        @endif
                                        <div class="flex items-center justify-between gap-3 p-3">
                                            <p class="min-w-0 truncate text-sm font-medium text-gray-800"
                                                title="{{ $attachment['name'] }}">{{ $attachment['name'] }}</p>
                                            @if ($attachment['exists'])
                                                <a href="{{ $attachment['download_url'] }}"
                                                    class="shrink-0 rounded-md bg-teal-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-800">Unduh</a>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <p class="px-5 py-6 text-sm text-gray-500">Belum ada lampiran pada work order ini.</p>
                        @endif
                    @elseif (count($rows))
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-max text-left text-sm text-gray-600">
                                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    <tr>
                                        @foreach (array_keys($rows[0]) as $column)
                                            <th class="whitespace-nowrap px-4 py-3">{{ $column }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($rows as $row)
                                        <tr>
                                            @foreach ($row as $value)
                                                <td class="max-w-sm whitespace-pre-line wrap-break-word px-4 py-3">
                                                    {{ $value ?: '—' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="px-5 py-6 text-sm text-gray-500">Belum ada data.</p>
                    @endif
                </section>
            @endforeach
        </div>
    </section>
@endsection
