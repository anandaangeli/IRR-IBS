<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, Plus } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DocFilter from '../../Components/DocFilter.vue';
import Pager from '../../Components/Pager.vue';

defineOptions({ layout: AppLayout });
defineProps({ docs: Object, filters: Object, years: Array });
// Filter diterapkan di server dan disimpan di URL
const apply = (v) => router.get('/documents', v, { preserveState: true, replace: true });
const isBr = usePage().props.auth.user.role === 'INITIATOR'; // hanya BR yang bisa buat IRR
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
const open = (d) => router.visit(`/documents/${d.id}`);
</script>

<template>
  <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Utama</p>
      <h1 class="mt-0.5 text-2xl font-bold">Dokumen IRR</h1>
      <p class="text-sm text-mute">Semua dokumen yang melibatkan kamu.</p>
    </div>
    <Link v-if="isBr" href="/documents/create" class="btn-brand rounded-lg"><Plus class="h-4 w-4" />Buat IRR</Link>
  </div>

  <div class="mb-4 rounded-lg bg-paper p-3">
    <DocFilter :filters="filters" :years="years" @search="apply" />
  </div>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full min-w-[720px] text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-2.5"><th>Dokumen</th><th class="w-28">Jenis</th><th class="w-40">Status</th><th class="w-32">Dibuat</th><th class="w-10"></th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="cursor-pointer [&>td]:px-4 [&>td]:py-2.5 hover:bg-paper" @click="open(d)">
          <td>
            <Link :href="`/documents/${d.id}`" class="font-mono" @click.stop>{{ d.document_no }}<span v-if="d.revised" class="text-mute"> (rev)</span></Link>
            <p class="text-xs text-mute">{{ d.site_id }} · {{ d.site?.site_name }}</p>
          </td>
          <td>{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td><StatusBadge :status="d.status" /></td>
          <td class="whitespace-nowrap text-mute">{{ date(d.created_at) }}</td>
          <td class="text-mute"><ChevronRight class="h-4 w-4" /></td>
        </tr>
        <tr v-if="!docs.data.length"><td colspan="5" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.<template v-if="isBr"> Klik Buat IRR untuk memulai.</template></td></tr>
      </tbody>
    </table>
  </div>
  <Pager :page="docs" />
</template>
