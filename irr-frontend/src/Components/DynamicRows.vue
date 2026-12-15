<script setup>
import { ref } from 'vue';
import ConfirmDelete from './ConfirmDelete.vue';

// Daftar baris {title, value} yang bisa ditambah/dihapus (Financial Summary).
const rows = defineModel({ type: Array, default: () => [] });
const deleting = ref(null); // nomor baris yang mau dihapus
</script>

<template>
  <div class="space-y-2">
    <div v-for="(x, i) in rows" :key="i" class="flex min-w-0 items-center gap-2">
      <input v-model="x.title" type="text" placeholder="Judul" aria-label="Judul field" class="field min-w-0" />
      <input v-model="x.value" type="text" placeholder="Nilai" aria-label="Nilai field" class="field min-w-0" />
      <button type="button" class="btn-ghost !px-3 !py-1" @click="deleting = i">Hapus</button>
    </div>
    <button type="button" class="btn-ghost" @click="rows.push({ title: '', value: '' })">+ Tambah field</button>
    <ConfirmDelete v-if="deleting !== null" :name="rows[deleting].title || 'Baris ini'" note="akan dihapus dari daftar." @yes="rows.splice(deleting, 1); deleting = null" @no="deleting = null" />
  </div>
</template>
