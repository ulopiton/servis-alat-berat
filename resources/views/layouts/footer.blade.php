<div class="border-t border-gray-200 bg-white px-4 text-xs sm:px-5 text-gray-500">
    <div class="mx-auto flex h-12 w-full max-w-screen-2xl items-center justify-between gap-4 px-4 lg:px-12">
        <span>&copy; 2026 Alat Berat. Sungai Budi Group.</span>

        <a href="#release-history-modal" data-release-history-open
            class="shrink-0 transition-colors hover:text-teal-700">Versi 1.1.0</a>
    </div>

    @include('layouts.verhis')

    <script nonce="{{ $cspNonce }}">
        (() => {
            const modal = document.getElementById('release-history-modal');
            if (!modal) return;

            document.querySelector('[data-release-history-open]')?.addEventListener('click', (event) => {
                event.preventDefault();
                modal.showModal();
            });
            document.querySelector('[data-release-history-close]')?.addEventListener('click', () => modal.close());
        })();
    </script>
</div>
