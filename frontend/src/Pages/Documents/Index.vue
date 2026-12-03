<script setup>
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ docs: Object, filters: Object });
// Filter pencarian, jenis, dan status; dipulihkan dari URL saat halaman dibuka lagi
const q = ref(props.filters.q || '');
const status = ref(props.filters.status || '');
const type = ref(props.filters.type || '');
let t;
watch([q, status, type], () => {
  clearTimeout(t);
  t = setTimeout(() => router.get('/documents', { q: q.value, status: status.value, type: type.value }, { preserveState: true, replace: true }), 300);
});
// Tombol "Buat IRR" hanya untuk Building Relation (INITIATOR)
const isBr = usePage().props.auth.user.role === 'INITIATOR';
// Kode status => label untuk dropdown filter
const statuses = { DRAFT: 'Draft', VERIF_1: 'Verifikasi 1', VERIF_2: 'Verifikasi 2', PRE_APPROVED_PARAF: 'Siap dikirim', IN_APPROVAL: 'Dalam approval', APPROVED: 'Disetujui', REVISION_REQUIRED: 'Perlu revisi' };
// Format tanggal Indonesia, mis. 03 Des 2026
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <div class="mb-5 flex items-center justify-between">
    <h1 class="text-2xl font-semibold">Dokumen IRR</h1>
    <Link v-if="isBr" href="/documents/create" class="btn-brand">Buat IRR</Link>
  </div>

  <div class="mb-4 flex flex-wrap gap-3">
    <input v-model="q" aria-label="Cari" placeholder="Cari nomor dokumen atau Site ID" class="field !w-72" />
    <select v-model="type" aria-label="Jenis IRR" class="field !w-44">
      <option value="">Semua jenis</option>
      <option value="NEW">New</option>
      <option value="RENEWAL">Renewal</option>
    </select>
    <select v-model="status" aria-label="Status" class="field !w-48">
      <option value="">Semua status</option>
      <option v-for="(label, s) in statuses" :key="s" :value="s">{{ label }}</option>
    </select>
  </div>

  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Inisiator</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Dibuat</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="hover:bg-paper">
          <td class="px-4 py-3"><Link :href="`/documents/${d.id}`" class="font-mono font-medium hover:text-brand">{{ d.document_no }}</Link></td>
          <td class="px-4 py-3">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td class="px-4 py-3">{{ d.site?.site_name }} <span class="text-mute">{{ d.site_id }}</span></td>
          <td class="px-4 py-3">{{ d.creator?.name }}</td>
          <td class="px-4 py-3"><StatusBadge :status="d.status" /></td>
          <td class="px-4 py-3 text-mute">{{ date(d.created_at) }}</td>
        </tr>
        <tr v-if="!docs.data.length"><td colspan="6" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.<template v-if="isBr"> Klik Buat IRR untuk memulai.</template></td></tr>
      </tbody>
    </table>
  </div>

  <div v-if="docs.last_page > 1" class="mt-4 flex flex-wrap gap-1.5">
    <Link v-for="l in docs.links" :key="l.label" :href="l.url || ''" class="rounded px-3 py-1 text-sm" :class="l.active ? 'bg-ink text-white' : 'border border-line bg-white'" preserve-scroll><span v-html="l.label" /></Link>
  </div>
</template>
