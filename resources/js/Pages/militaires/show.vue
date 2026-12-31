<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import { parseDistinctions, formatDateFr } from '@/Utils/distinctions';
import AppIcon from '@/Components/AppIcon.vue';

const props = defineProps({
    militaire: { type: Object, required: true },
    affectations: { type: Array, default: () => [] },
    certificats: { type: Array, default: () => [] },
    alertes: { type: Array, default: () => [] },
    contratActif: { type: Object, default: null }
});

// Helper pour parser les listes JSON ou texte
const decorationsList = computed(() => parseDistinctions(props.militaire.decorations, 'lieu'));
const diplomesList = computed(() => parseDistinctions(props.militaire.diplomes_academiques, 'ecole'));

// Trier les affectations de la plus récente à la plus ancienne (l'actuelle est toujours la plus récente)
const sortedAffectations = computed(() => {
    if (!props.affectations || !props.affectations.length) return [];
    return [...props.affectations].sort((a, b) => {
        const dateA = a.date_mutation_raw ? new Date(a.date_mutation_raw).getTime() : 0;
        const dateB = b.date_mutation_raw ? new Date(b.date_mutation_raw).getTime() : 0;
        return dateB - dateA;
    });
});

const currentAffectation = computed(() => {
    return sortedAffectations.value[0] || null;
});

const toast = useToast();
const deleteDialogVisible = ref(false);

const getStatutStyle = (statut) => {
    const styles = {
        'actif': { background: '#22c55e', color: '#ffffff' },
        'détaché': { background: '#0284c7', color: '#ffffff' },
        'detache': { background: '#0284c7', color: '#ffffff' },
        'retraité': { background: '#64748b', color: '#ffffff' },
        'déserteur': { background: '#ef4444', color: '#ffffff' },
        'décédé': { background: '#1e293b', color: '#ffffff' },
        'radiation': { background: '#dc2626', color: '#ffffff' },
        'radié': { background: '#dc2626', color: '#ffffff' },
        'formation': { background: '#0284c7', color: '#ffffff' },
        'stage': { background: '#f59e0b', color: '#ffffff' }
    };
    return styles[statut] || { background: '#64748b', color: '#ffffff' };
};

const getAlerteStyle = (type) => {
    const styles = {
        'promotion': { background: '#bae6fd', color: '#0369a1' },
        'formation': { background: '#fed7aa', color: '#c2410c' },
        'retraite': { background: '#fecaca', color: '#991b1b' },
        'contrat': { background: '#dbeafe', color: '#1e40af' },
        'mutation': { background: '#ede9fe', color: '#6d28d9' }
    };
    return styles[type] || { background: '#e5e7eb', color: '#374151' };
};

const getTypeLabel = (type) => {
    const labels = {
        'promotion': 'Promotion',
        'formation': 'Formation',
        'retraite': 'Retraite',
        'contrat': 'Contrat',
        'mutation': 'Mutation'
    };
    return labels[type] || type;
};

const formatAnciennete = (annees) => {
    if (!annees && annees !== 0) return '0 an';
    return `${Math.floor(annees)} ans`;
};

const editMilitaire = () => {
    router.visit(route('militaires.edit', props.militaire.uuid));
};

const goBack = () => {
    router.visit(route('militaires.index'));
};

const confirmDelete = () => {
    deleteDialogVisible.value = true;
};

const deleteMilitaire = () => {
    router.delete(route('militaires.destroy', props.militaire.uuid), {
        onSuccess: () => {
            deleteDialogVisible.value = false;
            toast.add({ severity: 'success', summary: 'Succès', detail: 'Militaire supprimé avec succès', life: 3000 });
            router.visit(route('militaires.index'));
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
            <div class="flex items-center">
                <h2 class="font-bold text-lg md:text-xl text-white tracking-wide truncate">
                    Fiche Individuelle : {{ militaire.grade_actuel }} {{ militaire.nom }} {{ militaire.prenom }}
                </h2>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <!-- BARRE D'ACTIONS RESPONSIVE -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white p-4 rounded-xl shadow-xs border border-slate-200">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base">{{ militaire.grade_actuel }} {{ militaire.nom }} {{ militaire.prenom }}</h3>
                        <p class="text-xs text-slate-500 font-mono">Matricule : {{ militaire.matricule }} <span v-if="militaire.numero_nina">| NINA : {{ militaire.numero_nina }}</span></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                        <button type="button" @click="editMilitaire"
                            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold !text-white bg-gradient-to-r from-sky-800 to-sky-700 hover:from-sky-900 hover:to-sky-800 transition-all flex items-center gap-2 shadow-xs cursor-pointer">
                            <i class="pi pi-pencil text-xs !text-white"></i> <span>Modifier</span>
                        </button>
                        <button type="button" @click="confirmDelete"
                            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold !text-white bg-red-600 hover:bg-red-700 transition-colors flex items-center gap-2 shadow-xs cursor-pointer">
                            <i class="pi pi-trash text-xs !text-white"></i> <span>Supprimer</span>
                        </button>
                        <button type="button" @click="goBack"
                            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold !text-white bg-slate-700 hover:bg-slate-800 transition-colors flex items-center gap-2 shadow-xs cursor-pointer">
                            <i class="pi pi-arrow-left text-xs !text-white"></i> <span>Retour à la liste</span>
                        </button>
                    </div>
                </div>

                <!-- 1. HERO BANNER - CARTE D'IDENTITÉ MILITAIRE -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="relative isolate overflow-hidden p-6 bg-gradient-to-r from-sky-800 via-sky-700 to-sky-800 text-white">
                        <!-- Motif géométrique discret inspiré de la maquette -->
                        <svg aria-hidden="true" class="pointer-events-none absolute right-0 top-0 -z-10 h-full w-auto text-sky-200 opacity-20" viewBox="0 0 420 270" fill="none">
                            <path v-for="i in 12" :key="i" :d="`M${80 + (i - 1) * 20} -25 440 ${110 + (i - 1) * 15} 172 300`" stroke="currentColor" stroke-width="1" opacity=".45" />
                            <path d="m349 58 35 28-35 28-35-28z" stroke="currentColor" stroke-width="1.2" opacity=".6" />
                            <path d="m349 76 12 10-12 10-12-10z" fill="currentColor" opacity=".75" />
                        </svg>
                        <div class="relative flex flex-col md:flex-row items-center md:items-start gap-6">
                            
                            <!-- PHOTO D'IDENTITÉ (FORMAT 3:4) -->
                            <div class="flex-shrink-0">
                                <div class="w-36 h-48 md:w-40 md:h-52 bg-slate-800 rounded-xl overflow-hidden shadow-xl border-4 border-white/80 flex items-center justify-center relative group">
                                    <img v-if="militaire.photo_url" :src="militaire.photo_url" :alt="militaire.nom"
                                        class="w-full h-full object-cover" />
                                    <div v-else class="flex flex-col items-center justify-center text-slate-300 p-4 text-center">
                                        <i class="pi pi-user text-5xl mb-2 opacity-60"></i>
                                        <span class="text-xs font-medium uppercase tracking-wider">Sans photo</span>
                                    </div>
                                </div>
                            </div>

                            <!-- INFORMATIONS CLÉS DANS LE HERO BANNER -->
                            <div class="flex-1 text-center md:text-left">
                                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 mb-2">
                                    <Tag :value="militaire.statut" :style="getStatutStyle(militaire.statut)" class="uppercase font-bold tracking-wider text-xs px-3 py-1" />
                                    <Tag v-if="militaire.type_personnel === 'civil'" value="Personnel Civil" style="background: #f59e0b; color: #ffffff;" class="font-bold text-xs px-2.5 py-1" />
                                    <Tag v-if="militaire.categorie" :value="militaire.categorie" style="background: rgba(255,255,255,0.2); color: white;" class="font-medium text-xs px-2.5 py-1" />
                                    <Tag v-if="militaire.est_eligible_retraite" value="Retraite imminente" style="background: #f97316; color: white;" class="font-medium text-xs px-2.5 py-1" />
                                </div>

                                <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight mb-1">
                                    {{ militaire.grade_actuel }} {{ militaire.nom }} {{ militaire.prenom }}
                                </h1>

                                <p class="text-sky-200 text-sm mb-4 font-mono">
                                    Matricule : <span class="font-bold text-white">{{ militaire.matricule }}</span>
                                    <span v-if="militaire.numero_nina" class="ml-3">| N° NINA : <span class="font-bold text-white">{{ militaire.numero_nina }}</span></span>
                                </p>

                                <!-- TILES STATISTIQUES HERO -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-sky-700/50">
                                    <div class="bg-white/10 backdrop-blur-xs rounded-lg p-2.5 text-center">
                                        <div class="text-[11px] uppercase tracking-wider text-sky-200 font-medium flex items-center justify-center gap-1">
                                            <AppIcon name="building" :size="12" /><span>Unité / Corps</span>
                                        </div>
                                        <div class="text-sm font-bold text-white truncate" :title="currentAffectation?.unite || militaire.unite || '-'">
                                            {{ currentAffectation?.unite || militaire.unite || '-' }}
                                        </div>
                                    </div>
                                    <div class="bg-white/10 backdrop-blur-xs rounded-lg p-2.5 text-center">
                                        <div class="text-[11px] uppercase tracking-wider text-sky-200 font-medium flex items-center justify-center gap-1">
                                            <AppIcon name="pin" :size="12" /><span>Région Militaire</span>
                                        </div>
                                        <div class="text-sm font-bold text-white truncate" :title="currentAffectation?.region || militaire.region || '-'">
                                            {{ currentAffectation?.region || militaire.region || '-' }}
                                        </div>
                                    </div>
                                    <div class="bg-white/10 backdrop-blur-xs rounded-lg p-2.5 text-center">
                                        <div class="text-[11px] uppercase tracking-wider text-sky-200 font-medium flex items-center justify-center gap-1">
                                            <AppIcon name="calendar" :size="12" /><span>Âge</span>
                                        </div>
                                        <div class="text-sm font-bold text-white">
                                            {{ militaire.age ? militaire.age + ' ans' : '-' }}
                                        </div>
                                    </div>
                                    <div class="bg-white/10 backdrop-blur-xs rounded-lg p-2.5 text-center">
                                        <div class="text-[11px] uppercase tracking-wider text-sky-200 font-medium flex items-center justify-center gap-1">
                                            <AppIcon name="career" :size="12" /><span>Ancienneté</span>
                                        </div>
                                        <div class="text-sm font-bold text-white">
                                            {{ formatAnciennete(militaire.anciennete) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. GRILLE DES SECTIONS DÉTAILLÉES -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    <!-- CARTE 1 : IDENTIFIANTS & ÉTAT CIVIL -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-slate-100 text-sky-900 font-bold text-base">
                            <span class="text-sky-800"><AppIcon name="id" :size="19" /></span>
                            <span>Identifiants & État Civil</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Matricule Armée</span>
                                <span class="text-sm font-bold text-slate-800">{{ militaire.matricule }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">N° NINA</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.numero_nina || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date de naissance</span>
                                <span class="text-sm font-medium text-slate-800">
                                    {{ militaire.date_naissance || '-' }}
                                    <span v-if="militaire.age" class="text-xs text-slate-500">({{ militaire.age }} ans)</span>
                                </span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Lieu de naissance</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.lieu_naissance || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Sexe</span>
                                <span class="text-sm font-medium text-slate-800">
                                    {{ militaire.sexe === 'M' ? 'Masculin (M)' : militaire.sexe === 'F' ? 'Féminin (F)' : (militaire.sexe || '-') }}
                                </span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Groupe sanguin</span>
                                <Tag :value="militaire.groupe_sanguin || 'Non précisé'" style="background: #fef2f2; color: #b91c1c;" class="font-bold text-xs" />
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Taille</span>
                                <span class="text-sm font-bold text-slate-800">{{ militaire.taille || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Téléphone personnel</span>
                                <span class="text-sm font-semibold text-sky-700">{{ militaire.telephone || '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 2A : AFFECTATION & MAILLAGE TERRITORIAL -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2 text-sky-900 font-bold text-base">
                                <span class="text-sky-800"><AppIcon name="building" :size="19" /></span>
                                <span>Affectation & Maillage Territorial</span>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">
                                {{ affectations && affectations.length ? affectations.length + ' affectation(s)' : '1 affectation' }}
                            </span>
                        </div>

                        <div v-if="sortedAffectations && sortedAffectations.length" class="space-y-3">
                            <div v-for="(aff, idx) in sortedAffectations" :key="idx"
                                class="relative p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span v-if="idx < sortedAffectations.length - 1" aria-hidden="true"
                                    class="hidden sm:block absolute left-[30px] top-[44px] bottom-[-18px] w-px bg-sky-200"></span>
                                <div class="flex items-center gap-3">
                                    <div :class="[
                                        'relative z-10 w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                        idx === 0 ? 'bg-sky-800 text-white' : 'bg-sky-100 text-sky-800'
                                    ]">
                                        <AppIcon :name="idx === 0 ? 'building' : 'pin'" :size="16" />
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900 text-sm">{{ aff.unite || 'Unité non renseignée' }}</span>
                                            <Tag v-if="idx === 0" value="Actuelle" style="background: #0284c7; color: white;" class="text-[10px]" />
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            Région : <span class="font-medium text-slate-700">{{ aff.region || '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs text-slate-600 bg-white px-3 py-1.5 rounded-lg border border-slate-200 shrink-0">
                                    <span class="text-slate-400 block text-[10px] uppercase font-semibold">Date de dernière mutation</span>
                                    <span class="font-bold text-slate-800">{{ aff.date_mutation || '-' }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Unité / Corps</span>
                                <span class="text-sm font-bold text-slate-800">{{ militaire.unite || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Région Militaire</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.region || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date de dernière mutation</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.date_mutation || '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 2B : MAILLAGE & CARRIÈRE -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-slate-100 text-sky-900 font-bold text-base">
                            <span class="text-sky-800"><AppIcon name="career" :size="19" /></span>
                            <span>Maillage & Carrière</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date d'entrée en service</span>
                                <span class="text-sm font-medium text-slate-800 block">
                                    {{ militaire.date_entree_service || '-' }}
                                    <span v-if="militaire.anciennete_service_label || militaire.anciennete" class="text-xs text-slate-500">
                                        ({{ militaire.anciennete_service_label || formatAnciennete(militaire.anciennete) }})
                                    </span>
                                </span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date dernière promotion</span>
                                <span class="text-sm font-medium text-slate-800 block">
                                    {{ militaire.date_derniere_promotion || '-' }}
                                </span>
                                <span v-if="militaire.anciennete_grade_label" class="text-xs text-sky-700 font-medium block mt-0.5">
                                    Ancienneté dans le grade : {{ militaire.anciennete_grade_label }}<span v-if="!militaire.date_derniere_promotion && militaire.date_entree_service" class="text-slate-400 font-normal"> (depuis entrée en service)</span>
                                </span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Origine / École de formation</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.origine_formation || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Fonction actuelle</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.fonction_actuelle || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Fonction passée</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.fonction_passee || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Spécialité</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.specialite || '-' }}</span>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Position administrative</span>
                                <span class="text-sm font-medium text-slate-800">{{ militaire.position_actuelle || '-' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 3 : SANTÉ & ENGAGEMENT OPÉRATIONNEL (OPS) -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-slate-100 text-sky-900 font-bold text-base">
                            <span class="text-sky-800"><AppIcon name="shield" :size="19" /></span>
                            <span>Aptitude Médicale & Engagement OPS</span>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Status Sanitaire / Aptitude</span>
                                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm font-medium text-slate-800">
                                    <i class="pi pi-heart-fill text-rose-500 mr-2"></i>
                                    {{ militaire.status_sanitaire || 'Apte au service (par défaut)' }}
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Engagements Opérationnels (OPS)</span>
                                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm font-medium text-slate-800">
                                    <i class="pi pi-flag-fill text-amber-500 mr-2"></i>
                                    {{ militaire.engagement_ops || 'Aucun engagement OPS renseigné' }}
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                <div>
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Permis de conduire</span>
                                    <Tag :value="militaire.a_permis_conduire ? 'Oui' : 'Non'"
                                        :style="militaire.a_permis_conduire ? { background: '#dcfce7', color: '#166534' } : { background: '#f1f5f9', color: '#64748b' }" />
                                </div>
                                <div>
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Antécédent disciplinaire</span>
                                    <Tag :value="militaire.antecedent_disciplinaire ? 'Oui' : 'Non'"
                                        :style="militaire.antecedent_disciplinaire ? { background: '#fee2e2', color: '#991b1b' } : { background: '#dcfce7', color: '#166534' }" />
                                </div>
                                <div>
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Antécédent judiciaire</span>
                                    <Tag :value="militaire.antecedent_judiciaire ? 'Oui' : 'Non'"
                                        :style="militaire.antecedent_judiciaire ? { background: '#fee2e2', color: '#991b1b' } : { background: '#dcfce7', color: '#166534' }" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 4 : DÉCORATIONS & DIPLÔMES ACADÉMIQUES -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-slate-100 text-sky-900 font-bold text-base">
                            <span class="text-sky-800"><AppIcon name="star" :size="19" /></span>
                            <span>Décorations & Qualifications Académiques</span>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1.5">Décorations Militaires</span>
                                <div v-if="decorationsList.length > 0" class="flex flex-wrap gap-2">
                                    <div v-for="(dec, idx) in decorationsList" :key="idx"
                                          class="inline-flex items-start gap-2 px-3 py-2 rounded-lg bg-amber-50 text-amber-900 border border-amber-200/80 text-xs shadow-2xs">
                                        <i class="pi pi-award text-amber-600 text-sm mt-0.5"></i>
                                        <div class="flex flex-col gap-0.5">
                                            <span class="font-semibold">{{ dec.nom }}</span>
                                            <span v-if="dec.date_obtention || dec.lieu" class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
                                                <span v-if="dec.date_obtention"><i class="pi pi-calendar text-[10px]"></i> {{ formatDateFr(dec.date_obtention) }}</span>
                                                <span v-if="dec.lieu"><i class="pi pi-map-marker text-[10px]"></i> {{ dec.lieu }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="p-3 bg-amber-50/40 rounded-lg border border-amber-100 text-xs text-slate-500 italic">
                                    Aucune décoration enregistrée
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1.5">Diplômes Académiques (Civils / Universitaires)</span>
                                <div v-if="diplomesList.length > 0" class="flex flex-wrap gap-2">
                                    <div v-for="(dip, idx) in diplomesList" :key="idx"
                                          class="inline-flex items-start gap-2 px-3 py-2 rounded-lg bg-sky-50 text-sky-900 border border-sky-200/80 text-xs shadow-2xs">
                                        <i class="pi pi-graduation-cap text-sky-700 text-sm mt-0.5"></i>
                                        <div class="flex flex-col gap-0.5">
                                            <span class="font-semibold">{{ dip.nom }}</span>
                                            <span v-if="dip.date_obtention || dip.ecole" class="text-[11px] text-slate-600 flex flex-wrap gap-x-3">
                                                <span v-if="dip.date_obtention"><i class="pi pi-calendar text-[10px]"></i> {{ formatDateFr(dip.date_obtention) }}</span>
                                                <span v-if="dip.ecole"><i class="pi pi-building text-[10px]"></i> {{ dip.ecole }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-xs text-slate-500 italic">
                                    Aucun diplôme civil renseigné
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block mb-1">Observations générales</span>
                                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-sm text-slate-700 italic">
                                    {{ militaire.observations || 'Aucune observation enregistrée' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 5 : CONTACT D'URGENCE -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-slate-100 text-sky-900 font-bold text-base">
                            <i class="pi pi-users text-sky-800"></i>
                            <span>Personne à Contacter en Cas d'Urgence</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Nom complet</span>
                                <span class="text-sm font-bold text-slate-800">{{ militaire.personne_a_contacter || 'Non renseigné' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Numéro de téléphone</span>
                                <span class="text-sm font-bold text-sky-800">{{ militaire.telephone_personne_contacter || 'Non renseigné' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- CARTE 6 : SITUATION EXCEPTIONNELLE (SI APPLICABLE) -->
                    <div v-if="militaire.date_deces || militaire.date_radiation || militaire.motif_radiation || militaire.unite_transfert" 
                         class="bg-white rounded-xl shadow-sm border border-red-200 p-5 sm:col-span-2">
                        <div class="flex items-center gap-2 pb-3 mb-4 border-b border-red-100 text-red-700 font-bold text-base">
                            <i class="pi pi-exclamation-circle text-red-600"></i>
                            <span>Événements Majeurs / Radiation / Décès</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                            <div v-if="militaire.date_deces">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date du décès</span>
                                <span class="font-bold text-red-600">{{ militaire.date_deces }}</span>
                            </div>
                            <div v-if="militaire.date_radiation">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Date de radiation</span>
                                <span class="font-bold text-red-600">{{ militaire.date_radiation }}</span>
                            </div>
                            <div v-if="militaire.circonstances_deces">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Circonstances du décès</span>
                                <span class="text-slate-800">{{ militaire.circonstances_deces }}</span>
                            </div>
                            <div v-if="militaire.motif_radiation">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Motif de radiation</span>
                                <span class="font-bold text-red-700">{{ militaire.motif_radiation }}</span>
                            </div>
                            <div v-if="militaire.reference_decision">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Réf. décision</span>
                                <span class="text-slate-800 font-mono">{{ militaire.reference_decision }}</span>
                            </div>
                            <div v-if="militaire.unite_transfert">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Unité de transfert</span>
                                <span class="text-slate-800">{{ militaire.unite_transfert }}</span>
                            </div>
                            <div v-if="militaire.motif_transfert">
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide block">Motif transfert</span>
                                <span class="text-slate-800">{{ militaire.motif_transfert }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- 3. CERTIFICATS MILITAIRES -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-5 border-b border-slate-200 bg-slate-50/60 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-sky-900 font-bold text-base">
                            <i class="pi pi-verified text-sky-800"></i>
                            <span>Certificats & Brevets Militaires Obtenus</span>
                        </div>
                        <Tag :value="certificats.length + ' certificat(s)'" style="background: #e0f2fe; color: #075985;" class="text-xs font-medium" />
                    </div>

                    <div class="p-5">
                        <div v-if="certificats.length === 0" class="text-center py-8 text-gray-500">
                            <i class="pi pi-file-edit text-3xl mb-2 text-slate-400"></i>
                            <p class="text-sm">Aucun certificat enregistré pour ce militaire.</p>
                        </div>

                        <DataTable v-else :value="certificats" stripedRows responsiveLayout="scroll" class="p-datatable-sm">
                            <Column field="nom_certificat" header="Certificat" style="min-width: 200px;">
                                <template #body="slotProps">
                                    <div class="font-bold text-slate-800">{{ slotProps.data.nom_certificat }}</div>
                                </template>
                            </Column>
                            <Column field="niveau_certificat" header="Niveau" style="min-width: 120px;">
                                <template #body="slotProps">
                                    <Tag :value="slotProps.data.niveau_certificat || '-'" style="background: #bae6fd; color: #0369a1;" />
                                </template>
                            </Column>
                            <Column field="date_obtention" header="Date d'obtention" style="min-width: 140px;">
                                <template #body="slotProps">
                                    <span class="text-sm">{{ slotProps.data.date_obtention ?? '-' }}</span>
                                </template>
                            </Column>
                            <Column header="Document" style="min-width: 160px;">
                                <template #body="slotProps">
                                    <div v-if="slotProps.data.document_uuid">
                                        <a :href="route('certificats.document.download', slotProps.data.document_uuid)"
                                            target="_blank"
                                            class="text-sky-600 hover:text-sky-800 inline-flex items-center gap-2 px-3 py-1.5 bg-sky-50 rounded-lg hover:bg-sky-100 transition-all text-xs font-semibold">
                                            <i class="pi pi-file-pdf text-red-500 text-sm"></i>
                                            <span class="truncate max-w-[140px]">{{ slotProps.data.document_nom || 'Télécharger' }}</span>
                                            <i class="pi pi-download ml-auto text-xs"></i>
                                        </a>
                                    </div>
                                    <span v-else class="text-gray-400 text-xs italic">Aucune pièce jointe</span>
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

                <!-- 4. ALERTES ASSOCIÉES -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-5 border-b border-slate-200 bg-slate-50/60 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-amber-700 font-bold text-base">
                            <i class="pi pi-bell text-amber-500"></i>
                            <span>Alertes & Échéances Associées</span>
                        </div>
                        <Tag :value="alertes.length + ' alerte(s)'" :style="alertes.length > 0 ? { background: '#ffedd5', color: '#c2410c' } : { background: '#f1f5f9', color: '#64748b' }" class="text-xs font-medium" />
                    </div>

                    <div class="p-5">
                        <div v-if="alertes.length === 0" class="text-center py-6 text-gray-500">
                            <i class="pi pi-check-circle text-3xl mb-2 text-emerald-500"></i>
                            <p class="text-sm">Aucune alerte active pour ce militaire.</p>
                        </div>

                        <DataTable v-else :value="alertes" stripedRows responsiveLayout="scroll" class="p-datatable-sm">
                            <Column field="type_alerte" header="Type" style="min-width: 120px;">
                                <template #body="slotProps">
                                    <Tag :value="getTypeLabel(slotProps.data.type_alerte)"
                                        :style="getAlerteStyle(slotProps.data.type_alerte)" />
                                </template>
                            </Column>
                            <Column field="message" header="Message" style="min-width: 250px;">
                                <template #body="slotProps">
                                    <span class="text-sm text-slate-800">{{ slotProps.data.message }}</span>
                                </template>
                            </Column>
                            <Column field="date_echeance" header="Échéance" style="min-width: 130px;">
                                <template #body="slotProps">
                                    <span class="text-sm font-medium">{{ slotProps.data.date_echeance ?? '-' }}</span>
                                </template>
                            </Column>
                            <Column field="est_vue" header="Statut" style="min-width: 110px;">
                                <template #body="slotProps">
                                    <Tag :value="slotProps.data.est_vue ? 'Vue' : 'Non vue'"
                                        :style="slotProps.data.est_vue ? { background: '#e0f2fe', color: '#0369a1' } : { background: '#fed7aa', color: '#c2410c' }" />
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

            </div>
        </div>

        <!-- Dialog confirmation suppression -->
        <Dialog v-model:visible="deleteDialogVisible" header="Confirmer la suppression" :modal="true"
            :style="{ width: '90%', maxWidth: '420px' }" class="p-fluid">
            <div class="flex items-center gap-3 mb-4">
                <i class="pi pi-exclamation-triangle text-3xl text-amber-500"></i>
                <p class="text-gray-700 text-sm">
                    Êtes-vous sûr de vouloir supprimer définitivement le personnel 
                    <strong>{{ militaire.nom }} {{ militaire.prenom }}</strong> (Matricule : {{ militaire.matricule }}) ?
                </p>
            </div>
            <template #footer>
                <div class="flex justify-end gap-2">
                    <Button label="Annuler" icon="pi pi-times" class="p-button-text text-gray-500 hover:text-gray-700"
                        @click="deleteDialogVisible = false" />
                    <Button label="Supprimer" icon="pi pi-trash"
                        style="background-color: #ef4444; border-color: #ef4444; color: white;"
                        @click="deleteMilitaire" />
                </div>
            </template>
        </Dialog>

        <Toast position="top-right" />
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.p-tag) {
    border-radius: 0.375rem;
    font-weight: 600;
}

:deep(.p-datatable-sm .p-datatable-thead > tr > th) {
    background-color: #f8fafc;
    color: #334155;
    font-weight: 600;
    padding: 0.65rem 0.75rem;
}

:deep(.p-datatable-sm .p-datatable-tbody > tr > td) {
    padding: 0.65rem 0.75rem;
}
</style>
