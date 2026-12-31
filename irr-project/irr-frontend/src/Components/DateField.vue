<script setup>
import { computed } from 'vue';
import { Calendar } from 'lucide-vue-next';

// Kolom tanggal yang selalu tampil "24 Des 2026", apa pun bahasa browsernya
defineOptions({ inheritAttrs: false });
defineProps({ placeholder: { type: String, default: 'Pilih tanggal' } });
const value = defineModel({ type: String });
const text = computed(() => value.value && new Date(`${value.value}T00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }));
</script>

<template>
  <label class="relative flex cursor-pointer items-center justify-between gap-2" :class="$attrs.class">
    <span class="whitespace-nowrap" :class="!text && 'text-mute'">{{ text || placeholder }}</span>
    <Calendar class="h-4 w-4 shrink-0 text-mute" />
    <!-- input asli tidak terlihat, hanya untuk membuka kalender -->
    <input v-model="value" v-bind="{ ...$attrs, class: undefined }" type="date" class="absolute inset-0 cursor-pointer opacity-0" @click="$event.target.showPicker?.()" />
  </label>
</template>
