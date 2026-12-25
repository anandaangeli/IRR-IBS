<script setup>
import { ref, watch } from 'vue';
import { Search } from 'lucide-vue-next';

// Baris filter bersama (Dokumen IRR, Antrean saya, Laporan): produk, jenis, status, tahun, kata kunci
// withType: dropdown jenis IRR; years: dropdown tahun (tampil bila diisi)
const props = defineProps({
  filters: { type: Object, default: () => ({}) },
  permits: { type: Array, default: () => ['CMP', 'IBC', 'OPN'] },
  withType: Boolean,
  years: Array,
  // Dropdown kedua: bawaan status dokumen; halaman riwayat memakai daftar keputusan
  options: Object,
  optionKey: { type: String, default: 'status' },
  optionLabel: { type: String, default: 'Status' },
  optionAll: { type: String, default: 'Semua status' },
});
const emit = defineEmits(['search']);
const permit = ref(props.filters.permit_id || '');
const status = ref(props.filters[props.optionKey] || '');
const text = ref(props.filters.q || '');
const type = ref(props.filters.type || '');
const year = ref(props.filters.year || '');
// Kode status => label untuk dropdown
const statuses = { DRAFT: 'Draft', VERIF_1: 'Verifikasi 1', VERIF_2: 'Verifikasi 2', PRE_APPROVED_PARAF: 'Siap dikirim', IN_APPROVAL: 'Dalam approval', APPROVED: 'Disetujui', REVISION_REQUIRED: 'Perlu revisi' };
// Kirim filter ke halaman induk
const search = () => emit('search', { permit_id: permit.value, [props.optionKey]: status.value, q: text.value.trim(), ...(props.years && { year: year.value }), ...(props.withType && { type: type.value }) });
// Dropdown dipilih => langsung menyaring, tanpa tombol Cari
watch([permit, status, type, year], search);
// Kotak dikosongkan => hasil langsung diperbarui
watch(text, (v) => { if (!v.trim()) search(); });
</script>

<template>
  <form class="flex flex-wrap items-center gap-3" role="search" @submit.prevent="search">
    <select v-model="permit" aria-label="Produk" class="field !w-44">
      <option value="">Semua produk</option>
      <option v-for="p in permits" :key="p" :value="p">{{ p }}</option>
    </select>
    <select v-if="withType" v-model="type" aria-label="Jenis IRR" class="field !w-44">
      <option value="">Semua jenis</option>
      <option value="NEW">New</option>
      <option value="RENEWAL">Renewal</option>
    </select>
    <select v-model="status" :aria-label="optionLabel" class="field !w-44">
      <option value="">{{ optionAll }}</option>
      <option v-for="(label, s) in options || statuses" :key="s" :value="s">{{ label }}</option>
    </select>
    <select v-if="years" v-model="year" aria-label="Tahun" class="field !w-44">
      <option value="">Semua tahun</option>
      <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
    </select>
    <slot /> <!-- filter tambahan dari halaman -->
    <input v-model="text" type="search" aria-label="Kata kunci" placeholder="Cari nomor, produk, site..." class="field !w-56" />
    <button type="submit" class="btn-brand"><Search class="h-4 w-4" />Cari</button>
  </form>
</template>
