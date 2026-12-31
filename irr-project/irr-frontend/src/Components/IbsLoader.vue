<script setup>
// Loader bermerek IBS untuk area konten menu dashboard
defineProps({
    size: { type: [Number, String], default: 72 },
    text: { type: String, default: 'Memuat data...' },
});
</script>

<template>
    <div class="ibs-loader" role="status" aria-live="polite">
        <svg :width="size" :height="size" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <!-- Lingkaran luar -->
            <circle cx="60" cy="60" r="54" stroke="#ED1C24" stroke-width="4.5" />

            <!-- Siluet gedung; pathLength menyederhanakan hitungan animasi gambar -->
            <path
                class="gedung"
                d="M27 88 H36 V66 H47 V88 H53 V53 H64 V88 H70 V42 H82 V88 H93"
                pathLength="100"
                stroke="#003399"
                stroke-width="4.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            />

            <!-- Sinyal, urutan bawah ke atas; digeser 3 unit agar tidak menempel ke gedung -->
            <g transform="translate(0 -3)" stroke="#ED1C24" stroke-width="4" stroke-linecap="round">
                <path class="sinyal" d="M48.5 39 C54 34, 66 34, 71.5 39" />
                <path class="sinyal sinyal-2" d="M43 32 C51 24.5, 69 24.5, 77 32" />
                <path class="sinyal sinyal-3" d="M37.5 25 C48.5 15, 71.5 15, 82.5 25" />
            </g>
        </svg>

        <span v-if="text" class="teks">{{ text }}</span>
    </div>
</template>

<style scoped>
.ibs-loader {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 24px;
}

/* Garis gedung digambar, ditahan, lalu dihapus */
.gedung {
    stroke-dasharray: 100 100;
    animation: gambar 2.4s ease-in-out infinite;
}

/* Gelombang sinyal berdenyut bergantian */
.sinyal {
    opacity: 0.2;
    animation: denyut 1.4s ease-in-out infinite;
}
.sinyal-2 {
    animation-delay: 0.22s;
}
.sinyal-3 {
    animation-delay: 0.44s;
}

.teks {
    color: #6b7280;
    font-size: 13px;
    animation: redup 2s ease-in-out infinite;
}

@keyframes gambar {
    0% { stroke-dashoffset: 100; }
    45%, 70% { stroke-dashoffset: 0; }
    100% { stroke-dashoffset: -100; }
}

@keyframes denyut {
    0%, 70%, 100% { opacity: 0.2; }
    35% { opacity: 1; }
}

@keyframes redup {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.45; }
}

/* Matikan animasi bila pengguna meminta gerak minimal */
@media (prefers-reduced-motion: reduce) {
    .gedung,
    .sinyal,
    .teks {
        animation: none;
        opacity: 1;
    }
}
</style>
