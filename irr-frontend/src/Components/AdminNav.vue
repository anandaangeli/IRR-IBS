<script setup>
import { Link, usePage } from '@inertiajs/vue3';

// Tab menu admin: [kode di URL, label]
const tabs = [['settings', 'Pengaturan alur'], ['sites', 'Site'], ['permits', 'Produk'], ['approvals', 'Approval matrix'], ['users', 'Pengguna'], ['trash', 'Dokumen terhapus']];
// Alamat halaman sekarang (tanpa query) untuk menandai tab aktif
const path = usePage().url.split('?')[0];
</script>
<template>
  <nav class="mb-6 flex flex-wrap gap-1 border-b border-line">
    <Link v-for="[k, l] in tabs" :key="k" :href="`/admin/${k}`" class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
      :class="path === `/admin/${k}` ? 'border-brand text-ink' : 'border-transparent text-mute hover:text-ink'">{{ l }}</Link>
  </nav>
</template>
