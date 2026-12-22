<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { Plus, User } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DocFilter from '../../Components/DocFilter.vue';
import Pager from '../../Components/Pager.vue';
import DocActions from '../../Components/DocActions.vue';

defineOptions({ layout: AppLayout });
defineProps({ docs: Object, filters: Object, years: Array });
// Filter diterapkan di server dan disimpan di URL
const apply = (v) => router.get('/documents', v, { preserveState: true, replace: true });
const isBr = usePage().props.auth.user.can.includes('create'); // sesuai hak akses peran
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
    <table class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-3 md:[&>th]:px-4 [&>th]:py-3">
          <th>Dokumen</th><th class="hidden md:table-cell">Produk</th><th class="hidden w-24 md:table-cell">Jenis</th><th class="md:w-40">Status</th><th class="hidden w-32 xl:table-cell">Dibuat</th><th class="text-right md:w-32">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="cursor-pointer [&>td]:px-3 md:[&>td]:px-4 [&>td]:py-3 hover:bg-paper" @click="open(d)">
          <td>
            <span class="font-mono font-medium">{{ d.document_no }}</span><span v-if="d.revised" class="text-mute"> (rev)</span>
            <p class="text-xs text-mute">{{ d.site_id }} · {{ d.site?.site_name }}</p>
          </td>
          <td class="hidden md:table-cell">{{ d.permit?.permit_desc || '-' }}</td>
          <td class="hidden md:table-cell">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td>
            <StatusBadge :status="d.status" />
            <!-- posisi dokumen: siapa yang sedang ditunggu -->
            <p v-if="d.waiting?.length" class="mt-1.5 flex max-w-[10rem] items-center gap-1 text-xs text-mute" :title="d.waiting.join(', ')">
              <User class="h-3 w-3 shrink-0" /><span class="truncate">{{ d.waiting.join(', ') }}</span>
            </p>
          </td>
          <td class="hidden whitespace-nowrap text-mute xl:table-cell">{{ date(d.created_at) }}</td>
          <td class="text-right"><DocActions :doc="d" /></td>
        </tr>
        <tr v-if="!docs.data.length"><td colspan="6" class="px-4 py-10 text-center text-mute">Tidak ada dokumen yang cocok.<template v-if="isBr"> Klik Buat IRR untuk memulai.</template></td></tr>
      </tbody>
    </table>
  </div>
  <Pager :page="docs" />
</template>
