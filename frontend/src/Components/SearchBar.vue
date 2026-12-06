<script setup>
import { ref, watch } from 'vue';
import { Search } from 'lucide-vue-next';

// Pencarian bersama: pilih kolom, ketik, lalu tekan Cari (atau Enter)
const props = defineProps({ q: String, by: String, options: Array }); // options: [[nilai, label]]
const emit = defineEmits(['search']);
const text = ref(props.q || '');
const field = ref(props.by || '');
const search = () => emit('search', { q: text.value.trim(), by: field.value });
// Kotak dikosongkan => hasil langsung kembali penuh
watch(text, (v) => { if (!v.trim()) search(); });
</script>

<template>
  <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="search">
    <select v-if="options" v-model="field" aria-label="Cari berdasarkan" class="field !w-44">
      <option value="">Semua kolom</option>
      <option v-for="[v, l] in options" :key="v" :value="v">{{ l }}</option>
    </select>
    <input v-model="text" type="search" aria-label="Kata kunci" placeholder="Ketik kata kunci..." class="field !w-64" />
    <button type="submit" class="btn-brand"><Search class="h-4 w-4" />Cari</button>
  </form>
</template>
