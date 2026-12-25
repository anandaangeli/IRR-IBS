<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, Plus } from 'lucide-vue-next';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import NavIcon from '../Components/NavIcon.vue';

defineOptions({ layout: AppLayout });
defineProps({ kpi: Object, queue: Array });

const user = computed(() => usePage().props.auth.user);
const isBr = computed(() => user.value.role === 'INITIATOR');
// Sapaan sesuai jam
const greet = (h = new Date().getHours()) => (h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam');

// Kartu ringkasan: [kunci kpi, label, keterangan, ikon, warna kotak ikon]
const stats = [
  ['mine', 'Menunggu tindakan saya', 'Perlu Anda proses sekarang', 'menunggu', 'bg-brand'],
  ['progress', 'Diproses pihak lain', 'Di verifikator atau approver', 'diproses', 'bg-blue-600'],
  ['approved', 'Disetujui', 'Sudah selesai approval', 'disetujui', 'bg-emerald-500'],
];
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
  <div class="lg:flex lg:min-h-full lg:flex-col">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-[28px] font-bold leading-9">{{ greet() }}, {{ user.salutation || 'Bapak/Ibu' }} {{ user.name.split(' ')[0] }}</h1>
        <p class="mt-2 text-[15px] text-mute">Berikut dokumen IRR yang perlu Anda tindak lanjuti hari ini.</p>
      </div>
      <Link v-if="isBr && user.can.includes('create')" href="/documents/create" class="btn-brand rounded-lg"><Plus class="h-4 w-4" />Buat IRR</Link>
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-3">
      <div v-for="[k, label, note, icon, color] in stats" :key="k" class="rounded-md border border-line bg-white p-4">
        <div class="flex items-center gap-2.5">
          <span class="flex h-8 w-8 items-center justify-center rounded-lg text-white" :class="color"><NavIcon :name="icon" class="h-[18px] w-[18px]" /></span>
          <span class="text-[11px] font-semibold uppercase tracking-wider text-mute">{{ label }}</span>
        </div>
        <p class="mt-3 font-mono text-[26px] font-medium leading-8">{{ String(kpi[k]).padStart(2, '0') }}</p>
        <p class="mt-1 text-xs text-mute">{{ note }}</p>
      </div>
    </div>

    <section class="flex flex-1 flex-col overflow-hidden rounded-md border border-line bg-white">
      <div class="flex items-center justify-between px-4 py-3">
        <div><h2 class="font-semibold">Menunggu tindakan Anda</h2><p class="mt-1 text-xs text-mute">{{ kpi.mine > queue.length ? `${queue.length} terbaru dari ${kpi.mine}` : kpi.mine }} dokumen</p></div>
        <Link href="/inbox" class="flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline">Lihat semua<ChevronRight class="h-3.5 w-3.5" /></Link>
      </div>

      <div v-if="queue.length" class="flex flex-1 flex-col overflow-x-auto">
        <table class="w-full text-left text-[13px] md:table-fixed">
          <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
            <tr class="[&>th]:whitespace-nowrap [&>th]:px-3 md:[&>th]:px-4 [&>th]:py-2.5"><th class="md:w-2/5">Dokumen</th><th class="hidden md:table-cell">Jenis</th><th class="hidden md:table-cell">Tanggal</th><th>Status</th><th class="w-10 md:w-14"></th></tr>
          </thead>
          <tbody class="divide-y divide-line">
            <tr v-for="d in queue" :key="d.id" class="cursor-pointer [&>td]:px-3 md:[&>td]:px-4 [&>td]:py-3 hover:bg-paper" @click="router.visit(`/documents/${d.id}`)">
              <td>
                <Link :href="`/documents/${d.id}`" class="font-mono" @click.stop>{{ d.document_no }}<span v-if="d.revised" class="text-mute"> (rev)</span></Link>
                <p class="mt-1 text-xs text-mute">{{ d.site_id }} · {{ d.site_name }}</p>
              </td>
              <td class="hidden md:table-cell">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
              <td class="hidden whitespace-nowrap text-mute md:table-cell">{{ date(d.updated_at) }}</td>
              <td><StatusBadge :status="d.status" /></td>
              <td class="text-mute"><ChevronRight class="h-4 w-4" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <!-- antrean kosong -->
      <div v-else class="flex flex-1 flex-col justify-center border-t border-line px-4 py-10 text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-paper text-mute"><NavIcon name="disetujui" class="h-6 w-6" /></span>
        <p class="mt-3 font-semibold">Tidak ada dokumen yang menunggu Anda</p>
        <p class="text-sm text-mute">Dokumen baru atau yang perlu direvisi akan muncul di sini.</p>
      </div>
    </section>
  </div>
</template>
