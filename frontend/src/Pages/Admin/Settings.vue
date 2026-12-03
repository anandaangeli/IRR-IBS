<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AdminNav from '../../Components/AdminNav.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ workflowType: Number });
// Pilihan mode alur setelah approver menolak dokumen
const form = useForm({ workflow_type: String(props.workflowType) });
const options = [
  ['1', 'Tipe 1: lanjut', 'Setelah revisi, dokumen langsung ke approver yang menolak. Approver sebelumnya tidak perlu approve ulang dan hanya menerima email info.'],
  ['2', 'Tipe 2: ulang dari awal', 'Setelah revisi, dokumen kembali ke approver level 1 dan semua approver menyetujui ulang secara berurutan.'],
];
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Admin</h1>
  <AdminNav />
  <form class="card max-w-2xl space-y-4 p-6" @submit.prevent="form.put('/admin/settings', { preserveScroll: true })">
    <div>
      <h2 class="text-base font-semibold">Alur setelah approver menolak</h2>
      <p class="text-sm text-mute">Berlaku untuk semua dokumen yang sedang berjalan maupun yang baru.</p>
    </div>
    <label v-for="[v, t, d] in options" :key="v" class="flex cursor-pointer gap-3 rounded border border-line p-3 hover:border-ink" :class="form.workflow_type === v ? 'border-ink bg-paper' : ''">
      <input v-model="form.workflow_type" type="radio" :value="v" class="mt-1 accent-brand" />
      <span><span class="block font-medium">{{ t }}</span><span class="text-sm text-mute">{{ d }}</span></span>
    </label>
    <button :disabled="form.processing" class="btn-primary">Simpan pengaturan</button>
  </form>
</template>
