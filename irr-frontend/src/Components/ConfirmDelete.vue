<script setup>
import { LoaderCircle, Trash2 } from 'lucide-vue-next';
import vDialog from '../dialog';

// Popup konfirmasi sebelum hapus (judul, tombol, dan ikon bisa diganti)
defineProps({
  name: String,
  note: { type: String, default: 'akan dihapus dan tidak bisa dikembalikan.' },
  title: { type: String, default: 'Yakin mau hapus?' },
  yes: { type: String, default: 'Ya, hapus' },
  icon: { type: [Object, Function], default: () => Trash2 },
  busy: Boolean, // true = sedang diproses, tombol dikunci
});
const emit = defineEmits(['yes', 'no']);
const batal = () => emit('no');
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-30 flex items-center justify-center bg-ink/40 p-4 backdrop-blur-sm" @click.self="$emit('no')">
      <div v-dialog="batal" class="w-full max-w-sm rounded-lg bg-white p-5 text-center shadow-2xl" role="alertdialog" aria-modal="true" :aria-label="title">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-soft text-brand"><component :is="icon" class="h-6 w-6" /></span>
        <h3 class="mt-3 font-semibold">{{ title }}</h3>
        <p class="mt-1 break-words text-sm text-mute"><b class="text-ink">{{ name }}</b> {{ note }}</p>
        <!-- isian tambahan, mis. pilihan hapus di semua produk -->
        <slot />
        <div class="mt-5 grid grid-cols-2 gap-2">
          <button type="button" class="btn-ghost rounded-lg" data-autofocus :disabled="busy" @click="$emit('no')">Batal</button>
          <button type="button" class="btn-brand rounded-lg" :disabled="busy" @click="$emit('yes')"><LoaderCircle v-if="busy" class="h-4 w-4 animate-spin" />{{ busy ? 'Memproses…' : yes }}</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
