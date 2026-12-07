<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import SearchBar from '../Components/SearchBar.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ docs: Array });
// Kata kunci dan kolom yang sedang dipakai (diisi saat Cari ditekan)
const term = ref({ q: '', by: '' });
const searchBy = [['no', 'Nomor dokumen'], ['product', 'Produk'], ['site', 'Site']];
const columns = { no: ['document_no'], product: ['permit_desc'], site: ['site_name', 'site_id'] };
const shown = computed(() => {
  const t = term.value.q.toLowerCase();
  const keys = columns[term.value.by] || Object.values(columns).flat();
  return t ? props.docs.filter((d) => keys.some((k) => (d[k] || '').toLowerCase().includes(t))) : props.docs;
});
// Format tanggal Indonesia, mis. 03 Des 2026
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <h1 class="mb-1 text-2xl font-semibold">Antrean saya</h1>
  <p class="mb-4 text-sm text-mute">Dokumen yang menunggu tindakan Anda.</p>
  <div class="card mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 p-4">
    <SearchBar :options="searchBy" @search="(v) => (term = v)" />
    <span v-if="term.q" class="text-sm text-mute">{{ shown.length }} dari {{ docs.length }} dokumen</span>
  </div>
  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Terakhir diubah</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in shown" :key="d.id" class="hover:bg-paper">
          <td class="px-4 py-3"><Link :href="`/documents/${d.id}`" class="font-mono font-medium hover:text-brand">{{ d.document_no }}</Link><span v-if="d.revised" class="ml-1 text-mute">(rev)</span></td>
          <td class="px-4 py-3">{{ d.permit_desc || '-' }}</td>
          <td class="px-4 py-3">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td class="px-4 py-3">{{ d.site_name }} <span class="text-mute">{{ d.site_id }}</span></td>
          <td class="px-4 py-3"><StatusBadge :status="d.status" /></td>
          <td class="px-4 py-3 text-mute">{{ date(d.updated_at) }}</td>
        </tr>
        <tr v-if="!shown.length"><td colspan="6" class="px-4 py-10 text-center text-mute">{{ docs.length ? 'Tidak ada dokumen yang cocok dengan pencarian.' : 'Tidak ada dokumen yang menunggu Anda.' }}</td></tr>
      </tbody>
    </table>
  </div>
</template>
