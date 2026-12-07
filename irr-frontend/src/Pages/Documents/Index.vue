<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DocFilter from '../../Components/DocFilter.vue';

defineOptions({ layout: AppLayout });
defineProps({ docs: Object, filters: Object, years: Array });
// Filter diterapkan di server dan disimpan di URL
const apply = (v) => router.get('/documents', v, { preserveState: true, replace: true });
// Tombol "Buat IRR" hanya untuk Building Relation (INITIATOR)
const isBr = usePage().props.auth.user.role === 'INITIATOR';
// Format tanggal Indonesia, mis. 03 Des 2026
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <div class="mb-5 flex items-center justify-between">
    <h1 class="text-2xl font-semibold">Dokumen IRR</h1>
    <Link v-if="isBr" href="/documents/create" class="btn-brand">Buat IRR</Link>
  </div>

  <div class="card mb-4 p-4">
    <DocFilter :filters="filters" :years="years" deleted @search="apply" />
  </div>

  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <!-- Filter Terhapus: kolomnya sama dengan menu pengembalian dokumen di Admin -->
        <tr v-if="filters.status === 'DELETED'"><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Inisiator</th><th class="px-4 py-3">Dihapus</th></tr>
        <tr v-else><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Dibuat</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="hover:bg-paper">
          <td class="whitespace-nowrap px-4 py-3"><span v-if="d.deleted_at" class="font-mono font-medium text-mute">{{ d.document_no }}</span><Link v-else :href="`/documents/${d.id}`" class="font-mono font-medium hover:text-brand">{{ d.document_no }}</Link><span v-if="d.revised" class="ml-1 text-mute">(rev)</span></td>
          <td v-if="!d.deleted_at" class="px-4 py-3">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td class="px-4 py-3">{{ d.site?.site_name }}<div class="font-mono text-xs text-mute">{{ d.site_id }}</div></td>
          <td v-if="d.deleted_at" class="px-4 py-3">{{ d.creator?.name }}</td>
          <td v-else class="px-4 py-3"><StatusBadge :status="d.status" /></td>
          <td class="whitespace-nowrap px-4 py-3 text-mute">{{ date(d.deleted_at || d.created_at) }}</td>
        </tr>
        <tr v-if="!docs.data.length"><td :colspan="filters.status === 'DELETED' ? 4 : 5" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.<template v-if="isBr"> Klik Buat IRR untuk memulai.</template></td></tr>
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
