<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { RotateCcw } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import Pager from '../../Components/Pager.vue';
import ConfirmDelete from '../../Components/ConfirmDelete.vue';

// Draft yang sudah dihapus; hanya Admin yang bisa mengembalikan
defineOptions({ layout: AppLayout });
defineProps({ docs: Object });
const isAdmin = computed(() => usePage().props.auth.user.role === 'ADMIN');

const busy = ref(false); // cegah klik ganda
const restoring = ref(null); // dokumen yang mau dikembalikan
function restore() {
  router.post(`/admin/trash/${restoring.value.id}/restore`, {}, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
  restoring.value = null;
}
const date = (d) => new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
  <div class="mb-5">
    <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Sampah</p>
    <h1 class="mt-0.5 text-2xl font-bold">Dokumen terhapus</h1>
    <p class="text-sm text-mute">Draft yang dihapus pembuatnya. {{ isAdmin ? 'Setelah dikembalikan, dokumen muncul lagi sebagai Draft.' : 'Untuk mengembalikan dokumen, hubungi admin.' }}</p>
  </div>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-2.5"><th>Nomor dokumen</th><th>Site</th><th>Inisiator</th><th>Dihapus</th><th v-if="isAdmin" class="w-20 text-right">Aksi</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id" class="[&>td]:px-4 [&>td]:py-2.5 hover:bg-paper">
          <td class="whitespace-nowrap font-mono">{{ d.document_no }}</td>
          <td>{{ d.site?.site_name || d.site_id }}</td>
          <td>{{ d.creator?.name || '-' }}</td>
          <td class="whitespace-nowrap text-mute">{{ date(d.deleted_at) }}</td>
          <td v-if="isAdmin" class="text-right">
            <button class="icon-btn hover:border-blue-600 hover:text-blue-600 disabled:opacity-50" title="Kembalikan" :aria-label="`Kembalikan ${d.document_no}`" :disabled="busy" @click="restoring = d"><RotateCcw class="h-4 w-4" /></button>
          </td>
        </tr>
        <tr v-if="!docs.data.length"><td :colspan="isAdmin ? 5 : 4" class="px-4 py-10 text-center text-mute">Tidak ada dokumen terhapus.</td></tr>
      </tbody>
    </table>
  </div>
  <Pager :page="docs" />

  <ConfirmDelete v-if="restoring" title="Kembalikan dokumen?" yes="Ya, kembalikan" :icon="RotateCcw" :name="restoring.document_no" note="akan muncul lagi sebagai Draft." @yes="restore" @no="restoring = null" />
</template>
