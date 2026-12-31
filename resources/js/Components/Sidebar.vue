<script setup>
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import NavLink from './NavLink.vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false
    },
    isMobile: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:isOpen', 'closeMobile']);

const page = usePage();
const alertesCount = computed(() => page.props.alertesCount || 0);

// Logo Application
const logoExists = ref(true);
const logoUrl = ref('/images/logo-dttia.png');

const toggleSidebar = () => {
    emit('update:isOpen', !props.isOpen);
};

const closeMobileMenu = () => {
    emit('closeMobile');
};

const handleNavClick = () => {
    if (props.isMobile) {
        closeMobileMenu();
    }
};

const menuGroups = computed(() => {
    if (page.props.auth.user.role === 1) {
        return [
            {
                label: 'Administration',
                items: [
                    { name: 'Utilisateurs', href: '/users', icon: 'users' },
                    { name: 'Journal d\'activités', href: '/activity-logs', icon: 'history' },
                ],
            },
        ];
    }

    return [
        {
            label: 'Espace de travail',
            items: [
                { name: 'Tableau de bord', href: '/dashboard', icon: 'grid' },
                { name: 'Prise d\'Armes (SPA)', href: '/prise-armes', icon: 'flag' },
                { name: 'Militaires', href: '/militaires', icon: 'id' },
                { name: 'Alertes', href: '/alertes', icon: 'bell' },
                { name: 'Éligibilités', href: '/eligibilites', icon: 'check' },
                { name: 'Avancement', href: '/avancements', icon: 'career' },
                { name: 'Contrats', href: '/contrats', icon: 'contract' },
                { name: 'Grades', href: '/grades', icon: 'star' },
                { name: 'Certificats', href: '/certificats', icon: 'certificate' },
            ],
        },
        {
            label: 'Système',
            items: [
                { name: 'Configuration', href: '/configurations', icon: 'settings' },
            ],
        },
    ];
});

const userInitials = computed(() => {
    const name = String(page.props.auth.user?.name || 'GM').trim();
    const parts = name.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.slice(0, 2).toUpperCase();
});

const isActive = (href) => {
    return window.location.pathname === href || window.location.pathname.startsWith(href + '/');
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <!-- Menu version desktop -->
    <aside :class="[
        'print:hidden bg-gradient-to-b from-sky-800 via-sky-700 to-sky-800 text-white h-screen fixed left-0 top-0 z-40 transition-all duration-300 shadow-2xl border-r border-sky-600/40',
        isOpen && !isMobile ? 'w-64' : (isMobile ? 'w-64' : 'w-20'),
        isMobile && !isOpen ? '-translate-x-full' : 'translate-x-0'
    ]">
        <div class="flex flex-col h-full">
            <!-- Logo et titre -->
            <div class="flex items-center justify-between p-3 border-b border-white/15">
                <!-- Logo toujours visible -->
                <div class="flex items-center overflow-hidden">
                    <img v-if="logoExists" :src="logoUrl" alt="Gestion Militaire"
                        class="h-9 w-9 object-contain rounded-full bg-white/10 p-0.5 transition-all duration-300 shrink-0 shadow-sm" />
                    <!-- Titre visible uniquement quand menu ouvert OU sur mobile -->
                    <h3 v-if="(isOpen || !isMobile) && !isMobile"
                        class="text-white font-bold text-base ml-2 whitespace-nowrap tracking-wide" translate="no">
                        Gestion Militaire
                    </h3>
                    <h3 v-if="isMobile" class="text-white font-bold text-base ml-2 whitespace-nowrap tracking-wide" translate="no">
                        Gestion Militaire
                    </h3>
                </div>

                <!-- Bouton toggle (caché sur mobile) -->
                <button v-if="!isMobile" @click="toggleSidebar"
                    :aria-label="isOpen ? 'Réduire le menu' : 'Développer le menu'"
                    class="bg-white/15 rounded-full p-1 text-white hover:bg-white/25 transition-colors shrink-0 ml-2">
                    <i :class="isOpen ? 'pi pi-chevron-left' : 'pi pi-chevron-right'" class="text-xs"></i>
                </button>

                <!-- Bouton fermeture mobile -->
                <button v-if="isMobile" @click="closeMobileMenu"
                    aria-label="Fermer le menu"
                    class="bg-white/15 rounded-full p-1 text-white hover:bg-white/25 transition-colors shrink-0 ml-2">
                    <i class="pi pi-times text-xs"></i>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-3 px-2 no-scrollbar" style="scrollbar-width: none; -ms-overflow-style: none;">
                <div v-for="(group, gIdx) in menuGroups" :key="group.label" :class="gIdx > 0 ? 'mt-4 pt-3 border-t border-white/10' : ''">
                    <p v-if="isMobile || isOpen" class="mb-1.5 px-3 text-[11px] font-bold tracking-[0.12em] text-sky-100 uppercase">
                        {{ group.label }}
                    </p>
                    <ul class="space-y-0.5">
                        <li v-for="item in group.items" :key="item.name" class="relative group">
                            <NavLink :href="item.href" :active="isActive(item.href)" @click="handleNavClick">
                                <template #default>
                                    <span v-if="isActive(item.href)" aria-hidden="true"
                                        class="absolute inset-y-1.5 left-0 w-[3px] rounded-full bg-white"></span>
                                    <div :class="['flex items-center w-full py-0.5', (isMobile || isOpen) ? 'justify-between px-1' : 'justify-center']">
                                        <div class="flex items-center min-w-0">
                                            <!-- Icône SVG toujours visible -->
                                            <span :class="isActive(item.href) ? 'text-white' : 'text-sky-100/90'">
                                                <AppIcon :name="item.icon" :size="19" />
                                            </span>

                                            <!-- Texte : visible sur mobile ou quand menu ouvert -->
                                            <span v-if="isMobile || isOpen" class="ml-2.5 whitespace-nowrap text-sm truncate">
                                                {{ item.name }}
                                            </span>

                                            <!-- Tooltip au survol quand menu réduit (desktop uniquement) -->
                                            <div v-if="!isMobile && !isOpen"
                                                class="absolute left-full ml-2 px-2 py-1 bg-slate-800 text-white text-xs rounded whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-50 shadow-md">
                                                {{ item.name }}
                                            </div>
                                        </div>

                                        <!-- Badge alertes -->
                                        <span v-if="item.name === 'Alertes' && alertesCount > 0 && (isMobile || isOpen)"
                                            class="bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full ml-2 shrink-0">
                                            {{ alertesCount > 99 ? '99+' : alertesCount }}
                                        </span>
                                    </div>
                                </template>
                            </NavLink>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Utilisateur & Déconnexion -->
            <div class="border-t border-white/15 p-2.5 space-y-2">
                <div v-if="isMobile || isOpen" class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg bg-white/10">
                    <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-white/20 text-xs font-extrabold text-white border border-white/25">
                        {{ userInitials }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white truncate">{{ page.props.auth.user?.name || 'Utilisateur' }}</p>
                        <p class="text-[11px] text-sky-100 truncate">{{ page.props.auth.user?.role === 1 ? 'Administration' : 'Gestion RH DTTIA' }}</p>
                    </div>
                </div>
                <button @click="logout"
                    :class="['w-full flex items-center text-white hover:bg-white/15 rounded-lg py-1.5 transition-colors relative group', (isMobile || isOpen) ? 'px-2.5' : 'justify-center px-1']">
                    <AppIcon name="logout" :size="18" />

                    <!-- Texte : visible sur mobile ou quand menu ouvert -->
                    <span v-if="isMobile || isOpen" class="ml-2.5 whitespace-nowrap text-sm">Déconnexion</span>

                    <!-- Tooltip au survol quand menu réduit (desktop uniquement) -->
                    <div v-if="!isMobile && !isOpen"
                        class="absolute left-full ml-2 px-2 py-1 bg-slate-800 text-white text-xs rounded whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none z-50 shadow-md">
                        Déconnexion
                    </div>
                </button>
            </div>
        </div>
    </aside>

    <!-- Overlay pour mobile -->
    <div v-if="isMobile && isOpen" @click="closeMobileMenu"
        class="fixed inset-0 bg-black bg-opacity-50 z-30 transition-opacity duration-300"></div>
</template>

<style scoped>
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}

.sidebar-scroll::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
}

.sidebar-scroll::-webkit-scrollbar-track {
    background: #0284c7;
}

.sidebar-scroll::-webkit-scrollbar-thumb {
    background: #0e7490;
    border-radius: 5px;
}

.sidebar-scroll::-webkit-scrollbar-thumb:hover {
    background: #155e75;
}

.pi {
    font-size: 1.25rem;
}

.group-hover\:opacity-100 {
    opacity: 1;
}

.opacity-0 {
    opacity: 0;
}

.transition-opacity {
    transition-property: opacity;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}

.whitespace-nowrap {
    white-space: nowrap;
}

.shrink-0 {
    flex-shrink: 0;
}

.overflow-hidden {
    overflow: hidden;
}
</style>
