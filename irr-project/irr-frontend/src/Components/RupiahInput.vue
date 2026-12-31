<script setup>
import { computed } from 'vue';

const props = defineProps({ modelValue: [Number, String] });
const emit = defineEmits(['update:modelValue']);
// Format angka ala Indonesia, mis. 1.000.000
const fmt = (n) => Number(n).toLocaleString('id-ID');
// Nilai yang ditampilkan di kotak input (kosong jika belum diisi)
const shown = computed(() => (props.modelValue === null || props.modelValue === '' || props.modelValue === undefined ? '' : fmt(props.modelValue)));

// Saat mengetik: ambil angkanya saja (boleh minus), simpan sebagai angka, tampilkan berformat
function onInput(e) {
  const raw = e.target.value;
  const digits = raw.replace(/\D/g, '');
  const n = digits === '' ? null : (raw.trim().startsWith('-') ? -1 : 1) * Number(digits);
  emit('update:modelValue', n);
  e.target.value = n === null ? (raw.trim() === '-' ? '-' : '') : fmt(n);
}
</script>

<template>
  <div class="flex">
    <span class="flex items-center rounded-l border border-r-0 border-line bg-paper px-2 text-sm text-mute">Rp</span>
    <input :value="shown" inputmode="numeric" class="field !rounded-l-none" @input="onInput" />
  </div>
</template>
