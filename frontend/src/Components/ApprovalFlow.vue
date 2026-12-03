<script setup>
import { computed, ref } from 'vue';

// Tabel approval matrix per produk; tombol Ubah/Tambah/Hapus diteruskan ke halaman induk lewat event
const props = defineProps({ matrix: Array });
const emit = defineEmits(['edit', 'add', 'remove']);

// Produk yang sedang dipilih di dropdown, dan datanya
const permitId = ref(props.matrix[0]?.permit_id ?? '');
const current = computed(() => props.matrix.find((p) => p.permit_id === permitId.value));
// Ratakan langkah jadi baris tabel; langkah tanpa orang tetap tampil sebagai "Belum ada orang"
const rows = computed(() => (current.value?.steps ?? []).flatMap((s, n) => (s.items.length ? s.items.map((i, k) => ({ ...i, step: s.label, no: k === 0 ? n + 1 : '', first: k === 0 })) : [{ id: `kosong-${n}`, step: s.label, no: n + 1, empty: true, first: true }])));
// Label untuk konfigurasi yang belum/tidak lagi berlaku
const state = { upcoming: 'Belum berlaku', expired: 'Kedaluwarsa' };
// Teks masa berlaku, "Selalu" jika tanpa batas tanggal
const period = (i) => (i.valid_fr || i.valid_to ? `${i.valid_fr || '…'} s/d ${i.valid_to || '…'}` : 'Selalu');
</script>

<template>
  <div class="mb-4 flex flex-wrap items-center gap-3">
    <label class="text-sm" for="produk">Produk</label>
    <select id="produk" v-model="permitId" class="field !w-auto">
      <option v-for="p in matrix" :key="p.permit_id" :value="p.permit_id">{{ p.permit_desc }} ({{ p.permit_id }})</option>
    </select>
  </div>
  <p class="mb-3 max-w-2xl text-sm text-mute">Dokumen diproses sesuai nomor urut. Jika satu langkah berisi lebih dari satu orang, salah satu cukup.</p>

  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3">Langkah</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Berlaku</th><th class="px-4 py-3"></th></tr></thead>
      <tbody class="divide-y divide-line">
        <tr v-for="r in rows" :key="r.id" :class="r.state && r.state !== 'active' ? 'text-mute' : ''">
          <td class="px-4 py-2.5">{{ r.no }}</td>
          <td class="px-4 py-2.5 font-medium">{{ r.first ? r.step : '' }}</td>
          <template v-if="r.empty"><td colspan="4" class="px-4 py-2.5 text-brand-dark">Belum ada orang</td></template>
          <template v-else>
            <td class="px-4 py-2.5">{{ r.name }}</td>
            <td class="px-4 py-2.5">{{ r.email_approval }}</td>
            <td class="px-4 py-2.5">{{ period(r) }}<span v-if="state[r.state]" class="ml-2 text-xs">({{ state[r.state] }})</span></td>
            <td class="whitespace-nowrap px-4 py-2.5 text-right">
              <button class="text-sm font-medium hover:text-brand" @click="emit('edit', r)">Ubah</button>
              <button class="ml-4 text-sm text-mute hover:text-brand-dark" @click="confirm(`Hapus ${r.name} dari ${r.step}?`) && emit('remove', r.id)">Hapus</button>
            </td>
          </template>
        </tr>
      </tbody>
    </table>
  </div>
  <p v-if="!matrix.length" class="py-10 text-center text-mute">Belum ada produk.</p>
  <button v-else class="btn-ghost mt-3" @click="emit('add', permitId)">+ Tambah orang</button>
</template>
