<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DocFilter from '../../Components/DocFilter.vue';
import ReportTabs from '../../Components/ReportTabs.vue';
import Pager from '../../Components/Pager.vue';

defineOptions({ layout: AppLayout });
const isAdmin = computed(() => usePage().props.auth.user.role === 'ADMIN');
const props = defineProps({ rows: Object, levels: Number, filters: Object, permits: Array });

// Filter dikirim ke server dan disimpan di URL
const apply = (v) => router.get('/reports/timeline', v, { preserveState: true, replace: true });
// Link Excel ikut filter yang aktif
const exportUrl = computed(() => '/reports/timeline/export?' + new URLSearchParams(Object.fromEntries(Object.entries(props.filters).filter(([, v]) => v))));

// Kolom tahap + satu kolom per level approval
const cols = computed(() => ['Dibuat', 'Submit BR', 'Submit Verif 1', 'Submit Verif 2', ...Array.from({ length: props.levels }, (_, i) => `Approval ${i + 1}`)]);
const day = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
const hour = (iso) => new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
// Detik jadi teks singkat: menit, jam, atau hari + jam
const dur = (s) => {
  if (s === null || s === undefined) return '';
  if (s < 3600) return `${Math.max(1, Math.round(s / 60))} mnt`;
  if (s < 86400) return `${Math.round(s / 3600)} jam`;
  const d = Math.floor(s / 86400), h = Math.round((s % 86400) / 3600);
  return h ? `${d} hr ${h} jam` : `${d} hr`;
};
</script>

<template>
  <ReportTabs />
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Laporan</p>
      <h1 class="mt-1 text-[28px] font-bold leading-9">Timeline dokumen IRR</h1>
      <p class="mt-1 text-sm text-mute">Tanggal tiap tahap dari dokumen dibuat sampai disetujui, beserta lama prosesnya.</p>
    </div>
    <a :href="exportUrl" class="btn-ghost rounded-lg"><Download class="h-4 w-4" />Export Excel</a>
  </div>

  <div class="mb-5 rounded-2xl bg-paper p-3">
    <DocFilter :filters="filters" :permits="permits" with-type @search="apply" />
  </div>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-3">
          <th class="sticky left-0 w-[240px] min-w-[240px] bg-blue-100">Dokumen</th><th v-for="c in cols" :key="c" class="min-w-[120px]">{{ c }}</th><th class="min-w-[110px]">Total</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line">
        <!-- kolom Dokumen tetap terlihat saat tabel digeser -->
        <tr v-for="r in rows.data" :key="r.id" class="group align-top [&>td]:px-4 [&>td]:py-3 hover:bg-paper">
          <td class="sticky left-0 bg-white group-hover:bg-paper">
            <Link v-if="!isAdmin" :href="`/documents/${r.id}`" class="font-mono hover:text-brand">{{ r.document_no }}</Link>
            <span v-else class="font-mono">{{ r.document_no }}</span>
            <p class="text-xs text-mute">{{ r.site_name }} · {{ r.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</p>
            <div class="mt-1.5"><StatusBadge :status="r.status" /></div>
          </td>
          <td v-for="(p, i) in r.points" :key="i" class="whitespace-nowrap tabular-nums">
            <template v-if="p">
              <div>{{ day(p) }} <span class="text-mute">{{ hour(p) }}</span></div>
              <div v-if="r.durations[i] !== null && i > 0" class="text-xs text-mute">+{{ dur(r.durations[i]) }}</div>
            </template>
            <span v-else class="text-line">—</span>
          </td>
          <td class="whitespace-nowrap tabular-nums">
            <div class="font-medium">{{ dur(r.total) }}</div>
            <div class="flex items-center gap-1.5 text-xs text-mute"><span class="h-1.5 w-1.5 rounded-full" :class="r.done ? 'bg-emerald-500' : 'bg-blue-500'" />{{ r.done ? 'selesai' : 'berjalan' }}</div>
          </td>
        </tr>
        <tr v-if="!rows.data.length"><td :colspan="cols.length + 2" class="px-4 py-12 text-center text-mute">Tidak ada dokumen yang cocok.</td></tr>
      </tbody>
    </table>
  </div>
  <p class="mt-3 text-xs text-mute">Angka +x di bawah tanggal adalah lama proses dari tahap sebelumnya yang sudah terisi.</p>
  <Pager :page="rows" />
</template>
