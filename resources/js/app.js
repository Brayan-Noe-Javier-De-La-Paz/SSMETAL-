import axios from 'axios';
import Swal from 'sweetalert2';

// Axios configurado con CSRF y cabecera AJAX estándar para Laravel.
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrf) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf;
}

const basePopupClass = 'glass-modal text-slate-100 border border-white/15 rounded-2xl';
const toastIconColors = {
    success: '#4ade80',
    error: '#f87171',
    warning: '#fbbf24',
    info: '#60a5fa',
};

window.Swal = Swal;

/** Notificación toast rápida en esquina superior derecha con pausa al pasar el cursor. */
window.ssmfToast = (title, icon = 'success', timer = 3800) =>
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        iconColor: toastIconColors[icon] || toastIconColors.info,
        title,
        showConfirmButton: false,
        timer,
        timerProgressBar: true,
        background: 'rgba(17, 20, 26, 0.94)',
        color: '#f1f5f9',
        customClass: { popup: basePopupClass },
        didOpen: (toastEl) => {
            toastEl.addEventListener('mouseenter', Swal.stopTimer);
            toastEl.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });

/** Confirmación modal con estilo glass (usar para advertencias o acciones destructivas). */
window.ssmfConfirm = ({
    title = '¿Confirmar acción?',
    text = '',
    icon = 'warning',
    confirmButtonText = 'Confirmar',
    cancelButtonText = 'Cancelar',
    requireReason = false,
    reasonPlaceholder = 'Motivo obligatorio...',
} = {}) =>
    Swal.fire({
        title,
        text,
        icon,
        iconColor: toastIconColors[icon] || toastIconColors.warning,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText,
        reverseButtons: true,
        buttonsStyling: false,
        background: 'rgba(17, 20, 26, 0.94)',
        color: '#f1f5f9',
        ...(requireReason
            ? {
                  input: 'textarea',
                  inputPlaceholder: reasonPlaceholder,
                  inputAttributes: { 'aria-label': reasonPlaceholder },
                  inputValidator: (value) => (!value || !value.trim() ? 'Debes indicar un motivo.' : null),
              }
            : {}),
        customClass: {
            popup: basePopupClass,
            confirmButton:
                'inline-flex min-h-11 items-center justify-center rounded-xl bg-linear-135 from-ember-600 to-fire-700 px-4 text-sm font-semibold text-slate-50 shadow-glow hover:from-ember-500 hover:to-fire-600 cursor-pointer',
            cancelButton:
                'inline-flex min-h-11 items-center justify-center rounded-xl glass-1 px-4 text-sm font-medium text-slate-100 hover:bg-white/10 mr-2 cursor-pointer',
            input: 'mt-3 w-full rounded-xl border border-white/15 bg-ink-950/70 p-3 text-base text-slate-100',
        },
    });

/** Carga bajo demanda para exportación/captura cliente (jsPDF, html2canvas, SheetJS). */
window.ssmfLoadExportLibs = () => Promise.all([import('jspdf'), import('html2canvas'), import('xlsx')]);

/** Reloj en vivo para la barra superior (hora de Ciudad de México). */
function startSsmfClock() {
    const updateClock = () => {
        const el = document.getElementById('clock');
        if (!el) return;
        el.textContent = new Intl.DateTimeFormat('es-MX', {
            dateStyle: 'short',
            timeStyle: 'medium',
            timeZone: 'America/Mexico_City',
        }).format(new Date());
    };

    updateClock();
    if (!window.__ssmfClockInterval) {
        window.__ssmfClockInterval = setInterval(updateClock, 1000);
    }
}

/** Barra de progreso superior discreta para navegaciones y peticiones Livewire lentas (> 180 ms). */
function setupTopProgressBar() {
    if (window.__ssmfProgressBound) return;
    window.__ssmfProgressBound = true;

    let timer = null;
    const setVisible = (visible) => {
        const bar = document.getElementById('ssmf-top-loader');
        if (!bar) return;
        bar.classList.toggle('opacity-0', !visible);
        bar.classList.toggle('opacity-100', visible);
    };

    const scheduleShow = () => {
        clearTimeout(timer);
        timer = setTimeout(() => setVisible(true), 180);
    };

    const hide = () => {
        clearTimeout(timer);
        setVisible(false);
    };

    document.addEventListener('livewire:navigate', scheduleShow);
    document.addEventListener('livewire:navigated', hide);
    document.addEventListener('livewire:init', () => {
        if (!window.Livewire?.hook) return;
        window.Livewire.hook('request', ({ respond, fail }) => {
            scheduleShow();
            respond(() => hide());
            fail(() => hide());
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    startSsmfClock();
    setupTopProgressBar();
});
document.addEventListener('livewire:navigated', startSsmfClock);

/** Evita doble envío en formularios clásicos POST/PUT/DELETE conservando el contenido y mostrando spinner. */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('wire:submit')) return;
    const button = form.querySelector('button[type="submit"]');
    if (button && !button.disabled) {
        button.disabled = true;
        button.dataset.originalHtml = button.innerHTML;
        button.innerHTML =
            '<svg class="size-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Procesando…</span>';
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type="submit"][data-original-html]').forEach((button) => {
        button.disabled = false;
        button.innerHTML = button.dataset.originalHtml;
        delete button.dataset.originalHtml;
    });
});
