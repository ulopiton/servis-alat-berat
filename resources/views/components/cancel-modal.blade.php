@props(['id', 'title'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    class="m-auto w-full max-w-lg rounded-xl border border-gray-200 p-0 shadow-xl backdrop:bg-gray-900/50">
    <form method="POST" action="#" data-cancel-form class="space-y-4 p-5">
        @csrf
        <div>
            <h2 id="{{ $id }}-title" class="text-lg font-semibold text-gray-900">
                {{ $title }} <span data-cancel-label class="text-teal-700"></span>
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Pembatalan tidak menghapus data. Alasan akan tampil di laporan dan tidak dapat diubah.
            </p>
        </div>
        <div>
            <label for="{{ $id }}-reason" class="mb-2 block text-sm font-medium text-gray-900">Alasan pembatalan</label>
            <textarea id="{{ $id }}-reason" name="cancel_reason" rows="4" maxlength="1000" required
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:ring-teal-500"></textarea>
        </div>
        <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
            <button type="button" data-cancel-close
                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Kembali
            </button>
            <button type="submit"
                class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">
                Batalkan
            </button>
        </div>
    </form>
</dialog>
