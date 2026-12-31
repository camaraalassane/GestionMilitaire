<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { syncCsrfToken, redirectToLogin } from '@/Utils/sessionSync';

const page = usePage();

// Détection immédiate de l'environnement et de la taille de l'écran pour éviter le saut d'affichage
const isServer = typeof window === 'undefined';
const isMobile = ref(isServer ? false : window.innerWidth < 1024);
const sidebarOpen = ref(isServer ? false : window.innerWidth >= 1024);

const userMenuOpen = ref(false);
const userMenuRef = ref(null);

const user = computed(() => page.props.auth.user);
const userName = computed(() => user.value?.name || 'Utilisateur');
const alertesCount = computed(() => page.props.alertesCount || 0);
const title = computed(() => page.props.title || 'Suivi personnel');
const todayLabel = new Date().toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });

const checkScreenSize = () => {
    const wasMobile = isMobile.value;
    isMobile.value = window.innerWidth < 1024;

    if (wasMobile && !isMobile.value) {
        sidebarOpen.value = true;
    }
    if (!wasMobile && isMobile.value) {
        sidebarOpen.value = false;
    }
};

const closeMobileMenu = () => {
    if (isMobile.value) {
        sidebarOpen.value = false;
    }
};

const handleClickOutside = (event) => {
    if (userMenuRef.value && event.target && typeof document !== 'undefined' && document.contains(event.target)) {
        if (!userMenuRef.value.contains(event.target)) {
            userMenuOpen.value = false;
        }
    }
};

const toggleUserMenu = () => {
    userMenuOpen.value = !userMenuOpen.value;
};

const toggleSidebarMobile = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

const showNotifications = () => {
    router.visit(route('alertes.index'));
};

// Aller à la page des contrats
const showContrats = () => {
    router.visit(route('contrats.index'));
};

const logout = () => {
    router.post(route('logout'));
};

const INACTIVITY_TIMEOUT_MS = 10 * 60 * 1000;
const KEEP_ALIVE_ACTIVE_INTERVAL_MS = 30 * 1000;
const ACTIVITY_STORAGE_THROTTLE_MS = 1000;
const LAST_ACTIVITY_STORAGE_KEY = 'gm_last_activity_at';
const LOGOUT_STORAGE_KEY = 'gm_logged_out_at';

let inactivityCheckTimer = null;
let lastActivityAt = Date.now();
let lastStorageSyncAt = 0;
let lastKeepAliveAt = Date.now();
let hasActivitySinceKeepAlive = false;
let isAutoLoggingOut = false;

const readSharedLastActivity = () => {
    try {
        const stored = Number(window.localStorage.getItem(LAST_ACTIVITY_STORAGE_KEY) || 0);
        if (stored > lastActivityAt) {
            lastActivityAt = stored;
        }
    } catch {
        // Ignorer si localStorage est indisponible
    }
    return lastActivityAt;
};

const markUserActivity = () => {
    if (isAutoLoggingOut) return;
    const now = Date.now();
    lastActivityAt = now;
    hasActivitySinceKeepAlive = true;

    if (now - lastStorageSyncAt >= ACTIVITY_STORAGE_THROTTLE_MS) {
        lastStorageSyncAt = now;
        try {
            window.localStorage.setItem(LAST_ACTIVITY_STORAGE_KEY, String(now));
        } catch {
            // Ignorer si localStorage est indisponible
        }
    }

    if (now - lastKeepAliveAt >= KEEP_ALIVE_ACTIVE_INTERVAL_MS) {
        pingKeepAlive();
    }
};

const performAutoLogout = async () => {
    if (isAutoLoggingOut) return;
    isAutoLoggingOut = true;

    try {
        window.localStorage.setItem(LOGOUT_STORAGE_KEY, String(Date.now()));
    } catch {
        // Ignorer si localStorage est indisponible
    }

    try {
        if (typeof window !== 'undefined' && window.axios) {
            await window.axios.post('/logout');
        }
    } catch {
        // Même si le serveur a déjà expiré la session (401/419), rediriger vers /login
    } finally {
        redirectToLogin();
    }
};

const pingKeepAlive = async () => {
    if (typeof window === 'undefined' || !window.axios || isAutoLoggingOut) return;
    lastKeepAliveAt = Date.now();
    hasActivitySinceKeepAlive = false;
    try {
        const response = await window.axios.get('/session/keep-alive');
        if (response?.data?.csrf_token) {
            syncCsrfToken(response.data.csrf_token);
        }
    } catch {
        // Les erreurs 401/419 sont interceptées globalement dans bootstrap.js
    }
};

const checkInactivityAndKeepAlive = () => {
    if (isAutoLoggingOut) return;
    const now = Date.now();
    const idleMs = now - readSharedLastActivity();

    if (idleMs >= INACTIVITY_TIMEOUT_MS) {
        performAutoLogout();
        return;
    }

    if (hasActivitySinceKeepAlive && (now - lastKeepAliveAt >= KEEP_ALIVE_ACTIVE_INTERVAL_MS)) {
        pingKeepAlive();
    }
};

const handleStorageEvent = (event) => {
    if (event.key === LOGOUT_STORAGE_KEY && event.newValue) {
        isAutoLoggingOut = true;
        redirectToLogin();
    } else if (event.key === LAST_ACTIVITY_STORAGE_KEY && event.newValue) {
        const ts = Number(event.newValue);
        if (ts > lastActivityAt) {
            lastActivityAt = ts;
        }
    }
};

const handleVisibilityOrFocus = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
        return;
    }
    checkInactivityAndKeepAlive();
};

const ACTIVITY_EVENTS = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];

onMounted(() => {
    const now = Date.now();
    lastActivityAt = now;
    try {
        window.localStorage.setItem(LAST_ACTIVITY_STORAGE_KEY, String(now));
        window.localStorage.removeItem(LOGOUT_STORAGE_KEY);
    } catch {
        // Ignorer
    }

    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('visibilitychange', handleVisibilityOrFocus);
    window.addEventListener('focus', handleVisibilityOrFocus);
    window.addEventListener('storage', handleStorageEvent);
    ACTIVITY_EVENTS.forEach((evt) => window.addEventListener(evt, markUserActivity, { passive: true }));
    inactivityCheckTimer = window.setInterval(checkInactivityAndKeepAlive, 15 * 1000);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkScreenSize);
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('visibilitychange', handleVisibilityOrFocus);
    window.removeEventListener('focus', handleVisibilityOrFocus);
    window.removeEventListener('storage', handleStorageEvent);
    ACTIVITY_EVENTS.forEach((evt) => window.removeEventListener(evt, markUserActivity));
    if (inactivityCheckTimer !== null) {
        window.clearInterval(inactivityCheckTimer);
        inactivityCheckTimer = null;
    }
});
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <Sidebar v-model:is-open="sidebarOpen" :is-mobile="isMobile" @close-mobile="closeMobileMenu" />

        <div
            :class="['transition-all duration-300 print:!ml-0 print:!p-0 print:!w-full', !isMobile && sidebarOpen ? 'lg:ml-64' : (!isMobile ? 'lg:ml-20' : '')]">

            <header class="bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 shadow-md z-10 border-b border-sky-600/30 print:hidden">
                <div class="flex justify-between items-center px-4 py-3">
                    <button @click="toggleSidebarMobile" :aria-label="sidebarOpen ? 'Fermer le menu' : 'Ouvrir le menu'" class="lg:hidden text-white">
                        <AppIcon name="menu" :size="22" />
                    </button>

                    <div class="lg:hidden flex-1 text-center min-w-0 px-2">
                        <slot name="header">
                            <h1 class="text-lg font-semibold text-white truncate">{{ title }}</h1>
                        </slot>
                    </div>

                    <div class="hidden lg:block flex-1 min-w-0 pr-4">
                        <slot name="header">
                            <h1 class="text-xl font-semibold text-white truncate">{{ title }}</h1>
                        </slot>
                    </div>

                    <div class="lg:hidden w-8"></div>

                    <div class="flex items-center gap-4">
                        <span class="hidden md:inline text-xs font-medium text-sky-100 capitalize">{{ todayLabel }}</span>

                        <button v-if="$page.props.auth.user.role !== 1" @click="showNotifications" class="relative text-white hover:text-sky-200"
                            title="Alertes" aria-label="Alertes">
                            <AppIcon name="bell" :size="20" />
                            <span v-if="alertesCount > 0"
                                class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-4 h-4 flex items-center justify-center">
                                {{ alertesCount > 9 ? '9+' : alertesCount }}
                            </span>
                        </button>

                        <div class="relative" ref="userMenuRef">
                            <button @click="toggleUserMenu" :aria-label="'Menu utilisateur : ' + userName"
                                class="flex items-center gap-2 text-white hover:text-sky-200">
                                <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                                    <i class="pi pi-user"></i>
                                </div>
                                <span class="text-sm hidden md:inline">{{ userName }}</span>
                                <i class="pi pi-chevron-down text-xs hidden md:inline"></i>
                            </button>
                            <div v-if="userMenuOpen"
                                class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-20 border border-gray-200">
                                <Link :href="route('profile.edit')"
                                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="pi pi-user mr-2"></i> Mon profil
                                </Link>
                                <button @click="logout"
                                    class="flex items-center w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                    <i class="pi pi-sign-out mr-2"></i> Déconnexion
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="p-4 print:p-0 print:m-0">
                <slot />
            </main>
        </div>
    </div>
</template>

<style scoped>
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}
</style>
