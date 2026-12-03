import Swal from 'sweetalert2/dist/sweetalert2.js';
import 'sweetalert2/dist/sweetalert2.css';

export function initInteractions() {
    const popup = Swal.mixin({
        buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-secondary', actions: 'gap-3' },
        confirmButtonText: 'OK',
        returnFocus: true,
    });
    const busyForms = new Set();
    const approved = new WeakSet();
    const confirming = new WeakSet();
    const indicator = document.getElementById('navigation-loading');
    const resetBusy = () => {
        busyForms.forEach((form) => {
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[data-submit-progress]').forEach((progress) => progress.remove());
            form.querySelectorAll('[data-busy-submitter]').forEach((button) => {
                button.removeAttribute('aria-disabled');
                button.removeAttribute('data-busy-submitter');
            });
        });
        busyForms.clear();
        if (indicator) indicator.hidden = true;
    };
    const markBusy = (form, submitter) => {
        busyForms.add(form);
        form.setAttribute('aria-busy', 'true');
        const progress = document.createElement('span');
        progress.dataset.submitProgress = '';
        progress.setAttribute('role', 'status');
        const spinner = document.createElement('span');
        spinner.className = 'spinner';
        spinner.setAttribute('aria-hidden', 'true');
        progress.append(spinner);
        if (submitter instanceof HTMLButtonElement) submitter.prepend(progress);
        else form.append(progress, ' Memproses…');
        form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
            if (!button.disabled) {
                button.dataset.busySubmitter = '';
                button.setAttribute('aria-disabled', 'true');
            }
        });
    };

    document.querySelectorAll('[data-delete-submit]').forEach((button) => { button.disabled = false; });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (busyForms.has(form) || confirming.has(form)) { event.preventDefault(); return; }
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        if (form.dataset.confirm && !approved.has(form)) {
            event.preventDefault();
            confirming.add(form);
            const submitter = event.submitter;
            try {
                const result = await popup.fire({
                    title: 'Konfirmasi penghapusan',
                    text: form.dataset.confirm,
                    icon: 'warning',
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonText: 'Hapus',
                    cancelButtonText: 'Batal',
                    customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-secondary', actions: 'gap-3' },
                });
                if (result.isConfirmed) {
                    approved.add(form);
                    confirming.delete(form);
                    if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) form.requestSubmit(submitter);
                    else form.requestSubmit();
                    approved.delete(form);
                }
            } catch (error) {
                console.error('Konfirmasi gagal; penghapusan dibatalkan.', error);
            } finally {
                confirming.delete(form);
            }
            return;
        }
        approved.delete(form);
        markBusy(form, event.submitter ?? form.querySelector('button[type="submit"], button:not([type])'));
    });

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[data-navigation]') : null;
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
        if (indicator) indicator.hidden = false;
    });
    window.addEventListener('pageshow', () => {
        resetBusy();
    });

    const flash = document.querySelector('[data-flash-success]');
    if (flash) {
        popup.fire({ title: 'Berhasil', text: flash.textContent.trim(), icon: 'success', didOpen: () => { flash.hidden = true; } })
            .catch(() => { flash.hidden = false; });
    }
}
