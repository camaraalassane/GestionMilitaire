<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Badge from 'primevue/badge';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import Checkbox from 'primevue/checkbox';
import { useToast } from 'primevue/usetoast';
import debounce from 'lodash/debounce';
import { downloadExport } from '@/Utils/exportHelper';
import { handleTableRowClick } from '@/Utils/tableRowClick';
import AppIcon from '@/Components/AppIcon.vue';

const toast = useToast();
const page = usePage();
const loading = ref(false);
const deleteDialogVisible = ref(false);
const militaireToDelete = ref(null);
const exportDialogVisible = ref(false);
const exporting = ref(false);
const exportProgressText = ref('');

const statutOptions = [
    { label: 'Tous les statuts', value: 'all' },
    { label: 'En activité (Tous : DTTIA + Détachés)', value: 'actif' },
    { label: 'Propres à la DTTIA', value: 'propres_dttia' },
    { label: 'Détaché', value: 'détaché' },
    { label: 'Stage', value: 'stage' },
    { label: 'Formation', value: 'formation' },
    { label: 'Procédure en cours', value: 'procédure en cours' },
    { label: 'Retraites N', value: 'retraites_n' },
    { label: 'Retraites N+1', value: 'retraites_n1' },
    { label: 'Retraité', value: 'retraité' },
    { label: 'Décédé', value: 'décédé' },
    { label: 'Radiation', value: 'radiation' },
    { label: 'Déserteur', value: 'déserteur' }
];

const props = defineProps({
    militaires: { type: Object, required: true },
    statistiques: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    grades: { type: Array, default: () => [] }
});

// Messages du serveur (ex. ancien lien de fiche redirigé vers la liste)
watch(() => page.props.flash, (flash) => {
    if (flash?.error) {
        toast.add({ severity: 'warn', summary: 'Lien obsolète', detail: flash.error, life: 6000 });
    }
}, { immediate: true });

const formatAnciennete = (annees) => {
    if (!annees && annees !== 0) return '0 ans';
    return `${Math.floor(annees)} ans`;
};

const gradeOptions = computed(() => [
    { label: 'Tous les grades', value: null },
    ...props.grades.map(g => ({ label: g.nom_grade, value: g.id ?? g.nom_grade }))
]);

const normalizeGrade = (val) => {
    if (val === null || val === undefined || val === '') return null;
    return /^\d+$/.test(String(val)) ? Number(val) : val;
};

const filters = reactive({
    search: props.filters?.search || '',
    grade: normalizeGrade(props.filters?.grade),
    statut: props.filters?.statut || 'actif'
});

const selectedGradeLabel = computed(() => {
    if (filters.grade === null || filters.grade === undefined || filters.grade === '') return null;
    const found = gradeOptions.value.find(g => g.value === filters.grade);
    return found ? found.label : String(filters.grade);
});

const selectedStatutLabel = computed(() => {
    const found = statutOptions.find(s => s.value === filters.statut);
    return found ? found.label : filters.statut;
});

const activeFilterSummary = computed(() => {
    const parts = [];
    if (filters.statut && !['all', 'actif'].includes(filters.statut) && selectedStatutLabel.value) {
        parts.push(selectedStatutLabel.value);
    }
    if (selectedGradeLabel.value) parts.push(selectedGradeLabel.value);
    if (filters.search && filters.search.trim() !== '') parts.push(`« ${filters.search.trim()} »`);
    return parts.join(' · ');
});

const setStatutFilter = (statut) => {
    filters.statut = statut;
};

const exportFilters = reactive({
    grade: null,
    statut: null,
    useCurrentFilters: true,
    includeSearch: true
});

const debouncedSearch = debounce(() => {
    loadMilitaires(1);
}, 400);

const triggerImmediateSearch = () => {
    debouncedSearch.cancel();
    loadMilitaires(1);
};

watch(() => filters.search, () => debouncedSearch());
watch([() => filters.grade, () => filters.statut], () => {
    if (!filters.statut) {
        filters.statut = 'all';
        return;
    }
    debouncedSearch.cancel();
    loadMilitaires(1);
});

const getDisplayStatut = (militaire) => {
    const st = (militaire?.statut || '').toLowerCase().trim();
    const pos = (militaire?.position_actuelle || '').toLowerCase().trim();

    if (st.startsWith('déc') || st.startsWith('dec') || st.startsWith('mort')) return 'Décédé';
    if (st.startsWith('radi')) return 'Radiation';
    if (st.startsWith('retrait')) return 'Retraité';
    if (st === 'déserteur' || st === 'deserteur') return 'Déserteur';
    if (st === 'procédure en cours' || st === 'procedure en cours') return 'Procédure en cours';

    if ((pos.includes('désert') || pos.includes('desert')) && !/r[eéè]int[eéè]gr/i.test(pos)) return 'Déserteur';
    if (pos.includes('procédure') || pos.includes('procedure')) return 'Procédure en cours';
    if (pos.includes('disparu')) return 'Porté disparu';
    if (pos.includes('otage') && !pos.includes('ex-otage') && !pos.includes('ex otage')) return 'Otage';
    if (pos.includes('détach') || pos.includes('detach') || st === 'détaché' || st === 'detache') return 'Détaché';
    if (pos.includes('stage') || st === 'stage' || st === 'en stage') return 'Stage';
    if (pos.includes('format') || st === 'formation') return 'Formation';
    if (pos.includes('mission') || st === 'en mission') return 'En mission';

    return 'Actif';
};

const getStatutStyle = (statut) => {
    const s = (statut || '').toLowerCase().trim();
    if (s === 'actif') return { background: '#16a34a', color: '#ffffff' };
    if (s.includes('détach') || s.includes('detach')) return { background: '#0284c7', color: '#ffffff' };
    if (s.includes('stage')) return { background: '#d97706', color: '#ffffff' };
    if (s.includes('format')) return { background: '#0369a1', color: '#ffffff' };
    if (s.includes('mission')) return { background: '#7c3aed', color: '#ffffff' };
    if (s.includes('procédure') || s.includes('procedure')) return { background: '#f59e0b', color: '#ffffff' };
    if (s.includes('désert') || s.includes('desert') || s.includes('disparu') || s.includes('otage')) return { background: '#dc2626', color: '#ffffff' };
    if (s.startsWith('retrait')) return { background: '#64748b', color: '#ffffff' };
    if (s.startsWith('radi')) return { background: '#b91c1c', color: '#ffffff' };
    if (s.startsWith('déc') || s.startsWith('dec') || s.startsWith('mort')) return { background: '#1e293b', color: '#ffffff' };
    return { background: '#64748b', color: '#ffffff' };
};

const loadMilitaires = (page = 1) => {
    loading.value = true;
    const params = {
        page,
        statut: filters.statut || 'all'
    };
    if (filters.search && filters.search.trim() !== '') {
        params.search = filters.search.trim();
    }
    if (filters.grade !== null && filters.grade !== undefined && filters.grade !== '') {
        params.grade = filters.grade;
    }

    router.get(route('militaires.index'), params, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => { loading.value = false; },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de charger les militaires', life: 3000 });
        }
    });
};

const resetFilters = () => {
    filters.search = '';
    filters.grade = null;
    filters.statut = 'actif';
};

const onPageChange = (event) => changePage(event.page + 1);

const changePage = (page) => {
    if (page >= 1 && page <= props.militaires.last_page) loadMilitaires(page);
};

const viewMilitaire = (uuid) => router.visit(route('militaires.show', uuid));
const onRowClick = (event) => handleTableRowClick(event, (row) => (row?.uuid ? route('militaires.show', row.uuid) : null));
const editMilitaire = (uuid) => router.visit(route('militaires.edit', uuid));
const createMilitaire = () => router.visit(route('militaires.create'));
const importExcel = () => router.visit(route('militaires.import'));

const openExportModal = () => {
    exportFilters.grade = filters.grade;
    exportFilters.statut = filters.statut;
    exportFilters.useCurrentFilters = true;
    exportFilters.includeSearch = true;
    exportDialogVisible.value = true;
};

const exportMilitaires = async () => {
    let params = {};

    if (exportFilters.useCurrentFilters) {
        if (filters.search) params.search = filters.search;
        if (filters.grade) params.grade = filters.grade;
        if (filters.statut) params.statut = filters.statut;
    } else {
        if (exportFilters.includeSearch && filters.search) params.search = filters.search;
        if (exportFilters.grade) params.grade = exportFilters.grade;
        if (exportFilters.statut) params.statut = exportFilters.statut;
    }

    // Fallback
    if (Object.keys(params).length === 0) {
        if (exportFilters.grade) params.grade = exportFilters.grade;
        if (exportFilters.statut) params.statut = exportFilters.statut;
        if (exportFilters.includeSearch && filters.search) params.search = filters.search;
    }

    // Nettoyer les valeurs null/undefined
    Object.keys(params).forEach(key => {
        if (params[key] === null || params[key] === undefined || params[key] === '') delete params[key];
    });

    const baseUrl = '/militaires/export';
    const queryString = new URLSearchParams(params).toString();
    const url = baseUrl + (queryString ? '?' + queryString : '');

    await downloadExport(url, {
        defaultFilename: `militaires_${new Date().toISOString().slice(0, 10)}.xlsx`,
        toast,
        onStart: () => {
            exporting.value = true;
            exportProgressText.value = 'Génération du fichier Excel en cours...';
        },
        onProgress: (percent) => {
            if (percent !== null) {
                exportProgressText.value = `Téléchargement : ${percent}%`;
            } else {
                exportProgressText.value = 'Téléchargement du fichier en cours...';
            }
        },
        onSuccess: () => {
            exporting.value = false;
            exportProgressText.value = '';
            exportDialogVisible.value = false;
        },
        onError: () => {
            exporting.value = false;
            exportProgressText.value = '';
        }
    });
};

const confirmDelete = (militaire) => {
    militaireToDelete.value = militaire;
    deleteDialogVisible.value = true;
};

const deleteMilitaire = () => {
    if (!militaireToDelete.value) return;
    router.delete(route('militaires.destroy', militaireToDelete.value.uuid), {
        onSuccess: () => {
            deleteDialogVisible.value = false;
            militaireToDelete.value = null;
            toast.add({ severity: 'success', summary: 'Succès', detail: 'Militaire supprimé avec succès', life: 3000 });
            loadMilitaires(1);
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de supprimer le militaire', life: 3000 });
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-white leading-tight">
                    Gestion du Personnel Militaire
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Header et barre d'actions -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div class="min-w-0">
                        <h2 class="font-bold text-xl md:text-2xl text-sky-950">Gestion du Personnel Militaire</h2>
                        <p class="text-xs text-slate-500 mt-1">Annuaire et suivi du personnel</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <button @click="createMilitaire" type="button"
                            class="px-3.5 py-2 bg-gradient-to-r from-sky-800 to-sky-700 text-white rounded-lg font-semibold hover:from-sky-900 hover:to-sky-800 transition-all flex items-center gap-2 shadow-xs text-xs sm:text-sm whitespace-nowrap cursor-pointer">
                            <i class="pi pi-plus text-xs"></i> <span>Nouveau personnel</span>
                        </button>
                        <button @click="importExcel" type="button"
                            class="px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer">
                            <i class="pi pi-upload text-xs"></i> <span>Importer Excel</span>
                        </button>
                        <button @click="openExportModal" type="button"
                            class="px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer">
                            <i class="pi pi-file-excel text-xs"></i> <span>Exporter</span>
                        </button>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div @click="setStatutFilter('all')" 
                         :class="filters.statut === 'all' ? 'ring-2 ring-sky-800 shadow-md bg-sky-50/50' : 'bg-white shadow-sm hover:shadow-md'"
                         class="rounded-lg p-4 border-l-4 border-sky-900 cursor-pointer transition-all">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Total militaires</span>
                            <span class="text-sky-800"><AppIcon name="users" :size="16" /></span>
                        </div>
                        <div class="text-xl md:text-2xl font-bold text-sky-950">{{ statistiques.total }}</div>
                        <div v-if="activeFilterSummary" class="text-[11px] text-slate-500 mt-1 truncate">{{ activeFilterSummary }}</div>
                    </div>
                    <div @click="setStatutFilter('actif')" 
                         :class="filters.statut === 'actif' ? 'ring-2 ring-emerald-500 shadow-md bg-emerald-50/50' : 'bg-white shadow-sm hover:shadow-md'"
                         class="rounded-lg p-4 border-l-4 border-emerald-500 cursor-pointer transition-all">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Militaires actifs</span>
                            <span class="text-emerald-600"><AppIcon name="check" :size="16" /></span>
                        </div>
                        <div class="text-xl md:text-2xl font-bold text-emerald-600">{{ statistiques.actifs }}</div>
                        <div class="text-[11px] text-emerald-700 font-medium mt-0.5 flex flex-wrap gap-x-2 leading-tight">
                            <span>Propres : {{ statistiques.propres_dttia ?? 0 }}</span>
                            <span>·</span>
                            <span>Détachés : {{ statistiques.detaches ?? 0 }}</span>
                        </div>
                        <div v-if="activeFilterSummary" class="text-[11px] text-slate-500 mt-0.5 truncate">{{ activeFilterSummary }}</div>
                    </div>
                    <div @click="setStatutFilter('retraites_n')" 
                         :class="filters.statut === 'retraites_n' ? 'ring-2 ring-sky-700 shadow-md bg-sky-50/50' : 'bg-white shadow-sm hover:shadow-md'"
                         class="rounded-lg p-4 border-l-4 border-sky-700 cursor-pointer transition-all">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Retraites N</span>
                            <span class="text-sky-700"><AppIcon name="calendar" :size="16" /></span>
                        </div>
                        <div class="text-xl md:text-2xl font-bold text-sky-900">{{ statistiques.retraites_n ?? 0 }}</div>
                        <div v-if="activeFilterSummary" class="text-[11px] text-slate-500 mt-1 truncate">{{ activeFilterSummary }}</div>
                    </div>
                    <div @click="setStatutFilter('retraites_n1')" 
                         :class="filters.statut === 'retraites_n1' ? 'ring-2 ring-slate-600 shadow-md bg-slate-50' : 'bg-white shadow-sm hover:shadow-md'"
                         class="rounded-lg p-4 border-l-4 border-slate-500 cursor-pointer transition-all">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs uppercase tracking-wider font-semibold text-gray-500">Retraites N+1</span>
                            <span class="text-slate-600"><AppIcon name="calendar" :size="16" /></span>
                        </div>
                        <div class="text-xl md:text-2xl font-bold text-slate-800">{{ statistiques.retraites_n1 ?? 0 }}</div>
                        <div v-if="activeFilterSummary" class="text-[11px] text-slate-500 mt-1 truncate">{{ activeFilterSummary }}</div>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="bg-white overflow-hidden shadow-sm rounded-lg mb-6">
                    <div class="p-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                            <div>
                                <label for="militaire-search-input" class="block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide">Recherche</label>
                                <div class="relative w-full">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none z-10">
                                        <AppIcon name="search" :size="15" />
                                    </span>
                                    <InputText id="militaire-search-input" v-model="filters.search" placeholder="Nom, prénom, matricule, NINA..." class="w-full text-sm !pl-9"
                                        @keyup.enter="triggerImmediateSearch" />
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide">Grade</label>
                                <Select v-model="filters.grade" :options="gradeOptions" optionLabel="label"
                                    optionValue="value" placeholder="Tous les grades" aria-label="Filtrer par grade" class="w-full text-sm" showClear />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide">Statut</label>
                                <Select v-model="filters.statut" :options="statutOptions" optionLabel="label"
                                    optionValue="value" placeholder="Tous les statuts" aria-label="Filtrer par statut" class="w-full text-sm" showClear />
                            </div>
                            <div>
                                <Button label="Réinitialiser" icon="pi pi-times"
                                    class="p-button-sm !bg-slate-600 hover:!bg-slate-700 !border-slate-600 !text-white w-full whitespace-nowrap"
                                    @click="resetFilters" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DataTable -->
                <div class="bg-white overflow-hidden shadow-sm rounded-lg">
                    <div class="p-4 md:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-xs text-slate-600">
                            <span class="font-semibold text-slate-700">
                                {{ militaires.total }} militaire{{ militaires.total > 1 ? 's' : '' }} trouvé{{ militaires.total > 1 ? 's' : '' }}
                            </span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span v-if="selectedStatutLabel" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium">
                                    Statut : {{ selectedStatutLabel }}
                                </span>
                                <span v-if="selectedGradeLabel" class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-medium">
                                    Grade : {{ selectedGradeLabel }}
                                </span>
                                <span v-if="filters.search && filters.search.trim()" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-medium">
                                    Recherche : {{ filters.search.trim() }}
                                </span>
                            </div>
                        </div>
                        <DataTable :value="militaires.data" stripedRows responsiveLayout="scroll" :loading="loading"
                            paginator lazy :rows="militaires.per_page" :totalRecords="militaires.total"
                            @page="onPageChange" @row-click="onRowClick"
                            :rowClass="() => 'cursor-pointer hover:!bg-sky-50/60 transition-colors'"
                            class="p-datatable-sm">

                            <!-- Colonne Photo d'identité (3:4 ratio miniature) -->
                            <Column header="Photo" style="width: 60px;">
                                <template #body="slotProps">
                                    <div class="w-10 h-12 rounded bg-slate-100 flex items-center justify-center overflow-hidden border border-slate-200 shadow-2xs">
                                        <img v-if="slotProps.data.photo_url" :src="slotProps.data.photo_url" :alt="slotProps.data.nom"
                                            class="w-full h-full object-cover" />
                                        <i v-else class="pi pi-user text-slate-400 text-base"></i>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Matricule -->
                            <Column header="Matricule" style="min-width: 120px;">
                                <template #body="slotProps">
                                    <div class="flex flex-col gap-0.5">
                                        <Tag :value="slotProps.data.matricule"
                                            style="background: #e0f2fe; color: #075985;" class="font-mono text-xs font-semibold" />
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Nom & Prénom + Téléphone -->
                            <Column field="nom" header="Nom & Prénom" style="min-width: 175px;">
                                <template #body="slotProps">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <Button :label="slotProps.data.nom + ' ' + slotProps.data.prenom"
                                                class="p-button-link p-0 text-sky-900 hover:text-sky-700 font-bold text-left text-sm"
                                                @click="viewMilitaire(slotProps.data.uuid)" />
                                            <Badge v-if="slotProps.data.alertes_count > 0" value="!"
                                                style="background: #f97316; color: white;" class="ml-1" />
                                        </div>
                                        <div v-if="slotProps.data.telephone" class="text-[11px] text-slate-600 flex items-center gap-1 font-medium">
                                            <i class="pi pi-phone text-[10px] text-sky-700"></i>
                                            <span>{{ slotProps.data.telephone }}</span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Grade -->
                            <Column field="grade_actuel" header="Grade" style="min-width: 135px;">
                                <template #body="slotProps">
                                    <div class="space-y-0.5">
                                        <Tag :value="slotProps.data.grade_actuel"
                                            style="background: #bae6fd; color: #0369a1;" class="text-xs font-semibold" />
                                        <div v-if="slotProps.data.anciennete_grade_label" class="text-[11px] text-slate-600 font-medium">
                                            Anc. grade : {{ slotProps.data.anciennete_grade_label }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Unité & Région -->
                            <Column header="Affectation" style="min-width: 170px;">
                                <template #body="slotProps">
                                    <div class="text-xs space-y-0.5">
                                        <div class="font-semibold text-slate-800 truncate max-w-[170px]" :title="slotProps.data.unite || '-'">
                                            {{ slotProps.data.unite || '-' }}
                                        </div>
                                        <div v-if="slotProps.data.region" class="text-sky-800 flex items-center gap-1 font-medium">
                                            <i class="pi pi-map-marker text-[10px]"></i>
                                            <span>{{ slotProps.data.region }}</span>
                                        </div>
                                        <div v-if="slotProps.data.position_actuelle" class="text-teal-700 flex items-center gap-1 font-medium">
                                            <i class="pi pi-compass text-[10px]"></i>
                                            <span class="truncate max-w-[170px]">{{ slotProps.data.position_actuelle }}</span>
                                        </div>
                                        <div v-if="['Retraité', 'Décédé', 'Radiation'].includes(getDisplayStatut(slotProps.data))">
                                            <Tag :value="getDisplayStatut(slotProps.data)"
                                                :style="getStatutStyle(getDisplayStatut(slotProps.data))"
                                                class="!text-[10px] uppercase font-medium" />
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Âge & Ancienneté -->
                            <Column header="Âge / Ancienneté" style="min-width: 145px;">
                                <template #body="slotProps">
                                    <div class="text-xs space-y-0.5">
                                        <span class="font-medium text-slate-800 block">{{ slotProps.data.age ? slotProps.data.age + ' ans' : '-' }}</span>
                                        <span class="text-slate-600 block text-[11px]">
                                            Service : {{ slotProps.data.anciennete_service_label || formatAnciennete(slotProps.data.anciennete) }}
                                        </span>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Fonctions (actuelle & passée) -->
                            <Column header="Fonctions" style="min-width: 165px;">
                                <template #body="slotProps">
                                    <div class="text-xs space-y-0.5 max-w-[175px]">
                                        <div class="font-semibold text-slate-800 truncate" :title="slotProps.data.fonction_actuelle || '-'">
                                            {{ slotProps.data.fonction_actuelle || '-' }}
                                        </div>
                                        <div v-if="slotProps.data.fonction_passee" class="text-[11px] text-slate-500 truncate"
                                            :title="'Passée : ' + slotProps.data.fonction_passee">
                                            Passée : {{ slotProps.data.fonction_passee }}
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Colonne Actions -->
                            <Column header="Actions" style="min-width: 110px;">
                                <template #body="slotProps">
                                    <div class="flex gap-1">
                                        <Button icon="pi pi-eye"
                                            :aria-label="'Voir la fiche de ' + slotProps.data.nom"
                                            class="p-button-rounded p-button-text p-button-sm text-sky-700 hover:text-sky-800"
                                            @click="viewMilitaire(slotProps.data.uuid)" v-tooltip.top="'Voir'" />
                                        <Button icon="pi pi-pencil"
                                            :aria-label="'Modifier ' + slotProps.data.nom"
                                            class="p-button-rounded p-button-text p-button-sm text-amber-700 hover:text-amber-800"
                                            @click="editMilitaire(slotProps.data.uuid)" v-tooltip.top="'Modifier'" />
                                        <Button icon="pi pi-trash"
                                            :aria-label="'Supprimer ' + slotProps.data.nom"
                                            class="p-button-rounded p-button-text p-button-sm text-red-700 hover:text-red-800"
                                            @click="confirmDelete(slotProps.data)" v-tooltip.top="'Supprimer'" />
                                    </div>
                                </template>
                            </Column>

                            <template #empty>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="pi pi-users text-4xl mb-2"></i>
                                    <p>Aucun militaire trouvé</p>
                                </div>
                            </template>
                        </DataTable>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dialog suppression -->
        <Dialog v-model:visible="deleteDialogVisible" header="Confirmation" :modal="true"
            :style="{ width: '90%', maxWidth: '400px' }" class="p-fluid">
            <div class="flex items-center gap-3 mb-4">
                <i class="pi pi-exclamation-triangle text-3xl text-amber-500"></i>
                <p class="text-gray-700 text-sm">Êtes-vous sûr de vouloir supprimer le militaire <strong>{{
                    militaireToDelete?.nom }} {{ militaireToDelete?.prenom }}</strong> ?</p>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Non" icon="pi pi-times" class="p-button-text text-gray-600 hover:text-gray-800"
                        @click="deleteDialogVisible = false" />
                    <Button label="Oui" icon="pi pi-check" class="!bg-red-600 hover:!bg-red-700 !border-red-600 !text-white"
                        @click="deleteMilitaire" />
                </div>
            </template>
        </Dialog>

        <!-- Modal d'export -->
        <Dialog v-model:visible="exportDialogVisible" header="Exporter la liste" :modal="true"
            :style="{ width: '90%', maxWidth: '500px' }" class="p-fluid">
            <div class="space-y-4">
                <p class="text-sm text-gray-600">Choisissez les options d'export :</p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Grade</label>
                    <Select v-model="exportFilters.grade" :options="gradeOptions" optionLabel="label"
                        optionValue="value" placeholder="Tous les grades" class="w-full" showClear />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                    <Select v-model="exportFilters.statut" :options="statutOptions" optionLabel="label"
                        optionValue="value" placeholder="Tous les statuts" class="w-full" showClear />
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="exportFilters.useCurrentFilters" binary />
                    <label class="text-sm text-gray-700">Utiliser les filtres actuels</label>
                </div>
                <div class="flex items-center gap-2">
                    <Checkbox v-model="exportFilters.includeSearch" binary />
                    <label class="text-sm text-gray-700">Appliquer la recherche en cours</label>
                </div>

                <!-- Indicateur visuel pendant la préparation de l'export -->
                <div v-if="exporting" class="p-3 bg-sky-50 border border-sky-200 rounded-lg flex items-center gap-3 text-sky-900 text-xs">
                    <i class="pi pi-spin pi-spinner text-sky-600 text-base shrink-0"></i>
                    <div class="flex-1">
                        <p class="font-semibold">{{ exportProgressText || 'Génération du fichier Excel en cours...' }}</p>
                        <p class="text-[11px] text-sky-700">Traitement sécurisé en arrière-plan (aucun onglet ouvert).</p>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" icon="pi pi-times" class="p-button-text text-gray-600 hover:text-gray-800"
                        :disabled="exporting"
                        @click="exportDialogVisible = false" />
                    <Button :label="exporting ? 'Exportation...' : 'Exporter'" icon="pi pi-file-excel"
                        class="!bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white whitespace-nowrap" :loading="exporting"
                        @click="exportMilitaires" />
                </div>
            </template>
        </Dialog>

        <Toast position="top-right" />
    </AuthenticatedLayout>
</template>

<style scoped>
/* ============================================================
   STYLES GÉNÉRAUX
   ============================================================ */
.text-sky-600 {
    color: #0284c7;
}

.text-sky-500 {
    color: #0ea5e9;
}

.text-emerald-600 {
    color: #059669;
}

.text-amber-600 {
    color: #d97706;
}

.text-red-600 {
    color: #dc2626;
}

.text-white {
    color: white;
}

.bg-sky-500 {
    background-color: #0ea5e9;
}

.hover\:bg-sky-600:hover {
    background-color: #0284c7;
}

.border-sky-500 {
    border-color: #0ea5e9;
}

.bg-gray-500 {
    background-color: #6b7280;
}

.hover\:bg-gray-600:hover {
    background-color: #4b5563;
}

.border-gray-500 {
    border-color: #6b7280;
}

.bg-red-500 {
    background-color: #ef4444;
}

.hover\:bg-red-600:hover {
    background-color: #dc2626;
}

.border-red-500 {
    border-color: #ef4444;
}

.bg-green-500 {
    background-color: #22c55e;
}

.hover\:bg-green-600:hover {
    background-color: #16a34a;
}

.border-green-500 {
    border-color: #22c55e;
}

/* ============================================================
   DATATABLE
   ============================================================ */
:deep(.p-datatable) {
    font-size: 0.875rem;
}

:deep(.p-datatable .p-datatable-thead > tr > th) {
    background: #f8fafc;
    color: #1e293b;
    font-weight: 600;
    padding: 0.75rem 0.75rem;
    border-bottom: 2px solid #e2e8f0;
    white-space: nowrap;
}

:deep(.p-datatable .p-datatable-tbody > tr > td) {
    padding: 0.6rem 0.75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}

:deep(.p-datatable .p-datatable-tbody > tr:hover) {
    background-color: #f0f9ff;
}

:deep(.p-datatable .p-datatable-tbody > tr:nth-child(even)) {
    background-color: #fafbfc;
}

:deep(.p-datatable .p-datatable-tbody > tr:nth-child(even):hover) {
    background-color: #f0f9ff;
}

/* ============================================================
   TAGS ET BADGES
   ============================================================ */
:deep(.p-tag) {
    padding: 0.25rem 0.6rem;
    border-radius: 0.375rem;
    font-weight: 500;
    font-size: 0.75rem;
}

:deep(.p-tag .p-tag-value) {
    font-size: 0.75rem;
}

:deep(.p-badge) {
    font-size: 0.65rem;
    min-width: 1.2rem;
    height: 1.2rem;
    line-height: 1.2rem;
    border-radius: 50%;
}

/* ============================================================
   BOUTONS
   ============================================================ */
:deep(.p-button.p-button-sm) {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

:deep(.p-button.p-button-rounded.p-button-text) {
    width: 1.75rem;
    height: 1.75rem;
    min-width: 1.75rem;
}

:deep(.p-button.p-button-link) {
    font-size: 0.875rem;
}

/* ============================================================
   INPUTS ET SELECT
   ============================================================ */
:deep(.p-inputtext) {
    font-size: 0.875rem;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
}

:deep(.p-select) {
    font-size: 0.875rem;
}

:deep(.p-select .p-select-label) {
    padding: 0.5rem 0.75rem;
}

:deep(.p-input-icon-left > i) {
    left: 0.75rem;
}

:deep(.p-input-icon-left > .p-inputtext) {
    padding-left: 2.5rem;
}

/* ============================================================
   DIALOG
   ============================================================ */
:deep(.p-dialog .p-dialog-header) {
    padding: 1.25rem 1.5rem 0.75rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
}

:deep(.p-dialog .p-dialog-content) {
    padding: 1.25rem 1.5rem;
}

:deep(.p-dialog .p-dialog-footer) {
    padding: 0.75rem 1.5rem 1.25rem 1.5rem;
    border-top: 1px solid #e2e8f0;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
    :deep(.p-datatable .p-datatable-thead > tr > th) {
        font-size: 0.7rem;
        padding: 0.4rem 0.4rem;
        white-space: nowrap;
    }

    :deep(.p-datatable .p-datatable-tbody > tr > td) {
        font-size: 0.7rem;
        padding: 0.4rem 0.4rem;
    }

    :deep(.p-tag) {
        font-size: 0.6rem;
        padding: 0.15rem 0.35rem;
    }

    :deep(.p-button.p-button-rounded.p-button-text) {
        width: 1.5rem;
        height: 1.5rem;
        min-width: 1.5rem;
    }

    :deep(.p-button.p-button-rounded.p-button-text .p-button-icon) {
        font-size: 0.7rem;
    }

    .text-xl {
        font-size: 1.1rem;
    }
}

@media (max-width: 480px) {
    :deep(.p-datatable .p-datatable-thead > tr > th) {
        font-size: 0.6rem;
        padding: 0.3rem 0.3rem;
    }

    :deep(.p-datatable .p-datatable-tbody > tr > td) {
        font-size: 0.6rem;
        padding: 0.3rem 0.3rem;
    }

    :deep(.p-tag) {
        font-size: 0.5rem;
        padding: 0.1rem 0.25rem;
    }
}

/* ============================================================
   UTILITAIRES
   ============================================================ */
.truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.max-w-100px {
    max-width: 100px;
}
</style>
