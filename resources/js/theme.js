// Dark mode toggle. The server reads the cookie and renders <html class="dark">, so pages never flash.
const ONE_YEAR = 60 * 60 * 24 * 365;

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) {
        return;
    }

    const dark = document.documentElement.classList.toggle('dark');
    document.cookie = `theme=${dark ? 'dark' : 'light'}; Path=/; Max-Age=${ONE_YEAR}; SameSite=Lax`;
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.setAttribute('aria-pressed', String(dark)));
});
