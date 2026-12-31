<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    grades: { type: Array, default: () => [] },
    graphiques: { type: Object, default: null },
});

const max = (liste) => Math.max(1, ...liste.map((e) => e.total));
const somme = (liste) => liste.reduce((s, e) => s + e.total, 0);
const pct = (n, total) => (total ? ((n / total) * 100).toFixed(1).replace('.', ',') : '0') + ' %';

const grades = computed(() =>
    props.grades.filter((g) => g.militaires_count > 0)
        .map((g) => ({ id: g.id, label: g.nom_grade, total: g.militaires_count })),
);

const COULEURS = ['#075985', '#059669', '#d97706', '#7c3aed', '#e11d48', '#64748b'];
const couleur = (i) => COULEURS[i % COULEURS.length];

const parts = computed(() => {
    const g = props.graphiques;
    return g ? [
        { titre: 'Statut des militaires en activité', liste: g.statuts },
        { titre: 'Hommes et femmes', liste: [{ label: 'hommes', total: g.hommes }, { label: 'femmes', total: g.femmes }] },
    ] : [];
});

const voirGrade = (id) => router.visit(route('militaires.index', { grade_id: id, statut: 'actif' }));
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 p-5 lg:row-span-2">
            <h3 class="mb-4 font-semibold text-slate-900">Effectif par grade</h3>
            <p v-if="!grades.length" class="text-sm text-slate-500">Aucun militaire en activité.</p>
            <button v-for="g in grades" :key="g.id" type="button" @click="voirGrade(g.id)"
                class="grid w-full grid-cols-[9rem_1fr_3rem] items-center gap-3 rounded py-1 text-left text-sm hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-700">
                <span class="truncate text-slate-700" :title="g.label">{{ g.label }}</span>
                <span class="h-3 rounded-sm bg-slate-100">
                    <span class="block h-full rounded-sm bg-sky-800" :style="{ width: (g.total / max(grades)) * 100 + '%' }"></span>
                </span>
                <span class="text-right font-semibold tabular-nums text-slate-900">{{ g.total }}</span>
            </button>
        </section>

        <p v-if="!graphiques" class="text-sm text-slate-500">
            <i class="pi pi-spin pi-spinner mr-2"></i>Chargement des graphiques
        </p>

        <template v-else>
            <section v-for="bloc in [{ titre: 'Âge', liste: graphiques.ages }, { titre: 'Effectif par région', liste: graphiques.regions }]"
                :key="bloc.titre" class="rounded-xl border border-slate-200 p-5">
                <h3 class="mb-4 font-semibold text-slate-900">{{ bloc.titre }}</h3>
                <div class="flex h-44 items-end gap-2 overflow-x-auto">
                    <div v-for="e in bloc.liste" :key="e.label" class="flex h-full min-w-10 flex-1 flex-col items-center justify-end"
                        :title="`${e.label} : ${e.total} (${pct(e.total, somme(bloc.liste))})`">
                        <span class="text-xs font-semibold tabular-nums text-slate-900">{{ e.total }}</span>
                        <span class="w-full rounded-t-sm bg-sky-800" :style="{ height: (e.total / max(bloc.liste)) * 70 + '%' }"></span>
                        <span class="mt-1 h-8 text-center text-[10px] leading-tight text-slate-500">{{ e.label.replace('DRTTIA ', '') }}</span>
                    </div>
                </div>
            </section>

            <section v-for="bloc in parts" :key="bloc.titre" class="rounded-xl border border-slate-200 p-5">
                <h3 class="mb-4 font-semibold text-slate-900">{{ bloc.titre }}</h3>
                <div class="flex h-4 overflow-hidden rounded-sm bg-slate-100" aria-hidden="true">
                    <span v-for="(e, i) in bloc.liste" :key="e.label"
                        :style="{ width: (e.total / (somme(bloc.liste) || 1)) * 100 + '%', backgroundColor: couleur(i) }"></span>
                </div>
                <ul class="mt-3 space-y-1 text-sm">
                    <li v-for="(e, i) in bloc.liste" :key="e.label" class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-sm" :style="{ backgroundColor: couleur(i) }"></span>
                        <span class="flex-1 capitalize text-slate-700">{{ e.label }}</span>
                        <span class="tabular-nums text-slate-900">{{ e.total }} ({{ pct(e.total, somme(bloc.liste)) }})</span>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
