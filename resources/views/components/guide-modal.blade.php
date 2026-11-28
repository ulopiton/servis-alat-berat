@props(['id', 'title'])

<button type="button" data-guide-open="{{ $id }}"
    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
    Petunjuk
</button>

@push('scripts')
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
        class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-white p-5">
            <h2 id="{{ $id }}-title" class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
            <button type="button" data-guide-close class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="space-y-4 p-5 text-sm text-gray-700">
            {{ $slot }}
        </div>
        <div class="flex justify-end border-t border-gray-100 p-5">
            <button type="button" data-guide-close
                class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-teal-800">
                Mengerti
            </button>
        </div>
    </dialog>
@endpush

@push('scripts')
    <script nonce="{{ $cspNonce }}">
        (() => {
            const modal = document.getElementById(@js($id));
            if (!modal) return;
            document.querySelectorAll('[data-guide-open="{{ $id }}"]').forEach((button) => {
                button.addEventListener('click', () => modal.showModal());
            });
            modal.querySelectorAll('[data-guide-close]').forEach((button) => {
                button.addEventListener('click', () => modal.close());
            });
            modal.addEventListener('cancel', (event) => event.preventDefault());
        })();
    </script>
@endpush
