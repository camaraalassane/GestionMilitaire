<script setup>
import { ref, computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Button from 'primevue/button';
import Select from 'primevue/select';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Badge from 'primevue/badge';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import { handleTableRowClick } from '@/Utils/tableRowClick';

const props = defineProps({
    formationsListe: { type: Array, default: () => [] },
    gradesListe: { type: Array, default: () => [] },
    initialType: { type: String, default: 'promotions' },
    initialData: { type: Array, default: () => [] },
    initialTotal: { type: Number, default: 0 },
    initialStatistiques: { type: Object, default: () => ({}) },
    initialFormationCounts: { type: Object, default: () => ({}) },
    initialGradeCounts: { type: Object, default: () => ({}) },
});

const toast = useToast();
const loading = ref(false);
const selectedType = ref(props.initialType || 'promotions');
const promotions = ref(props.initialType === 'promotions' ? props.initialData : []);
const formations = ref(props.initialType === 'formations' ? props.initialData : []);
const retraites = ref(props.initialType === 'retraites' ? props.initialData : []);
const contrats = ref(props.initialType === 'contrats' ? props.initialData : []);

// Pagination
const currentPage = ref(1);
const perPage = ref(30);
const totalItems = ref(props.initialTotal || 0);
const first = ref(0);

// Totaux globaux
const totalPromotions = ref(props.initialStatistiques?.total_promotions || 0);
const totalFormations = ref(props.initialStatistiques?.total_formations || 0);
const totalContrats = ref(props.initialStatistiques?.total_contrats || 0);

// Filtres
const selectedFormation = ref('');
const selectedGrade = ref('');
const formationCounts = ref(props.initialFormationCounts || {});
const gradeCounts = ref(props.initialGradeCounts || {});

const currentList = computed(() => {
    if (selectedType.value === 'promotions') return promotions.value;
    if (selectedType.value === 'formations') return formations.value;
    if (selectedType.value === 'retraites') return retraites.value;
    if (selectedType.value === 'contrats') return contrats.value;
    return [];
});

const hasData = computed(() => currentList.value.length > 0);

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
};

const formatMoisRestants = (mois) => {
    if (mois === 0) return "Aujourd'hui";
    if (mois === 1) return "Dans 1 mois";
    return `Dans ${mois} mois`;
};

const getMoisRestantsStyle = (mois) => {
    if (mois <= 0) return { background: '#fee2e2', color: '#991b1b', whiteSpace: 'nowrap' };
    if (mois <= 1) return { background: '#fef3c7', color: '#92400e', whiteSpace: 'nowrap' };
    if (mois <= 3) return { background: '#ffedd5', color: '#9a3412', whiteSpace: 'nowrap' };
    return { background: '#e0f2fe', color: '#075985', whiteSpace: 'nowrap' };
};

const onPageChange = (event) => {
    const newPage = event.page + 1;
    if (newPage !== currentPage.value) {
        currentPage.value = newPage;
        first.value = event.first;
        loadData();
    }
};

const selectType = (type) => {
    selectedType.value = type;
    selectedFormation.value = '';
    selectedGrade.value = '';
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const toggleFormation = (formationId) => {
    selectedFormation.value = selectedFormation.value === formationId ? '' : formationId;
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const clearFormationFilter = () => {
    selectedFormation.value = '';
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const toggleGrade = (gradeId) => {
    selectedGrade.value = selectedGrade.value === gradeId ? '' : gradeId;
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const clearGradeFilter = () => {
    selectedGrade.value = '';
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const getFormationCount = (formationId) => {
    return formationCounts.value[formationId] || 0;
};

const getGradeCount = (gradeId) => {
    return gradeCounts.value[gradeId] || 0;
};

const gradeOptions = computed(() => {
    return (props.gradesListe || []).map(g => ({
        id: g.id,
        nom: g.nom,
        label: `${g.nom} (${getGradeCount(g.id)})`,
        count: getGradeCount(g.id)
    }));
});

const formationOptions = computed(() => {
    return (props.formationsListe || []).map(f => ({
        id: f.id,
        nom: f.nom,
        label: `${f.nom} (${getFormationCount(f.id)})`,
        count: getFormationCount(f.id)
    }));
});

const getGradeName = (gradeId) => {
    const found = (props.gradesListe || []).find(g => g.id === gradeId);
    return found ? found.nom : gradeId;
};

const getFormationName = (formationId) => {
    const found = (props.formationsListe || []).find(f => f.id === formationId);
    return found ? found.nom : formationId;
};

const onFilterChange = () => {
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const clearAllFilters = () => {
    selectedFormation.value = '';
    selectedGrade.value = '';
    currentPage.value = 1;
    first.value = 0;
    loadData();
};

const loadData = async () => {
    if (!selectedType.value) return;

    loading.value = true;
    try {
        const params = {
            type: selectedType.value,
            page: currentPage.value,
            per_page: perPage.value
        };
        if (selectedFormation.value) params.formation = selectedFormation.value;
        if (selectedGrade.value) params.grade = selectedGrade.value;

        const response = await axios.get(route('eligibilites.filtered'), { params });
        const data = response.data;

        // Mise à jour des données
        if (selectedType.value === 'promotions') {
            promotions.value = data.data || [];
        } else if (selectedType.value === 'formations') {
            formations.value = data.data || [];
        } else if (selectedType.value === 'retraites') {
            retraites.value = data.data || [];
        } else if (selectedType.value === 'contrats') {
            contrats.value = data.data || [];
        }

        totalItems.value = data.total || 0;

        // Mise à jour des statistiques
        if (data.statistiques) {
            totalPromotions.value = data.statistiques.total_promotions || 0;
            totalFormations.value = data.statistiques.total_formations || 0;
            totalContrats.value = data.statistiques.total_contrats || 0;
        }

        // Mise à jour des compteurs pour les filtres (reçus directement du backend optimisé)
        if (data.formation_counts) {
            formationCounts.value = data.formation_counts;
        }
        if (data.grade_counts) {
            gradeCounts.value = data.grade_counts;
        }

    } catch (error) {
        console.error('Erreur:', error);
        toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de charger les données', life: 3000 });
    } finally {
        loading.value = false;
    }
};

const exportData = () => {
    const params = new URLSearchParams();
    params.append('type', selectedType.value);
    if (selectedFormation.value) params.append('formation', selectedFormation.value);
    if (selectedGrade.value) params.append('grade', selectedGrade.value);
    params.append('export_all', 'false');
    window.location.href = route('eligibilites.export') + '?' + params.toString();
    toast.add({ severity: 'success', summary: 'Export', detail: 'Export des données filtrées en cours...', life: 3000 });
};

const exportAllData = () => {
    const params = new URLSearchParams();
    params.append('type', selectedType.value);
    if (selectedFormation.value) params.append('formation', selectedFormation.value);
    if (selectedGrade.value) params.append('grade', selectedGrade.value);
    params.append('export_all', 'true');
    window.location.href = route('eligibilites.export') + '?' + params.toString();
    toast.add({ severity: 'success', summary: 'Export', detail: 'Export de toutes les données en cours...', life: 3000 });
};

const onEligibiliteRowClick = (event) => handleTableRowClick(event, (r) => (r?.militaire?.uuid ? route('militaires.show', r.militaire.uuid) : null));
const eligibiliteRowClass = () => 'cursor-pointer hover:!bg-sky-50/60 transition-colors';

const viewMilitaire = (uuid) => {
    router.visit(route('militaires.show', uuid));
};

const goToRenewal = (militaireUuid) => {
    router.visit(route('contrats.index', {
        militaire: militaireUuid,
        openModal: 1
    }));
};

// Charger les données au montage seulement si elles n'ont pas été pré-injectées par Inertia
onMounted(() => {
    if (!promotions.value.length && !formations.value.length && !contrats.value.length) {
        loadData();
    }
});
</script>

<template>
    <AuthenticatedLayout>
        <!-- Header -->
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-white">
                    Éligibilités
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <!-- Cartes de navigation -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                    <!-- Carte Promotions -->
                    <div class="cursor-pointer transition-all rounded-xl overflow-hidden border p-4 flex items-center justify-between"
                        :class="selectedType === 'promotions' 
                            ? 'bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 text-white shadow-md border-sky-600' 
                            : 'bg-white text-slate-800 border-slate-200 hover:border-sky-400 hover:shadow-xs'"
                        @click="selectType('promotions')">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center shrink-0"
                                :class="selectedType === 'promotions' ? 'bg-white/20 text-white' : 'bg-sky-50 text-sky-900'">
                                <i class="pi pi-star text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-semibold" :class="selectedType === 'promotions' ? 'text-white' : 'text-slate-800'">Promotions</h3>
                                <p class="text-xs" :class="selectedType === 'promotions' ? 'text-white/80' : 'text-slate-500'">Propositions de grade</p>
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold" :class="selectedType === 'promotions' ? 'text-white' : 'text-sky-950'">{{ totalPromotions }}</div>
                    </div>

                    <!-- Carte Formations -->
                    <div class="cursor-pointer transition-all rounded-xl overflow-hidden border p-4 flex items-center justify-between"
                        :class="selectedType === 'formations' 
                            ? 'bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 text-white shadow-md border-sky-600' 
                            : 'bg-white text-slate-800 border-slate-200 hover:border-sky-400 hover:shadow-xs'"
                        @click="selectType('formations')">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center shrink-0"
                                :class="selectedType === 'formations' ? 'bg-white/20 text-white' : 'bg-sky-50 text-sky-900'">
                                <i class="pi pi-book text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-semibold" :class="selectedType === 'formations' ? 'text-white' : 'text-slate-800'">Formations</h3>
                                <p class="text-xs" :class="selectedType === 'formations' ? 'text-white/80' : 'text-slate-500'">Formations disponibles</p>
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold" :class="selectedType === 'formations' ? 'text-white' : 'text-sky-950'">{{ totalFormations }}</div>
                    </div>

                    <!-- Carte Contrats -->
                    <div class="cursor-pointer transition-all rounded-xl overflow-hidden border p-4 flex items-center justify-between"
                        :class="selectedType === 'contrats' 
                            ? 'bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 text-white shadow-md border-sky-600' 
                            : 'bg-white text-slate-800 border-slate-200 hover:border-sky-400 hover:shadow-xs'"
                        @click="selectType('contrats')">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center shrink-0"
                                :class="selectedType === 'contrats' ? 'bg-white/20 text-white' : 'bg-sky-50 text-sky-900'">
                                <i class="pi pi-file text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-semibold" :class="selectedType === 'contrats' ? 'text-white' : 'text-slate-800'">Contrats</h3>
                                <p class="text-xs" :class="selectedType === 'contrats' ? 'text-white/80' : 'text-slate-500'">Renouvellements</p>
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold" :class="selectedType === 'contrats' ? 'text-white' : 'text-sky-950'">{{ totalContrats }}</div>
                    </div>
                </div>

                <!-- Filtres sous forme de recherche compacte et responsive -->
                <div v-if="selectedType" class="bg-white rounded-xl shadow-xs p-4 mb-6 border border-slate-200">
                    <div class="flex flex-col lg:flex-row lg:flex-wrap items-stretch lg:items-end gap-3">
                        <!-- Recherche / Sélection Grade -->
                        <div class="w-full lg:flex-1 lg:min-w-[220px]">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                                <i class="pi pi-star text-sky-700"></i> Filtrer par grade
                            </label>
                            <Select v-model="selectedGrade" 
                                :options="gradeOptions" 
                                optionLabel="label" 
                                optionValue="id" 
                                filter 
                                showClear 
                                placeholder="Rechercher ou sélectionner un grade..." 
                                aria-label="Filtrer par grade"
                                class="w-full text-sm" 
                                @change="onFilterChange" />
                        </div>

                        <!-- Recherche / Sélection Formation (si sélectionné formations) -->
                        <div v-if="selectedType === 'formations'" class="w-full lg:flex-1 lg:min-w-[220px]">
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                                <i class="pi pi-book text-sky-700"></i> Filtrer par formation
                            </label>
                            <Select v-model="selectedFormation" 
                                :options="formationOptions" 
                                optionLabel="label" 
                                optionValue="id" 
                                filter 
                                showClear 
                                placeholder="Rechercher ou sélectionner une formation..." 
                                aria-label="Filtrer par formation"
                                class="w-full text-sm" 
                                @change="onFilterChange" />
                        </div>

                        <!-- Bouton réinitialiser + Boutons d'exportation alignés sans débordement -->
                        <div class="flex flex-wrap items-center gap-2 shrink-0 lg:ml-auto">
                            <button v-if="selectedGrade || selectedFormation" @click="clearAllFilters" 
                                type="button"
                                class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition-colors flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                                <i class="pi pi-filter-slash text-xs"></i> <span>Réinitialiser</span>
                            </button>
                            <Button label="Exporter" icon="pi pi-file-excel"
                                size="small" outlined
                                class="!border-sky-700 !text-sky-800 hover:!bg-sky-50 text-xs font-semibold whitespace-nowrap"
                                @click="exportData" />
                            <Button label="Tout exporter" icon="pi pi-file-excel"
                                size="small"
                                class="!bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white text-xs font-semibold whitespace-nowrap" 
                                @click="exportAllData" />
                        </div>
                    </div>

                    

                    <!-- Badges des filtres actifs -->
                    <div v-if="selectedGrade || selectedFormation" class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                        <span class="text-xs text-slate-500 font-medium">Filtre(s) actif(s) :</span>
                        <span v-if="selectedGrade" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">
                            <span>Grade : {{ getGradeName(selectedGrade) }}</span>
                            <i class="pi pi-times-circle cursor-pointer hover:text-sky-950" @click="clearGradeFilter"></i>
                        </span>
                        <span v-if="selectedFormation" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                            <span>Formation : {{ getFormationName(selectedFormation) }}</span>
                            <i class="pi pi-times-circle cursor-pointer hover:text-indigo-950" @click="clearFormationFilter"></i>
                        </span>
                    </div>
                </div>

                <!-- Loading -->
                <div v-if="loading" class="flex justify-center py-12">
                    <i class="pi pi-spin pi-spinner text-3xl text-sky-500"></i>
                </div>

                <!-- Tableau PROMOTIONS -->
                <div v-else-if="selectedType === 'promotions' && promotions.length > 0"
                    class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <DataTable :value="promotions" stripedRows responsiveLayout="scroll" class="p-datatable-sm"
                        paginator :rows="perPage" :totalRecords="totalItems" @page="onPageChange" v-model:first="first"
                        :rowClass="eligibiliteRowClass" @row-click="onEligibiliteRowClick"
                        lazy>
                        <Column field="militaire.matricule" header="Matricule" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.matricule"
                                    style="background: #bae6fd; color: #0369a1;" />
                            </template>
                        </Column>
                        <Column field="militaire.nom" header="Nom" sortable>
                            <template #body="slotProps">
                                <Button :label="slotProps.data.militaire.nom + ' ' + slotProps.data.militaire.prenom"
                                    class="p-button-link p-0 text-sky-700 hover:text-sky-900"
                                    @click="viewMilitaire(slotProps.data.militaire.uuid)" />
                            </template>
                        </Column>
                        <Column field="militaire.grade_actuel" header="Grade actuel" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.grade_actuel"
                                    style="background: #e5e7eb; color: #374151;" />
                            </template>
                        </Column>
                        <Column field="grade_cible" header="Grade cible" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.grade_cible" style="background: #dbeafe; color: #1e40af;" />
                            </template>
                        </Column>
                        <Column field="message" header="Condition" />
                        <Column field="date_estimation" header="Date estimation" sortable>
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.date_estimation) }}
                            </template>
                        </Column>
                    </DataTable>
                    <div class="p-3 text-sm text-gray-600 text-center border-t">
                        Affichage de {{ promotions.length }} résultat(s) sur {{ totalItems }}
                    </div>
                </div>

                <!-- Tableau FORMATIONS -->
                <div v-else-if="selectedType === 'formations' && formations.length > 0"
                    class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <DataTable :value="formations" stripedRows responsiveLayout="scroll" class="p-datatable-sm"
                        paginator :rows="perPage" :totalRecords="totalItems" @page="onPageChange" v-model:first="first"
                        :rowClass="eligibiliteRowClass" @row-click="onEligibiliteRowClick"
                        lazy>
                        <Column field="militaire.matricule" header="Matricule" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.matricule"
                                    style="background: #bae6fd; color: #0369a1;" />
                            </template>
                        </Column>
                        <Column field="militaire.nom" header="Nom" sortable>
                            <template #body="slotProps">
                                <Button :label="slotProps.data.militaire.nom + ' ' + slotProps.data.militaire.prenom"
                                    class="p-button-link p-0 text-sky-700 hover:text-sky-900"
                                    @click="viewMilitaire(slotProps.data.militaire.uuid)" />
                            </template>
                        </Column>
                        <Column field="militaire.grade_actuel" header="Grade actuel" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.grade_actuel"
                                    style="background: #e5e7eb; color: #374151;" />
                            </template>
                        </Column>
                        <Column field="nom_formation" header="Formation" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.nom_formation"
                                    style="background: #fef3c7; color: #92400e;" />
                            </template>
                        </Column>
                        <Column field="message" header="Condition" />
                        <Column field="date_estimation" header="Date estimation" sortable>
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.date_estimation) }}
                            </template>
                        </Column>
                    </DataTable>
                    <div class="p-3 text-sm text-gray-600 text-center border-t">
                        Affichage de {{ formations.length }} résultat(s) sur {{ totalItems }}
                    </div>
                </div>

                <!-- Tableau RETRAITES -->
                <div v-else-if="selectedType === 'retraites' && retraites.length > 0"
                    class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <DataTable :value="retraites" stripedRows responsiveLayout="scroll" class="p-datatable-sm" paginator
                        :rowClass="eligibiliteRowClass" @row-click="onEligibiliteRowClick"
                        :rows="perPage" :totalRecords="totalItems" @page="onPageChange" v-model:first="first" lazy>
                        <Column field="militaire.matricule" header="Matricule" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.matricule"
                                    style="background: #bae6fd; color: #0369a1;" />
                            </template>
                        </Column>
                        <Column field="militaire.nom" header="Nom" sortable>
                            <template #body="slotProps">
                                <Button :label="slotProps.data.militaire.nom + ' ' + slotProps.data.militaire.prenom"
                                    class="p-button-link p-0 text-sky-700 hover:text-sky-900"
                                    @click="viewMilitaire(slotProps.data.militaire.uuid)" />
                            </template>
                        </Column>
                        <Column field="militaire.grade_actuel" header="Grade actuel" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.grade_actuel"
                                    style="background: #e5e7eb; color: #374151;" />
                            </template>
                        </Column>
                        <Column field="date_retraite_formatted" header="Date retraite" sortable />
                        <Column header="Mois restants" sortable>
                            <template #body="slotProps">
                                <Tag :value="formatMoisRestants(slotProps.data.mois_restants)"
                                    :style="getMoisRestantsStyle(slotProps.data.mois_restants)" />
                            </template>
                        </Column>
                    </DataTable>
                    <div class="p-3 text-sm text-gray-600 text-center border-t">
                        Affichage de {{ retraites.length }} résultat(s) sur {{ totalItems }}
                    </div>
                </div>

                <!-- Tableau CONTRATS -->
                <div v-else-if="selectedType === 'contrats' && contrats.length > 0"
                    class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <DataTable :value="contrats" stripedRows responsiveLayout="scroll" class="p-datatable-sm" paginator
                        :rowClass="eligibiliteRowClass" @row-click="onEligibiliteRowClick"
                        :rows="perPage" :totalRecords="totalItems" @page="onPageChange" v-model:first="first" lazy>
                        <Column field="militaire.matricule" header="Matricule" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.matricule"
                                    style="background: #bae6fd; color: #0369a1;" />
                            </template>
                        </Column>
                        <Column field="militaire.nom" header="Nom" sortable>
                            <template #body="slotProps">
                                <Button :label="slotProps.data.militaire.nom + ' ' + slotProps.data.militaire.prenom"
                                    class="p-button-link p-0 text-sky-700 hover:text-sky-900"
                                    @click="viewMilitaire(slotProps.data.militaire.uuid)" />
                            </template>
                        </Column>
                        <Column field="militaire.grade_actuel" header="Grade actuel" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.militaire.grade_actuel"
                                    style="background: #e5e7eb; color: #374151;" />
                            </template>
                        </Column>
                        <Column field="annees_service" header="Années service" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.annees_service + ' ans'"
                                    style="background: #dbeafe; color: #1e40af;" />
                            </template>
                        </Column>
                        <Column field="statut_contrat" header="Statut" sortable>
                            <template #body="slotProps">
                                <Tag :value="slotProps.data.statut_contrat" class="whitespace-nowrap" :style="slotProps.data.statut_contrat === 'actif'
                                    ? { background: '#e0f2fe', color: '#075985' }
                                    : { background: '#fef3c7', color: '#92400e' }" />
                            </template>
                        </Column>
                        <Column field="date_echeance" header="Échéance" sortable>
                            <template #body="slotProps">
                                {{ formatDate(slotProps.data.date_echeance) }}
                            </template>
                        </Column>
                        <Column header="Action">
                            <template #body="slotProps">
                                <Button label="Renouveler" icon="pi pi-refresh"
                                    class="p-button-sm !bg-sky-700 hover:!bg-sky-800 !border-sky-700 !text-white text-xs whitespace-nowrap"
                                    @click="goToRenewal(slotProps.data.militaire.uuid)" />
                            </template>
                        </Column>
                    </DataTable>
                    <div class="p-3 text-sm text-gray-600 text-center border-t">
                        Affichage de {{ contrats.length }} résultat(s) sur {{ totalItems }}
                    </div>
                </div>

                <!-- Aucun résultat -->
                <div v-else-if="selectedType && !loading && currentList.length === 0"
                    class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <i class="pi pi-inbox text-5xl text-gray-300 mb-3"></i>
                    <p class="text-gray-500">Aucune éligibilité trouvée</p>
                    <p class="text-sm text-gray-400 mt-1">Essayez un autre filtre</p>
                </div>

                <!-- Message initial -->
                <div v-if="!selectedType" class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <i class="pi pi-hand-point-up text-5xl text-sky-300 mb-3"></i>
                    <p class="text-gray-500">Cliquez sur une carte pour voir les éligibilités</p>
                </div>
            </div>
        </div>

        <Toast position="top-right" />
    </AuthenticatedLayout>
</template>
