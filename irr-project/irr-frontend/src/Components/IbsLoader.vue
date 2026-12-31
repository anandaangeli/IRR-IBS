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

<style scoped src="../css/ibs-loader.css"></style>
