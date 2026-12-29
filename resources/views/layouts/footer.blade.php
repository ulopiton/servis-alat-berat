<div class="w-full">
    <div class="flex w-full items-center justify-between gap-2 border-t border-gray-200 bg-white px-4 py-2 sm:px-6 md:gap-6">
        <span class="text-left text-sm text-stone-600">
            &copy; 2026 <a href="{{ route('dashboard') }}">Alat Berat</a>. Sungai Budi Group.
        </span>

        <a href="#release-history-modal" data-release-history-open class="text-sm text-stone-600">Version</a>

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
</div>
