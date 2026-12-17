export function syncCsrfToken(token = null) {
    if (typeof document === 'undefined') return null;

    let meta = document.querySelector('meta[name="csrf-token"]');
    if (token && typeof token === 'string') {
        if (meta) {
            meta.setAttribute('content', token);
        }
    } else if (meta) {
        token = meta.getAttribute('content');
    }

    if (token && typeof window !== 'undefined' && window.axios) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
    }

    return token || null;
}

export function redirectToLogin() {
    if (typeof window === 'undefined') return;
    if (!window.location.pathname.startsWith('/login')) {
        window.location.assign('/login');
    }
}

export function safeReloadOnce(guardKey = 'gm_recovery_reload_ts', cooldownMs = 15000) {
    if (typeof window === 'undefined') return false;

    try {
        const lastTs = Number(window.sessionStorage.getItem(guardKey) || 0);
        const now = Date.now();
        if (lastTs && now - lastTs < cooldownMs) {
            return false;
        }
        window.sessionStorage.setItem(guardKey, String(now));
    } catch {
        // Ignorer si sessionStorage est indisponible
    }

    window.location.reload();
    return true;
}
