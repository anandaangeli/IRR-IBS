<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';

// Pakai kerangka halaman (menu samping) yang sama
defineOptions({ layout: AppLayout });
defineProps({ kpi: Object, queue: Array });

// Kartu ringkasan: [kunci di data kpi, label]
const stats = [
  ['active', 'Dokumen aktif'],
  ['verif', 'Menunggu verifikasi saya'],
  ['approval', 'Menunggu approval saya'],
  ['revision', 'Perlu revisi'],
  ['approved', 'Disetujui'],
];
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Dashboard</h1>
  <dl class="card mb-8 grid grid-cols-2 divide-line sm:grid-cols-5 sm:divide-x">
    <div v-for="[k, label] in stats" :key="k" class="p-4">
      <dd class="text-3xl font-semibold tabular-nums" :class="k === 'revision' && kpi[k] ? 'text-brand' : ''">{{ kpi[k] }}</dd>
      <dt class="mt-1 text-sm text-mute">{{ label }}</dt>
    </div>
  </dl>

  <section>
    <div class="mb-3 flex items-baseline justify-between"><h2 class="text-base font-semibold">Menunggu tindakan Anda</h2><Link href="/inbox" class="text-sm text-mute hover:text-brand">Lihat semua</Link></div>
    <div class="card divide-y divide-line">
      <Link v-for="d in queue" :key="d.id" :href="`/documents/${d.id}`" class="flex items-center gap-4 px-4 py-3 hover:bg-paper">
        <span class="w-52 font-mono text-sm font-medium">{{ d.document_no }}</span>
        <span class="flex-1 text-sm">{{ d.site_name }} <span class="text-mute">({{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }})</span></span>
        <StatusBadge :status="d.status" />
      </Link>
      <p v-if="!queue.length" class="px-4 py-8 text-center text-sm text-mute">Tidak ada dokumen yang menunggu Anda.</p>
    </div>
  </section>
</template>
