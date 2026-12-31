<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

// Pindah halaman tabel; data dari paginate() Laravel, atau dari halaman yang membagi sendiri (tanpa URL, pakai @go)
const props = defineProps({ page: Object, unit: { type: String, default: 'dokumen' } });
const emit = defineEmits(['go']);

// Tombol: panah, paling banyak 3 angka yang ikut bergeser, panah
const buttons = computed(() => {
  const { current_page: now, last_page: last } = props.page;
  const start = Math.max(1, Math.min(now - 1, last - 2));
  const numbers = Array.from({ length: Math.min(3, last) }, (_, i) => ({ n: start + i }));
  return [{ n: now - 1, icon: ChevronLeft, label: 'Halaman sebelumnya' }, ...numbers, { n: now + 1, icon: ChevronRight, label: 'Halaman berikutnya' }];
});
const off = (n) => n < 1 || n > props.page.last_page;
// Alamat halaman ke-n; filter di URL ikut terbawa
const href = (n) => {
  const u = new URL(props.page.first_page_url);
  u.searchParams.set('page', n);
  return u.pathname + u.search;
};
const attrs = (n) => {
  if (off(n)) return { 'aria-disabled': 'true' };
  return props.page.first_page_url ? { href: href(n), preserveScroll: true } : { type: 'button', onClick: () => emit('go', n) };
};
</script>

<template>
  <div v-if="page.total" class="mt-4 flex flex-wrap items-center justify-between gap-3">
    <p class="text-xs text-mute">Menampilkan {{ page.from }}–{{ page.to }} dari {{ page.total }} {{ unit }}</p>
    <nav v-if="page.last_page > 1" class="flex gap-1.5" aria-label="Halaman">
      <!-- tombol nonaktif jadi span supaya tidak bisa dipilih lewat keyboard -->
      <component :is="off(b.n) ? 'span' : page.first_page_url ? Link : 'button'" v-for="b in buttons" :key="b.label || b.n" v-bind="attrs(b.n)"
        :aria-label="b.label" :aria-current="b.n === page.current_page && !b.icon ? 'page' : undefined"
        class="flex h-8 min-w-8 items-center justify-center rounded-lg border px-2 text-xs font-medium"
        :class="[b.n === page.current_page && !b.icon ? 'border-ink bg-ink text-white' : 'border-line bg-white', off(b.n) && 'opacity-40']">
        <component :is="b.icon" v-if="b.icon" class="h-4 w-4" />
        <template v-else>{{ b.n }}</template>
      </component>
    </nav>
  </div>
</template>
