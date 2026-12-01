<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';

defineOptions({ layout: AppLayout });
defineProps({ docs: Array });
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <h1 class="mb-1 text-2xl font-semibold">Antrean saya</h1>
  <p class="mb-5 text-sm text-mute">Dokumen yang menunggu tindakan Anda.</p>
  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Terakhir diubah</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs" :key="d.id" class="hover:bg-paper">
          <td class="px-4 py-3"><Link :href="`/documents/${d.id}`" class="font-mono font-medium hover:text-brand">{{ d.document_no }}</Link></td>
          <td class="px-4 py-3">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td class="px-4 py-3">{{ d.site_name }} <span class="text-mute">{{ d.site_id }}</span></td>
          <td class="px-4 py-3"><StatusBadge :status="d.status" /></td>
          <td class="px-4 py-3 text-mute">{{ date(d.updated_at) }}</td>
        </tr>
        <tr v-if="!docs.length"><td colspan="5" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang menunggu Anda.</td></tr>
      </tbody>
    </table>
  </div>
</template>
