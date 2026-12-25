<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { AlertCircle, ChevronRight } from 'lucide-vue-next';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import NavIcon from '../Components/NavIcon.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ kpi: Object, stuck: Array, issues: Array });

const user = computed(() => usePage().props.auth.user);
// Sapaan sesuai jam
const greet = (h = new Date().getHours()) => (h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam');

// Di bawah sehari ditulis jam supaya tidak jadi "0 hari"
const lama = (d) => (d === null ? '-' : d < 1 ? `${Math.max(1, Math.round(d * 24))} jam` : `${d.toLocaleString('id-ID', { maximumFractionDigits: 1 })} hari`);

// Kartu ringkasan: [label, nilai, keterangan, ikon, warna kotak ikon]
const stats = computed(() => [
  ['Sedang berjalan', props.kpi.running, 'Menunggu verifikasi atau approval', 'diproses', 'bg-blue-600'],
  ['Perlu revisi', props.kpi.revision, 'Ditolak, belum dikirim ulang', 'menunggu', 'bg-brand'],
  ['Disetujui bulan ini', props.kpi.approved, 'Selesai di bulan berjalan', 'disetujui', 'bg-emerald-500'],
  ['Rata-rata lama', lama(props.kpi.days), 'Dari dibuat sampai disetujui', 'alur', 'bg-slate-500'],
]);
</script>

<template>
  <div class="mb-5">
    <h1 class="text-[28px] font-bold leading-9">{{ greet() }}, {{ user.salutation || '' }} {{ user.name.split(' ')[0] }}</h1>
    <p class="mt-2 text-[15px] text-mute">Ringkasan semua dokumen IRR dan hal yang perlu Admin cek.</p>
  </div>

  <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div v-for="[label, value, note, icon, color] in stats" :key="label" class="rounded-md border border-line bg-white p-4">
      <div class="flex items-center gap-2.5">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg text-white" :class="color"><NavIcon :name="icon" class="h-[18px] w-[18px]" /></span>
        <span class="text-[11px] font-semibold uppercase tracking-wider text-mute">{{ label }}</span>
      </div>
      <p class="mt-3 font-mono text-[26px] font-medium leading-8">{{ value }}</p>
      <p class="mt-1 text-xs text-mute">{{ note }}</p>
    </div>
  </div>

  <!-- hanya muncul kalau ada masalah -->
  <section v-if="issues.length" class="mb-5 overflow-hidden rounded-md border border-amber-300 bg-amber-50">
    <h2 class="flex items-center gap-2 px-4 py-3 font-semibold"><AlertCircle class="h-[18px] w-[18px] text-amber-600" />Perlu dicek ({{ issues.length }})</h2>
    <ul class="max-h-56 divide-y divide-amber-200 overflow-y-auto border-t border-amber-200">
      <li v-for="([title, note, href], i) in issues" :key="i">
        <Link :href="href" class="flex items-center gap-3 px-4 py-2.5 text-[13px] hover:bg-amber-100">
          <span class="flex-1"><span class="font-medium">{{ title }}</span><span class="block text-xs text-mute">{{ note }}</span></span>
          <ChevronRight class="h-4 w-4 text-mute" />
        </Link>
      </li>
    </ul>
  </section>

  <section class="overflow-hidden rounded-md border border-line bg-white">
    <div class="flex items-center justify-between px-4 py-3">
      <div><h2 class="font-semibold">Paling lama menunggu</h2><p class="mt-1 text-xs text-mute">5 dokumen yang paling lama tidak bergerak.</p></div>
      <Link href="/reports/timeline" class="flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline">Lihat laporan<ChevronRight class="h-3.5 w-3.5" /></Link>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[700px] table-fixed text-left text-[13px]">
        <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
          <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-2.5"><th class="w-[32%]">Dokumen</th><th class="w-[18%]">Status</th><th>Menunggu</th><th class="w-[16%]">Sudah</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
          <tr v-for="d in stuck" :key="d.id" class="[&>td]:px-4 [&>td]:py-3">
            <td><span class="font-mono">{{ d.document_no }}</span><p class="mt-1 text-xs text-mute">{{ d.site_id }} · {{ d.site_name }}</p></td>
            <td><StatusBadge :status="d.status" /></td>
            <td>{{ d.waiting.join(', ') || '-' }}</td>
            <td class="tabular-nums">{{ d.days ? `${d.days} hari` : 'hari ini' }}</td>
          </tr>
          <tr v-if="!stuck.length"><td colspan="4" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang sedang menunggu.</td></tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
