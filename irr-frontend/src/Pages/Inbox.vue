<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import DocFilter from '../Components/DocFilter.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ docs: Array });
// Filter yang sedang dipakai; disaring langsung di browser
const term = ref({ permit_id: '', status: '', q: '' });
// Ada filter aktif? untuk pesan daftar kosong
const filtering = computed(() => Object.values(term.value).some(Boolean));
const shown = computed(() => {
  const { permit_id, status, q } = term.value;
  const t = q.toLowerCase();
  return props.docs.filter((d) => (!permit_id || d.permit_id === permit_id) && (!status || d.status === status)
    && (!t || [d.document_no, d.permit_id, d.permit_desc, d.site_name, d.site_id].some((v) => (v || '').toLowerCase().includes(t))));
});
// Format tanggal Indonesia, mis. 03 Des 2026
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <h1 class="mb-1 text-2xl font-semibold">Antrean saya</h1>
  <p class="mb-4 text-sm text-mute">Dokumen yang menunggu tindakan Anda.</p>
  <div class="card mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 p-4">
    <DocFilter @search="(v) => (term = v)" />
    <span v-if="filtering" class="text-sm text-mute">{{ shown.length }} dari {{ docs.length }} dokumen</span>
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
        <tr v-if="!shown.length"><td colspan="6" class="px-4 py-10 text-center text-mute">{{ docs.length ? 'Tidak ada dokumen yang cocok dengan filter.' : 'Tidak ada dokumen yang menunggu Anda.' }}</td></tr>
      </tbody>
    </table>
  </div>
</template>
