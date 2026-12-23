<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ workflowType: Number });
const form = useForm({ workflow_type: String(props.workflowType) });

// Pilihan alur setelah approver menolak: [nilai, judul, penjelasan, contoh alur]
const options = [
  ['1', 'Tipe 1: lanjut', 'Setelah revisi, dokumen langsung ke approver yang menolak. Approver sebelumnya tidak perlu approve ulang dan tidak diemail lagi.', ['Level 1 ✓', 'Level 2 ✕', 'Revisi', 'Level 2']],
  ['2', 'Tipe 2: ulang dari awal', 'Setelah revisi, dokumen kembali ke approver level 1 dan semua approver menyetujui ulang secara berurutan.', ['Level 1 ✓', 'Level 2 ✕', 'Revisi', 'Level 1', 'Level 2']],
];
// Warna kotak contoh alur
const chip = (s) => (s.includes('✕') ? 'bg-brand-soft text-brand-dark' : s === 'Revisi' ? 'bg-amber-50 text-amber-800' : 'bg-white');
</script>

<template>
  <div class="mb-6">
    <p class="text-[11px] font-semibold uppercase tracking-wider text-mute">Admin</p>
    <h1 class="mt-1 text-[28px] font-bold leading-9">Pengaturan alur</h1>
    <p class="mt-1 text-sm text-mute">Atur apa yang terjadi setelah approver menolak dokumen.</p>
  </div>

  <form class="max-w-3xl space-y-4 rounded-md border border-line bg-white p-6" @submit.prevent="form.put('/admin/settings', { preserveScroll: true })">
    <div>
      <h2 class="font-semibold">Alur setelah approver menolak</h2>
      <p class="text-sm text-mute">Dipakai saat penolakan dan kirim ulang berikutnya. Dokumen yang sudah dikirim ulang tetap di level yang sekarang.</p>
    </div>

    <label v-for="[v, title, desc, flow] in options" :key="v" class="flex cursor-pointer gap-3.5 rounded-md border p-4"
      :class="form.workflow_type === v ? 'border-brand bg-brand-soft' : 'border-line hover:border-mute'">
      <input v-model="form.workflow_type" type="radio" :value="v" class="mt-0.5 h-[18px] w-[18px] accent-brand" />
      <span>
        <span class="block text-sm font-medium">{{ title }}</span>
        <span class="mt-1 block text-[13px] text-mute">{{ desc }}</span>
        <!-- contoh alur, hanya gambaran -->
        <span class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs font-medium">
          <template v-for="(s, i) in flow" :key="i">
            <span class="rounded border border-line px-2 py-0.5" :class="chip(s)">{{ s }}</span>
            <span v-if="i < flow.length - 1" class="text-mute">→</span>
          </template>
        </span>
      </span>
    </label>

    <button :disabled="form.processing" class="btn-brand rounded-lg">Simpan pengaturan</button>
  </form>
</template>
