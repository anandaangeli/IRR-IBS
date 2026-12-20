<script setup>
import { Link, usePage } from '@inertiajs/vue3';

// Tab menu Laporan; Riwayat hanya untuk Admin, jadi peran lain tidak perlu tab
const admin = usePage().props.auth.user.role === 'ADMIN';
const tabs = [['Timeline', '/reports/timeline'], ['Riwayat dokumen', '/admin/history']];
const active = (href) => usePage().url.startsWith(href);
</script>

<template>
  <nav v-if="admin" class="mb-5 flex gap-5 border-b border-line" aria-label="Jenis laporan">
    <Link v-for="[label, href] in tabs" :key="href" :href="href" class="-mb-px border-b-2 pb-2 text-sm font-medium"
      :class="active(href) ? 'border-brand text-ink' : 'border-transparent text-mute hover:text-ink'">{{ label }}</Link>
  </nav>
</template>
