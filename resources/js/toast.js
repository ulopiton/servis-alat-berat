// Universal toast notifications: window.Toast. Data from Laravel comes from <x-toast-notifications />.
import '../css/toast.css';

const TYPES = {
    success: { title: 'Berhasil', role: 'status', icon: 'M5 13l4 4L19 7' },
    error: { title: 'Gagal', role: 'alert', icon: 'M6 6l12 12M18 6L6 18' },
    warning: { title: 'Peringatan', role: 'alert', icon: 'M12 4l9 16H3L12 4zm0 6v4m0 3h.01' },
    info: { title: 'Informasi', role: 'status', icon: 'M12 11v6m0-10h.01M12 3a9 9 0 100 18 9 9 0 000-18z' },
};
const POSITIONS = ['top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right'];
const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';

const settings = { position: 'bottom-right', duration: 3000, max: 4 };
const queue = [];
let host = null;

const createElement = (tag, className, text) => {
    const element = document.createElement(tag);
    element.className = className;

    if (text !== undefined) {
        element.textContent = text;
    }

    return element;
};

const createIcon = (path) => {
    const svg = document.createElementNS(SVG_NAMESPACE, 'svg');
    const line = document.createElementNS(SVG_NAMESPACE, 'path');

    Object.entries({
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        'stroke-width': '2',
        'stroke-linecap': 'round',
        'stroke-linejoin': 'round',
        'aria-hidden': 'true',
    }).forEach(([name, value]) => svg.setAttribute(name, value));
    line.setAttribute('d', path);
    svg.append(line);

    return svg;
};

const createMessage = (messages) => {
    if (messages.length === 1) {
        return createElement('p', 'toast__message', messages[0]);
    }

    const list = createElement('ul', 'toast__message toast__list');
    list.append(...messages.map((message) => createElement('li', 'toast__item', message)));

    return list;
};

const createToast = ({ type, title, messages, duration }) => {
    const variant = TYPES[type];
    const toast = createElement('div', `toast toast--${type}`);
    const icon = createElement('span', 'toast__icon');
    const body = createElement('div', 'toast__body');
    const close = createElement('button', 'toast__close', '×');

    toast.setAttribute('role', variant.role);
    toast.dataset.duration = duration;
    close.type = 'button';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    close.addEventListener('click', () => dismiss(toast));

    icon.append(createIcon(variant.icon));
    body.append(createElement('p', 'toast__title', title ?? variant.title), createMessage(messages));
    toast.append(icon, body, close);

    if (duration > 0) {
        toast.append(createElement('span', 'toast__progress'));
    }

    return toast;
};

// The direction a toast slides from, based on where the host sits.
const slideOffset = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return 'none';
    }

    const [vertical, horizontal] = settings.position.split('-');

    if (horizontal === 'center') {
        return `translateY(${vertical === 'top' ? '-' : ''}100%)`;
    }

    return `translateX(${horizontal === 'left' ? '-' : ''}100%)`;
};

// Web Animations instead of CSS ones, which would replay whenever the host is moved.
const animate = (toast, leaving) => {
    const frames = [{ opacity: 0, transform: slideOffset() }, { opacity: 1, transform: 'none' }];
    // Leaving only fades out; entering slides in.
    const fade = [{ opacity: 1 }, { opacity: 0 }];

    return toast.animate(leaving ? fade : frames, {
        duration: leaving ? 200 : 250,
        easing: leaving ? 'ease-in' : 'ease-out',
        fill: leaving ? 'forwards' : 'none',
    });
};

// A modal dialog covers the page, so the host moves into the top-most open one to stay usable.
const placeHost = () => {
    const target = [...document.querySelectorAll('dialog:modal')].pop() ?? document.body;

    if (host.parentElement !== target) {
        target.append(host);
    }
};

const getHost = () => {
    if (!host) {
        host = createElement('div', 'toast-host');
        new MutationObserver(placeHost).observe(document.body, { subtree: true, attributeFilter: ['open'] });
    }

    host.dataset.position = settings.position;
    placeHost();

    return host;
};

const mount = (toast) => {
    getHost().append(toast);
    animate(toast, false);

    // The progress bar is also the timer, so the two can never drift apart.
    toast.querySelector('.toast__progress')
        ?.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], {
            duration: Number(toast.dataset.duration),
            fill: 'forwards',
        })
        .finished.then(() => dismiss(toast));
};

const flushQueue = () => {
    while (queue.length && getHost().childElementCount < settings.max) {
        mount(queue.shift());
    }
};

const dismiss = (toast) => {
    const queued = queue.indexOf(toast);

    if (queued !== -1) {
        queue.splice(queued, 1);

        return;
    }

    if (!toast?.isConnected || toast.dataset.leaving) {
        return;
    }

    toast.dataset.leaving = 'true';
    animate(toast, true).finished.then(() => {
        toast.remove();
        flushQueue();
    });
};

const show = ({ type = 'info', title, message, duration = settings.duration } = {}) => {
    const messages = [message].flat().filter(Boolean).map(String);

    if (!messages.length) {
        return null;
    }

    const toast = createToast({ type: type in TYPES ? type : 'info', title, messages, duration });
    queue.push(toast);
    flushQueue();

    return toast;
};

const configure = ({ position, duration, max } = {}) => {
    if (POSITIONS.includes(position)) {
        settings.position = position;
    }

    if (Number.isFinite(duration) && duration >= 0) {
        settings.duration = duration;
    }

    if (Number.isInteger(max) && max > 0) {
        settings.max = max;
    }

    if (host) {
        host.dataset.position = settings.position;
        flushQueue();
    }
};

const Toast = {
    show,
    dismiss,
    configure,
    settings: () => ({ ...settings }),
    ...Object.fromEntries(
        Object.keys(TYPES).map((type) => [type, (message, options = {}) => show({ ...options, type, message })]),
    ),
};

window.Toast = Toast;

document.addEventListener('DOMContentLoaded', () => {
    const data = document.querySelector('[data-toast-config]');

    if (!data) {
        return;
    }

    const { config, flashes } = JSON.parse(data.textContent);
    configure(config);
    flashes.forEach(show);
});

export default Toast;
