<script setup>
import { ref, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import Checkbox from 'primevue/checkbox';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    regions: { type: Array, default: () => [] },
    unites: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
});

const toast = useToast();
const page = usePage();
const activeTab = ref('unites');

watch(() => page.props.flash, (flash) => {
    if (flash?.error) {
        toast.add({ severity: 'error', summary: 'Action refusée', detail: flash.error, life: 5000 });
    }
    if (flash?.success) {
        toast.add({ severity: 'success', summary: 'Succès', detail: flash.success, life: 3500 });
    }
}, { immediate: true, deep: true });

// ==========================================
// FILTRES ET RECHERCHE
// ==========================================
const searchUnite = ref('');
const filterRegion = ref(null);
const filterCategorie = ref(null);
const searchRegion = ref('');
const searchPosition = ref('');

const categorieOptions = [
    { label: 'Toutes les catégories', value: null },
    { label: 'Propre à la DTTIA', value: 'propre_dttia' },
    { label: 'Structure de Détachement', value: 'detachement' },
    { label: 'Stage', value: 'stage' },
    { label: 'École / Formation', value: 'formation' },
];

const categorieFormOptions = categorieOptions.filter(o => o.value !== null);

const tableauSpaOptions = [
    { label: 'Tableau B — Institutions & Commandements', value: 'B' },
    { label: 'Tableau B1 — Structures & Organismes Spécialisés', value: 'B1' },
    { label: 'Tableau B2 — Directions, Écoles & Stages', value: 'B2' },
    { label: 'Tableau B3 — Autres Structures & Ministères', value: 'B3' },
];

const baseTypeUniteOptions = [
    'Compagnie / CCL',
    'Compagnie / CTA',
    'Compagnie / CIM',
    'Compagnie / CSK',
    'Escadron / EEI',
    'Direction Régionale',
    'État-Major / PC',
    'GTIA',
    'Institution / Commandement',
    'Structure / Organisme spécialisé',
    'Structure de détachement',
    'Ministère / Organisme partenaire',
    'École / Centre de formation',
    'École / Instruction',
    'Stage',
    'Unité DTTIA',
];

const typeUniteFormOptions = computed(() => {
    const set = new Set(baseTypeUniteOptions);
    for (const u of props.unites) {
        if (u?.type && String(u.type).trim()) {
            set.add(String(u.type).trim());
        }
    }
    return Array.from(set).sort((a, b) => a.localeCompare(b, 'fr'));
});

const regionOptionsWithAll = computed(() => [
    { label: 'Toutes les régions DRTTIA', value: null },
    ...props.regions.map(r => ({ label: r.nom || r.code, value: r.id })),
]);

const regionFormOptions = computed(() =>
    props.regions.map(r => ({ label: r.nom ? `${r.code} (${r.nom})` : r.code, value: r.id }))
);

const positionTypeOptions = [
    { label: 'Administrative', value: 'administrative' },
    { label: 'Opérationnelle', value: 'operationnelle' },
];

const categorieMeta = (cat) => {
    const map = {
        propre_dttia: { label: 'Propre DTTIA', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200', icon: 'pi-building' },
        detachement: { label: 'Détachement', cls: 'bg-sky-100 text-sky-900 border-sky-200', icon: 'pi-briefcase' },
        stage: { label: 'Stage', cls: 'bg-amber-100 text-amber-800 border-amber-200', icon: 'pi-compass' },
        formation: { label: 'Formation / École', cls: 'bg-indigo-100 text-indigo-800 border-indigo-200', icon: 'pi-book' },
    };
    return map[cat] || { label: cat, cls: 'bg-slate-100 text-slate-700 border-slate-200', icon: 'pi-tag' };
};

const filteredUnites = computed(() => {
    const q = searchUnite.value.toLowerCase().trim();
    return props.unites.filter(u => {
        const matchesSearch = !q
            || u.nom.toLowerCase().includes(q)
            || (u.code && u.code.toLowerCase().includes(q))
            || (u.type && u.type.toLowerCase().includes(q))
            || (u.region?.code && u.region.code.toLowerCase().includes(q));
        const matchesRegion = filterRegion.value === null || filterRegion.value === undefined || u.region_id === filterRegion.value;
        const matchesCat = filterCategorie.value === null || filterCategorie.value === undefined || u.categorie === filterCategorie.value;
        return matchesSearch && matchesRegion && matchesCat;
    });
});

const unitesPerPage = 25;
const unitesCurrentPage = ref(1);
watch([searchUnite, filterRegion, filterCategorie], () => {
    unitesCurrentPage.value = 1;
});
const unitesTotalPages = computed(() => Math.max(1, Math.ceil(filteredUnites.value.length / unitesPerPage)));
const unitesStartIndex = computed(() => (unitesCurrentPage.value - 1) * unitesPerPage);
const unitesEndIndex = computed(() => unitesStartIndex.value + unitesPerPage);
const paginatedUnites = computed(() => filteredUnites.value.slice(unitesStartIndex.value, unitesEndIndex.value));

const filteredRegions = computed(() => {
    const q = searchRegion.value.toLowerCase().trim();
    if (!q) return props.regions;
    return props.regions.filter(r =>
        r.code.toLowerCase().includes(q)
        || r.nom.toLowerCase().includes(q)
        || (r.description && r.description.toLowerCase().includes(q))
    );
});

const filteredPositions = computed(() => {
    const q = searchPosition.value.toLowerCase().trim();
    if (!q) return props.positions;
    return props.positions.filter(p =>
        p.nom.toLowerCase().includes(q)
        || (p.code && p.code.toLowerCase().includes(q))
        || (p.description && p.description.toLowerCase().includes(q))
    );
});

// ==========================================
// SUPPRESSION AVEC CONFIRMATION
// ==========================================
const deleteDialogVisible = ref(false);
const deletingItem = ref(false);
const deleteType = ref(null);
const deleteItem = ref(null);
const deleteDialogTitle = ref('');
const deleteDialogMessage = ref('');

const triggerDelete = (type, item) => {
    deleteType.value = type;
    deleteItem.value = item;
    if (type === 'unite') {
        deleteDialogTitle.value = `Supprimer « ${item.nom} » ?`;
        deleteDialogMessage.value = 'Cette structure sera retirée des listes de sélection. La suppression est bloquée si des militaires y sont rattachés.';
    } else if (type === 'region') {
        deleteDialogTitle.value = `Supprimer la région « ${item.code} » ?`;
        deleteDialogMessage.value = 'La suppression est bloquée si des unités ou des militaires sont rattachés à cette région.';
    } else if (type === 'position') {
        deleteDialogTitle.value = `Supprimer la position « ${item.nom} » ?`;
        deleteDialogMessage.value = 'La suppression est bloquée si des fiches militaires utilisent cette position.';
    }
    deleteDialogVisible.value = true;
};

const executeDelete = () => {
    if (!deleteItem.value || !deleteType.value) return;
    deletingItem.value = true;
    const routeName = {
        unite: 'configurations.unites.destroy',
        region: 'configurations.regions.destroy',
        position: 'configurations.positions.destroy',
    }[deleteType.value];

    router.delete(route(routeName, deleteItem.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingItem.value = false;
            deleteDialogVisible.value = false;
            deleteItem.value = null;
            deleteType.value = null;
        },
    });
};

// ==========================================
// MODALE UNITÉ / STRUCTURE
// ==========================================
const uniteDialogVisible = ref(false);
const uniteEditMode = ref(false);
const savingUnite = ref(false);
const uniteErrors = ref({});
const uniteForm = ref({
    id: null,
    nom: '',
    code: '',
    categorie: 'propre_dttia',
    region_id: null,
    tableau_spa: null,
    type: 'Unité DTTIA',
    est_operationnelle: true,
    propager_militaires: true,
});

watch(() => uniteForm.value.categorie, (newCat) => {
    if (newCat === 'detachement' || newCat === 'stage') {
        uniteForm.value.region_id = null;
    }
    if (newCat === 'propre_dttia') {
        uniteForm.value.tableau_spa = null;
    }
});

const openCreateUniteDialog = () => {
    uniteEditMode.value = false;
    uniteErrors.value = {};
    const initialCat = filterCategorie.value || 'propre_dttia';
    uniteForm.value = {
        id: null,
        nom: '',
        code: '',
        categorie: initialCat,
        region_id: (initialCat === 'detachement' || initialCat === 'stage') ? null : (filterRegion.value || null),
        tableau_spa: null,
        type: initialCat === 'detachement' ? 'Structure de détachement' : (initialCat === 'stage' ? 'Stage' : (initialCat === 'formation' ? 'École / Centre de formation' : 'Unité DTTIA')),
        est_operationnelle: true,
        propager_militaires: true,
    };
    uniteDialogVisible.value = true;
};

const editUnite = (u) => {
    uniteEditMode.value = true;
    uniteErrors.value = {};
    uniteForm.value = {
        id: u.id,
        nom: u.nom,
        code: u.code || '',
        categorie: u.categorie || 'propre_dttia',
        region_id: u.region_id ?? null,
        tableau_spa: u.tableau_spa ?? null,
        type: u.type || 'Unité DTTIA',
        est_operationnelle: Boolean(u.est_operationnelle),
        propager_militaires: true,
    };
    uniteDialogVisible.value = true;
};

const showValidationErrors = (errors, targetRef) => {
    targetRef.value = errors || {};
    const firstMsg = Object.values(errors || {}).flat()[0];
    if (firstMsg) {
        toast.add({ severity: 'error', summary: 'Erreur de validation', detail: firstMsg, life: 4500 });
    }
};

const saveUnite = () => {
    uniteErrors.value = {};
    if (!uniteForm.value.nom?.trim()) {
        uniteErrors.value = { nom: 'Le nom de l\'unité ou structure est obligatoire.' };
        toast.add({ severity: 'warn', summary: 'Champ requis', detail: uniteErrors.value.nom, life: 3000 });
        return;
    }
    if (uniteForm.value.categorie === 'propre_dttia' && !uniteForm.value.region_id) {
        uniteErrors.value = { region_id: 'Veuillez choisir la DRTTIA de rattachement pour une unité propre à la DTTIA.' };
        toast.add({ severity: 'warn', summary: 'Région requise', detail: uniteErrors.value.region_id, life: 3500 });
        return;
    }
    savingUnite.value = true;
    const opts = {
        preserveScroll: true,
        onSuccess: () => { uniteDialogVisible.value = false; },
        onError: (errors) => showValidationErrors(errors, uniteErrors),
        onFinish: () => { savingUnite.value = false; },
    };
    if (uniteEditMode.value) {
        router.put(route('configurations.unites.update', uniteForm.value.id), uniteForm.value, opts);
    } else {
        router.post(route('configurations.unites.store'), uniteForm.value, opts);
    }
};

// ==========================================
// MODALE RÉGION DRTTIA
// ==========================================
const regionDialogVisible = ref(false);
const regionEditMode = ref(false);
const savingRegion = ref(false);
const regionErrors = ref({});
const regionForm = ref({
    id: null,
    code: '',
    nom: '',
    description: '',
    ordre: 0,
    propager_militaires: true,
});

const openCreateRegionDialog = () => {
    regionEditMode.value = false;
    regionErrors.value = {};
    regionForm.value = {
        id: null,
        code: '',
        nom: '',
        description: '',
        ordre: props.regions.length + 1,
        propager_militaires: true,
    };
    regionDialogVisible.value = true;
};

const editRegion = (r) => {
    regionEditMode.value = true;
    regionErrors.value = {};
    regionForm.value = {
        id: r.id,
        code: r.code,
        nom: r.nom,
        description: r.description || '',
        ordre: r.ordre ?? 0,
        propager_militaires: true,
    };
    regionDialogVisible.value = true;
};

const saveRegion = () => {
    regionErrors.value = {};
    if (!regionForm.value.code?.trim() || !regionForm.value.nom?.trim()) {
        if (!regionForm.value.code?.trim()) regionErrors.value.code = 'Le code de la région est obligatoire.';
        if (!regionForm.value.nom?.trim()) regionErrors.value.nom = 'Le nom de la région est obligatoire.';
        toast.add({ severity: 'warn', summary: 'Champs requis', detail: 'Le code et le nom de la région sont obligatoires.', life: 3000 });
        return;
    }
    savingRegion.value = true;
    const opts = {
        preserveScroll: true,
        onSuccess: () => { regionDialogVisible.value = false; },
        onError: (errors) => showValidationErrors(errors, regionErrors),
        onFinish: () => { savingRegion.value = false; },
    };
    if (regionEditMode.value) {
        router.put(route('configurations.regions.update', regionForm.value.id), regionForm.value, opts);
    } else {
        router.post(route('configurations.regions.store'), regionForm.value, opts);
    }
};

// ==========================================
// MODALE POSITION
// ==========================================
const positionDialogVisible = ref(false);
const positionEditMode = ref(false);
const savingPosition = ref(false);
const positionErrors = ref({});
const positionForm = ref({
    id: null,
    nom: '',
    code: '',
    type: 'administrative',
    description: '',
    est_active: true,
    propager_militaires: true,
});

const openCreatePositionDialog = () => {
    positionEditMode.value = false;
    positionErrors.value = {};
    positionForm.value = {
        id: null,
        nom: '',
        code: '',
        type: 'administrative',
        description: '',
        est_active: true,
        propager_militaires: true,
    };
    positionDialogVisible.value = true;
};

const editPosition = (p) => {
    positionEditMode.value = true;
    positionErrors.value = {};
    positionForm.value = {
        id: p.id,
        nom: p.nom,
        code: p.code || '',
        type: p.type || 'administrative',
        description: p.description || '',
        est_active: p.est_active !== false,
        propager_militaires: true,
    };
    positionDialogVisible.value = true;
};

const savePosition = () => {
    positionErrors.value = {};
    if (!positionForm.value.nom?.trim()) {
        positionErrors.value = { nom: 'Le libellé de la position est obligatoire.' };
        toast.add({ severity: 'warn', summary: 'Champ requis', detail: positionErrors.value.nom, life: 3000 });
        return;
    }
    savingPosition.value = true;
    const opts = {
        preserveScroll: true,
        onSuccess: () => { positionDialogVisible.value = false; },
        onError: (errors) => showValidationErrors(errors, positionErrors),
        onFinish: () => { savingPosition.value = false; },
    };
    if (positionEditMode.value) {
        router.put(route('configurations.positions.update', positionForm.value.id), positionForm.value, opts);
    } else {
        router.post(route('configurations.positions.store'), positionForm.value, opts);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="font-bold text-xl text-white flex items-center gap-2">
                        <i class="pi pi-cog text-sky-200"></i>
                        Configuration des Régions, Unités & Positions
                    </h2>
                    <p class="text-xs text-sky-100 mt-0.5">
                        Gestion des 8 DRTTIA, des unités propres à la DTTIA, des positions de détachement, stages, formations et positions administratives
                    </p>
                </div>
            </div>
        </template>

        <Toast />

        <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Cartes de synthèse -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center text-lg shrink-0">
                        <i class="pi pi-map"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-2xl font-bold text-slate-900 leading-tight">{{ stats.total_regions ?? 0 }}</div>
                        <div class="text-xs text-slate-500 font-medium truncate">Régions DRTTIA</div>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-lg shrink-0">
                        <i class="pi pi-building"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-2xl font-bold text-emerald-700 leading-tight">{{ stats.unites_propres_dttia ?? 0 }}</div>
                        <div class="text-xs text-slate-500 font-medium truncate">Unités Propres DTTIA</div>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center text-lg shrink-0">
                        <i class="pi pi-briefcase"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-2xl font-bold text-blue-800 leading-tight">{{ stats.unites_detachement ?? 0 }}</div>
                        <div class="text-xs text-slate-500 font-medium truncate">Structures de Détachement</div>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg shrink-0">
                        <i class="pi pi-compass"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-2xl font-bold text-slate-900 leading-tight">{{ stats.total_positions ?? 0 }}</div>
                        <div class="text-xs text-slate-500 font-medium truncate">Positions administratives</div>
                    </div>
                </div>
            </div>

            <!-- Navigation par onglets -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="flex border-b border-slate-200 bg-slate-50/70 px-4 pt-3 gap-2 overflow-x-auto">
                    <button
                        @click="activeTab = 'unites'"
                        :class="[
                            'px-4 py-2.5 font-semibold text-sm rounded-t-lg transition-all flex items-center gap-2 border-b-2 whitespace-nowrap cursor-pointer',
                            activeTab === 'unites'
                                ? 'bg-white text-sky-800 border-sky-600 shadow-sm'
                                : 'text-slate-600 border-transparent hover:text-slate-900 hover:bg-slate-100/60'
                        ]"
                    >
                        <i class="pi pi-shield"></i>
                        <span>Unités & Structures ({{ unites.length }})</span>
                    </button>

                    <button
                        @click="activeTab = 'regions'"
                        :class="[
                            'px-4 py-2.5 font-semibold text-sm rounded-t-lg transition-all flex items-center gap-2 border-b-2 whitespace-nowrap cursor-pointer',
                            activeTab === 'regions'
                                ? 'bg-white text-sky-800 border-sky-600 shadow-sm'
                                : 'text-slate-600 border-transparent hover:text-slate-900 hover:bg-slate-100/60'
                        ]"
                    >
                        <i class="pi pi-map"></i>
                        <span>Régions DRTTIA ({{ regions.length }})</span>
                    </button>

                    <button
                        @click="activeTab = 'positions'"
                        :class="[
                            'px-4 py-2.5 font-semibold text-sm rounded-t-lg transition-all flex items-center gap-2 border-b-2 whitespace-nowrap cursor-pointer',
                            activeTab === 'positions'
                                ? 'bg-white text-sky-800 border-sky-600 shadow-sm'
                                : 'text-slate-600 border-transparent hover:text-slate-900 hover:bg-slate-100/60'
                        ]"
                    >
                        <i class="pi pi-compass"></i>
                        <span>Positions ({{ positions.length }})</span>
                    </button>
                </div>

                <!-- ONGLET 1 : UNITÉS & STRUCTURES -->
                <div v-if="activeTab === 'unites'" class="p-5 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <div class="flex flex-wrap items-center gap-3 flex-1">
                        <div class="relative w-full sm:w-64">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs pointer-events-none z-10"></i>
                            <InputText v-model="searchUnite" placeholder="Rechercher une unité, détachement..." aria-label="Rechercher une unité ou structure" class="w-full !pl-9 text-xs" />
                        </div>
                            <Select v-model="filterRegion" :options="regionOptionsWithAll" optionLabel="label" optionValue="value"
                                placeholder="Filtrer par DRTTIA" class="w-full sm:w-56 text-xs" showClear />
                            <Select v-model="filterCategorie" :options="categorieOptions" optionLabel="label" optionValue="value"
                                placeholder="Catégorie" class="w-full sm:w-52 text-xs" showClear />
                        </div>

                        <Button label="Nouvelle unité / structure" icon="pi pi-plus"
                            class="!bg-sky-700 hover:!bg-sky-800 text-white text-xs px-3 py-2 shrink-0 border-0 cursor-pointer"
                            @click="openCreateUniteDialog" />
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Unité / Structure / Position</th>
                                    <th class="py-2.5 px-3">Catégorie</th>
                                    <th class="py-2.5 px-3">Région (DRTTIA)</th>
                                    <th class="py-2.5 px-3">Type</th>
                                    <th class="py-2.5 px-3 text-center">Effectif</th>
                                    <th class="py-2.5 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <tr v-for="u in paginatedUnites" :key="u.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="py-2.5 px-3">
                                        <div class="font-semibold text-slate-900">{{ u.nom }}</div>
                                        <div v-if="u.tableau_spa || u.code" class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-500">
                                            <span v-if="u.code" class="font-mono">Code : {{ u.code }}</span>
                                            <span v-if="u.tableau_spa" class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px]">
                                                SPA Tableau {{ u.tableau_spa }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span :class="['inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border', categorieMeta(u.categorie).cls]">
                                            <i :class="['pi text-[10px]', categorieMeta(u.categorie).icon]"></i>
                                            {{ categorieMeta(u.categorie).label }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span v-if="u.region" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                                            {{ u.region.code }}
                                        </span>
                                        <span v-else class="text-slate-600 italic">Toutes DRTTIA (externe)</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ u.type || '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800">
                                            {{ u.militaires_count ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                        <button type="button" @click="editUnite(u)" title="Modifier" :aria-label="'Modifier ' + u.nom"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-sky-700 hover:bg-sky-50 cursor-pointer">
                                            <i class="pi pi-pencil text-xs"></i>
                                        </button>
                                        <button type="button" @click="triggerDelete('unite', u)" title="Supprimer" :aria-label="'Supprimer ' + u.nom"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-red-700 hover:bg-red-50 cursor-pointer">
                                            <i class="pi pi-trash text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredUnites.length === 0">
                                    <td colspan="6" class="py-8 text-center text-slate-600 italic">
                                        Aucune unité ou structure trouvée.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-2 pt-1">
                        <div>
                            Affichage de {{ filteredUnites.length ? unitesStartIndex + 1 : 0 }} à {{ Math.min(unitesEndIndex, filteredUnites.length) }} sur {{ filteredUnites.length }} éléments
                        </div>
                        <div class="flex items-center gap-1">
                            <Button icon="pi pi-chevron-left" text aria-label="Page précédente" :disabled="unitesCurrentPage === 1" class="!w-8 !h-8" @click="unitesCurrentPage--" />
                            <span class="px-2 font-medium text-slate-700">Page {{ unitesCurrentPage }} / {{ unitesTotalPages }}</span>
                            <Button icon="pi pi-chevron-right" text aria-label="Page suivante" :disabled="unitesCurrentPage >= unitesTotalPages" class="!w-8 !h-8" @click="unitesCurrentPage++" />
                        </div>
                    </div>
                </div>

                <!-- ONGLET 2 : RÉGIONS DRTTIA -->
                <div v-if="activeTab === 'regions'" class="p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <div class="relative w-full sm:w-72">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs pointer-events-none z-10"></i>
                            <InputText v-model="searchRegion" placeholder="Rechercher par code ou nom..." aria-label="Rechercher une région par code ou nom" class="w-full !pl-9 text-xs" />
                        </div>
                        <Button label="Nouvelle Région" icon="pi pi-plus"
                            class="!bg-sky-700 hover:!bg-sky-800 text-white text-xs px-3 py-2 shrink-0 border-0 cursor-pointer"
                            @click="openCreateRegionDialog" />
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Code Officiel</th>
                                    <th class="py-2.5 px-3">Libellé de la Région</th>
                                    <th class="py-2.5 px-3">Description</th>
                                    <th class="py-2.5 px-3 text-center">Unités</th>
                                    <th class="py-2.5 px-3 text-center">Militaires</th>
                                    <th class="py-2.5 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <tr v-for="r in filteredRegions" :key="r.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="py-2.5 px-3 font-mono font-bold text-sky-800">
                                        <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-900 border border-sky-200">{{ r.code }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-900">{{ r.nom }}</td>
                                    <td class="py-2.5 px-3 text-slate-500">{{ r.description || '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-800 font-bold">{{ r.unites_count ?? 0 }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-bold">{{ r.militaires_count ?? 0 }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                        <button type="button" @click="editRegion(r)" title="Modifier" :aria-label="'Modifier ' + r.code"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-sky-700 hover:bg-sky-50 cursor-pointer">
                                            <i class="pi pi-pencil text-xs"></i>
                                        </button>
                                        <button type="button" @click="triggerDelete('region', r)" title="Supprimer" :aria-label="'Supprimer ' + r.code"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-red-700 hover:bg-red-50 cursor-pointer">
                                            <i class="pi pi-trash text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredRegions.length === 0">
                                    <td colspan="6" class="py-8 text-center text-slate-600 italic">Aucune région trouvée.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ONGLET 3 : POSITIONS -->
                <div v-if="activeTab === 'positions'" class="p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200">
                        <div class="relative w-full sm:w-72">
                            <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs pointer-events-none z-10"></i>
                            <InputText v-model="searchPosition" placeholder="Rechercher une position..." aria-label="Rechercher une position" class="w-full !pl-9 text-xs" />
                        </div>
                        <Button label="Nouvelle Position" icon="pi pi-plus"
                            class="!bg-sky-700 hover:!bg-sky-800 text-white text-xs px-3 py-2 shrink-0 border-0 cursor-pointer"
                            @click="openCreatePositionDialog" />
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-100 text-slate-700 font-semibold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Libellé de la Position</th>
                                    <th class="py-2.5 px-3">Code</th>
                                    <th class="py-2.5 px-3">Type</th>
                                    <th class="py-2.5 px-3">Description</th>
                                    <th class="py-2.5 px-3 text-center">Statut</th>
                                    <th class="py-2.5 px-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                <tr v-for="p in filteredPositions" :key="p.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="py-2.5 px-3 font-semibold text-slate-900">{{ p.nom }}</td>
                                    <td class="py-2.5 px-3 font-mono text-slate-600">{{ p.code || '-' }}</td>
                                    <td class="py-2.5 px-3">
                                        <span :class="[
                                            'px-2 py-0.5 rounded text-[11px] font-semibold',
                                            p.type === 'operationnelle' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'
                                        ]">
                                            {{ p.type === 'operationnelle' ? 'Opérationnelle' : 'Administrative' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-500">{{ p.description || '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span :class="['px-2 py-0.5 rounded-full text-[11px] font-semibold', p.est_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600']">
                                            {{ p.est_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                        <button type="button" @click="editPosition(p)" title="Modifier" :aria-label="'Modifier ' + p.nom"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-sky-700 hover:bg-sky-50 cursor-pointer">
                                            <i class="pi pi-pencil text-xs"></i>
                                        </button>
                                        <button type="button" @click="triggerDelete('position', p)" title="Supprimer" :aria-label="'Supprimer ' + p.nom"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-md text-red-700 hover:bg-red-50 cursor-pointer">
                                            <i class="pi pi-trash text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredPositions.length === 0">
                                    <td colspan="6" class="py-8 text-center text-slate-600 italic">Aucune position trouvée.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODALE UNITÉ / STRUCTURE -->
        <Dialog v-model:visible="uniteDialogVisible" :header="uniteEditMode ? 'Modifier l\'unité / structure' : 'Nouvelle unité / structure'" modal class="w-full max-w-lg">
            <div class="space-y-4 pt-2 text-sm">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nom de l'unité / structure <span class="text-red-500">*</span></label>
                    <InputText v-model="uniteForm.nom" :class="['w-full text-sm', uniteErrors.nom ? 'p-invalid' : '']" placeholder="Ex: 522°CIM/Goundam, ANSE..." />
                    <small v-if="uniteErrors.nom" class="text-red-600 block mt-1">{{ uniteErrors.nom }}</small>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Catégorie <span class="text-red-500">*</span></label>
                        <Select v-model="uniteForm.categorie" :options="categorieFormOptions" optionLabel="label" optionValue="value" class="w-full text-sm" />
                        <small v-if="uniteErrors.categorie" class="text-red-600 block mt-1">{{ uniteErrors.categorie }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Région DRTTIA <span v-if="uniteForm.categorie === 'propre_dttia'" class="text-red-500">*</span>
                        </label>
                        <Select v-model="uniteForm.region_id" :options="regionFormOptions" optionLabel="label" optionValue="value"
                            :disabled="uniteForm.categorie === 'detachement' || uniteForm.categorie === 'stage'"
                            :placeholder="(uniteForm.categorie === 'detachement' || uniteForm.categorie === 'stage') ? 'Toutes DRTTIA (structure externe)' : 'Sélectionner DRTTIA'"
                            :class="['w-full text-sm', uniteErrors.region_id ? 'p-invalid' : '']" showClear />
                        <small v-if="uniteErrors.region_id" class="text-red-600 block mt-1">{{ uniteErrors.region_id }}</small>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Type</label>
                        <Select v-model="uniteForm.type" :options="typeUniteFormOptions" placeholder="Sélectionner un type" class="w-full text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Code court</label>
                        <InputText v-model="uniteForm.code" class="w-full text-sm" placeholder="Optionnel" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tableau SPA (optionnel)</label>
                    <Select v-model="uniteForm.tableau_spa" :options="tableauSpaOptions" optionLabel="label" optionValue="value"
                        :disabled="uniteForm.categorie === 'propre_dttia'"
                        :placeholder="uniteForm.categorie === 'propre_dttia' ? 'Tableau A (unité propre DTTIA par région)' : 'Aucun (hors tableaux B/B1/B2/B3)'"
                        class="w-full text-sm" showClear />
                </div>
                <div class="flex flex-col gap-2 pt-1">
                    <div class="flex items-center gap-2">
                        <Checkbox v-model="uniteForm.est_operationnelle" binary inputId="u_op" />
                        <label for="u_op" class="text-xs font-medium text-slate-700 cursor-pointer">Structure active / opérationnelle</label>
                    </div>
                    <div v-if="uniteEditMode" class="flex items-center gap-2">
                        <Checkbox v-model="uniteForm.propager_militaires" binary inputId="u_prop" />
                        <label for="u_prop" class="text-xs font-medium text-slate-700 cursor-pointer">Mettre à jour ce libellé sur les fiches militaires déjà affectées</label>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" text @click="uniteDialogVisible = false" />
                    <Button :label="uniteEditMode ? 'Enregistrer' : 'Créer'" icon="pi pi-check" :loading="savingUnite" @click="saveUnite" />
                </div>
            </template>
        </Dialog>

        <!-- MODALE RÉGION -->
        <Dialog v-model:visible="regionDialogVisible" :header="regionEditMode ? 'Modifier la région DRTTIA' : 'Nouvelle région'" modal class="w-full max-w-md">
            <div class="space-y-4 pt-2 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Code officiel <span class="text-red-500">*</span></label>
                        <InputText v-model="regionForm.code" :class="['w-full text-sm font-mono', regionErrors.code ? 'p-invalid' : '']" placeholder="Ex: DRTTIA N°1" />
                        <small v-if="regionErrors.code" class="text-red-600 block mt-1">{{ regionErrors.code }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Ordre d'affichage</label>
                        <InputText v-model.number="regionForm.ordre" type="number" class="w-full text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nom / Intitulé <span class="text-red-500">*</span></label>
                    <InputText v-model="regionForm.nom" :class="['w-full text-sm', regionErrors.nom ? 'p-invalid' : '']" placeholder="Ex: DRTTIA N°1 — Gao / Ménaka" />
                    <small v-if="regionErrors.nom" class="text-red-600 block mt-1">{{ regionErrors.nom }}</small>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                    <InputText v-model="regionForm.description" class="w-full text-sm" />
                </div>
                <div v-if="regionEditMode" class="flex items-center gap-2">
                    <Checkbox v-model="regionForm.propager_militaires" binary inputId="r_prop" />
                    <label for="r_prop" class="text-xs font-medium text-slate-700 cursor-pointer">Répercuter un changement de code sur les fiches militaires</label>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" text @click="regionDialogVisible = false" />
                    <Button :label="regionEditMode ? 'Enregistrer' : 'Créer'" icon="pi pi-check" :loading="savingRegion" @click="saveRegion" />
                </div>
            </template>
        </Dialog>

        <!-- MODALE POSITION -->
        <Dialog v-model:visible="positionDialogVisible" :header="positionEditMode ? 'Modifier la position' : 'Nouvelle position'" modal class="w-full max-w-md">
            <div class="space-y-4 pt-2 text-sm">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Libellé de la position <span class="text-red-500">*</span></label>
                    <InputText v-model="positionForm.nom" :class="['w-full text-sm', positionErrors.nom ? 'p-invalid' : '']" placeholder="Ex: En activité, Otage..." />
                    <small v-if="positionErrors.nom" class="text-red-600 block mt-1">{{ positionErrors.nom }}</small>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Type <span class="text-red-500">*</span></label>
                        <Select v-model="positionForm.type" :options="positionTypeOptions" optionLabel="label" optionValue="value" class="w-full text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Code</label>
                        <InputText v-model="positionForm.code" class="w-full text-sm font-mono" placeholder="Ex: ACT, DET..." />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Description</label>
                    <InputText v-model="positionForm.description" class="w-full text-sm" />
                </div>
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-2">
                        <Checkbox v-model="positionForm.est_active" binary inputId="p_act" />
                        <label for="p_act" class="text-xs font-medium text-slate-700 cursor-pointer">Position active dans les formulaires</label>
                    </div>
                    <div v-if="positionEditMode" class="flex items-center gap-2">
                        <Checkbox v-model="positionForm.propager_militaires" binary inputId="p_prop" />
                        <label for="p_prop" class="text-xs font-medium text-slate-700 cursor-pointer">Mettre à jour ce libellé sur les fiches militaires existantes</label>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" text @click="positionDialogVisible = false" />
                    <Button :label="positionEditMode ? 'Enregistrer' : 'Créer'" icon="pi pi-check" :loading="savingPosition" @click="savePosition" />
                </div>
            </template>
        </Dialog>

        <!-- MODALE CONFIRMATION SUPPRESSION -->
        <Dialog v-model:visible="deleteDialogVisible" :header="deleteDialogTitle" modal class="w-full max-w-md">
            <p class="text-sm text-slate-600">{{ deleteDialogMessage }}</p>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" text @click="deleteDialogVisible = false" />
                    <Button label="Supprimer" severity="danger" icon="pi pi-trash" :loading="deletingItem" @click="executeDelete" />
                </div>
            </template>
        </Dialog>
    </AuthenticatedLayout>
</template>
