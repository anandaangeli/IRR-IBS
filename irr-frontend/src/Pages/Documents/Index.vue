<script setup>
import { ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ docs: Object, filters: Object });
// Filter produk dan status; diterapkan saat tombol Cari ditekan, dipulihkan dari URL
const permit = ref(props.filters.permit_id || '');
const status = ref(props.filters.status || '');
const apply = () => router.get('/documents', { permit_id: permit.value, status: status.value }, { preserveState: true, replace: true });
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

  <form class="card mb-4 flex flex-wrap items-end gap-3 p-4" @submit.prevent="apply">
    <select v-model="permit" aria-label="Produk" class="field !w-40">
        <option value="">Semua produk</option>
        <option v-for="p in ['CMP', 'IBC', 'OPN']" :key="p" :value="p">{{ p }}</option>
    </select>
    <select v-model="status" aria-label="Status" class="field !w-48">
        <option value="">Semua status</option>
        <option v-for="(label, s) in statuses" :key="s" :value="s">{{ label }}</option>
        <option v-if="isBr" value="DELETED">Terhapus (draft saya)</option>
    </select>
    <button type="submit" class="btn-brand"><Search class="h-4 w-4" />Cari</button>
  </form>

  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Dibuat</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="hover:bg-paper">
          <td class="whitespace-nowrap px-4 py-3"><span v-if="d.deleted_at" class="font-mono font-medium text-mute">{{ d.document_no }}</span><Link v-else :href="`/documents/${d.id}`" class="font-mono font-medium hover:text-brand">{{ d.document_no }}</Link><span v-if="d.revised" class="ml-1 text-mute">(rev)</span></td>
          <td class="px-4 py-3">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td class="px-4 py-3">{{ d.site?.site_name }}<div class="font-mono text-xs text-mute">{{ d.site_id }}</div></td>
          <td class="px-4 py-3"><StatusBadge :status="d.deleted_at ? 'DELETED' : d.status" /></td>
          <td class="whitespace-nowrap px-4 py-3 text-mute">{{ date(d.created_at) }}</td>
        </tr>
        <tr v-if="!docs.data.length"><td colspan="5" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.<template v-if="isBr"> Klik Buat IRR untuk memulai.</template></td></tr>
      </tbody>
    </table>
  </div>

  <div v-if="docs.total" class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
    <p class="text-mute">Menampilkan {{ docs.from }}–{{ docs.to }} dari {{ docs.total }} dokumen</p>
    <nav v-if="docs.last_page > 1" aria-label="Halaman" class="flex flex-wrap gap-1.5">
      <!-- Tautan tanpa url (ujung daftar, "...") dirender sebagai teks agar tidak bisa diklik -->
      <component :is="l.url ? Link : 'span'" v-for="(l, i) in docs.links" :key="i" :href="l.url || undefined" :aria-current="l.active ? 'page' : undefined"
        class="rounded px-3 py-1.5" :class="[l.active ? 'bg-ink text-white' : 'border border-line bg-white', l.url ? 'hover:border-brand' : 'cursor-default text-mute opacity-50']">
        {{ i === 0 ? 'Sebelumnya' : i === docs.links.length - 1 ? 'Berikutnya' : l.label }}
      </component>
    </nav>
  </div>
</template>
