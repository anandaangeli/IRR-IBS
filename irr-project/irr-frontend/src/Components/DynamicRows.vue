<script setup>
import { nextTick, ref } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';
import ConfirmDelete from './ConfirmDelete.vue';

// Daftar baris {title, value} yang bisa ditambah/dihapus (Financial Summary).
const rows = defineModel({ type: Array, default: () => [] });
const deleting = ref(null); // nomor baris yang mau dihapus
const list = ref(null); // kotak daftar yang bisa digulir
const MAKS = 10; // sama dengan batas validasi di server

// Tambah baris, lalu gulir ke baris itu dan fokuskan kolom Judul
const add = async () => {
  rows.value.push({ title: '', value: '' });
  await nextTick();
  const last = list.value?.lastElementChild;
  last?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  last?.querySelector('input')?.focus({ preventScroll: true });
};
</script>

<template>
  <div class="space-y-2">
    <!-- tinggi dibatasi 2 baris; mulai baris ke-3 digulir di dalam kotak ini -->
    <div v-if="rows.length" ref="list" class="max-h-[5.5rem] space-y-2 overflow-y-auto overscroll-contain pr-1 [scrollbar-color:#B4BAC4_transparent] [scrollbar-width:thin]">
      <div v-for="(x, i) in rows" :key="i" class="flex min-w-0 items-center gap-2">
        <span class="w-5 shrink-0 text-right text-xs tabular-nums text-mute" aria-hidden="true">{{ i + 1 }}</span>
        <input v-model="x.title" type="text" placeholder="Judul" :aria-label="`Judul field ${i + 1}`" class="field min-w-0 flex-[3]" />
        <input v-model="x.value" type="text" placeholder="Nilai" :aria-label="`Nilai field ${i + 1}`" class="field min-w-0 flex-[2]" />
        <button type="button" class="icon-btn shrink-0 hover:border-brand hover:text-brand-dark" title="Hapus field" :aria-label="`Hapus field ${i + 1}`" @click="deleting = i"><Trash2 class="h-4 w-4" /></button>
      </div>
    </div>
    <!-- tombol tetap di bawah daftar, tidak ikut turun -->
    <button type="button" class="btn-ghost" :disabled="rows.length >= MAKS" @click="add"><Plus class="h-4 w-4" />Tambah field<span v-if="rows.length" class="text-xs font-normal text-mute">({{ rows.length }}/{{ MAKS }})</span></button>
    <ConfirmDelete v-if="deleting !== null" :name="rows[deleting].title || 'Baris ini'" note="akan dihapus dari daftar." @yes="rows.splice(deleting, 1); deleting = null" @no="deleting = null" />
  </div>
</template>
