import { initInteractions } from './interactions';

const trigger = document.getElementById('menu-toggle');
const dialog = document.getElementById('mobile-sidebar');

if (trigger && dialog instanceof HTMLDialogElement) {
    const desktop = window.matchMedia('(min-width: 768px)');
    const close = () => {
        if (dialog.open) dialog.close();
    };

    trigger.addEventListener('click', () => {
        if (desktop.matches || dialog.open) return;
        dialog.showModal();
        trigger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    });
    dialog.querySelector('[data-close-sidebar]')?.addEventListener('click', close);
    dialog.addEventListener('click', (event) => {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) close();
    });
    dialog.addEventListener('close', () => {
        trigger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        if (!desktop.matches) trigger.focus();
    });
    desktop.addEventListener('change', () => {
        if (desktop.matches && dialog.open) {
            close();
            document.getElementById('main-content')?.focus();
        }
    });
}

initInteractions();
