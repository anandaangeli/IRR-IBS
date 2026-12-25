<script setup>
import { Link, usePage } from '@inertiajs/vue3';

// Tab menu Laporan; Riwayat hanya untuk Admin, jadi peran lain tidak perlu tab
const admin = usePage().props.auth.user.role === 'ADMIN';
const tabs = [['Timeline', '/reports/timeline'], ['Riwayat dokumen', '/admin/history']];
const active = (href) => usePage().url.startsWith(href);
</script>

<template>
  <nav v-if="admin" class="mb-5 inline-flex gap-1 rounded-lg border border-line bg-white p-1" aria-label="Jenis laporan">
    <Link v-for="[label, href] in tabs" :key="href" :href="href" class="rounded-md px-4 py-1.5 text-sm font-medium"
      :class="active(href) ? 'bg-brand text-white' : 'text-mute hover:bg-paper hover:text-ink'">{{ label }}</Link>
  </nav>
</template>
