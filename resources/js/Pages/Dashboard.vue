<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Toast from 'primevue/toast';
import DashboardCharts from '@/Components/DashboardCharts.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { useToast } from 'primevue/usetoast';
import { handleTableRowClick } from '@/Utils/tableRowClick';

const props = defineProps({
    alertesNonVues: Array,
    statistiques: Object,
    grades: Array,
    initialSection: Object,
    statsAvancement: Object,
    graphiques: Object,
});

const toast = useToast();
const loadingStates = ref({});
const alertesLocales = ref(props.alertesNonVues ? [...props.alertesNonVues] : []);
watch(() => props.alertesNonVues, (newVal) => {
    alertesLocales.value = newVal ? [...newVal] : [];
});
const activeSection = ref(props.initialSection ? 'retraitesN' : null);
const sectionData = ref(props.initialSection?.data || null);
const sectionTitle = ref(props.initialSection?.title || '');
const sectionIcon = ref(props.initialSection?.icon || '');
const sectionTotal = ref(props.initialSection?.total || 0);
const sortField = ref(props.initialSection?.sortField || 'grade_ordre');
const sortOrder = ref(props.initialSection?.sortOrder ?? -1);
const columns = ref(props.initialSection?.columns || []);
const loading = ref(false);

const retraitesNTotal = ref(props.statsAvancement?.total_retraites_n ?? (props.initialSection?.total ?? null));
const retraitesN1Total = ref(props.statsAvancement?.total_retraites_n1 ?? null);
const proposablesNTotal = ref(props.statsAvancement?.total_proposables_n ?? null);
const proposablesN1Total = ref(props.statsAvancement?.total_proposables_n1 ?? null);

watch(() => props.statsAvancement, (newVal) => {
    if (newVal) {
        if (newVal.total_retraites_n !== undefined) retraitesNTotal.value = newVal.total_retraites_n;
        if (newVal.total_retraites_n1 !== undefined) retraitesN1Total.value = newVal.total_retraites_n1;
        if (newVal.total_proposables_n !== undefined) proposablesNTotal.value = newVal.total_proposables_n;
        if (newVal.total_proposables_n1 !== undefined) proposablesN1Total.value = newVal.total_proposables_n1;
    }
}, { immediate: true });

const loadSection = (section) => {
    if (activeSection.value === section && sectionData.value) return;
    loading.value = true;
    activeSection.value = section;

    axios.get(route('dashboard.section'), { params: { section } })
        .then(response => {
            const data = response.data;
            sectionData.value = data.data;
            sectionTitle.value = data.title;
            sectionIcon.value = data.icon;
            sectionTotal.value = data.total;
            sortField.value = data.sortField || 'grade_ordre';
            sortOrder.value = data.sortOrder ?? -1;
            columns.value = data.columns;
            
            switch (section) {
                case 'retraitesN':
                    retraitesNTotal.value = data.total;
                    break;
                case 'retraitesN1':
                    retraitesN1Total.value = data.total;
                    break;
                case 'proposablesN':
                    proposablesNTotal.value = data.total;
                    break;
                case 'proposablesN1':
                    proposablesN1Total.value = data.total;
                    break;
            }
            loading.value = false;
        })
        .catch(error => {
            console.error(error);
            toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de charger la section', life: 3000 });
            loading.value = false;
        });
};

onMounted(() => {
    if (!sectionData.value) {
        loadSection('retraitesN');
    }
});

const exportCurrentSection = () => {
    let routeName = '';
    if (activeSection.value === 'retraitesN') routeName = 'dashboard.export-retraites-annee-n';
    else if (activeSection.value === 'retraitesN1') routeName = 'dashboard.export-retraites-annee-n1';
    else if (activeSection.value === 'proposablesN') routeName = 'dashboard.export-proposables-annee-n';
    else if (activeSection.value === 'proposablesN1') routeName = 'dashboard.export-proposables-annee-n1';
    if (routeName) window.open(route(routeName), '_blank');
};

const formatDate = (date) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('fr-FR');
};

const joursRestants = (date) => {
    if (!date) return 0;
    const diff = Math.ceil((new Date(date) - new Date()) / (1000 * 60 * 60 * 24));
    return diff > 0 ? diff : 0;
};

const getJoursRestantsSeverity = (jours) => {
    if (jours <= 7) return 'danger';
    if (jours <= 30) return 'warning';
    return 'info';
};

const getAlerteClass = (type) => {
    const classes = {
        'promotion': 'border-blue-200 bg-blue-50',
        'formation': 'border-yellow-200 bg-yellow-50',
        'retraite': 'border-red-200 bg-red-50',
    };
    return classes[type] || 'border-gray-200 bg-gray-50';
};

const marquerAlerteVue = (alerteId) => {
    loadingStates.value[alerteId] = true;
    router.post(route('alertes.marquer-vue', alerteId), {}, {
        preserveScroll: true,
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Succès', detail: 'Alerte marquée comme vue', life: 3000 });
            loadingStates.value[alerteId] = false;
            // Retrait immédiat de l'alerte locale et décrémentation instantanée du compteur visuel
            const idx = alertesLocales.value.findIndex(a => a.id === alerteId);
            if (idx !== -1) {
                alertesLocales.value.splice(idx, 1);
            }
            if (props.statistiques && props.statistiques.alertes_non_vues > 0) {
                props.statistiques.alertes_non_vues--;
            }
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de marquer l\'alerte', life: 3000 });
            loadingStates.value[alerteId] = false;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-white leading-tight">Tableau de bord</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Bannière d'accueil compacte (couleurs sky du projet + motif discret) -->
                        <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 px-5 py-5 text-white mb-6 shadow-sm">
                            <svg aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 -z-10 hidden h-full w-auto text-sky-200 opacity-20 sm:block" viewBox="0 0 420 180" fill="none">
                                <path v-for="i in 9" :key="i" :d="`M${100 + (i - 1) * 26} -35 418 110 ${105 + (i - 1) * 25} 220`" stroke="currentColor" stroke-width="1" opacity=".45" />
                                <path d="m348 38 47 45-47 45-47-45z" stroke="currentColor" stroke-width="1.2" opacity=".6" />
                                <path d="m348 65 19 18-19 18-19-18z" fill="currentColor" opacity=".8" />
                            </svg>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div>
                                    <p class="mb-1 flex items-center gap-2 text-[11px] font-bold tracking-[0.16em] text-sky-200 uppercase">
                                        <span class="h-px w-5 bg-sky-300"></span> Bureau du personnel · DTTIA
                                    </p>
                                    <h3 class="text-xl sm:text-2xl font-extrabold tracking-tight">L’essentiel à portée de main</h3>
                                    <p class="mt-1 text-xs sm:text-sm text-sky-100/90">Consultez les effectifs, les situations de prise d’armes et les échéances à venir.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="router.visit(route('militaires.index'))"
                                        class="inline-flex items-center gap-2 rounded-lg bg-white text-sky-900 hover:bg-sky-50 px-3.5 py-2 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                                        <span>Ouvrir le répertoire</span>
                                        <AppIcon name="arrow" :size="15" />
                                    </button>
                                </div>
                            </div>
                        </section>

                        <!-- Cartes Principales (Redirection vers les pages correspondantes) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
                            <!-- 1. Total Militaires -> renvoie sur /militaires -->
                            <div @click="router.visit(route('militaires.index', { statut: 'all' }))"
                                 class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 border-l-4 border-sky-800 cursor-pointer hover:shadow-md hover:scale-[1.01] transition-all"
                                 title="Voir tous les militaires">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Total Militaires</span>
                                    <div class="w-8 h-8 rounded-full bg-sky-50 flex items-center justify-center text-sky-800">
                                        <AppIcon name="users" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-sky-950">{{ statistiques.total_militaires }}</div>
                                <div class="text-[11px] text-sky-700 mt-1 flex items-center gap-1 font-medium">
                                    <span>Consulter</span> <AppIcon name="arrow" :size="12" />
                                </div>
                            </div>
                            
                            <!-- 2. Militaires Actifs -> renvoie sur /militaires?statut=actif -->
                            <div @click="router.visit(route('militaires.index', { statut: 'actif' }))"
                                 class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 border-l-4 border-emerald-500 cursor-pointer hover:shadow-md hover:scale-[1.01] transition-all"
                                 title="Voir les militaires actifs">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Militaires Actifs</span>
                                    <div class="w-8 h-8 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600">
                                        <AppIcon name="check" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-emerald-600">{{ statistiques.militaires_actifs }}</div>
                                <div class="text-[11px] text-emerald-700 mt-1 flex items-center gap-1 font-medium">
                                    <span>Consulter</span> <AppIcon name="arrow" :size="12" />
                                </div>
                            </div>

                            <!-- 3. Retraités -> renvoie sur /militaires?statut=retraité -->
                            <div @click="router.visit(route('militaires.index', { statut: 'retraité' }))"
                                 class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 border-l-4 border-slate-500 cursor-pointer hover:shadow-md hover:scale-[1.01] transition-all"
                                 title="Voir les retraités archivés">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Retraités</span>
                                    <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                                        <AppIcon name="history" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-slate-700">{{ statistiques.total_retraites || 0 }}</div>
                                <div class="text-[11px] text-slate-600 mt-1 flex items-center gap-1 font-medium">
                                    <span>Consulter</span> <AppIcon name="arrow" :size="12" />
                                </div>
                            </div>

                            <!-- 4. Décédés -> renvoie sur /militaires?statut=décédé -->
                            <div @click="router.visit(route('militaires.index', { statut: 'décédé' }))"
                                 class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 border-l-4 border-rose-500 cursor-pointer hover:shadow-md hover:scale-[1.01] transition-all"
                                 title="Voir les militaires décédés">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Décédés</span>
                                    <div class="w-8 h-8 rounded-full bg-rose-50 flex items-center justify-center text-rose-600">
                                        <AppIcon name="heart" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-rose-700">{{ statistiques.total_decedes || 0 }}</div>
                                <div class="text-[11px] text-rose-700 mt-1 flex items-center gap-1 font-medium">
                                    <span>Consulter</span> <AppIcon name="arrow" :size="12" />
                                </div>
                            </div>
                            
                            <!-- 5. Alertes Non Vues -> renvoie sur /alertes -->
                            <div @click="router.visit(route('alertes.index'))"
                                 class="bg-white rounded-xl shadow-xs p-4 border border-slate-200 border-l-4 border-amber-500 cursor-pointer hover:shadow-md hover:scale-[1.01] transition-all"
                                 title="Voir les alertes">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Alertes Non Vues</span>
                                    <div class="w-8 h-8 rounded-full bg-amber-50 flex items-center justify-center text-amber-600">
                                        <AppIcon name="bell" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-amber-600">{{ statistiques.alertes_non_vues }}</div>
                                <div class="text-[11px] text-amber-700 mt-1 flex items-center gap-1 font-medium">
                                    <span>Consulter</span> <AppIcon name="arrow" :size="12" />
                                </div>
                            </div>
                        </div>

                        <!-- 2ème groupe : Suivi des départs et avancements (clic affiche direct dans le tableau en bas) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
                            <!-- Retraites N -->
                            <div @click="loadSection('retraitesN')"
                                 :class="activeSection === 'retraitesN' ? 'ring-2 ring-sky-800 shadow-md bg-sky-50/60' : 'bg-white shadow-xs hover:shadow-md'"
                                 class="rounded-xl p-4 border border-slate-200 border-l-4 border-sky-800 cursor-pointer transition-all"
                                 title="Afficher dans le tableau en bas">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Retraites N</span>
                                    <div class="w-8 h-8 rounded-full bg-sky-50 flex items-center justify-center text-sky-800">
                                        <AppIcon name="calendar" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-sky-900 min-h-[2.25rem] flex items-center">
                                    <i v-if="retraitesNTotal === null" class="pi pi-spin pi-spinner text-lg text-sky-400"></i>
                                    <span v-else>{{ retraitesNTotal }}</span>
                                </div>
                                <div class="text-[11px] text-sky-800 mt-1 flex items-center gap-1 font-medium">
                                    <i class="pi pi-table text-[10px]"></i> <span>Afficher dans le tableau</span>
                                </div>
                            </div>
                            
                            <!-- Retraites N+1 -->
                            <div @click="loadSection('retraitesN1')"
                                 :class="activeSection === 'retraitesN1' ? 'ring-2 ring-slate-600 shadow-md bg-slate-50' : 'bg-white shadow-xs hover:shadow-md'"
                                 class="rounded-xl p-4 border border-slate-200 border-l-4 border-slate-600 cursor-pointer transition-all"
                                 title="Afficher dans le tableau en bas">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Retraites N+1</span>
                                    <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-700">
                                        <AppIcon name="calendar" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-slate-800 min-h-[2.25rem] flex items-center">
                                    <i v-if="retraitesN1Total === null" class="pi pi-spin pi-spinner text-lg text-slate-400"></i>
                                    <span v-else>{{ retraitesN1Total }}</span>
                                </div>
                                <div class="text-[11px] text-slate-700 mt-1 flex items-center gap-1 font-medium">
                                    <i class="pi pi-table text-[10px]"></i> <span>Afficher dans le tableau</span>
                                </div>
                            </div>
                            
                            <!-- Proposables N -->
                            <div @click="loadSection('proposablesN')"
                                 :class="activeSection === 'proposablesN' ? 'ring-2 ring-sky-700 shadow-md bg-sky-50/50' : 'bg-white shadow-xs hover:shadow-md'"
                                 class="rounded-xl p-4 border border-slate-200 border-l-4 border-sky-700 cursor-pointer transition-all"
                                 title="Afficher dans le tableau en bas">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Proposables N</span>
                                    <div class="w-8 h-8 rounded-full bg-sky-50 flex items-center justify-center text-sky-700">
                                        <AppIcon name="star" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-sky-800 min-h-[2.25rem] flex items-center">
                                    <i v-if="proposablesNTotal === null" class="pi pi-spin pi-spinner text-lg text-sky-400"></i>
                                    <span v-else>{{ proposablesNTotal }}</span>
                                </div>
                                <div class="text-[11px] text-sky-700 mt-1 flex items-center gap-1 font-medium">
                                    <i class="pi pi-table text-[10px]"></i> <span>Afficher dans le tableau</span>
                                </div>
                            </div>
                            
                            <!-- Proposables N+1 -->
                            <div @click="loadSection('proposablesN1')"
                                 :class="activeSection === 'proposablesN1' ? 'ring-2 ring-sky-600 shadow-md bg-sky-50/40' : 'bg-white shadow-xs hover:shadow-md'"
                                 class="rounded-xl p-4 border border-slate-200 border-l-4 border-sky-600 cursor-pointer transition-all"
                                 title="Afficher dans le tableau en bas">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs uppercase tracking-wider font-semibold text-slate-500">Proposables N+1</span>
                                    <div class="w-8 h-8 rounded-full bg-sky-50 flex items-center justify-center text-sky-600">
                                        <AppIcon name="career" :size="17" />
                                    </div>
                                </div>
                                <div class="text-2xl md:text-3xl font-extrabold text-sky-800 min-h-[2.25rem] flex items-center">
                                    <i v-if="proposablesN1Total === null" class="pi pi-spin pi-spinner text-lg text-sky-400"></i>
                                    <span v-else>{{ proposablesN1Total }}</span>
                                </div>
                                <div class="text-[11px] text-sky-700 mt-1 flex items-center gap-1 font-medium">
                                    <i class="pi pi-table text-[10px]"></i> <span>Afficher dans le tableau</span>
                                </div>
                            </div>
                        </div>


                        <div v-if="loading" class="text-center py-12">
                            <i class="pi pi-spin pi-spinner text-3xl text-sky-600"></i>
                            <p class="mt-2 text-gray-500">Chargement...</p>
                        </div>
                        <div v-else-if="sectionData">
                            <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                                <h3 class="text-lg font-semibold text-gray-800">{{ sectionTitle }}</h3>
                                <Button label="Exporter en Excel" 
                                        icon="pi pi-file-excel" 
                                        class="p-button-sm !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white whitespace-nowrap"
                                        @click="exportCurrentSection" />
                            </div>
                            <Card>
                                <template #title>
                                    <div class="flex items-center gap-2">
                                        <i :class="sectionIcon"></i>
                                        <span>{{ sectionTitle }}</span>
                                        <Tag :value="sectionTotal" severity="warning" />
                                    </div>
                                </template>
                                <template #content>
                                    <DataTable :value="sectionData" 
                                               stripedRows 
                                               responsiveLayout="scroll"
                                               class="p-datatable-sm"
                                               :rows="10"
                                               paginator
                                               :rowsPerPageOptions="[10, 20, 50, 100]"
                                               :sortField="sortField"
                                               :sortOrder="sortOrder"
                                               :rowClass="(data) => data?.uuid ? 'cursor-pointer hover:!bg-sky-50/60 transition-colors' : ''"
                                               @row-click="(e) => handleTableRowClick(e, (r) => r?.uuid ? route('militaires.show', r.uuid) : null)">
                                        <Column v-for="col in columns" :key="col.field" :field="col.field" :sortField="col.sortField || col.field" :header="col.header" :sortable="col.sortable">
                                            <template #body="slotProps">
                                                <span v-if="col.field === 'matricule'">
                                                    <Tag :value="slotProps.data.matricule" severity="info" />
                                                </span>
                                                <span v-else-if="col.field === 'grade_cible'">
                                                    <Tag :value="slotProps.data.grade_cible" severity="success" />
                                                </span>
                                                <span v-else-if="col.field === 'grade_actuel'">
                                                    <Tag :value="slotProps.data.grade_actuel" severity="secondary" />
                                                </span>
                                                <div v-else-if="col.field === 'date_proposition_formatted'" class="flex items-center gap-2 whitespace-nowrap">
                                                    <i class="pi pi-calendar"></i>
                                                    <span>{{ slotProps.data.date_proposition_formatted }}</span>
                                                </div>
                                                <div v-else-if="col.field === 'date_retraite_formatted'" class="flex items-center gap-2 whitespace-nowrap">
                                                    <i class="pi pi-calendar"></i>
                                                    <span>{{ slotProps.data.date_retraite_formatted }}</span>
                                                </div>
                                                <div v-else-if="col.field === 'date_anciennete_formatted'" class="flex items-center gap-2 whitespace-nowrap">
                                                    <i class="pi pi-clock"></i>
                                                    <span>{{ slotProps.data.date_anciennete_formatted }}</span>
                                                </div>
                                                <span v-else>{{ slotProps.data[col.field] }}</span>
                                            </template>
                                        </Column>
                                        <template #empty>
                                            <div class="text-center p-8 text-gray-500">
                                                <i class="pi pi-info-circle text-4xl mb-2"></i>
                                                <p>Aucune donnée pour cette section</p>
                                            </div>
                                        </template>
                                    </DataTable>
                                </template>
                            </Card>
                        </div>
                        <div v-else class="text-center py-12 text-gray-500">
                            <i class="pi pi-info-circle text-4xl mb-2"></i>
                            <p>Sélectionnez une section ci-dessus</p>
                        </div>

                        <DashboardCharts class="mt-8" :grades="grades" :graphiques="graphiques" />

                        <div class="mt-8">
                            <Card>
                                <template #title>
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <i class="pi pi-bell" :class="alertesLocales.length > 0 ? 'text-yellow-500' : ''"></i>
                                            <span>Alertes récentes ({{ Math.min(alertesLocales.length, 5) }})</span>
                                        </div>
                                        <Button label="Voir toutes" icon="pi pi-arrow-right" iconPos="right" text size="small"
                                            class="!text-sky-700 hover:!text-sky-900 !text-xs"
                                            @click="router.visit(route('alertes.index'))" />
                                    </div>
                                </template>
                                <template #content>
                                    <div v-if="alertesLocales.length > 0" class="space-y-3">
                                        <div v-for="alerte in alertesLocales.slice(0, 5)" :key="alerte.id" 
                                             class="p-3 border rounded-lg transition-all hover:shadow-md"
                                             :class="getAlerteClass(alerte.type_alerte)">
                                            <div class="flex justify-between items-start">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <i class="pi pi-user"></i>
                                                        <strong>{{ alerte.militaire?.nom || 'Inconnu' }} {{ alerte.militaire?.prenom || '' }}</strong>
                                                        <Tag v-if="alerte.militaire?.matricule" :value="alerte.militaire.matricule" severity="info" />
                                                    </div>
                                                    <p class="text-sm">{{ alerte.message }}</p>
                                                    <div class="flex items-center gap-2 mt-2 text-xs text-gray-600">
                                                        <i class="pi pi-calendar"></i>
                                                        <span>Échéance: {{ formatDate(alerte.date_echeance) }}</span>
                                                        <Tag :value="joursRestants(alerte.date_echeance)" 
                                                             :severity="getJoursRestantsSeverity(joursRestants(alerte.date_echeance))" />
                                                    </div>
                                                </div>
                                                <Button icon="pi pi-check" 
                                                        class="p-button-rounded p-button-text p-button-sm"
                                                        :loading="loadingStates[alerte.id]"
                                                        @click="marquerAlerteVue(alerte.id)" />
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="text-center py-8 text-gray-500">
                                        <i class="pi pi-check-circle text-4xl mb-2 text-green-500"></i>
                                        <p>Aucune alerte pour le moment</p>
                                    </div>
                                </template>
                            </Card>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <Toast position="top-right" />
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.p-card) { border-radius: 12px; overflow: hidden; }
:deep(.p-datatable .p-datatable-tbody > tr:hover) { background-color: #f3f4f6 !important; }
</style>
