import axios from 'axios';
import Swal from 'sweetalert2';
import { registerFormDirtyGuard } from './form-dirty-guard';
import { registerPostalLookup } from './postal-lookup';
import { registerSearchableSelect } from './searchable-select';

registerFormDirtyGuard();
registerPostalLookup();
registerSearchableSelect();

// Axios configurado con CSRF y cabecera AJAX estándar para Laravel.
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrf) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf;
}

const basePopupClass = 'glass-modal text-slate-100 border border-white/15 rounded-2xl';
const toastVariants = {
    success: 'success',
    error: 'error',
    warning: 'warning',
    warn: 'warning',
    info: 'info',
};

window.Swal = Swal;

/** Descarga automática de PDFs oficiales al guardar/generar desde Livewire sin perder estado ni abrir pestañas vacías. */
if (!window.__ssmfPdfDownloadBound) {
    window.__ssmfPdfDownloadBound = true;
    window.addEventListener('ssmf-download-pdf', (event) => {
        const url = event?.detail?.url ?? event?.detail?.[0]?.url;
        if (!url || typeof url !== 'string') return;
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', '');
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });
}

/** Refresco en vivo de contadores del menú lateral tras cualquier acción Livewire sin recargar la página. */
if (!window.__ssmfNavBadgesBound) {
    window.__ssmfNavBadgesBound = true;
    let badgeTimer = null;
    const refreshNavBadges = () => {
        clearTimeout(badgeTimer);
        badgeTimer = setTimeout(async () => {
            if (!document.querySelector('[data-nav-badge]')) return;
            try {
                const { data } = await window.axios.get('/api/nav-badges');
                if (!data || typeof data !== 'object') return;
                document.querySelectorAll('[data-nav-badge]').forEach((el) => {
                    const key = el.getAttribute('data-nav-badge');
                    if (!key || !(key in data)) return;
                    const count = Number(data[key]) || 0;
                    el.textContent = String(count);
                    el.classList.toggle('hidden', count <= 0);
                });
            } catch {
                // Silencioso: no interrumpe la operación si hay desconexión momentánea.
            }
        }, 200);
    };

    [
        'toast',
        'validation-form-updated',
        'order-360-updated',
        'car-draft-saved',
        'quality-form-saved',
        'dimensional-form-saved',
        'nav-badges-updated',
    ].forEach((ev) => window.addEventListener(ev, refreshNavBadges));
    document.addEventListener('livewire:navigated', refreshNavBadges);
}

/** Notificación toast abajo a la derecha con color por tipo y barra de tiempo oscura contrastada. */
window.ssmfToast = (title, icon = 'success', timer = 3800) => {
    const variant = toastVariants[icon] || 'info';
    const swalIcon = variant;

    return Swal.fire({
        toast: true,
        position: 'bottom-end',
        icon: swalIcon,
        iconColor: '#f8fafc',
        title,
        showConfirmButton: false,
        timer,
        timerProgressBar: true,
        color: '#f8fafc',
        customClass: { popup: `ssmf-toast ssmf-toast-${variant}` },
        didOpen: (toastEl) => {
            toastEl.addEventListener('mouseenter', Swal.stopTimer);
            toastEl.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });
};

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
        iconColor: icon === 'warning' ? '#fbbf24' : '#f87171',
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
                'ssmf-btn-confirm inline-flex min-h-11 items-center justify-center rounded-xl bg-linear-135 from-ember-600 to-fire-700 px-4 text-sm font-semibold text-slate-50 shadow-glow hover:from-ember-500 hover:to-fire-600 cursor-pointer',
            cancelButton:
                'ssmf-btn-cancel inline-flex min-h-11 items-center justify-center rounded-xl glass-1 px-4 text-sm font-medium text-slate-100 hover:bg-white/10 mr-2 cursor-pointer',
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

/** Enfoca el primer campo inválido visible, hace scroll hacia él y muestra un toast resumen. */
function focusFirstValidationError(showToast = false, errorCount = 0, singleMessage = '') {
    requestAnimationFrame(() => {
        const invalidField = Array.from(document.querySelectorAll('[aria-invalid="true"]')).find(
            (el) => el instanceof HTMLElement && el.offsetParent !== null,
        );
        const alertBox = Array.from(document.querySelectorAll('[data-validation-alert]')).find(
            (el) => el instanceof HTMLElement && el.offsetParent !== null,
        );
        const target = invalidField || alertBox;
        if (!target) return;

        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (invalidField && typeof invalidField.focus === 'function') {
            invalidField.focus({ preventScroll: true });
        }

        if (showToast && window.ssmfToast) {
            const msg =
                errorCount === 1 && singleMessage
                    ? singleMessage
                    : `Revisa ${errorCount > 1 ? `los ${errorCount} campos marcados en rojo` : 'los datos marcados en rojo'}.`;
            window.ssmfToast(msg, 'error', 4200);
        }
    });
}

/** Resuelve el esqueleto específico según la ruta destino para respetar su geometría real. */
function resolveSkeletonVariant(urlLike) {
    let path = '';
    try {
        path = new URL(urlLike, window.location.origin).pathname.toLowerCase();
    } catch (_) {
        path = String(urlLike || '').toLowerCase();
    }

    if (path.includes('/dashboard/ejecutivo')) return 'executive-dashboard';
    if (path === '/' || path.includes('/dashboard/produccion') || path.includes('/dashboard')) return 'operations-dashboard';
    if (path.includes('/fusiones')) return 'melting-planner';
    if (path.includes('/piso')) return 'floor-board';
    if (path.includes('/maquinados')) return 'machining-queue';
    if (path.includes('/modelos/flujo') || path.includes('/modelos/incidencias')) return 'model-workflow';
    if (path.includes('/ingenieria')) return 'engineering';
    if (path.includes('/calidad')) return 'quality';
    if (path.includes('/almacen/modelos')) return 'warehouse';
    if (path.includes('/backlog')) return 'backlog';
    if (/\/pedidos\/\d+\/progreso/.test(path)) return 'order-progress-detail';
    if (path.includes('/pedidos/progreso')) return 'order-progress-index';
    if (path.includes('/comercial/alta') || path.includes('/pedidos/nuevo') || path.includes('/ots/nueva')) return 'sales-intake';
    if (path.includes('/comercial/editar') || /\/pedidos\/\d+\/editar/.test(path)) return 'order-editor';
    if (path.includes('/catalogos') || path.includes('/usuarios')) return 'catalog-users';

    return 'reports-audit';
}

function showPageSkeleton(urlLike) {
    const skeleton = document.getElementById('ssmf-page-skeleton');
    const content = document.getElementById('ssmf-page-content');
    if (!skeleton) return;

    const variant = resolveSkeletonVariant(urlLike);
    skeleton.querySelectorAll('[data-skeleton-view]').forEach((el) => {
        el.hidden = el.getAttribute('data-skeleton-view') !== variant;
    });
    skeleton.hidden = false;
    if (content) content.hidden = true;
}

function hidePageSkeleton() {
    const skeleton = document.getElementById('ssmf-page-skeleton');
    const content = document.getElementById('ssmf-page-content');
    if (skeleton) skeleton.hidden = true;
    if (content) content.hidden = false;
    document.querySelectorAll('.ssmf-nav[data-nav-pending]').forEach((el) => el.removeAttribute('data-nav-pending'));
}

function setupNavigationSkeleton() {
    if (window.__ssmfNavSkeletonBound) return;
    window.__ssmfNavSkeletonBound = true;

    document.addEventListener('livewire:navigate', (event) => {
        showPageSkeleton(event.detail?.url || window.location.pathname);
    });
    document.addEventListener('livewire:navigated', hidePageSkeleton);
    window.addEventListener('pageshow', hidePageSkeleton);

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link) return;
        if (link.hasAttribute('download') || link.target === '_blank') return;

        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(href, window.location.origin);
        } catch (_) {
            return;
        }

        if (targetUrl.origin !== window.location.origin) return;
        if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) return;

        if (link.classList.contains('ssmf-nav')) {
            document.querySelectorAll('.ssmf-nav[data-nav-pending]').forEach((el) => el.removeAttribute('data-nav-pending'));
            link.setAttribute('data-nav-pending', '1');
        }

        showPageSkeleton(targetUrl.href);
    });

    document.addEventListener('livewire:init', () => {
        if (!window.Livewire?.hook) return;
        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(({ snapshot }) => {
                try {
                    const parsed = typeof snapshot === 'string' ? JSON.parse(snapshot) : snapshot;
                    const errors = parsed?.memo?.errors || {};
                    const keys = Object.keys(errors);
                    if (keys.length > 0) {
                        const first = Array.isArray(errors[keys[0]]) ? errors[keys[0]][0] : '';
                        focusFirstValidationError(true, keys.length, first);
                    }
                } catch (_) {
                    // Ignora si el snapshot no tiene estructura estándar
                }
            });
        });
    });
}

/** Bloquea el scroll de la vista de fondo y redirige la rueda del mouse al modal activo cuando se scrollea fuera de su cuerpo. */
function setupModalScrollControl() {
    if (window.__ssmfModalScrollBound) return;
    window.__ssmfModalScrollBound = true;

    const isVisibleDialog = (el) => {
        if (!(el instanceof HTMLElement) || !el.isConnected) return false;
        const style = getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden' && el.getClientRects().length > 0;
    };

    const getVisibleModalDialogs = () =>
        Array.from(document.querySelectorAll('[role="dialog"][aria-modal="true"]'))
            .filter(isVisibleDialog)
            .sort((a, b) => {
                const za = Number.parseInt(getComputedStyle(a).zIndex, 10) || 0;
                const zb = Number.parseInt(getComputedStyle(b).zIndex, 10) || 0;
                return za - zb;
            });

    let wheelAttached = false;
    const handleModalWheel = (event) => {
        if (event.ctrlKey) return;
        const dialogs = getVisibleModalDialogs();
        if (dialogs.length === 0) return;

        const topDialog = dialogs[dialogs.length - 1];
        const deltaY =
            event.deltaMode === 1
                ? event.deltaY * 32
                : event.deltaMode === 2
                  ? event.deltaY * 320
                  : event.deltaY;

        if (Math.abs(deltaY) < 0.01) return;

        let node = event.target instanceof Element ? event.target : event.target?.parentElement;
        while (node && node !== topDialog && topDialog.contains(node)) {
            if (isScrollableY(node) && canScrollInDirection(node, deltaY)) {
                return;
            }
            node = node.parentElement;
        }

        event.preventDefault();
        const primaryBody = findPrimaryScrollBody(topDialog);
        if (primaryBody && !primaryBody.contains(event.target)) {
            primaryBody.scrollTop += deltaY;
        }
    };

    const syncBodyScrollLock = () => {
        const hasOpenModal = getVisibleModalDialogs().length > 0;
        const wasOpen = document.documentElement.classList.contains('ssmf-modal-open');

        if (hasOpenModal && !wasOpen) {
            const gap = window.innerWidth - document.documentElement.clientWidth;
            if (gap > 0) {
                document.body.style.paddingRight = `${gap}px`;
            }
            if (!wheelAttached) {
                document.addEventListener('wheel', handleModalWheel, { passive: false });
                wheelAttached = true;
            }
        } else if (!hasOpenModal && wasOpen) {
            document.body.style.paddingRight = '';
            if (wheelAttached) {
                document.removeEventListener('wheel', handleModalWheel);
                wheelAttached = false;
            }
        }

        document.documentElement.classList.toggle('ssmf-modal-open', hasOpenModal);
        document.body.classList.toggle('ssmf-modal-open', hasOpenModal);
    };

    const isScrollableY = (el) => {
        if (!(el instanceof HTMLElement)) return false;
        const overflowY = getComputedStyle(el).overflowY;
        return (overflowY === 'auto' || overflowY === 'scroll') && el.scrollHeight > el.clientHeight + 1;
    };

    const canScrollInDirection = (el, deltaY) => {
        if (deltaY < 0) return el.scrollTop > 0;
        if (deltaY > 0) return el.scrollTop + el.clientHeight < el.scrollHeight - 1;
        return false;
    };

    const findPrimaryScrollBody = (dialog) => {
        const explicit = dialog.querySelector('[data-modal-scroll]');
        if (isScrollableY(explicit)) return explicit;
        return Array.from(dialog.querySelectorAll('*')).find(isScrollableY) || null;
    };

    let rafPending = false;
    const scheduleSync = () => {
        if (rafPending) return;
        rafPending = true;
        requestAnimationFrame(() => {
            rafPending = false;
            syncBodyScrollLock();
        });
    };

    const nodeTouchesDialog = (node) => {
        if (!(node instanceof Element)) return false;
        return node.matches('[role="dialog"][aria-modal="true"]') || node.querySelector('[role="dialog"][aria-modal="true"]') !== null;
    };

    window.__ssmfSyncModalScroll = syncBodyScrollLock;
    syncBodyScrollLock();

    const observer = new MutationObserver((mutations) => {
        if (document.documentElement.classList.contains('ssmf-modal-open')) {
            scheduleSync();
            return;
        }
        for (const m of mutations) {
            if (m.type === 'attributes') {
                if (m.target instanceof Element && m.target.matches('[role="dialog"][aria-modal="true"]')) {
                    scheduleSync();
                    return;
                }
                continue;
            }
            for (const node of m.addedNodes) {
                if (nodeTouchesDialog(node)) {
                    scheduleSync();
                    return;
                }
            }
        }
    });
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['style', 'class', 'hidden'],
    });
}

/** Máscaras y restricciones en vivo para RFC, teléfono con LADA, correo, nombres, códigos y números. */
function setupInputRestrictions() {
    if (window.__ssmfInputRestrictionsBound) return;
    window.__ssmfInputRestrictionsBound = true;

    const twoDigitMxLadas = new Set(['33', '55', '81']);

    const formatMxTen = (digits) => {
        if (digits.length >= 2 && twoDigitMxLadas.has(digits.slice(0, 2))) {
            return [digits.slice(0, 2), digits.slice(2, 6), digits.slice(6, 10)].filter(Boolean).join(' ');
        }
        return [digits.slice(0, 3), digits.slice(3, 6), digits.slice(6, 10)].filter(Boolean).join(' ');
    };

    const formatPhoneValue = (raw) => {
        const hasPlus = raw.trimStart().startsWith('+');
        const maxDigits = hasPlus ? 13 : 10;
        const digits = raw.replace(/\D+/g, '').slice(0, maxDigits);

        if (!digits) return hasPlus ? '+' : '';
        if (!hasPlus) return formatMxTen(digits);

        if (digits.startsWith('52')) {
            const rest = digits.slice(2);
            return rest ? `+52 ${formatMxTen(rest)}` : '+52';
        }
        if (digits.startsWith('1')) {
            const rest = digits.slice(1);
            if (!rest) return '+1';
            return `+1 ${[rest.slice(0, 3), rest.slice(3, 6), rest.slice(6, 10)].filter(Boolean).join(' ')}`;
        }
        return `+${digits}`;
    };

    const sanitizeByMask = (mask, raw) => {
        switch (mask) {
            case 'rfc':
                return raw.toUpperCase().replace(/[^A-ZÑ&0-9]/g, '').slice(0, 13);
            case 'phone':
                return formatPhoneValue(raw);
            case 'email':
                return raw.replace(/\s+/g, '');
            case 'person-name':
                return raw.replace(/[^\p{L}\s.'-]/gu, '');
            case 'username':
                return raw.toLowerCase().replace(/[^a-z0-9._-]/g, '');
            case 'code':
                return raw.toUpperCase().replace(/[^A-Z0-9._/-]/g, '');
            case 'integer':
                return raw.replace(/\D+/g, '');
            case 'decimal': {
                const cleaned = raw.replace(/,/g, '.').replace(/[^0-9.]/g, '');
                const firstDot = cleaned.indexOf('.');
                if (firstDot === -1) return cleaned;
                return cleaned.slice(0, firstDot + 1) + cleaned.slice(firstDot + 1).replace(/\./g, '');
            }
            default:
                return raw;
        }
    };

    const resolveMask = (el) => {
        if (el.dataset.inputMask) return el.dataset.inputMask;
        if (el.inputMode === 'decimal') return 'decimal';
        if (el.inputMode === 'numeric') return 'integer';
        return '';
    };

    document.addEventListener('keydown', (event) => {
        const el = event.target;
        if (!(el instanceof HTMLInputElement)) return;
        const mask = resolveMask(el);
        if (!mask) return;
        if (event.ctrlKey || event.metaKey || event.altKey || event.key.length !== 1) return;

        if (mask === 'integer' && !/^[0-9]$/.test(event.key)) {
            event.preventDefault();
        } else if (mask === 'decimal') {
            if (!/^[0-9.,]$/.test(event.key)) {
                event.preventDefault();
            } else if ((event.key === '.' || event.key === ',') && el.value.includes('.')) {
                event.preventDefault();
            }
        }
    });

    document.addEventListener(
        'input',
        (event) => {
            const el = event.target;
            if (!(el instanceof HTMLInputElement)) return;
            const mask = resolveMask(el);
            if (!mask) return;

            const prev = el.value;
            const next = sanitizeByMask(mask, prev);
            if (next !== prev) {
                el.value = next;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
        },
        true,
    );

    document.addEventListener(
        'blur',
        (event) => {
            const el = event.target;
            if (!(el instanceof HTMLInputElement)) return;
            const mask = el.dataset.inputMask;
            if (mask === 'email') {
                const next = el.value.trim().toLowerCase();
                if (next !== el.value) el.value = next;
            }
        },
        true,
    );
}

document.addEventListener('DOMContentLoaded', () => {
    startSsmfClock();
    setupNavigationSkeleton();
    setupModalScrollControl();
    setupInputRestrictions();
    if (document.querySelector('[aria-invalid="true"], [data-validation-alert]')) {
        const count = document.querySelectorAll('[aria-invalid="true"]').length;
        focusFirstValidationError(false, count);
    }
});
document.addEventListener('livewire:navigated', () => {
    startSsmfClock();
    window.__ssmfSyncModalScroll?.();
});

/** Evita doble envío en formularios clásicos POST/PUT/DELETE con shimmer en el botón (sin spinner). */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('wire:submit')) return;
    const button = form.querySelector('button[type="submit"]');
    if (button && !button.disabled) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.classList.add('ssmf-btn-loading');
        button.dataset.ssmfSubmitting = '1';
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type="submit"][data-ssmf-submitting]').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.classList.remove('ssmf-btn-loading');
        delete button.dataset.ssmfSubmitting;
    });
});
