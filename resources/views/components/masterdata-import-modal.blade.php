@props(['entity', 'title', 'columns', 'endpoint'])

@php($modalId = 'masterdata-import-' . $entity)
<button type="button" data-import-open="{{ $modalId }}"
    class="rounded-lg border border-teal-700 px-4 py-2.5 text-sm font-medium text-teal-800 hover:bg-teal-50">
    Import Excel
</button>

<dialog id="{{ $modalId }}" data-masterdata-import data-entity="{{ $entity }}" data-title="{{ $title }}"
    data-columns="{{ json_encode($columns, JSON_HEX_APOS | JSON_HEX_QUOT) }}" data-endpoint="{{ $endpoint }}"
    class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1rem)] max-w-5xl overflow-hidden rounded-xl border border-gray-200 bg-white p-0 shadow-2xl backdrop:bg-gray-900/60">
    <div class="flex items-start justify-between border-b border-gray-200 p-5">
        <div>
            <h2 data-import-title class="text-lg font-semibold text-gray-900">Import Masterdata - {{ $title }}
            </h2>
            <p class="mt-1 text-sm text-gray-500">Unduh template, isi data, lalu periksa hasil validasi sebelum impor.
            </p>
        </div>
        <button type="button" data-import-close aria-label="Tutup modal"
            class="rounded-lg p-2 text-xl leading-none text-gray-500 hover:bg-gray-100">&times;</button>
    </div>

    <div class="max-h-[calc(100dvh-12rem)] space-y-5 overflow-y-auto p-5">
        <section class="rounded-lg border border-gray-200 bg-gray-50 p-4">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Langkah 1 · Siapkan data</h3>
                    <p class="mt-1 text-xs text-gray-600">Header dicocokkan otomatis dengan label, key, atau nama kolom alternatif. Baris judul boleh ada sebelum header.</p>
                </div>
                <button type="button" data-import-template
                    class="shrink-0 rounded-lg bg-teal-700 px-3 py-2 text-sm font-medium text-white hover:bg-teal-800">Download
                    Template (.xlsx)</button>
            </div>
            <div data-import-badges class="mt-3 flex flex-wrap gap-2"></div>
        </section>

        <section>
            <h3 class="text-sm font-semibold text-gray-900">Langkah 2 · Pilih file</h3>
            <div data-import-dropzone tabindex="0" role="button"
                class="mt-2 cursor-pointer rounded-lg border-2 border-dashed border-gray-300 px-4 py-7 text-center hover:border-teal-500 hover:bg-teal-50/50">
                <input data-import-file type="file" accept=".xlsx,.xls,.csv" class="sr-only">
                <p class="text-sm font-medium text-gray-700">Seret file ke sini atau klik untuk memilih</p>
                <p class="mt-1 text-xs text-gray-500">Format .xlsx, .xls, atau .csv · Maksimal 10 MB</p>
                <p data-import-file-info class="mt-2 hidden text-sm font-medium text-teal-800"></p>
            </div>
            <div class="mt-2 flex gap-2">
                <button type="button" data-import-change
                    class="hidden text-sm font-medium text-teal-700 hover:underline">Ganti file</button>
                <button type="button" data-import-remove
                    class="hidden text-sm font-medium text-red-700 hover:underline">Hapus file</button>
            </div>
            <div data-import-status role="status" class="mt-2 text-sm text-gray-600"></div>
        </section>

        <section data-import-preview-section class="hidden">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Langkah 3 · Pratinjau dan validasi</h3>
                    <div data-import-summary class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600"></div>
                </div>
                <div data-import-header-status class="text-xs"></div>
            </div>
            <div class="mt-3 max-h-80 overflow-auto rounded-lg border border-gray-200">
                <table class="min-w-full text-left text-xs text-gray-700">
                    <thead data-import-preview-head class="sticky top-0 bg-gray-100 font-semibold"></thead>
                    <tbody data-import-preview-body class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
            <p data-import-preview-note class="mt-1 text-xs text-gray-500"></p>
            <div data-import-errors class="mt-2 space-y-1 text-xs text-red-700"></div>
        </section>
        <div data-import-result role="status" class="text-sm"></div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-gray-200 bg-gray-50 p-4 sm:flex-row sm:justify-end">
        <button type="button" data-import-cancel
            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">Batal</button>
        <button type="button" data-import-submit disabled
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50">
            <svg data-import-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"
                aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                </circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span data-import-submit-label>Import 0 Data</span>
        </button>
    </div>
</dialog>
