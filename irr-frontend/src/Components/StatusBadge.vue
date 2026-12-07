<script setup>
defineProps({ status: String });
// Status => [label, warna latar+teks, warna titik]
const map = {
  DELETED: ['Terhapus', 'bg-slate-100 text-slate-500', 'bg-slate-300'],
  DRAFT: ['Draft', 'bg-slate-100 text-slate-700', 'bg-slate-400'],
  VERIF_1: ['Verifikasi 1', 'bg-amber-50 text-amber-800', 'bg-amber-500'],
  VERIF_2: ['Verifikasi 2', 'bg-amber-50 text-amber-800', 'bg-amber-500'],
  PRE_APPROVED_PARAF: ['Siap dikirim', 'bg-sky-50 text-sky-800', 'bg-sky-500'],
  IN_APPROVAL: ['Dalam approval', 'bg-blue-50 text-blue-800', 'bg-blue-500'],
  APPROVED: ['Disetujui', 'bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
  REVISION_REQUIRED: ['Perlu revisi', 'bg-brand-soft text-brand-dark', 'bg-brand'],
};
</script>
<template>
  <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium" :class="(map[status] || [])[1]">
    <span class="h-1.5 w-1.5 rounded-full" :class="(map[status] || [])[2]"></span>{{ (map[status] || [status])[0] }}
  </span>
</template>
