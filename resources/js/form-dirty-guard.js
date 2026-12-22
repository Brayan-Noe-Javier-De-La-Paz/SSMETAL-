/**
 * Deshabilita los botones de guardar ([data-dirty-submit] o button[type="submit"])
 * dentro de cualquier contenedor [data-dirty-guard] mientras no haya cambios reales
 * respecto al estado inicial. Cumple la regla de ssmf-hacerlo-fino §5.
 */
function snapshotContainer(container) {
    const fields = container.querySelectorAll('input, select, textarea');
    const parts = [];

    fields.forEach((el, idx) => {
        if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') {
            return;
        }
        const key = el.name || el.getAttribute('wire:model') || el.getAttribute('wire:model.blur') || el.getAttribute('wire:model.live') || el.id || String(idx);
        if (el.type === 'checkbox' || el.type === 'radio') {
            parts.push(`${key}=${el.checked ? '1' : '0'}`);
        } else if (el.type === 'file') {
            parts.push(`${key}=${el.files?.length || 0}`);
        } else {
            parts.push(`${key}=${(el.value ?? '').trim()}`);
        }
    });

    return parts.join('\u001F');
}

function syncGuard(container) {
    if (container.dataset.dirtyBaseline === undefined) {
        container.dataset.dirtyBaseline = snapshotContainer(container);
    }

    const isDirty = snapshotContainer(container) !== container.dataset.dirtyBaseline;
    container.dataset.dirtyState = isDirty ? 'dirty' : 'clean';

    const buttons = container.querySelectorAll('[data-dirty-submit]');
    buttons.forEach((btn) => {
        if (btn.hasAttribute('data-dirty-locked')) {
            return;
        }
        btn.disabled = !isDirty;
    });

    container.querySelectorAll('[data-dirty-hint]').forEach((hint) => {
        hint.classList.toggle('hidden', isDirty);
    });
}

function initGuards(root = document) {
    const containers = root.querySelectorAll?.('[data-dirty-guard]') ?? [];
    containers.forEach((container) => {
        if (container.dataset.dirtyInit === '1') {
            syncGuard(container);
            return;
        }
        container.dataset.dirtyInit = '1';
        requestAnimationFrame(() => {
            container.dataset.dirtyBaseline = snapshotContainer(container);
            syncGuard(container);
        });
    });
}

export function registerFormDirtyGuard() {
    if (window.__ssmfFormDirtyGuardRegistered) {
        return;
    }
    window.__ssmfFormDirtyGuardRegistered = true;

    const handleChange = (event) => {
        const container = event.target?.closest?.('[data-dirty-guard]');
        if (container) {
            syncGuard(container);
        }
    };

    document.addEventListener('input', handleChange, true);
    document.addEventListener('change', handleChange, true);
    document.addEventListener('DOMContentLoaded', () => initGuards());
    document.addEventListener('livewire:navigated', () => initGuards());
    window.addEventListener('ssmf-form-saved', () => {
        document.querySelectorAll('[data-dirty-guard]').forEach((container) => {
            container.dataset.dirtyBaseline = snapshotContainer(container);
            syncGuard(container);
        });
    });

    if (document.readyState !== 'loading') {
        initGuards();
    }

    const observer = new MutationObserver(() => initGuards());
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    }
}

