<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import DocFilter from '../../Components/DocFilter.vue';
import ReportTabs from '../../Components/ReportTabs.vue';
import Pager from '../../Components/Pager.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ rows: Object, filters: Object, permits: Array });

// Pilihan dropdown keputusan (kode => label, sama dengan label di tabel)
const decisions = { SUBMIT: 'Dikirim', APPROVE: 'Disetujui', REJECT: 'Ditolak', RESUBMIT: 'Dikirim ulang' };
// Rentang tanggal keputusan
const from = ref(props.filters.from || '');
const to = ref(props.filters.to || '');
// Filter dikirim ke server dan disimpan di URL; tanggal digabung dengan filter lain
const apply = (v) => router.get('/admin/history', { ...v, from: from.value, to: to.value }, { preserveState: true, replace: true });
// Link unduhan ikut filter yang aktif
const query = computed(() => '?' + new URLSearchParams(Object.fromEntries(Object.entries(props.filters).filter(([, v]) => v))));

const fmt = (iso) => new Date(iso).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
  <ReportTabs />
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Laporan</p>
      <h1 class="mt-1 text-[28px] font-bold leading-9">Riwayat dokumen IRR</h1>
      <p class="mt-1 text-sm text-mute">Setiap pengiriman, persetujuan, dan penolakan beserta alasannya.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a :href="'/admin/history/zip' + query" class="btn-brand rounded-lg"><Download class="h-4 w-4" />Unduh ZIP + lampiran</a>
    </div>
  </div>

  <div class="mb-5 space-y-3 rounded-lg bg-paper p-3">
    <DocFilter :filters="filters" :permits="permits" with-type :options="decisions" option-key="action" option-label="Keputusan" option-all="Semua keputusan" @search="apply" />
    <div class="flex flex-wrap items-center gap-3 text-sm text-mute">
      <label class="flex items-center gap-2">Dari <input v-model="from" type="date" class="field !w-44" @change="apply(filters)" /></label>
      <label class="flex items-center gap-2">Sampai <input v-model="to" type="date" class="field !w-44" @change="apply(filters)" /></label>
    </div>
  </div>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-3">
          <th>Waktu</th><th>Dokumen</th><th>Oleh</th><th>Tahap</th><th>Keputusan</th><th class="min-w-[200px]">Alasan / catatan</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="r in rows.data" :key="r.id" class="align-top [&>td]:px-4 [&>td]:py-3 hover:bg-paper">
          <td class="whitespace-nowrap tabular-nums text-mute">{{ fmt(r.acted_at) }}</td>
          <td class="whitespace-nowrap">
            <span class="font-mono">{{ r.document_no }}</span>
            <p class="text-xs text-mute">{{ r.site_name }} · {{ r.permit }} · {{ r.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</p>
          </td>
          <td>{{ r.user }}</td>
          <td class="whitespace-nowrap">{{ r.stage }}</td>
          <td class="whitespace-nowrap"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="{ Ditolak: 'bg-brand-soft text-brand-dark', Disetujui: 'bg-emerald-50 text-emerald-800' }[r.action] || 'bg-slate-100 text-slate-700'">{{ r.action }}</span></td>
          <td>{{ r.reason || '-' }}</td>
        </tr>
        <tr v-if="!rows.data.length"><td colspan="6" class="px-4 py-12 text-center text-mute">Tidak ada riwayat yang cocok.</td></tr>
      </tbody>
    </table>
  </div>
  <Pager :page="rows" unit="baris" />
</template>
