<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-title"
    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
    <form method="dialog" class="p-5">
        <h2 id="confirm-dialog-title" class="text-lg font-semibold text-gray-900">Konfirmasi</h2>
        <p data-confirm-message class="mt-2 text-sm text-gray-600"></p>
        <div class="mt-5 flex justify-end gap-3">
            <button value="cancel" autofocus
                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
            <button value="confirm"
                class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-700">Ya, lanjutkan</button>
        </div>
    </form>
</dialog>
