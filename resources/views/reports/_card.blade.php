@php
    $reportId = 'report-' . $reportType;
    $queryFilters = [
        $filterPrefix . '_from' => $filters['from'],
        $filterPrefix . '_to' => $filters['to'],
        $filterPrefix . '_search' => $filters['search'],
    ];
@endphp

<section id="{{ $reportId }}"
    class="mb-6 scroll-mt-24 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="flex flex-col justify-between gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
        </div>
        <div class="flex shrink-0 gap-2">
            <a href="{{ route('reports.export', array_merge(['report' => $reportType, 'format' => 'csv'], $queryFilters)) }}"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Ekspor
                CSV</a>
            <a href="{{ route('reports.export', array_merge(['report' => $reportType, 'format' => 'xlsx'], $queryFilters)) }}"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Ekspor
                Excel</a>
            <a href="{{ route('reports.export', array_merge(['report' => $reportType, 'format' => 'pdf'], $queryFilters)) }}"
                class="rounded-lg bg-teal-700 px-3 py-2 text-sm font-medium text-white hover:bg-teal-800">Ekspor PDF</a>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.show', $reportType) }}"
        class="grid grid-cols-1 gap-3 border-b border-gray-100 bg-gray-50/70 p-5 sm:grid-cols-2 xl:grid-cols-4">
        <div>
            <label for="{{ $filterPrefix }}-from" class="mb-1 block text-xs font-medium text-gray-600">Dari
                tanggal</label>
            <input id="{{ $filterPrefix }}-from" name="{{ $filterPrefix }}_from" type="date"
                value="{{ $filters['from'] }}"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
        </div>
        <div>
            <label for="{{ $filterPrefix }}-to" class="mb-1 block text-xs font-medium text-gray-600">Sampai
                tanggal</label>
            <input id="{{ $filterPrefix }}-to" name="{{ $filterPrefix }}_to" type="date"
                value="{{ $filters['to'] }}"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900">
        </div>
        <div>
            <label for="{{ $filterPrefix }}-search"
                class="mb-1 block text-xs font-medium text-gray-600">Pencarian</label>
            <input id="{{ $filterPrefix }}-search" name="{{ $filterPrefix }}_search" type="search"
                value="{{ $filters['search'] }}" maxlength="100" placeholder="{{ $searchPlaceholder }}"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 placeholder:text-gray-400">
        </div>
        <div class="flex items-end justify-end gap-2">
            <a href="{{ route('reports.show', $reportType) }}"
                class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">Reset</a>
            <button type="submit"
                class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">Terapkan</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-max text-left text-sm text-gray-600">
            <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $column }}</th>
                    @endforeach
                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $row)
                    <tr class="hover:bg-gray-50/70">
                        @foreach ($columns as $key => $column)
                            <td
                                class="max-w-xs px-4 py-3 {{ in_array($key, ['Tanggal', 'Tanggal dibuat', 'Nomor pengajuan', 'Nomor work order', 'Work order'], true) ? 'whitespace-nowrap' : '' }}">
                                {{ $row[$key] ?? '—' }}
                            </td>
                        @endforeach
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            @if (isset($row['_detail_url']))
                                <a href="{{ $row['_detail_url'] }}"
                                    class="inline-flex rounded-lg border border-teal-200 px-3 py-1.5 text-sm font-medium text-teal-700 hover:bg-teal-50">Detail</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="px-5 py-10 text-center text-sm text-gray-500">
                            Tidak ada data yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($rows->hasPages())
        <div class="border-t border-gray-100 px-5 py-4">{{ $rows->links() }}</div>
    @endif
</section>
