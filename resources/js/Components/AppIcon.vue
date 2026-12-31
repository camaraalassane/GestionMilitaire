<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: {
        type: String,
        required: true,
    },
    size: {
        type: [Number, String],
        default: 20,
    },
    strokeWidth: {
        type: [Number, String],
        default: 1.75,
    },
});

const GLYPHS = {
    grid: 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    id: 'M3 5h18v14H3zM14 10h4m-4 4h4M5.5 16a3.5 3.5 0 0 1 7 0M11 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
    career: 'M3 4v16h18M6 15l5-5 4 2 5-6m-4 0h4v4',
    star: 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9z',
    contract: 'M13 3H5v18h14v-7M13 3v5h5m-5-5 5 5M8 12h4m-4 4h3m3 1 1-3 5-5 2 2-5 5z',
    certificate: 'M9 15l-2 6 5-2 5 2-2-6m4-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0ZM9.5 10l1.7 1.7 3.3-3.4',
    flag: 'M5 22V3m0 1c5-4 9 4 15 0v11c-6 4-10-4-15 0',
    bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0',
    users: 'M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-4M13 7a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Zm3-3a3.5 3.5 0 0 1 0 7',
    history: 'M3 12a9 9 0 1 1 3 6.7M3 6v6h6m3-5v5l3 2',
    settings: 'M10 3h4l.5 2.4 2 .9 2.1-1.1 2.8 2.8-1.1 2.1.9 2 2.3.5v3.8l-2.3.5-.9 2 1.1 2.1-2.8 2.8-2.1-1.1-2 .9L14 26h-4l-.5-2.4-2-.9-2.1 1.1-2.8-2.8 1.1-2.1-.9-2-2.3-.5v-3.8l2.3-.5.9-2-1.1-2.1 2.8-2.8 2.1 1.1 2-.9zM15.7 14.5a3.7 3.7 0 1 1-7.4 0 3.7 3.7 0 1 1 7.4 0Z',
    check: 'm7 12 3 3 7-7m5 4a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    arrow: 'M4 12h15m-6-6 6 6-6 6',
    chevron: 'm9 6 6 6-6 6',
    calendar: 'M4 6h16v15H4zM4 10h16M8 3v5m8-5v5m-8 6h2m4 0h2m-8 3h2',
    building: 'M3 21h18M6 21V5l6-2v18m0-12h6v12M9 8v1m0 3v1m0 3v1m6-4h.1m-.1 4h.1',
    pin: 'M19 10c0 5-7 11-7 11s-7-6-7-11a7 7 0 1 1 14 0Zm-4.5 0a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z',
    menu: 'M4 6h16M4 12h16M4 18h16',
    search: 'M16 16l5 5m-3-10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z',
    mail: 'M3 5h18v14H3zM3 6l9 7 9-7',
    lock: 'M5 10h14v11H5zM8 10V7a4 4 0 1 1 8 0v3m-4 5v2',
    eye: 'M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Zm13 0a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
    eyeOff: 'M3 3l18 18M10 6.2c.6-.1 1.3-.2 2-.2 6.4 0 10 6 10 6a15 15 0 0 1-2.6 3.1M6 7.8A16 16 0 0 0 2 12s3.6 6 10 6c1.4 0 2.7-.3 3.8-.8',
    logout: 'M11 4H4v16h7m4-12 4 4-4 4m-6-4h10',
    shield: 'M12 3 20 6v6c0 5-3.2 8.8-8 11-4.8-2.2-8-6-8-11V6l8-3Z',
    heart: 'M12 20.5S4 15.2 4 9.5A4.5 4.5 0 0 1 12 6.8 4.5 4.5 0 0 1 20 9.5c0 5.7-8 11-8 11Z',
};

const path = computed(() => GLYPHS[props.name] || GLYPHS.grid);
const viewBox = computed(() => (props.name === 'settings' ? '-1 1 26 27' : '0 0 24 24'));
</script>

<template>
    <svg
        aria-hidden="true"
        :width="size"
        :height="size"
        :viewBox="viewBox"
        fill="none"
        stroke="currentColor"
        :stroke-width="strokeWidth"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="shrink-0"
    >
        <path :d="path" />
    </svg>
</template>
