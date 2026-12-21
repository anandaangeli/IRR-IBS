<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

// Pindah halaman tabel; data dari paginate() Laravel
defineProps({ page: Object, unit: { type: String, default: 'dokumen' } });
</script>

<template>
  <div v-if="page.total" class="mt-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-xs text-mute">Menampilkan {{ page.from }}–{{ page.to }} dari {{ page.total }} {{ unit }}</p>
    <nav v-if="page.last_page > 1" class="flex gap-1.5" aria-label="Halaman">
      <!-- tombol nonaktif jadi span supaya tidak bisa dipilih lewat keyboard -->
      <component :is="l.url ? Link : 'span'" v-for="(l, i) in page.links" :key="i" v-bind="l.url ? { href: l.url, preserveScroll: true } : { 'aria-disabled': 'true' }"
        :aria-label="i === 0 ? 'Halaman sebelumnya' : i === page.links.length - 1 ? 'Halaman berikutnya' : undefined" :aria-current="l.active ? 'page' : undefined"
        class="flex h-8 min-w-8 items-center justify-center rounded-lg border px-2 text-xs font-medium"
        :class="[l.active ? 'border-ink bg-ink text-white' : 'border-line bg-white', !l.url && 'opacity-40']">
        <ChevronLeft v-if="i === 0" class="h-4 w-4" />
        <ChevronRight v-else-if="i === page.links.length - 1" class="h-4 w-4" />
        <span v-else v-html="l.label" />
      </component>
    </nav>
  </div>
</template>
