{{-- Covers the login form while a slow server handles the sign in (resources/js/app.js). --}}
<style>
    .boot-loader {
        position: fixed;
        inset: 0;
        z-index: 70;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding: 1.5rem;
        background: #f3f4f6;
        color: #374151;
        font: 500 0.875rem/1.5 Inter, system-ui, sans-serif;
        text-align: center;
    }

    .dark .boot-loader {
        background: #111827;
        color: #d1d5db;
    }

    .boot-loader.boot-loader--active {
        display: flex;
    }

    .boot-loader__logo {
        width: 3.5rem;
        height: 3.5rem;
        box-sizing: border-box;
        padding: 0.75rem;
        border-radius: 0.875rem;
        background: #0f766e;
        color: #fff;
    }

    .boot-loader__spinner {
        width: 1.75rem;
        height: 1.75rem;
        box-sizing: border-box;
        border: 3px solid rgb(20 184 166 / 0.25);
        border-top-color: #0d9488;
        border-radius: 9999px;
        animation: boot-loader-spin 0.8s linear infinite;
    }

    .boot-loader p {
        margin: 0;
    }

    @keyframes boot-loader-spin {
        to {
            transform: rotate(360deg);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .boot-loader__spinner {
            animation: none;
        }
    }
</style>

<div class="boot-loader" data-loading-screen role="status">
    <x-icon name="logo" class="boot-loader__logo" />
    <div class="boot-loader__spinner" aria-hidden="true"></div>
    <p>Memproses login…</p>
    <div data-loading-slow hidden>
        <p>Koneksi internet sedang lambat, mohon tunggu…</p>
        <button type="button" data-loading-cancel class="btn btn-sm btn-netral" style="margin-top: 0.75rem">Batal</button>
    </div>
</div>
