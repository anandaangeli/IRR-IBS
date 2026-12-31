<script setup>
import { ref, watch } from 'vue';
import { Search } from 'lucide-vue-next';

// Pencarian bersama: pilih kolom, ketik, lalu tekan Cari (atau Enter)
const props = defineProps({ q: String, by: String, options: Array, selects: Array, values: Object }); // options: [[nilai, label]], selects: [[kolom, label kosong, options]]
const emit = defineEmits(['search']);
const text = ref(props.q || '');
const field = ref(props.by || '');
// Nilai tiap dropdown penyaring, diisi dari filter yang sedang aktif
const picked = ref(Object.fromEntries((props.selects || []).map(([k]) => [k, props.values?.[k] ?? ''])));
// Kirim kata kunci, kolom, dan dropdown ke halaman induk
const search = () => emit('search', { q: text.value.trim(), by: field.value, ...picked.value });
// Kotak dikosongkan => hasil langsung kembali penuh
watch(text, (v) => { if (!v.trim()) search(); });
</script>

<template>
  <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="search">
    <select v-if="options" v-model="field" aria-label="Cari berdasarkan" class="field !w-44">
      <option value="">Semua kolom</option>
      <option v-for="[v, l] in options" :key="v" :value="v">{{ l }}</option>
    </select>
    <!-- Dropdown penyaring langsung diterapkan saat dipilih -->
    <select v-for="[k, all, opts] in selects" :key="k" v-model="picked[k]" :aria-label="all" class="field !w-48" @change="search">
      <option value="">{{ all }}</option>
      <option v-for="[v, l] in opts" :key="v" :value="v">{{ l }}</option>
    </select>
    <input v-model="text" type="search" aria-label="Kata kunci" placeholder="Ketik kata kunci…" autocomplete="off" class="field !w-64" />
    <button type="submit" class="btn-brand"><Search class="h-4 w-4" />Cari</button>
  </form>
</template>
