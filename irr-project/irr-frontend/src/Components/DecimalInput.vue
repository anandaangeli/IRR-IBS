<script setup>
import { ref, watch } from 'vue';

// Kolom angka desimal: boleh pakai koma atau titik (2,4 atau 2.4), disimpan sebagai angka
const props = defineProps({ modelValue: [Number, String] });
const emit = defineEmits(['update:modelValue']);
const text = ref(props.modelValue === null || props.modelValue === undefined ? '' : String(props.modelValue).replace('.', ','));
// Nilai dari luar berubah (mis. setelah simpan): tampilkan lagi
watch(() => props.modelValue, (v) => { if (Number(String(text.value).replace(',', '.')) !== v) text.value = v === null || v === undefined ? '' : String(v).replace('.', ','); });

function onInput(e) {
  text.value = e.target.value.replace(/[^\d,.\-]/g, '');
  const n = parseFloat(text.value.replace(',', '.'));
  emit('update:modelValue', Number.isNaN(n) ? null : n);
}
</script>

<template>
  <input :value="text" type="text" inputmode="decimal" autocomplete="off" class="field" @input="onInput" />
</template>
