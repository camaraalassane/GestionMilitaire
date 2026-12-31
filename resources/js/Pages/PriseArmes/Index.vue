<script setup>
import { ref, computed, watch } from 'vue';
import { router, Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import Tag from 'primevue/tag';
import Select from 'primevue/select';
import { useToast } from 'primevue/usetoast';
import { downloadExport } from '@/Utils/exportHelper';
import { handleTableRowClick } from '@/Utils/tableRowClick';

const props = defineProps({
    annee: { type: Number, required: true },
    regionFilter: { type: String, default: null },
    anneesDisponibles: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
    tableauA: { type: Object, default: () => ({ rows: {}, totaux: {}, recapitulatif: {}, cards: [] }) },
    tableauxB: { type: Object, default: () => ({ rows: {}, totaux: {}, cards: {} }) },
    feminin: { type: Object, default: () => ({ rows: {}, totaux: {}, cards: [] }) },
    evolution: { type: Object, default: () => ({ annee: 2026, mois: [] }) },
    variation: { type: Array, default: () => [] },
    registres: { type: Array, default: () => [] },
    referentiel: { type: Object, default: () => ({}) },
    grades: { type: Array, default: () => [] },
});

const toast = useToast();
const urlParams = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
const activeTab = ref((urlParams && urlParams.get('tab')) ? urlParams.get('tab') : 'spa');
const selectedAnnee = ref(props.annee);
const selectedRegionServer = ref(props.regionFilter || '');
const activeTableauB = ref('B'); // 'B' | 'B2' | 'B1' | 'B3' | 'ALL'

// Mode d'affichage : 'cards' par défaut (comme la photo de référence), avec option 'table'
const viewModes = ref({
    spa: 'cards',
    tableaux: 'cards',
    feminin: 'cards',
    registres: 'cards',
    evolution: 'cards',
    variation: 'cards',
});

// Filtre période pour l'onglet Évolution & Variation : exactement 2 mois affichés (ex: Novembre et Décembre)
const currentMonthNum = new Date().getMonth() + 1;
const evoMois1 = ref(currentMonthNum > 1 ? currentMonthNum - 1 : 1);
const evoMois2 = ref(currentMonthNum > 1 ? currentMonthNum : 2);

const moisAffichesEvolution = computed(() => {
    const list = props.evolution?.mois || [];
    const m1 = list.find(m => m.mois === evoMois1.value);
    const m2 = list.find(m => m.mois === evoMois2.value);
    if (m1 && m2 && m1.mois !== m2.mois) {
        return [m1, m2].sort((a, b) => a.mois - b.mois);
    }
    if (m1) return [m1];
    if (m2) return [m2];
    return list.slice(-2);
});

const variationDeuxMois = computed(() => {
    const moisList = moisAffichesEvolution.value;
    if (moisList.length === 0) return [];
    const firstM = moisList[0];
    const lastM = moisList[moisList.length - 1];

    const categories = [
        { nom: 'Officier', grades: ['GDD', 'GDB', 'CLM', 'COL', 'LCL', 'CDT', 'CNE', 'LTN', 'SLT', 'EOA'] },
        { nom: 'Sous-Officier', grades: ['ACM', 'ADC', 'ADJ', 'SCH', 'SGT', 'ESOA'] },
        { nom: 'Militaire du rang', grades: ['CAL', '1CL', '2CL'] },
        { nom: 'Personnel Civil', grades: ['CIVIL'] },
    ];

    const rows = categories.map(cat => {
        let initial = 0;
        let gain = 0;
        let perte = 0;
        let perteDeces = 0;
        let perteRadiation = 0;
        let totalM1 = 0;
        let totalM2 = 0;

        cat.grades.forEach(gc => {
            initial += Number(firstM.rows?.[gc]?.initial || 0);
            totalM1 += Number(firstM.rows?.[gc]?.total || 0);
            totalM2 += Number(lastM.rows?.[gc]?.total || 0);
            moisList.forEach(m => {
                gain += Number(m.rows?.[gc]?.gain || 0);
                perte += Number(m.rows?.[gc]?.perte || 0);
                perteDeces += Number(m.rows?.[gc]?.perte_deces || 0);
                perteRadiation += Number(m.rows?.[gc]?.perte_radiation || 0);
            });
        });

        const taux = initial > 0 ? ((totalM2 - initial) / initial) * 100 : 0;
        return {
            categorie: cat.nom,
            initial,
            gain,
            perte,
            perte_deces: perteDeces,
            perte_radiation: perteRadiation,
            total_m1: totalM1,
            total_m2: totalM2,
            taux_variation: Math.round(taux * 100) / 100,
        };
    });

    const totInit = rows.reduce((s, r) => s + r.initial, 0);
    const totGain = rows.reduce((s, r) => s + r.gain, 0);
    const totPerte = rows.reduce((s, r) => s + r.perte, 0);
    const totDec = rows.reduce((s, r) => s + r.perte_deces, 0);
    const totRad = rows.reduce((s, r) => s + r.perte_radiation, 0);
    const totM1 = rows.reduce((s, r) => s + r.total_m1, 0);
    const totM2 = rows.reduce((s, r) => s + r.total_m2, 0);
    const totTaux = totInit > 0 ? ((totM2 - totInit) / totInit) * 100 : 0;

    rows.push({
        categorie: 'Total',
        initial: totInit,
        gain: totGain,
        perte: totPerte,
        perte_deces: totDec,
        perte_radiation: totRad,
        total_m1: totM1,
        total_m2: totM2,
        taux_variation: Math.round(totTaux * 100) / 100,
    });

    return rows;
});

const rechargerDonneesServeur = () => {
    const params = { annee: selectedAnnee.value, tab: activeTab.value };
    if (selectedRegionServer.value) {
        params.region = selectedRegionServer.value;
    }
    router.get(route('prise-armes.index'), params, {
        preserveState: true,
        preserveScroll: true,
    });
};

const fmt = (n) => (n !== null && n !== undefined ? Number(n).toLocaleString('fr-FR') : '0');

// Export Excel
const exportingExcel = ref(false);
const telechargerExcel = async (tab = 'global') => {
    await downloadExport(route('prise-armes.export', { tab, annee: selectedAnnee.value }), {
        defaultFilename: `spa_${tab}_${selectedAnnee.value}.xlsx`,
        toast,
        onStart: () => { exportingExcel.value = true; },
        onFinish: () => { exportingExcel.value = false; },
        loadingMessage: 'Génération du fichier Excel en cours... Veuillez patienter.',
        successMessage: 'Fichier Excel téléchargé avec succès !',
    });
};

// Métadonnées visuelles des grades SPA synchronisées avec la base (libellés depuis referentiel.gradesLibelles)
const BASE_SPA_CARD_GRADES = [
    { code: 'GDD', title: 'Général de division', cat: 'gen' },
    { code: 'GDB', title: 'Général de brigade', cat: 'gen' },
    { code: 'CLM', title: 'Colonel-Major', cat: 'sup' },
    { code: 'COL', title: 'Colonel', cat: 'sup' },
    { code: 'LCL', title: 'Lieutenant-colonel', cat: 'sup' },
    { code: 'CDT', title: 'Commandant', cat: 'sup' },
    { code: 'CNE', title: 'Capitaine', cat: 'sub' },
    { code: 'LTN', title: 'Lieutenant', cat: 'sub' },
    { code: 'SLT', title: 'Sous-lieutenant', cat: 'sub' },
    { code: 'EOA', title: "Élève Officier d'Active", cat: 'sub' },
    { code: 'ACM', title: 'Adjudant-Chef major', cat: 'so_sup' },
    { code: 'ADC', title: 'Adjudant-Chef', cat: 'so_sup' },
    { code: 'ADJ', title: 'Adjudant', cat: 'so_sup' },
    { code: 'SCH', title: 'Sergent-Chef', cat: 'so_sub' },
    { code: 'SGT', title: 'Sergent', cat: 'so_sub' },
    { code: 'ESOA', title: "Élève Sous-Officier d'Active", cat: 'so_sub' },
    { code: 'CAL', title: 'Caporal', cat: 'mdr' },
    { code: '1CL', title: 'Soldat 1ère classe', cat: 'mdr' },
    { code: '2CL', title: 'Soldat 2ème classe', cat: 'mdr' },
    { code: 'CIVIL', title: 'Personnel Civil', cat: 'civil' },
];

const SPA_CARD_GRADES = computed(() => {
    const libelles = props.referentiel?.gradesLibelles || {};
    return BASE_SPA_CARD_GRADES.map(g => ({
        ...g,
        title: libelles[g.code] || g.title,
    }));
});

const SPA_CARD_GRADES_MILITAIRES = computed(() => SPA_CARD_GRADES.value.filter(g => g.code !== 'CIVIL'));

// ==========================================
// MODALE NOMINALE (TOUS / HOMMES / DAMES)
// ==========================================
const showDetailsModal = ref(false);
const loadingDetails = ref(false);
const detailsTitle = ref('');
const detailsSubtitle = ref('');
const detailsList = ref([]);
const detailsTotalH = ref(0);
const detailsTotalD = ref(0);
const detailsSexeFilter = ref('tous'); // 'tous' | 'H' | 'D'
const detailsSearch = ref('');

const detailsListFiltree = computed(() => {
    let list = detailsList.value || [];
    if (detailsSexeFilter.value === 'H') {
        list = list.filter(m => m.sexe === 'M');
    } else if (detailsSexeFilter.value === 'D') {
        list = list.filter(m => m.sexe === 'F');
    }
    if (detailsSearch.value.trim()) {
        const q = detailsSearch.value.toLowerCase().trim();
        list = list.filter(m =>
            (m.nom_complet && m.nom_complet.toLowerCase().includes(q)) ||
            (m.matricule && String(m.matricule).toLowerCase().includes(q)) ||
            (m.unite && m.unite.toLowerCase().includes(q)) ||
            (m.region && m.region.toLowerCase().includes(q))
        );
    }
    return list;
});

const ouvrirDetailsMilitaires = async (params, title, subtitle = '') => {
    detailsTitle.value = title;
    detailsSubtitle.value = subtitle;
    detailsSearch.value = '';
    detailsSexeFilter.value = 'tous';
    detailsList.value = [];
    detailsTotalH.value = 0;
    detailsTotalD.value = 0;
    showDetailsModal.value = true;
    loadingDetails.value = true;
    try {
        const res = await axios.get(route('prise-armes.militaires-details'), { params });
        detailsList.value = res.data?.militaires || [];
        detailsTotalH.value = res.data?.total_h ?? detailsList.value.filter(m => m.sexe === 'M').length;
        detailsTotalD.value = res.data?.total_d ?? detailsList.value.filter(m => m.sexe === 'F').length;
    } catch {
        toast.add({ severity: 'error', summary: 'Erreur', detail: 'Impossible de charger la liste.', life: 3000 });
    } finally {
        loadingDetails.value = false;
    }
};

// ==========================================
// CARTES TABLEAUX B / B1 / B2 / B3
// ==========================================
const unitesCardsAffichees = computed(() => {
    const cardsMap = props.tableauxB?.cards || {};
    if (activeTableauB.value === 'ALL') {
        return [
            ...(cardsMap.B || []),
            ...(cardsMap.B2 || []),
            ...(cardsMap.B1 || []),
            ...(cardsMap.B3 || []),
        ];
    }
    return cardsMap[activeTableauB.value] || [];
});

// ==========================================
// REGISTRES OPÉRATIONNELS GROUPÉS PAR RÉGION
// ==========================================
const registreTypeByTab = {
    disparus: 1,
    blesses: 2,
    decedes: 3,
    deserteurs: 4,
    captivite: 5,
};

const registreTabLabels = {
    disparus: 'III. État de Suivi des Portés Disparus',
    blesses: 'IV. État de Suivi des Blessés de Guerre',
    decedes: 'V. Liste des Militaires Décédés',
    deserteurs: 'VI. État des Militaires en Désertion',
    captivite: 'VIII. Liste des Militaires en Captivité',
};

const searchRegistre = ref('');
const filterRegistreRegion = ref('');
watch(activeTab, () => {
    searchRegistre.value = '';
    filterRegistreRegion.value = '';
});

const registresActifs = computed(() => {
    const code = registreTypeByTab[activeTab.value];
    if (!code) return [];
    let list = (props.registres || []).filter(r => Number(r.type_registre_code) === code);

    if (filterRegistreRegion.value) {
        if (filterRegistreRegion.value === '__SANS_REGION__') {
            list = list.filter(r => !r.region || !regionsList.value.includes(r.region));
        } else {
            list = list.filter(r => r.region === filterRegistreRegion.value);
        }
    }

    if (searchRegistre.value.trim()) {
        const q = searchRegistre.value.toLowerCase().trim();
        list = list.filter(r =>
            (r.matricule && String(r.matricule).toLowerCase().includes(q)) ||
            (r.nom && r.nom.toLowerCase().includes(q)) ||
            (r.prenom && r.prenom.toLowerCase().includes(q)) ||
            (r.grade && r.grade.toLowerCase().includes(q)) ||
            (r.unite && r.unite.toLowerCase().includes(q)) ||
            (r.region && r.region.toLowerCase().includes(q)) ||
            (r.circonstances && r.circonstances.toLowerCase().includes(q))
        );
    }
    return list;
});

// Groupement par région (DRTTIA N°1 .. N°8 + Non précisée) pour les onglets registres
const registresParRegionCards = computed(() => {
    const allRegs = regionsList.value;
    const groups = {};
    allRegs.forEach((r, idx) => {
        groups[r] = { code: 'R' + (idx + 1), nom: r, items: [] };
    });
    const autres = { code: 'AUTRE', nom: 'Région non précisée / Autre', items: [] };

    for (const item of registresActifs.value) {
        const reg = item.region ? allRegs.find(r => r.toLowerCase() === String(item.region).trim().toLowerCase()) : null;
        if (reg) {
            groups[reg].items.push(item);
        } else {
            autres.items.push(item);
        }
    }

    const result = Object.values(groups);
    if (autres.items.length > 0) {
        result.push(autres);
    }
    return filterRegistreRegion.value
        ? result.filter(g => g.items.length > 0 || g.nom === filterRegistreRegion.value)
        : result;
});

// Modal CRUD Registre
const showRegistreModal = ref(false);
const isEditingRegistre = ref(false);
const editingRegistreId = ref(null);
const savingRegistre = ref(false);
const matriculeNotice = ref(null);

const emptyRegistreForm = (typeCode = 1) => ({
    type_registre_code: typeCode,
    numero_ordre: null,
    matricule: '',
    prenom: '',
    nom: '',
    grade: '',
    date_naissance: '',
    date_incorporation: '',
    corps_ou_arme: '',
    unite: '',
    region: '',
    operation: '',
    service_commande: '',
    date_engagement: '',
    date_evenement: '',
    date_avis_recherche: '',
    circonstances: '',
    lieu: '',
    avis_medecin: '',
    observations: '',
});

const formRegistre = ref(emptyRegistreForm(1));

const openNewRegistreModal = () => {
    const code = registreTypeByTab[activeTab.value] || 1;
    isEditingRegistre.value = false;
    editingRegistreId.value = null;
    matriculeNotice.value = null;
    formRegistre.value = emptyRegistreForm(code);
    formRegistre.value.numero_ordre = registresActifs.value.length + 1;
    showRegistreModal.value = true;
};

const openEditRegistreModal = (item) => {
    isEditingRegistre.value = true;
    editingRegistreId.value = item.id;
    matriculeNotice.value = item.militaire_id ? `${item.nom} ${item.prenom || ''} (${item.matricule || ''})` : null;
    formRegistre.value = {
        type_registre_code: item.type_registre_code,
        numero_ordre: item.numero_ordre,
        matricule: item.matricule || '',
        prenom: item.prenom || '',
        nom: item.nom || '',
        grade: item.grade || '',
        date_naissance: item.date_naissance || '',
        date_incorporation: item.date_incorporation || '',
        corps_ou_arme: item.corps_ou_arme || '',
        unite: item.unite || '',
        region: item.region || '',
        operation: item.operation || '',
        service_commande: item.service_commande || '',
        date_engagement: item.date_engagement || '',
        date_evenement: item.date_evenement || '',
        date_avis_recherche: item.date_avis_recherche || '',
        circonstances: item.circonstances || '',
        lieu: item.lieu || '',
        avis_medecin: item.avis_medecin || '',
        observations: item.observations || '',
    };
    showRegistreModal.value = true;
};

let lookupTimer = null;
const onMatriculeInput = () => {
    const q = (formRegistre.value.matricule || '').trim();
    if (q.length < 2) {
        matriculeNotice.value = null;
        return;
    }
    clearTimeout(lookupTimer);
    lookupTimer = setTimeout(async () => {
        try {
            const res = await axios.get(route('prise-armes.lookup-militaire'), { params: { matricule: q } });
            if (res.data && res.data.length > 0) {
                const found = res.data.find(m => String(m.matricule).toLowerCase() === q.toLowerCase()) || res.data[0];
                formRegistre.value.nom = found.nom || formRegistre.value.nom;
                formRegistre.value.prenom = found.prenom || formRegistre.value.prenom;
                formRegistre.value.grade = found.grade || formRegistre.value.grade;
                formRegistre.value.date_naissance = found.date_naissance || formRegistre.value.date_naissance;
                formRegistre.value.date_incorporation = found.date_incorporation || formRegistre.value.date_incorporation;
                formRegistre.value.unite = found.unite || formRegistre.value.unite;
                formRegistre.value.region = found.region || formRegistre.value.region;
                formRegistre.value.corps_ou_arme = found.unite || formRegistre.value.corps_ou_arme;
                matriculeNotice.value = `${found.nom} ${found.prenom || ''} (${found.matricule})`;
            } else {
                matriculeNotice.value = null;
            }
        } catch {
            matriculeNotice.value = null;
        }
    }, 250);
};

const saveRegistre = () => {
    if (!formRegistre.value.nom || !formRegistre.value.nom.trim()) {
        toast.add({ severity: 'warn', summary: 'Champ requis', detail: 'Le nom est obligatoire.', life: 3000 });
        return;
    }
    savingRegistre.value = true;
    const onDone = {
        onSuccess: () => {
            showRegistreModal.value = false;
            savingRegistre.value = false;
            toast.add({ severity: 'success', summary: 'Succès', detail: 'Registre mis à jour.', life: 3000 });
        },
        onError: () => {
            savingRegistre.value = false;
            toast.add({ severity: 'error', summary: 'Erreur', detail: 'Vérifiez les champs saisis.', life: 4000 });
        },
    };

    if (isEditingRegistre.value) {
        router.put(route('prise-armes.registres.update', editingRegistreId.value), formRegistre.value, onDone);
    } else {
        router.post(route('prise-armes.registres.store'), formRegistre.value, onDone);
    }
};

const deleteDialogVisible = ref(false);
const itemToDelete = ref(null);
const confirmDeleteRegistre = (item) => {
    itemToDelete.value = item;
    deleteDialogVisible.value = true;
};
const executeDeleteRegistre = () => {
    if (!itemToDelete.value) return;
    router.delete(route('prise-armes.registres.destroy', itemToDelete.value.id), {
        onSuccess: () => {
            deleteDialogVisible.value = false;
            itemToDelete.value = null;
            toast.add({ severity: 'success', summary: 'Supprimé', detail: 'Entrée supprimée.', life: 3000 });
        },
    });
};

const regionsList = computed(() => props.referentiel?.regions || []);
const gradesSpaList = computed(() => props.referentiel?.gradesSpa || []);
const gradesMilitairesList = computed(() => props.referentiel?.gradesMilitairesSpa || []);
const gradesLibelles = computed(() => props.referentiel?.gradesLibelles || {});
const tableauxUnites = computed(() => props.referentiel?.tableauxUnites || {});
const toutesUnites = computed(() => props.referentiel?.toutesUnites || []);

const tableauBLabels = {
    B: 'Tableau "B" (12)',
    B2: 'Tableau "B2" (10)',
    B1: 'Tableau "B1" (12)',
    B3: 'Tableau "B3" (7)',
    ALL: 'Toutes (41)',
};
</script>

<template>
    <Head title="Situation de Prise d'Armes (SPA)" />

    <AuthenticatedLayout>
        <Toast position="top-right" />

        <div class="py-5 px-4 sm:px-6 lg:px-8 max-w-[1600px] mx-auto space-y-5">
            <!-- EN-TÊTE PRINCIPAL -->
            <div class="bg-gradient-to-r from-sky-950 via-sky-900 to-sky-950 rounded-2xl p-5 sm:p-6 text-white shadow-xl border border-sky-800 relative overflow-hidden">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0">
                            <i class="pi pi-file-excel text-2xl text-amber-300"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500 text-white flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                                    <span>Données Réelles en Direct</span>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-800 border border-sky-600/50 text-sky-100">
                                    {{ regionsList.length }} Régions · {{ props.referentiel?.toutesUnites?.length || 0 }} Structures
                                </span>
                            </div>
                            <h1 class="text-xl sm:text-2xl font-black tracking-tight mt-1">
                                Situation de Prise d'Armes (SPA) & Évolution des Effectifs
                            </h1>
                            <p class="text-sky-200 text-xs sm:text-sm">
                                Découpage par Région ({{ regionsList.length }} Régions) · Tableaux B/B1/B2/B3 · Personnel Féminin · Registres · Pertes (Décès & Radiation)
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="flex items-center gap-2 bg-white/10 border border-white/20 rounded-xl px-3 py-1.5">
                            <span class="text-xs font-semibold text-sky-200">Année :</span>
                            <select
                                v-model="selectedAnnee"
                                @change="rechargerDonneesServeur"
                                class="bg-sky-900 text-white text-xs font-bold rounded-lg border border-sky-600 px-2 py-1 focus:outline-none"
                            >
                                <option v-for="a in anneesDisponibles" :key="a" :value="a">{{ a }}</option>
                            </select>
                        </div>

                        <Button
                            @click="telechargerExcel('global')"
                            :icon="exportingExcel ? 'pi pi-spin pi-spinner' : 'pi pi-download'"
                            :label="exportingExcel ? 'Exportation...' : 'Exporter Classeur Complet (.xlsx)'"
                            :loading="exportingExcel"
                            :disabled="exportingExcel"
                            severity="warning"
                            size="small"
                            class="!rounded-xl !shadow-lg !font-bold cursor-pointer"
                        />
                    </div>
                </div>

                <!-- CARTES KPI CLIQUABLES (PALETTE SOBRE & UNIFIÉE) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 mt-5 pt-4 border-t border-white/15">
                    <button v-for="kpi in [
                        { id: 'spa', title: 'Effectif SPA', val: fmt(stats.total_spa), sub: `${fmt(stats.total_hommes)} H · ${fmt(stats.total_dames)} D` },
                        { id: 'tableaux', title: 'Tableaux B', val: fmt(stats.total_detaches), sub: '41 structures' },
                        { id: 'feminin', title: 'Pers. Féminin', val: fmt(stats.total_dames), sub: 'Par DRTTIA' },
                        { id: 'disparus', title: 'Disparus', val: fmt(stats.total_disparus), sub: 'Suivi' },
                        { id: 'blesses', title: 'Blessés', val: fmt(stats.total_blesses), sub: 'Guerre / Serv.' },
                        { id: 'decedes', title: 'Décédés', val: fmt(stats.total_decedes), sub: 'Pertes décès' },
                        { id: 'deserteurs', title: 'Désertion', val: fmt(stats.total_deserteurs), sub: 'Registre VI' },
                        { id: 'evolution', title: 'Évolution', val: fmt(stats.total_radies), sub: `Radiés (${selectedAnnee})` },
                    ]" :key="kpi.id"
                        type="button"
                        @click="activeTab = kpi.id"
                        :class="[
                            'rounded-xl p-2.5 border text-left transition-all cursor-pointer',
                            activeTab === kpi.id
                                ? 'bg-white text-sky-950 border-white shadow-md'
                                : 'bg-white/10 text-white border-white/15 hover:bg-white/20'
                        ]"
                    >
                        <div class="text-[10px] font-bold uppercase tracking-wide"
                             :class="activeTab === kpi.id ? 'text-sky-700' : 'text-sky-200'">
                            {{ kpi.title }}
                        </div>
                        <div class="text-lg font-black tabular-nums mt-0.5">{{ kpi.val }}</div>
                        <div class="text-[10px] truncate"
                             :class="activeTab === kpi.id ? 'text-slate-500' : 'text-sky-200/80'">
                            {{ kpi.sub }}
                        </div>
                    </button>
                </div>
            </div>

            <!-- BARRE DES 10 ONGLETS DU CLASSEUR -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-2 flex flex-wrap gap-1">
                <button v-for="t in [
                    { id: 'spa', label: 'SPA (Par DRTTIA)', icon: 'pi pi-th-large' },
                    { id: 'tableaux', label: 'Tableaux B / B1 / B2 / B3', icon: 'pi pi-sitemap' },
                    { id: 'feminin', label: 'Personnel Féminin', icon: 'pi pi-users' },
                    { id: 'disparus', label: `Portés Disparus (${stats.total_disparus || 0})`, icon: 'pi pi-search' },
                    { id: 'blesses', label: `Blessés (${stats.total_blesses || 0})`, icon: 'pi pi-heart' },
                    { id: 'decedes', label: `Décédés (${stats.total_decedes || 0})`, icon: 'pi pi-times-circle' },
                    { id: 'deserteurs', label: `Désertion (${stats.total_deserteurs || 0})`, icon: 'pi pi-exclamation-triangle' },
                    { id: 'evolution', label: 'Évolution (Pertes)', icon: 'pi pi-chart-line' },
                    { id: 'variation', label: 'Tableau de Variation', icon: 'pi pi-percentage' },
                    { id: 'captivite', label: `Captivité (${stats.total_captifs || 0})`, icon: 'pi pi-lock' },
                ]" :key="t.id"
                    type="button"
                    @click="activeTab = t.id"
                    :class="[
                        'px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer',
                        activeTab === t.id ? 'bg-sky-800 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                    ]"
                >
                    <i :class="t.icon" class="text-xs"></i>
                    <span>{{ t.label }}</span>
                </button>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLET 1 : SPA (CARTES PAR RÉGION + RÉCAPITULATIF)       -->
            <!-- ======================================================== -->
            <div v-if="activeTab === 'spa'" class="space-y-5">
                <!-- CARD TOTAL GLOBAL (MÊME STYLE QUE RÉFÉRENCE) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-50 text-amber-800 border border-amber-200 uppercase">
                                    I. Situation de Prise d'Armes — Tableau « A »
                                </span>
                            </div>
                            <h2 class="text-xl font-black text-slate-900 mt-1">TOTAL GLOBAL · EFFECTIFS EN ACTIVITÉ</h2>
                            <p class="text-xs text-slate-500">Répartition par grande catégorie, genre (Hommes / Dames) et régions DRTTIA</p>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                                <button type="button" @click="viewModes.spa = 'cards'"
                                    :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer flex items-center gap-1', viewModes.spa === 'cards' ? 'bg-sky-800 text-white shadow-xs' : 'text-slate-600']">
                                    <i class="pi pi-th-large text-xs"></i><span>Cartes par Région</span>
                                </button>
                                <button type="button" @click="viewModes.spa = 'table'"
                                    :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer flex items-center gap-1', viewModes.spa === 'table' ? 'bg-sky-800 text-white shadow-xs' : 'text-slate-600']">
                                    <i class="pi pi-table text-xs"></i><span>Tableau Excel</span>
                                </button>
                            </div>
                            <Button @click="telechargerExcel('spa')" icon="pi pi-file-excel" label="Exporter SPA (.xlsx)"
                                size="small" :disabled="exportingExcel" class="!rounded-xl !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white !font-bold whitespace-nowrap cursor-pointer" />
                        </div>
                    </div>

                    <!-- Métriques globales + Récapitulatif OFF / S/OFF / MDR / Civil (PALETTE UNIFIÉE) -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                            <div class="text-[11px] font-bold text-slate-500 uppercase">Effectif Total SPA</div>
                            <div class="text-2xl font-black text-slate-900 mt-0.5 tabular-nums">{{ fmt(stats.total_spa) }} <span class="text-xs font-semibold text-sky-800">pax</span></div>
                            <div class="text-[10px] text-slate-500">Actif · Formation · Stage</div>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                            <div class="text-[11px] font-bold text-sky-800 uppercase flex justify-between">
                                <span>Hommes (H)</span>
                                <span>{{ stats.total_spa > 0 ? Math.round(((stats.total_hommes || 0) / stats.total_spa) * 100) : 0 }}%</span>
                            </div>
                            <div class="text-2xl font-black text-sky-950 mt-0.5 tabular-nums">{{ fmt(stats.total_hommes) }}</div>
                            <div class="text-[10px] text-slate-500">Personnels masculins</div>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                            <div class="text-[11px] font-bold text-slate-600 uppercase flex justify-between">
                                <span>Dames (D)</span>
                                <span>{{ stats.total_spa > 0 ? Math.round(((stats.total_dames || 0) / stats.total_spa) * 100) : 0 }}%</span>
                            </div>
                            <div class="text-2xl font-black text-slate-900 mt-0.5 tabular-nums">{{ fmt(stats.total_dames) }}</div>
                            <div class="text-[10px] text-slate-500">Personnels féminins</div>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                            <div class="text-[11px] font-bold text-sky-900 uppercase">Récapitulatif</div>
                            <div class="text-xs font-bold text-slate-700 mt-1 space-y-0.5">
                                <div class="flex justify-between"><span>OFF:</span><span class="font-black text-slate-900">{{ fmt(tableauA.recapitulatif?.['OFF'] || 0) }}</span></div>
                                <div class="flex justify-between"><span>S/OFF:</span><span class="font-black text-slate-900">{{ fmt(tableauA.recapitulatif?.['S/OFF'] || 0) }}</span></div>
                                <div class="flex justify-between"><span>MDR / Civil:</span><span class="font-black text-slate-900">{{ fmt(tableauA.recapitulatif?.['MDR'] || 0) }} / {{ fmt(tableauA.recapitulatif?.['Civil'] || 0) }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE CARTES PAR RÉGION -->
                <div v-if="viewModes.spa === 'cards'" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-4">
                    <div class="pb-3 border-b border-slate-100">
                        <h3 class="text-base font-black text-slate-900">Affichage Cartes des Effectifs par Région ({{ regionsList.length }} Régions)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Chaque case de grade affiche le total ainsi que le décompte distinct <b class="text-sky-700">Hommes (H)</b> et <b class="text-rose-600">Dames (D)</b>. Cliquez sur un grade pour ouvrir la liste nominale.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div v-for="card in (tableauA.cards || [])" :key="card.region_key"
                             class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 hover:shadow-md transition-shadow flex flex-col justify-between">
                            <!-- En-tête de la carte -->
                            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/80">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-black text-white shrink-0"
                                          :class="card.code === 'HORS' ? 'bg-amber-600' : 'bg-sky-800'">
                                        {{ card.code }}
                                    </span>
                                    <h4 class="font-bold text-sm text-slate-800 truncate" :title="card.nom">{{ card.nom }}</h4>
                                </div>
                                <div class="text-right shrink-0 ml-2">
                                    <span class="text-sm font-black text-sky-950 bg-sky-100 px-2.5 py-0.5 rounded-full tabular-nums">
                                        {{ fmt(card.total) }} pax
                                    </span>
                                    <div class="text-[10px] text-slate-500 font-semibold mt-0.5 flex items-center justify-end gap-1">
                                        <span class="text-sky-700">H:{{ fmt(card.total_h) }}</span>
                                        <span>·</span>
                                        <span class="text-rose-600">D:{{ fmt(card.total_d) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Grille des 20 Grades (4 colonnes x 5 lignes) -->
                            <div class="grid grid-cols-4 gap-1.5 text-center">
                                <div v-for="g in SPA_CARD_GRADES" :key="g.code"
                                     @click="(card.grades?.[g.code]?.total || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: g.code, region: card.region_key, mode: 'spa' }, `${g.code} — ${card.nom}`, g.title) : null"
                                     :class="[
                                         'p-1.5 rounded-lg border transition-all text-center select-none',
                                         (card.grades?.[g.code]?.total || 0) > 0
                                             ? 'cursor-pointer hover:border-sky-500 hover:shadow-xs active:scale-95 bg-white border-slate-200'
                                             : 'opacity-40 cursor-default bg-slate-50/50 border-slate-200/60'
                                     ]"
                                     :title="g.title + ((card.grades?.[g.code]?.total || 0) > 0 ? ' • Cliquer pour voir la liste' : '')">
                                    <div class="text-[9px] font-black truncate"
                                         :class="(card.grades?.[g.code]?.total || 0) > 0 ? 'text-sky-900' : 'text-slate-500'">
                                        {{ g.code }}
                                    </div>
                                    <div class="text-xs font-black tabular-nums"
                                         :class="(card.grades?.[g.code]?.total || 0) > 0 ? 'text-slate-900' : 'text-slate-400'">
                                        {{ card.grades?.[g.code]?.total || 0 }}
                                    </div>
                                    <div class="text-[8px] font-semibold mt-0.5 flex items-center justify-center gap-0.5 text-slate-500">
                                        <span :class="(card.grades?.[g.code]?.h || 0) > 0 ? 'text-sky-800 font-bold' : 'text-slate-400'">
                                            H:{{ card.grades?.[g.code]?.h || 0 }}
                                        </span>
                                        <span class="text-slate-300">·</span>
                                        <span :class="(card.grades?.[g.code]?.d || 0) > 0 ? 'text-slate-700 font-bold' : 'text-slate-400'">
                                            D:{{ card.grades?.[g.code]?.d || 0 }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU CLASSIQUE (OPTIONNELLE) -->
                <div v-else class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-800 font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Grade</th>
                                <th class="px-3 py-2.5 text-center bg-sky-50 text-sky-900">Effectif Total</th>
                                <th v-for="r in regionsList" :key="r" class="px-2.5 py-2.5 text-center whitespace-nowrap">{{ r }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="g in gradesSpaList" :key="g" class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-bold text-slate-800">{{ g }}</td>
                                <td class="px-3 py-2 text-center font-black bg-sky-50/50 text-sky-950">
                                    <button v-if="(tableauA.rows?.[g]?.total || 0) > 0" type="button"
                                        @click="ouvrirDetailsMilitaires({ grade_col: g, mode: 'spa' }, `${g} — Effectif Total`, gradesLibelles[g] || '')"
                                        class="hover:underline text-sky-800 font-black cursor-pointer">
                                        {{ fmt(tableauA.rows[g].total) }}
                                    </button>
                                    <span v-else class="text-slate-300">0</span>
                                </td>
                                <td v-for="r in regionsList" :key="r" class="px-2.5 py-2 text-center tabular-nums">
                                    <button v-if="(tableauA.rows?.[g]?.[r] || 0) > 0" type="button"
                                        @click="ouvrirDetailsMilitaires({ grade_col: g, region: r, mode: 'spa' }, `${g} — ${r}`, gradesLibelles[g] || '')"
                                        class="px-1.5 py-0.5 rounded bg-sky-50 hover:bg-sky-100 text-sky-900 font-bold cursor-pointer">
                                        {{ tableauA.rows[g][r] }}
                                    </button>
                                    <span v-else class="text-slate-300">-</span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-900 text-white font-black">
                            <tr>
                                <td class="px-3 py-2.5">TOTAL</td>
                                <td class="px-3 py-2.5 text-center text-amber-300">{{ fmt(tableauA.totaux?.total || 0) }}</td>
                                <td v-for="r in regionsList" :key="r" class="px-2.5 py-2.5 text-center">{{ fmt(tableauA.totaux?.[r] || 0) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLET 2 : TABLEAUX B, B2, B1, B3 (FORMAT CARTES)        -->
            <!-- ======================================================== -->
            <div v-if="activeTab === 'tableaux'" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">TABLEAUX « B », « B1 », « B2 », « B3 » — UNITÉS & STRUCTURES (41)</h2>
                        <p class="text-xs text-slate-500">Affichage en cartes par structure avec décompte Hommes (H) / Dames (D) par grade.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                            <button type="button" @click="viewModes.tableaux = 'cards'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.tableaux === 'cards' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-th-large text-xs mr-1"></i>Cartes
                            </button>
                            <button type="button" @click="viewModes.tableaux = 'table'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.tableaux === 'table' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-table text-xs mr-1"></i>Tableau
                            </button>
                        </div>
                        <Button @click="telechargerExcel('tableaux')" icon="pi pi-file-excel" label="Exporter Tableaux B (.xlsx)"
                            size="small" :disabled="exportingExcel" class="!rounded-xl !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white !font-bold whitespace-nowrap cursor-pointer" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button v-for="k in ['B', 'B2', 'B1', 'B3', 'ALL']" :key="k" type="button"
                        @click="activeTableauB = k"
                        :class="['px-3.5 py-2 rounded-xl text-xs font-bold border transition-all cursor-pointer', activeTableauB === k ? 'bg-sky-800 text-white border-sky-800 shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100']">
                        {{ tableauBLabels[k] }}
                    </button>
                </div>

                <!-- VUE CARTES UNITÉS -->
                <div v-if="viewModes.tableaux === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="card in unitesCardsAffichees" :key="card.code + '_' + card.nom"
                         class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/80">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-black bg-sky-800 text-white shrink-0">{{ card.code }}</span>
                                <h4 class="font-bold text-sm text-slate-800 truncate" :title="card.nom">{{ card.nom }}</h4>
                            </div>
                            <div class="text-right shrink-0 ml-2">
                                <span class="text-sm font-black text-sky-950 bg-sky-100 px-2.5 py-0.5 rounded-full tabular-nums">
                                    {{ fmt(card.total) }} pax
                                </span>
                                <div class="text-[10px] text-slate-500 font-semibold mt-0.5 flex items-center justify-end gap-1">
                                    <span class="text-sky-700">H:{{ fmt(card.total_h) }}</span>
                                    <span>·</span>
                                    <span class="text-rose-600">D:{{ fmt(card.total_d) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 text-center">
                            <div v-for="g in SPA_CARD_GRADES" :key="g.code"
                                 @click="(card.grades?.[g.code]?.total || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: g.code, unite: card.nom, mode: 'spa' }, `${g.code} — ${card.nom}`, g.title) : null"
                                 :class="[
                                     'p-1.5 rounded-lg border transition-all text-center select-none',
                                     (card.grades?.[g.code]?.total || 0) > 0 ? 'cursor-pointer hover:border-sky-500 bg-white border-slate-200' : 'opacity-40 cursor-default bg-slate-50/50 border-slate-200/60'
                                 ]">
                                <div class="text-[9px] font-black truncate text-slate-700">{{ g.code }}</div>
                                <div class="text-xs font-black tabular-nums" :class="(card.grades?.[g.code]?.total || 0) > 0 ? 'text-slate-900' : 'text-slate-400'">
                                    {{ card.grades?.[g.code]?.total || 0 }}
                                </div>
                                <div class="text-[8px] font-bold mt-0.5 flex items-center justify-center gap-0.5">
                                    <span :class="(card.grades?.[g.code]?.h || 0) > 0 ? 'text-sky-700' : 'text-slate-400'">H:{{ card.grades?.[g.code]?.h || 0 }}</span>
                                    <span class="text-slate-300">·</span>
                                    <span :class="(card.grades?.[g.code]?.d || 0) > 0 ? 'text-rose-600' : 'text-slate-400'">D:{{ card.grades?.[g.code]?.d || 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU UNITÉS -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-800 font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-left sticky left-0 bg-slate-100 z-10">GRADE</th>
                                <th v-for="u in (activeTableauB === 'ALL' ? toutesUnites : (tableauxUnites[activeTableauB] || []))" :key="u" class="px-2.5 py-2.5 text-center min-w-[100px]">{{ u }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="g in gradesMilitairesList" :key="g" class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-bold text-slate-800 sticky left-0 bg-white border-r border-slate-100">{{ g }}</td>
                                <td v-for="u in (activeTableauB === 'ALL' ? toutesUnites : (tableauxUnites[activeTableauB] || []))" :key="u" class="px-2.5 py-2 text-center tabular-nums">
                                    <span class="font-bold text-slate-800">
                                        {{ (tableauxB.rows?.B?.[g]?.[u] || tableauxB.rows?.B2?.[g]?.[u] || tableauxB.rows?.B1?.[g]?.[u] || tableauxB.rows?.B3?.[g]?.[u] || 0) || '-' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLET 3 : PERSONNEL FÉMININ (CARTES PAR RÉGION DRTTIA)  -->
            <!-- ======================================================== -->
            <div v-if="activeTab === 'feminin'" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">II. ÉTAT DE RÉPARTITION DU PERSONNEL FÉMININ PAR RÉGIONS (DRTTIA)</h2>
                        <p class="text-xs text-slate-500">Total : <strong class="text-sky-900">{{ fmt(stats.total_dames) }} Dames</strong>. Découpage en cartes par région DRTTIA.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                            <button type="button" @click="viewModes.feminin = 'cards'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.feminin === 'cards' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-th-large text-xs mr-1"></i>Cartes par Région
                            </button>
                            <button type="button" @click="viewModes.feminin = 'table'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.feminin === 'table' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-table text-xs mr-1"></i>Tableau
                            </button>
                        </div>
                        <Button @click="telechargerExcel('feminin')" icon="pi pi-file-excel" label="Exporter Pers. Féminin (.xlsx)"
                            size="small" :disabled="exportingExcel" class="!rounded-xl !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white !font-bold whitespace-nowrap cursor-pointer" />
                    </div>
                </div>

                <!-- VUE CARTES FÉMININ PAR RÉGION -->
                <div v-if="viewModes.feminin === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="card in (feminin.cards || [])" :key="card.region_key"
                         class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/80">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-black bg-sky-800 text-white shrink-0">{{ card.code }}</span>
                                <h4 class="font-bold text-sm text-slate-800 truncate">{{ card.nom }}</h4>
                            </div>
                            <span class="text-sm font-black text-sky-950 bg-sky-100 px-2.5 py-0.5 rounded-full tabular-nums shrink-0">
                                {{ fmt(card.total) }} Dames
                            </span>
                        </div>

                        <div class="grid grid-cols-4 gap-1.5 text-center">
                            <div v-for="g in SPA_CARD_GRADES_MILITAIRES" :key="g.code"
                                 @click="(card.grades?.[g.code] || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: g.code, region: card.region_key, sexe: 'F', mode: 'spa' }, `Personnel Féminin — ${g.code} (${card.nom})`) : null"
                                 :class="[
                                     'p-1.5 rounded-lg border transition-all text-center select-none',
                                     (card.grades?.[g.code] || 0) > 0 ? 'cursor-pointer hover:border-sky-500 bg-white border-slate-200' : 'opacity-40 cursor-default bg-slate-50/50 border-slate-200/60'
                                 ]">
                                <div class="text-[9px] font-black text-sky-900">{{ g.code }}</div>
                                <div class="text-xs font-black tabular-nums" :class="(card.grades?.[g.code] || 0) > 0 ? 'text-slate-900' : 'text-slate-400'">
                                    {{ card.grades?.[g.code] || 0 }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU FÉMININ -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-800 font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Grade</th>
                                <th class="px-3 py-2.5 text-center bg-sky-50 text-sky-950">Total</th>
                                <th v-for="r in regionsList" :key="r" class="px-2.5 py-2.5 text-center whitespace-nowrap">{{ r }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="g in gradesMilitairesList" :key="g" class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-bold text-slate-800">{{ g }}</td>
                                <td class="px-3 py-2 text-center font-black bg-sky-50/40 text-sky-950">{{ feminin.rows?.[g]?.total || 0 }}</td>
                                <td v-for="r in regionsList" :key="r" class="px-2.5 py-2 text-center tabular-nums">{{ feminin.rows?.[g]?.[r] || '-' }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-900 text-white font-black">
                            <tr>
                                <td class="px-3 py-2.5">TOTAL</td>
                                <td class="px-3 py-2.5 text-center text-amber-300">{{ fmt(feminin.totaux?.total || 0) }}</td>
                                <td v-for="r in regionsList" :key="r" class="px-2.5 py-2.5 text-center">{{ fmt(feminin.totaux?.[r] || 0) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLET 8 : ÉVOLUTION (2 MOIS UNIQUEMENT · DESIGN SOBRE)   -->
            <!-- ======================================================== -->
            <div v-if="activeTab === 'evolution'" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            VII. TABLEAU D'ÉVOLUTION DES EFFECTIFS — {{ selectedAnnee }}
                            <span v-if="selectedRegionServer" class="text-sky-800">({{ selectedRegionServer }})</span>
                        </h2>
                        <p class="text-xs text-slate-500">
                            Période comparée sur <strong>2 mois</strong> ({{ moisAffichesEvolution.map(m => m.label).join(' → ') }}) · Pertes comptées : <strong>Décès & Radiation</strong>.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select v-model="selectedRegionServer" @change="rechargerDonneesServeur"
                            class="bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-1.5 text-xs font-bold text-slate-700">
                            <option value="">Toutes les régions (Global)</option>
                            <option v-for="r in regionsList" :key="r" :value="r">{{ r }}</option>
                            <option value="__SANS_REGION__">Non rattachés (Sans DRTTIA)</option>
                        </select>

                        <div class="flex items-center gap-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1.5">
                            <span class="font-bold text-slate-600">Mois 1 :</span>
                            <select v-model.number="evoMois1" class="bg-white border border-slate-300 rounded px-1.5 py-0.5 text-xs font-bold">
                                <option v-for="m in (evolution.mois || [])" :key="'m1_' + m.mois" :value="m.mois">{{ m.label_court }}</option>
                            </select>
                            <span class="font-bold text-slate-600">Mois 2 :</span>
                            <select v-model.number="evoMois2" class="bg-white border border-slate-300 rounded px-1.5 py-0.5 text-xs font-bold">
                                <option v-for="m in (evolution.mois || [])" :key="'m2_' + m.mois" :value="m.mois">{{ m.label_court }}</option>
                            </select>
                        </div>

                        <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                            <button type="button" @click="viewModes.evolution = 'cards'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.evolution === 'cards' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-th-large text-xs mr-1"></i>Cartes
                            </button>
                            <button type="button" @click="viewModes.evolution = 'table'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.evolution === 'table' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-table text-xs mr-1"></i>Tableau
                            </button>
                        </div>

                        <Button @click="telechargerExcel('evolution')" icon="pi pi-file-excel" label="Exporter (.xlsx)"
                            size="small" :disabled="exportingExcel" class="!rounded-xl !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white !font-bold whitespace-nowrap cursor-pointer" />
                    </div>
                </div>

                <!-- VUE CARTES PAR MOIS (2 MOIS CÔTE À CÔTE) -->
                <div v-if="viewModes.evolution === 'cards'" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div v-for="m in moisAffichesEvolution" :key="m.mois"
                         class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 flex flex-col justify-between space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-black bg-sky-800 text-white">M{{ m.mois }}</span>
                                <h4 class="font-bold text-sm text-slate-900">{{ m.label }}</h4>
                            </div>
                            <span class="text-sm font-black text-sky-950 bg-sky-100 px-2.5 py-0.5 rounded-full tabular-nums">
                                {{ fmt(m.totaux?.total || 0) }} pax
                            </span>
                        </div>

                        <!-- Résumé mensuel sobre : Initial / Gain / Perte -->
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="bg-white rounded-xl border border-slate-200 p-2.5">
                                <div class="text-[10px] font-bold text-slate-500 uppercase">Effectif Initial</div>
                                <div class="text-base font-black text-slate-900 tabular-nums mt-0.5">{{ fmt(m.totaux?.initial || 0) }}</div>
                            </div>
                            <button type="button"
                                @click="(m.totaux?.gain || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: 'TOTAL', region: selectedRegionServer || undefined, mode: 'gain_mois', annee: selectedAnnee, mois: m.mois }, `Gains — ${m.label}`) : null"
                                :class="['bg-white rounded-xl border border-slate-200 p-2.5 transition', (m.totaux?.gain || 0) > 0 ? 'hover:border-sky-500 cursor-pointer' : 'opacity-70 cursor-default']">
                                <div class="text-[10px] font-bold text-slate-500 uppercase">Gain</div>
                                <div class="text-base font-black text-emerald-700 tabular-nums mt-0.5">+{{ fmt(m.totaux?.gain || 0) }}</div>
                            </button>
                            <button type="button"
                                @click="(m.totaux?.perte || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: 'TOTAL', region: selectedRegionServer || undefined, mode: 'perte_mois', annee: selectedAnnee, mois: m.mois }, `Pertes — ${m.label}`, `Décès: ${m.totaux?.perte_deces || 0} · Radiations: ${m.totaux?.perte_radiation || 0}`) : null"
                                :class="['bg-white rounded-xl border border-slate-200 p-2.5 transition', (m.totaux?.perte || 0) > 0 ? 'hover:border-sky-500 cursor-pointer' : 'opacity-70 cursor-default']">
                                <div class="text-[10px] font-bold text-slate-500 uppercase">Perte</div>
                                <div class="text-base font-black text-rose-700 tabular-nums mt-0.5">-{{ fmt(m.totaux?.perte || 0) }}</div>
                                <div class="text-[9px] text-slate-500 font-semibold">
                                    Décès: {{ m.totaux?.perte_deces || 0 }} · Rad.: {{ m.totaux?.perte_radiation || 0 }}
                                </div>
                            </button>
                        </div>

                        <!-- Grille des 20 grades pour le mois -->
                        <div class="grid grid-cols-4 sm:grid-cols-5 gap-1.5 text-center">
                            <div v-for="g in SPA_CARD_GRADES" :key="g.code"
                                 @click="(m.rows?.[g.code]?.perte || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: g.code, region: selectedRegionServer || undefined, mode: 'perte_mois', annee: selectedAnnee, mois: m.mois }, `Pertes ${m.label} — ${g.code}`) : ((m.rows?.[g.code]?.gain || 0) > 0 ? ouvrirDetailsMilitaires({ grade_col: g.code, region: selectedRegionServer || undefined, mode: 'gain_mois', annee: selectedAnnee, mois: m.mois }, `Gains ${m.label} — ${g.code}`) : null)"
                                 :class="[
                                     'p-1.5 rounded-lg border text-center select-none',
                                     (m.rows?.[g.code]?.total || 0) > 0 || (m.rows?.[g.code]?.perte || 0) > 0 || (m.rows?.[g.code]?.gain || 0) > 0
                                         ? 'bg-white border-slate-200'
                                         : 'opacity-40 bg-slate-50/50 border-slate-200/60',
                                     ((m.rows?.[g.code]?.perte || 0) > 0 || (m.rows?.[g.code]?.gain || 0) > 0) ? 'cursor-pointer hover:border-sky-500' : ''
                                 ]">
                                <div class="text-[9px] font-black text-sky-900">{{ g.code }}</div>
                                <div class="text-xs font-black text-slate-900 tabular-nums">{{ m.rows?.[g.code]?.total || 0 }}</div>
                                <div class="text-[8px] font-semibold flex items-center justify-center gap-0.5 text-slate-500">
                                    <span :class="(m.rows?.[g.code]?.gain || 0) > 0 ? 'text-emerald-700 font-bold' : ''">+{{ m.rows?.[g.code]?.gain || 0 }}</span>
                                    <span class="text-slate-300">·</span>
                                    <span :class="(m.rows?.[g.code]?.perte || 0) > 0 ? 'text-rose-700 font-bold' : ''">-{{ m.rows?.[g.code]?.perte || 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU ÉVOLUTION (2 MOIS PROPRES SANS DÉBORDEMENT) -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-900 font-extrabold">
                            <tr>
                                <th rowspan="2" class="px-3 py-2.5 text-left border-r border-slate-200 bg-slate-100">Grade</th>
                                <th v-for="m in moisAffichesEvolution" :key="m.mois" colspan="4" class="px-3 py-2 text-center border-l border-slate-200 bg-slate-100">
                                    {{ m.label }}
                                </th>
                            </tr>
                            <tr class="bg-slate-50 text-[11px] text-slate-700">
                                <template v-for="m in moisAffichesEvolution" :key="'sub_' + m.mois">
                                    <th class="px-2.5 py-2 text-center border-l border-slate-200">Effectif Initial</th>
                                    <th class="px-2.5 py-2 text-center">Gain</th>
                                    <th class="px-2.5 py-2 text-center" title="Pertes par Décès et Radiation">Perte</th>
                                    <th class="px-2.5 py-2 text-center bg-slate-100 text-slate-900">Total</th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="g in gradesSpaList" :key="g" class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-bold text-slate-800 border-r border-slate-200">{{ g }}</td>
                                <template v-for="m in moisAffichesEvolution" :key="`${g}_${m.mois}`">
                                    <td class="px-2.5 py-2 text-center tabular-nums text-slate-700 border-l border-slate-200">{{ m.rows?.[g]?.initial ?? 0 }}</td>
                                    <td class="px-2.5 py-2 text-center tabular-nums">
                                        <button v-if="(m.rows?.[g]?.gain || 0) > 0" type="button"
                                            @click="ouvrirDetailsMilitaires({ grade_col: g, region: selectedRegionServer || undefined, mode: 'gain_mois', annee: selectedAnnee, mois: m.mois }, `Gains ${m.label} — ${g}`)"
                                            class="font-bold text-emerald-700 hover:underline cursor-pointer">
                                            +{{ m.rows[g].gain }}
                                        </button>
                                        <span v-else class="text-slate-300">-</span>
                                    </td>
                                    <td class="px-2.5 py-2 text-center tabular-nums">
                                        <button v-if="(m.rows?.[g]?.perte || 0) > 0" type="button"
                                            @click="ouvrirDetailsMilitaires({ grade_col: g, region: selectedRegionServer || undefined, mode: 'perte_mois', annee: selectedAnnee, mois: m.mois }, `Pertes ${m.label} — ${g}`, `Décès: ${m.rows[g].perte_deces || 0} · Radiations: ${m.rows[g].perte_radiation || 0}`)"
                                            class="font-bold text-rose-700 hover:underline cursor-pointer">
                                            -{{ m.rows[g].perte }}
                                        </button>
                                        <span v-else class="text-slate-300">-</span>
                                    </td>
                                    <td class="px-2.5 py-2 text-center font-black tabular-nums bg-slate-50 text-slate-900">{{ m.rows?.[g]?.total ?? 0 }}</td>
                                </template>
                            </tr>
                        </tbody>
                        <tfoot class="bg-sky-950 text-white font-black">
                            <tr>
                                <td class="px-3 py-2.5 border-r border-sky-900">TOTAL</td>
                                <template v-for="m in moisAffichesEvolution" :key="'tot_' + m.mois">
                                    <td class="px-2.5 py-2.5 text-center border-l border-sky-900">{{ fmt(m.totaux?.initial || 0) }}</td>
                                    <td class="px-2.5 py-2.5 text-center">{{ fmt(m.totaux?.gain || 0) }}</td>
                                    <td class="px-2.5 py-2.5 text-center">{{ fmt(m.totaux?.perte || 0) }}</td>
                                    <td class="px-2.5 py-2.5 text-center text-amber-300">{{ fmt(m.totaux?.total || 0) }}</td>
                                </template>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLET 9 : TABLEAU DE VARIATION (2 MOIS · DESIGN SOBRE)  -->
            <!-- ======================================================== -->
            <div v-if="activeTab === 'variation'" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            IX. TABLEAU DE VARIATION DES EFFECTIFS — {{ selectedAnnee }}
                            <span v-if="selectedRegionServer" class="text-sky-800">({{ selectedRegionServer }})</span>
                        </h2>
                        <p class="text-xs text-slate-500">Comparaison sur 2 mois ({{ moisAffichesEvolution.map(m => m.label_court).join(' → ') }}) par catégorie statutaire.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <select v-model="selectedRegionServer" @change="rechargerDonneesServeur"
                            class="bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-1.5 text-xs font-bold text-slate-700">
                            <option value="">Toutes les régions (Global)</option>
                            <option v-for="r in regionsList" :key="r" :value="r">{{ r }}</option>
                            <option value="__SANS_REGION__">Non rattachés (Sans DRTTIA)</option>
                        </select>
                        <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                            <button type="button" @click="viewModes.variation = 'cards'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.variation === 'cards' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-th-large text-xs mr-1"></i>Cartes
                            </button>
                            <button type="button" @click="viewModes.variation = 'table'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.variation === 'table' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-table text-xs mr-1"></i>Tableau
                            </button>
                        </div>
                        <Button @click="telechargerExcel('variation')" icon="pi pi-file-excel" label="Exporter (.xlsx)"
                            size="small" :disabled="exportingExcel" class="!rounded-xl !bg-sky-800 hover:!bg-sky-900 !border-sky-800 !text-white !font-bold whitespace-nowrap cursor-pointer" />
                    </div>
                </div>

                <!-- VUE CARTES VARIATION (SOBRE) -->
                <div v-if="viewModes.variation === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="row in variationDeuxMois" :key="row.categorie"
                         :class="['rounded-2xl border p-4 space-y-3', row.categorie === 'Total' ? 'bg-sky-950 text-white border-sky-900 md:col-span-2 lg:col-span-1' : 'bg-slate-50/80 border-slate-200']">
                        <div class="flex items-center justify-between pb-2 border-b" :class="row.categorie === 'Total' ? 'border-white/15' : 'border-slate-200'">
                            <h4 class="font-black text-sm">{{ row.categorie }}</h4>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black"
                                  :class="row.categorie === 'Total' ? 'bg-white text-sky-950' : 'bg-sky-100 text-sky-900'">
                                {{ row.taux_variation > 0 ? '+' : '' }}{{ Number(row.taux_variation).toFixed(2) }}%
                            </span>
                        </div>

                        <div class="grid grid-cols-4 gap-2 text-center text-xs">
                            <div class="rounded-xl p-2" :class="row.categorie === 'Total' ? 'bg-white/10' : 'bg-white border border-slate-200'">
                                <div class="text-[9px] uppercase font-bold opacity-75">Initial</div>
                                <div class="font-black text-sm">{{ fmt(row.initial) }}</div>
                            </div>
                            <div class="rounded-xl p-2" :class="row.categorie === 'Total' ? 'bg-white/10' : 'bg-white border border-slate-200'">
                                <div class="text-[9px] uppercase font-bold opacity-75">Gain</div>
                                <div class="font-black text-sm" :class="row.categorie === 'Total' ? 'text-white' : 'text-emerald-700'">+{{ fmt(row.gain) }}</div>
                            </div>
                            <div class="rounded-xl p-2" :class="row.categorie === 'Total' ? 'bg-white/10' : 'bg-white border border-slate-200'">
                                <div class="text-[9px] uppercase font-bold opacity-75">Perte</div>
                                <div class="font-black text-sm" :class="row.categorie === 'Total' ? 'text-white' : 'text-rose-700'">-{{ fmt(row.perte) }}</div>
                            </div>
                            <div class="rounded-xl p-2" :class="row.categorie === 'Total' ? 'bg-white/15' : 'bg-sky-50 border border-sky-200'">
                                <div class="text-[9px] uppercase font-bold opacity-75">Final</div>
                                <div class="font-black text-sm">{{ fmt(row.total_m2) }}</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-center text-xs">
                            <div v-if="moisAffichesEvolution[0]" class="rounded-lg p-2"
                                 :class="row.categorie === 'Total' ? 'bg-white/10' : 'bg-white border border-slate-200'">
                                <div class="opacity-70 font-bold text-[10px]">{{ moisAffichesEvolution[0].label }}</div>
                                <div class="font-black">{{ fmt(row.total_m1) }}</div>
                            </div>
                            <div v-if="moisAffichesEvolution[1]" class="rounded-lg p-2"
                                 :class="row.categorie === 'Total' ? 'bg-white/10' : 'bg-white border border-slate-200'">
                                <div class="opacity-70 font-bold text-[10px]">{{ moisAffichesEvolution[1].label }}</div>
                                <div class="font-black">{{ fmt(row.total_m2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU VARIATION (2 MOIS) -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-800 font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-left">Catégories</th>
                                <th class="px-3 py-2.5 text-center">Initial</th>
                                <th class="px-3 py-2.5 text-center">Gain</th>
                                <th class="px-3 py-2.5 text-center">Perte (Décès + Rad.)</th>
                                <th v-if="moisAffichesEvolution[0]" class="px-3 py-2.5 text-center">{{ moisAffichesEvolution[0].label }}</th>
                                <th v-if="moisAffichesEvolution[1]" class="px-3 py-2.5 text-center">{{ moisAffichesEvolution[1].label }}</th>
                                <th class="px-3 py-2.5 text-center bg-slate-200">Taux Variation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="row in variationDeuxMois" :key="row.categorie" :class="row.categorie === 'Total' ? 'bg-sky-950 text-white font-black' : 'hover:bg-slate-50'">
                                <td class="px-3 py-2.5 font-bold">{{ row.categorie }}</td>
                                <td class="px-3 py-2.5 text-center tabular-nums">{{ fmt(row.initial) }}</td>
                                <td class="px-3 py-2.5 text-center tabular-nums" :class="row.categorie !== 'Total' && row.gain > 0 ? 'text-emerald-700 font-bold' : ''">+{{ fmt(row.gain) }}</td>
                                <td class="px-3 py-2.5 text-center tabular-nums" :class="row.categorie !== 'Total' && row.perte > 0 ? 'text-rose-700 font-bold' : ''">-{{ fmt(row.perte) }}</td>
                                <td v-if="moisAffichesEvolution[0]" class="px-3 py-2.5 text-center tabular-nums">{{ fmt(row.total_m1) }}</td>
                                <td v-if="moisAffichesEvolution[1]" class="px-3 py-2.5 text-center tabular-nums">{{ fmt(row.total_m2) }}</td>
                                <td class="px-3 py-2.5 text-center font-black tabular-nums">{{ row.taux_variation > 0 ? '+' : '' }}{{ Number(row.taux_variation).toFixed(2) }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ONGLETS 4, 5, 6, 7, 10 : REGISTRES (CARTES PAR RÉGION)   -->
            <!-- ======================================================== -->
            <div v-if="['disparus', 'blesses', 'decedes', 'deserteurs', 'captivite'].includes(activeTab)"
                 class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">{{ registreTabLabels[activeTab] }}</h2>
                        <p class="text-xs text-slate-500">{{ registresActifs.length }} enregistrement(s) — découpé par région DRTTIA</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select v-model="filterRegistreRegion" class="bg-slate-50 border border-slate-300 rounded-xl px-2.5 py-1.5 text-xs font-bold text-slate-700">
                            <option value="">Toutes les régions (8 DRTTIA)</option>
                            <option v-for="r in regionsList" :key="r" :value="r">{{ r }}</option>
                            <option value="__SANS_REGION__">Région non précisée</option>
                        </select>
                        <InputText v-model="searchRegistre" placeholder="Rechercher matricule, nom, unité..." class="!text-xs !py-1.5" />
                        <div class="flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200">
                            <button type="button" @click="viewModes.registres = 'cards'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.registres === 'cards' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-th-large text-xs mr-1"></i>Cartes par Région
                            </button>
                            <button type="button" @click="viewModes.registres = 'table'"
                                :class="['px-3 py-1.5 text-xs font-bold rounded-lg cursor-pointer', viewModes.registres === 'table' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                                <i class="pi pi-table text-xs mr-1"></i>Tableau
                            </button>
                        </div>
                        <Button @click="telechargerExcel(activeTab)" icon="pi pi-file-excel" label="Exporter (.xlsx)"
                            outlined size="small" :disabled="exportingExcel" class="!rounded-xl !border-sky-700 !text-sky-800 hover:!bg-sky-50 !font-bold whitespace-nowrap cursor-pointer" />
                        <Button @click="openNewRegistreModal" icon="pi pi-plus" label="Ajouter" size="small"
                            class="!rounded-xl !bg-sky-800 !font-bold cursor-pointer" />
                    </div>
                </div>

                <!-- VUE CARTES DÉCOUPÉE PAR RÉGION -->
                <div v-if="viewModes.registres === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="regCard in registresParRegionCards" :key="regCard.nom"
                         class="bg-slate-50/80 rounded-2xl border border-slate-200 p-4 flex flex-col justify-between space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-black text-white shrink-0"
                                      :class="regCard.code === 'AUTRE' ? 'bg-amber-600' : 'bg-sky-800'">
                                    {{ regCard.code }}
                                </span>
                                <h4 class="font-bold text-sm text-slate-800 truncate">{{ regCard.nom }}</h4>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black tabular-nums"
                                  :class="regCard.items.length > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-600'">
                                {{ regCard.items.length }} cas
                            </span>
                        </div>

                        <div v-if="regCard.items.length === 0" class="py-6 text-center text-xs text-slate-400 italic">
                            NÉANT pour cette région
                        </div>

                        <div v-else class="space-y-2 max-h-80 overflow-y-auto pr-1">
                            <div v-for="item in regCard.items" :key="item.id"
                                 class="bg-white rounded-xl border border-slate-200 p-3 text-xs space-y-1.5 shadow-2xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <Link v-if="item.militaire_uuid" :href="route('militaires.show', item.militaire_uuid)"
                                            class="font-black text-sky-900 hover:underline">
                                            {{ item.prenom }} {{ item.nom }}
                                        </Link>
                                        <span v-else class="font-black text-slate-900">{{ item.prenom }} {{ item.nom }}</span>
                                        <div class="text-[11px] text-slate-500 font-mono">
                                            Mle: {{ item.matricule || '-' }} · {{ item.grade || '-' }}
                                        </div>
                                    </div>
                                    <Tag :value="item.date_evenement || 'Date N/R'" severity="secondary" class="!text-[10px] shrink-0" />
                                </div>
                                <div class="text-[11px] text-slate-600">
                                    <strong>Unité :</strong> {{ item.unite || item.corps_ou_arme || '-' }}
                                </div>
                                <div v-if="item.circonstances || item.observations || item.lieu" class="text-[11px] text-slate-600 line-clamp-2">
                                    {{ item.circonstances || item.lieu || item.observations }}
                                </div>
                                <div class="flex justify-end gap-2 pt-1 border-t border-slate-100">
                                    <template v-if="item.source === 'registre'">
                                        <button type="button" @click="openEditRegistreModal(item)" class="text-sky-700 font-bold hover:underline cursor-pointer">Modifier</button>
                                        <button type="button" @click="confirmDeleteRegistre(item)" class="text-rose-600 font-bold hover:underline cursor-pointer">Supprimer</button>
                                    </template>
                                    <Link v-else-if="item.militaire_uuid" :href="route('militaires.edit', item.militaire_uuid)"
                                        class="text-sky-700 font-bold hover:underline">
                                        Ouvrir fiche
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE TABLEAU REGISTRES -->
                <div v-else class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-800 font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-left">N°</th>
                                <th class="px-3 py-2.5 text-left">Mle</th>
                                <th class="px-3 py-2.5 text-left">Prénoms & Nom</th>
                                <th class="px-3 py-2.5 text-left">Grade</th>
                                <th class="px-3 py-2.5 text-left">Région</th>
                                <th class="px-3 py-2.5 text-left">Unité</th>
                                <th class="px-3 py-2.5 text-left">Date</th>
                                <th class="px-3 py-2.5 text-left">Circonstances / Observations</th>
                                <th class="px-3 py-2.5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="registresActifs.length === 0">
                                <td colspan="9" class="px-4 py-10 text-center text-slate-400 font-bold">NÉANT</td>
                            </tr>
                            <tr v-for="(item, idx) in registresActifs" :key="item.id"
                                @click="handleTableRowClick({ originalEvent: $event, data: item }, (r) => r?.militaire_uuid ? route('militaires.show', r.militaire_uuid) : null)"
                                :class="item.militaire_uuid ? 'cursor-pointer hover:bg-sky-50/70 transition-colors' : 'hover:bg-slate-50'">
                                <td class="px-3 py-2 font-mono text-slate-500">{{ item.numero_ordre ?? (idx + 1) }}</td>
                                <td class="px-3 py-2 font-mono font-bold">{{ item.matricule || '-' }}</td>
                                <td class="px-3 py-2 font-bold">
                                    <Link v-if="item.militaire_uuid" :href="route('militaires.show', item.militaire_uuid)" class="text-sky-800 hover:underline">
                                        {{ item.prenom }} {{ item.nom }}
                                    </Link>
                                    <span v-else>{{ item.prenom }} {{ item.nom }}</span>
                                </td>
                                <td class="px-3 py-2"><Tag :value="item.grade || '-'" severity="info" class="!text-[10px]" /></td>
                                <td class="px-3 py-2">{{ item.region || '-' }}</td>
                                <td class="px-3 py-2">{{ item.unite || item.corps_ou_arme || '-' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ item.date_evenement || '-' }}</td>
                                <td class="px-3 py-2 max-w-xs truncate">{{ item.circonstances || item.observations || '-' }}</td>
                                <td class="px-3 py-2 text-center whitespace-nowrap">
                                    <template v-if="item.source === 'registre'">
                                        <button type="button" @click="openEditRegistreModal(item)" class="p-1 text-sky-700 hover:bg-sky-50 rounded cursor-pointer"><i class="pi pi-pencil text-xs"></i></button>
                                        <button type="button" @click="confirmDeleteRegistre(item)" class="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer"><i class="pi pi-trash text-xs"></i></button>
                                    </template>
                                    <Link v-else-if="item.militaire_uuid" :href="route('militaires.edit', item.militaire_uuid)" class="text-[11px] font-bold text-sky-700 hover:underline">Fiche</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODALE NOMINALE (AVEC ONGLETS TOUS / HOMMES / DAMES) -->
        <Dialog v-model:visible="showDetailsModal" modal dismissableMask :style="{ width: '920px', maxWidth: '96vw' }" :header="detailsTitle">
            <div class="space-y-3 text-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200 self-start">
                        <button type="button" @click="detailsSexeFilter = 'tous'"
                            :class="['px-3 py-1 rounded-lg font-bold cursor-pointer', detailsSexeFilter === 'tous' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                            Tous ({{ detailsList.length }})
                        </button>
                        <button type="button" @click="detailsSexeFilter = 'H'"
                            :class="['px-3 py-1 rounded-lg font-bold cursor-pointer', detailsSexeFilter === 'H' ? 'bg-sky-800 text-white' : 'text-slate-600']">
                            Hommes ({{ detailsTotalH }})
                        </button>
                        <button type="button" @click="detailsSexeFilter = 'D'"
                            :class="['px-3 py-1 rounded-lg font-bold cursor-pointer', detailsSexeFilter === 'D' ? 'bg-rose-700 text-white' : 'text-slate-600']">
                            Dames ({{ detailsTotalD }})
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="detailsSubtitle" class="text-slate-500 font-semibold hidden md:inline">{{ detailsSubtitle }}</span>
                        <InputText v-model="detailsSearch" placeholder="Rechercher nom, matricule..." class="!text-xs !py-1.5 sm:w-60" />
                    </div>
                </div>

                <div v-if="loadingDetails" class="py-10 text-center text-slate-500">
                    <i class="pi pi-spin pi-spinner text-2xl text-sky-700"></i>
                </div>

                <div v-else-if="detailsListFiltree.length > 0" class="overflow-x-auto border border-slate-200 rounded-xl max-h-[60vh]">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0">
                            <tr>
                                <th class="px-3 py-2 text-left">Matricule</th>
                                <th class="px-3 py-2 text-left">Nom & Prénom</th>
                                <th class="px-3 py-2 text-center">Sexe</th>
                                <th class="px-3 py-2 text-left">Grade</th>
                                <th class="px-3 py-2 text-left">Région</th>
                                <th class="px-3 py-2 text-left">Unité</th>
                                <th class="px-3 py-2 text-left">Statut</th>
                                <th class="px-3 py-2 text-center">Fiche</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="m in detailsListFiltree" :key="m.id"
                                @click="handleTableRowClick({ originalEvent: $event, data: m }, (r) => r?.uuid ? route('militaires.show', r.uuid) : null)"
                                :class="m.uuid ? 'cursor-pointer hover:bg-sky-50/70 transition-colors' : 'hover:bg-slate-50'">
                                <td class="px-3 py-2 font-mono font-bold">{{ m.matricule }}</td>
                                <td class="px-3 py-2 font-bold text-slate-900">{{ m.nom_complet }}</td>
                                <td class="px-3 py-2 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black"
                                          :class="m.sexe === 'F' ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800'">
                                        {{ m.sexe === 'F' ? 'D' : 'H' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2">{{ m.grade }}</td>
                                <td class="px-3 py-2">{{ m.region }}</td>
                                <td class="px-3 py-2">{{ m.unite }}</td>
                                <td class="px-3 py-2">
                                    <Tag :value="m.statut" :severity="m.statut === 'décédé' || m.statut === 'radiation' ? 'danger' : 'info'" class="!text-[10px]" />
                                    <span v-if="m.date_evenement" class="block text-[10px] text-slate-500 mt-0.5">{{ m.date_evenement }}</span>
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <Link :href="route('militaires.show', m.uuid)" class="text-sky-700 font-bold hover:underline">Voir</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="py-8 text-center text-slate-400">Aucun résultat.</div>
            </div>
        </Dialog>

        <!-- MODALE AJOUT / ÉDITION REGISTRE -->
        <Dialog v-model:visible="showRegistreModal" modal :style="{ width: '680px', maxWidth: '96vw' }"
                :header="isEditingRegistre ? 'Modifier l\'entrée du registre' : 'Nouvelle entrée dans le registre'">
            <div class="space-y-3 text-xs pt-1">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Registre</label>
                        <select v-model.number="formRegistre.type_registre_code" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                            <option :value="1">Portés Disparus</option>
                            <option :value="2">Blessés de Guerre</option>
                            <option :value="3">Décédés</option>
                            <option :value="4">Désertion</option>
                            <option :value="5">Captivité</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Matricule (auto-complétion)</label>
                        <InputText v-model="formRegistre.matricule" @input="onMatriculeInput" placeholder="Ex: 16276" class="w-full !text-xs !p-2" />
                        <span v-if="matriculeNotice" class="text-[10px] text-emerald-700 font-bold block mt-0.5">{{ matriculeNotice }}</span>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Grade</label>
                        <InputText v-model="formRegistre.grade" placeholder="Ex: Capitaine, Sergent..." class="w-full !text-xs !p-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nom *</label>
                        <InputText v-model="formRegistre.nom" class="w-full !text-xs !p-2" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Prénoms</label>
                        <InputText v-model="formRegistre.prenom" class="w-full !text-xs !p-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Région (DRTTIA)</label>
                        <Select v-model="formRegistre.region" :options="regionsList" placeholder="Sélectionner une région" class="w-full text-xs" showClear />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Unité / Corps</label>
                        <Select v-model="formRegistre.unite" :options="toutesUnites" :filter="true" placeholder="Sélectionner une unité" class="w-full text-xs" showClear />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Date de naissance</label>
                        <InputText v-model="formRegistre.date_naissance" type="date" class="w-full !text-xs !p-2" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Date d'incorporation</label>
                        <InputText v-model="formRegistre.date_incorporation" type="date" class="w-full !text-xs !p-2" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Date événement</label>
                        <InputText v-model="formRegistre.date_evenement" type="date" class="w-full !text-xs !p-2" />
                    </div>
                </div>

                <div v-if="formRegistre.type_registre_code === 1 || formRegistre.type_registre_code === 2" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Opération</label>
                        <InputText v-model="formRegistre.operation" class="w-full !text-xs !p-2" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Service commandé</label>
                        <InputText v-model="formRegistre.service_commande" class="w-full !text-xs !p-2" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Date d'engagement</label>
                        <InputText v-model="formRegistre.date_engagement" type="date" class="w-full !text-xs !p-2" />
                    </div>
                </div>

                <div v-if="formRegistre.type_registre_code === 3 || formRegistre.type_registre_code === 5">
                    <label class="block font-bold text-slate-700 mb-1">
                        {{ formRegistre.type_registre_code === 3 ? 'Lieu de décès' : 'Lieu de captivité' }}
                    </label>
                    <InputText v-model="formRegistre.lieu" class="w-full !text-xs !p-2" />
                </div>

                <div v-if="formRegistre.type_registre_code === 2">
                    <label class="block font-bold text-slate-700 mb-1">Avis du médecin</label>
                    <InputText v-model="formRegistre.avis_medecin" class="w-full !text-xs !p-2" />
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Circonstances / Détails</label>
                    <textarea v-model="formRegistre.circonstances" rows="2" class="w-full border border-slate-300 rounded-lg p-2 text-xs"></textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Observations</label>
                    <InputText v-model="formRegistre.observations" class="w-full !text-xs !p-2" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2 pt-2">
                    <Button label="Annuler" text severity="secondary" size="small" @click="showRegistreModal = false" />
                    <Button :label="isEditingRegistre ? 'Mettre à jour' : 'Enregistrer'" icon="pi pi-check" size="small"
                            :loading="savingRegistre" @click="saveRegistre" />
                </div>
            </template>
        </Dialog>

        <!-- MODALE SUPPRESSION -->
        <Dialog v-model:visible="deleteDialogVisible" header="Confirmer la suppression" modal :style="{ width: '400px' }">
            <p class="text-xs text-slate-700">
                Supprimer <strong>{{ itemToDelete?.nom }} {{ itemToDelete?.prenom }}</strong> du registre ?
            </p>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" text severity="secondary" size="small" @click="deleteDialogVisible = false" />
                    <Button label="Supprimer" severity="danger" size="small" @click="executeDeleteRegistre" />
                </div>
            </template>
        </Dialog>
    </AuthenticatedLayout>
</template>
