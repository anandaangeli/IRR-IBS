<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import SearchBar from '../../Components/SearchBar.vue';

defineOptions({ layout: AppLayout });
// Tombol export Excel hanya untuk Admin
const isAdmin = computed(() => usePage().props.auth.user.role === 'ADMIN');
const props = defineProps({ rows: Object, levels: Number, filters: Object, permits: Array });

// Filter laporan; berubah => ambil ulang data (dengan jeda 300 ms)
const searchBy = [['no', 'Nomor dokumen'], ['product', 'Produk'], ['site', 'Site']];
const f = reactive({ q: '', by: '', status: '', permit_id: '', type: '', ...props.filters });
let t;
watch(f, () => { clearTimeout(t); t = setTimeout(() => router.get('/reports/timeline', f, { preserveState: true, replace: true }), 300); });
// Alamat unduh Excel yang membawa filter yang sedang aktif
const exportUrl = computed(() => '/reports/timeline/export?' + new URLSearchParams(Object.fromEntries(Object.entries(f).filter(([, v]) => v))));

// Judul kolom tahap: tetap + satu kolom per level approval
const cols = computed(() => ['Dibuat', 'Submit BR', 'Submit Verif 1', 'Submit Verif 2', ...Array.from({ length: props.levels }, (_, i) => `Approval ${i + 1}`)]);
// Tanggal dan jam singkat untuk sel tabel
const day = (iso) => new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
const hour = (iso) => new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
// Ubah detik jadi teks singkat: menit, jam, atau hari+jam
const dur = (s) => {
  if (s === null || s === undefined) return '';
  if (s < 3600) return `${Math.max(1, Math.round(s / 60))} mnt`;
  if (s < 86400) return `${Math.round(s / 3600)} jam`;
  const d = Math.floor(s / 86400), h = Math.round((s % 86400) / 3600);
  return h ? `${d} hr ${h} jam` : `${d} hr`;
};
// Kode status => label
const statuses = { DRAFT: 'Draft', VERIF_1: 'Verifikasi 1', VERIF_2: 'Verifikasi 2', PRE_APPROVED_PARAF: 'Siap dikirim', IN_APPROVAL: 'Dalam approval', APPROVED: 'Disetujui', REVISION_REQUIRED: 'Perlu revisi' };
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Laporan</h1>
  <div class="card mb-4 flex flex-wrap items-end gap-x-6 gap-y-3 p-4">
    <SearchBar :q="f.q" :by="f.by" :options="searchBy" @search="(v) => Object.assign(f, v)" />
    <div class="flex flex-wrap items-end gap-3 border-l border-line pl-6 max-sm:border-0 max-sm:pl-0">
      <label class="block text-xs font-medium text-mute">Produk
        <select v-model="f.permit_id" class="field mt-1 !w-36"><option value="">Semua produk</option><option v-for="p in permits" :key="p" :value="p">{{ p }}</option></select>
      </label>
      <label class="block text-xs font-medium text-mute">Jenis IRR
        <select v-model="f.type" class="field mt-1 !w-40"><option value="">Semua jenis</option><option value="NEW">New</option><option value="RENEWAL">Renewal</option></select>
      </label>
      <label class="block text-xs font-medium text-mute">Status
        <select v-model="f.status" class="field mt-1 !w-44"><option value="">Semua status</option><option v-for="(l, s) in statuses" :key="s" :value="s">{{ l }}</option></select>
      </label>
    </div>
    <a :href="exportUrl" class="btn-ghost ml-auto"><Download class="h-4 w-4" />Export Excel</a>
  </div>

  <div class="card overflow-x-auto">
    <table class="w-full min-w-[1100px] text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Dokumen</th><th v-for="c in cols" :key="c" class="whitespace-nowrap px-3 py-3">{{ c }}</th><th class="px-3 py-3">Total</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="r in rows.data" :key="r.id" class="align-top hover:bg-paper">
          <td class="px-4 py-3">
            <Link v-if="!isAdmin" :href="`/documents/${r.id}`" class="font-mono font-medium hover:text-brand">{{ r.document_no }}</Link><span v-else class="font-mono">{{ r.document_no }}</span>
            <div class="text-xs text-mute">{{ r.site_name }}, {{ r.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</div>
            <div class="mt-1"><StatusBadge :status="r.status" /></div>
          </td>
          <td v-for="(p, i) in r.points" :key="i" class="px-3 py-3 tabular-nums">
            <template v-if="p"><div>{{ day(p) }} <span class="text-mute">{{ hour(p) }}</span></div><div v-if="r.durations[i] !== null && i > 0" class="text-xs text-mute">+{{ dur(r.durations[i]) }}</div></template>
            <span v-else class="text-line">-</span>
          </td>
          <td class="px-3 py-3 tabular-nums"><div class="font-medium">{{ dur(r.total) }}</div><div class="text-xs text-mute">{{ r.done ? 'selesai' : 'berjalan' }}</div></td>
        </tr>
        <tr v-if="!rows.data.length"><td :colspan="cols.length + 2" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.</td></tr>
      </tbody>
    </table>
  </div>
  <p class="mt-3 text-xs text-mute">Angka +x di bawah tanggal adalah lead time dari tahap sebelumnya yang sudah terisi.</p>
  <div v-if="rows.last_page > 1" class="mt-4 flex flex-wrap gap-1.5">
    <Link v-for="l in rows.links" :key="l.label" :href="l.url || ''" class="rounded px-3 py-1 text-sm" :class="l.active ? 'bg-ink text-white' : 'border border-line bg-white'" preserve-scroll><span v-html="l.label" /></Link>
  </div>
</template>
