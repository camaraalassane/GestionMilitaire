import { router } from '@inertiajs/vue3';

export function isInteractiveTarget(domEvent) {
    const target = domEvent?.target;
    if (!target || typeof target.closest !== 'function') {
        return false;
    }

    return Boolean(target.closest('button, a, input, select, textarea, label, [role="button"], .p-button, .p-select, .p-checkbox'));
}

export function handleTableRowClick(event, getHref) {
    const originalEvent = event?.originalEvent ?? event;
    if (isInteractiveTarget(originalEvent)) {
        return;
    }

    const rowData = event?.data ?? event;
    const href = typeof getHref === 'function' ? getHref(rowData) : null;
    if (href) {
        router.visit(href);
    }
}
