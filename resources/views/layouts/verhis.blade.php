<dialog id="release-history-modal" aria-labelledby="release-history-title"
    class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-white px-5 py-4 sm:px-6">
        <div>
            <h2 id="release-history-title" class="text-lg font-semibold text-gray-900">Riwayat versi</h2>
            <p class="mt-1 text-sm text-gray-500">Pembaruan sistem Alat Berat.</p>
        </div>
        <button type="button" data-release-history-close aria-label="Tutup riwayat versi"
            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <div class="px-5 py-6 sm:px-6">
        <ol class="relative ms-2 space-y-8 border-s border-gray-200">
            <li class="relative ms-6">
                <span
                    class="absolute -inset-s-7.75 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-teal-100 ring-4 ring-white">
                    <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                </span>
                <time class="text-xs font-medium uppercase tracking-wide text-teal-700">29 Desember 2026</time>
                <h3 class="mt-1 text-base font-semibold text-gray-900">V 1.1.0</h3>
                <ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-gray-600">
                    <li>Mode gelap dan notifikasi toast universal</li>
                    <li>Kode otomatis dan matriks izin</li>
                    <li>Tampilan navbar dan card dashboard diperbarui</li>
                    <li>Halaman indeks Report dihapus; laporan dibuka lewat sidebar</li>
                </ul>
            </li>
            <li class="relative ms-6">
                <span
                    class="absolute -inset-s-7.75 top-1 flex h-4 w-4 items-center justify-center rounded-full bg-teal-100 ring-4 ring-white">
                    <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                </span>
                <time class="text-xs font-medium uppercase tracking-wide text-teal-700">19 November 2026</time>
                <h3 class="mt-1 text-base font-semibold text-gray-900">V 1.0.0</h3>
                <ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-gray-600">
                    <li> Release </li>
                </ul>
            </li>
        </ol>
    </div>
</dialog>
