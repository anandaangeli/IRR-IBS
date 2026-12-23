<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import DocFilter from '../Components/DocFilter.vue';
import NavIcon from '../Components/NavIcon.vue';
import DocActions from '../Components/DocActions.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ docs: Array });

// Filter disaring langsung di browser
const term = ref({ permit_id: '', status: '', q: '' });
const filtering = computed(() => Object.values(term.value).some(Boolean));
const shown = computed(() => {
  const { permit_id, status, q } = term.value;
  const t = q.toLowerCase();
  return props.docs.filter((d) => (!permit_id || d.permit_id === permit_id) && (!status || d.status === status)
    && (!t || [d.document_no, d.permit_id, d.permit_desc, d.site_name, d.site_id].some((v) => (v || '').toLowerCase().includes(t))));
});
const date = (d) => new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
const open = (d) => router.visit(`/documents/${d.id}`);
</script>

<template>
  <div class="mb-5">
    <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Utama</p>
    <h1 class="mt-0.5 text-2xl font-bold">Antrean saya</h1>
    <p class="text-sm text-mute">Dokumen yang menunggu tindakan Anda.</p>
  </div>

  <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg bg-paper p-3">
    <DocFilter @search="(v) => (term = v)" />
    <span v-if="filtering" class="text-xs text-mute">{{ shown.length }} dari {{ docs.length }} dokumen</span>
  </div>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table v-if="shown.length" class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-3 md:[&>th]:px-4 [&>th]:py-3"><th>Dokumen</th><th class="hidden md:table-cell">Produk</th><th class="hidden w-24 md:table-cell">Jenis</th><th class="md:w-40">Status</th><th class="hidden w-32 xl:table-cell">Diubah</th><th class="text-right md:w-32">Aksi</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in shown" :key="d.id" class="cursor-pointer [&>td]:px-3 md:[&>td]:px-4 [&>td]:py-3 hover:bg-paper" @click="open(d)">
          <td>
            <Link :href="`/documents/${d.id}`" class="font-mono" @click.stop>{{ d.document_no }}<span v-if="d.revised" class="text-mute"> (rev)</span></Link>
            <p class="text-xs text-mute">{{ d.site_id }} · {{ d.site_name }}</p>
          </td>
          <!-- produk cukup kodenya; nama lengkap muncul saat disorot -->
          <td class="hidden md:table-cell" :title="d.permit_desc">{{ d.permit_id || '-' }}</td>
          <td class="hidden md:table-cell">{{ d.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</td>
          <td><StatusBadge :status="d.status" /></td>
          <td class="hidden whitespace-nowrap text-mute xl:table-cell">{{ date(d.updated_at) }}</td>
          <td class="text-right"><DocActions :doc="d" from="inbox" /></td>
        </tr>
      </tbody>
    </table>
    <!-- kosong -->
    <div v-else class="px-4 py-10 text-center">
      <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-paper text-mute"><NavIcon name="disetujui" class="h-6 w-6" /></span>
      <p class="mt-3 font-semibold">{{ docs.length ? 'Tidak ada dokumen yang cocok dengan filter' : 'Tidak ada dokumen yang menunggu Anda' }}</p>
      <p class="mt-1 text-sm text-mute">{{ docs.length ? 'Coba ubah atau kosongkan filternya.' : 'Dokumen baru atau yang perlu direvisi akan muncul di sini.' }}</p>
    </div>
  </div>
</template>
