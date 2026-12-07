<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AdminNav from '../../Components/AdminNav.vue';

// Daftar draft yang sudah dihapus; Admin bisa mengembalikannya
defineOptions({ layout: AppLayout });
defineProps({ docs: Object });

const busy = ref(false); // cegah klik ganda saat permintaan berjalan
// Minta konfirmasi dulu, lalu kembalikan dokumen
const restore = (d) => confirm(`Kembalikan ${d.document_no}?`) && router.post(`/admin/trash/${d.id}/restore`, {}, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
// Format tanggal dan jam Indonesia
const date = (d) => new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Admin</h1>
  <AdminNav />
  <p class="mb-3 text-sm text-mute">Draft yang dihapus pembuatnya. Setelah dikembalikan, dokumen muncul lagi sebagai Draft.</p>
  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute">
        <tr><th class="px-4 py-3">Nomor dokumen</th><th class="px-4 py-3">Site</th><th class="px-4 py-3">Inisiator</th><th class="px-4 py-3">Dihapus</th><th class="px-4 py-3"></th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="d in docs.data" :key="d.id">
          <td class="px-4 py-3 font-mono font-medium">{{ d.document_no }}</td>
          <td class="px-4 py-3">{{ d.site?.site_name || d.site_id }}</td>
          <td class="px-4 py-3">{{ d.creator?.name || '-' }}</td>
          <td class="px-4 py-3 text-mute">{{ date(d.deleted_at) }}</td>
          <td class="px-4 py-3 text-right"><button class="btn-ghost" :disabled="busy" @click="restore(d)">Kembalikan</button></td>
        </tr>
        <tr v-if="!docs.data.length"><td colspan="5" class="px-4 py-10 text-center text-mute">Tidak ada dokumen terhapus.</td></tr>
      </tbody>
    </table>
  </div>
  <!-- Tombol pindah halaman, muncul jika data lebih dari 20 -->
  <div v-if="docs.last_page > 1" class="mt-3 flex gap-2">
    <button class="btn-ghost" :disabled="!docs.prev_page_url" @click="router.get(docs.prev_page_url)">Sebelumnya</button>
    <button class="btn-ghost" :disabled="!docs.next_page_url" @click="router.get(docs.next_page_url)">Berikutnya</button>
  </div>
</template>
