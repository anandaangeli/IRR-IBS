<script setup>
import { computed } from 'vue';

// Tabel approval matrix per produk; tombol Ubah/Hapus diteruskan ke halaman induk lewat event
const props = defineProps({ matrix: Array, permitId: [String, Number] }); // permitId: produk yang dipilih di halaman induk
const emit = defineEmits(['edit', 'remove']);

// Data produk yang sedang dipilih
const current = computed(() => props.matrix.find((p) => p.permit_id === props.permitId));
// Ratakan langkah jadi baris tabel, nomor dan langkah ditulis di tiap baris; langkah tanpa orang tetap tampil sebagai "Belum ada orang"
const rows = computed(() => (current.value?.steps ?? []).flatMap((s, n) => (s.items.length ? s.items.map((i) => ({ ...i, step: s.label, no: n + 1 })) : [{ id: `kosong-${n}`, step: s.label, no: n + 1, empty: true }])));
// Label untuk konfigurasi yang belum/tidak lagi berlaku
const state = { upcoming: 'Belum berlaku', expired: 'Kedaluwarsa' };
// Teks masa berlaku, "-" jika tanpa batas tanggal
const period = (i) => (i.valid_fr || i.valid_to ? `${i.valid_fr || '…'} s/d ${i.valid_to || '…'}` : '-');
</script>

<template>
  <p class="mb-3 max-w-2xl text-sm text-mute">Dokumen diproses sesuai nomor urut. Jika satu langkah berisi lebih dari satu orang, salah satu cukup.</p>

  <div class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3">Langkah</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Berlaku</th><th class="px-4 py-3"></th></tr></thead>
      <tbody class="divide-y divide-line">
        <tr v-for="r in rows" :key="r.id" :class="r.state && r.state !== 'active' ? 'text-mute' : ''">
          <td class="px-4 py-2.5">{{ r.no }}</td>
          <td class="px-4 py-2.5 font-medium">{{ r.step }}</td>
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
</template>
