<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });
const props = defineProps({ roles: Object, permissions: Array, granted: Object });
const form = useForm({ granted: Object.fromEntries(Object.keys(props.roles).map((r) => [r, [...(props.granted[r] || [])]])) });
</script>

<template>
  <div class="mb-6">
    <h1 class="text-[28px] font-bold leading-9">Hak akses peran</h1>
    <p class="mt-2 text-[15px] text-mute">Centang apa saja yang boleh dilakukan tiap peran. Giliran memeriksa dan menyetujui tetap diatur di Approval matrix.</p>
  </div>

  <form class="space-y-4" @submit.prevent="form.put('/admin/permissions', { preserveScroll: true })">
    <div class="overflow-x-auto rounded-md border border-line bg-white">
      <table class="w-full min-w-[800px] table-fixed text-left text-sm">
        <thead class="bg-blue-100 text-xs uppercase tracking-wider text-blue-800">
          <tr><th class="w-1/2 px-4 py-3">Kemampuan</th><th v-for="(label, role) in roles" :key="role" class="px-4 py-3 text-center">{{ label }}</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
          <tr v-for="p in permissions" :key="p.key">
            <td class="px-4 py-3"><span class="block font-medium">{{ p.label }}</span><span class="text-xs text-mute">{{ p.note }}</span></td>
            <td v-for="(label, role) in roles" :key="role" class="px-4 py-3 text-center">
              <input v-if="!p.roles || p.roles.includes(role)" v-model="form.granted[role]" type="checkbox" :value="p.key" class="h-[18px] w-[18px] cursor-pointer accent-brand" :aria-label="`${p.label} untuk ${label}`" />
              <span v-else class="text-mute" title="Tidak berlaku untuk peran ini">-</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <button :disabled="form.processing || !form.isDirty" class="btn-brand rounded-lg disabled:opacity-40">Simpan hak akses</button>
  </form>
</template>
