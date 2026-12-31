<script setup>
import { computed, ref } from 'vue';
import { Pencil, Trash2 } from 'lucide-vue-next';
import ConfirmDelete from './ConfirmDelete.vue';

// Tabel approval matrix per produk; ubah/hapus diteruskan ke halaman induk
const props = defineProps({ matrix: Array, permitId: [String, Number] });
const emit = defineEmits(['edit', 'remove']);
const deleting = ref(null);
const allPermits = ref(false); // centang "hapus juga di semua produk"

const current = computed(() => props.matrix.find((p) => p.permit_id === props.permitId));
// Satu baris per orang; langkah tanpa orang tetap tampil
const rows = computed(() => (current.value?.steps ?? []).flatMap((s, n) => (s.items.length
  ? s.items.map((i) => ({ ...i, step: s.label, level: s.level, langkah: s.langkah, no: n + 1 }))
  : [{ id: `kosong-${n}`, step: s.label, level: s.level, langkah: s.langkah, no: n + 1, empty: true }])));
// Jumlah produk yang punya baris sama persis (orang, level, langkah, masa berlaku) dengan yang mau dihapus
const sama = computed(() => {
  const d = deleting.value;
  if (!d) return 0;
  const key = (i) => [i.nik, i.type, i.lvl_approval, i.valid_fr, i.valid_to].join('|');
  return props.matrix.filter((p) => p.steps.some((s) => s.items.some((i) => key(i) === key(d)))).length;
});
const askDelete = (r) => { allPermits.value = false; deleting.value = r; };
const state = { upcoming: 'Belum berlaku', expired: 'Kedaluwarsa' };
const period = (i) => (i.valid_fr || i.valid_to ? `${i.valid_fr || '…'} s/d ${i.valid_to || '…'}` : '-');
</script>

<template>
  <p class="mb-3 text-sm text-mute">Dokumen diproses sesuai nomor urut. Level menunjukkan jabatan, Langkah menunjukkan urutan giliran approval. Jika satu langkah berisi lebih dari satu orang, salah satu cukup.</p>

  <div class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full text-left text-[13px]">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:px-4 [&>th]:py-2.5">
          <th class="w-14">No</th><th>Level</th><th>Langkah</th><th>Nama</th><th>Email</th><th>Berlaku</th><th class="w-28 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="r in rows" :key="r.id" class="[&>td]:px-4 [&>td]:py-2 hover:bg-paper" :class="r.state && r.state !== 'active' && 'text-mute'">
          <td><span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-paper text-xs font-medium">{{ r.no }}</span></td>
          <td class="whitespace-nowrap font-medium">{{ r.level }}</td>
          <td class="whitespace-nowrap">{{ r.langkah ?? '-' }}</td>
          <td v-if="r.empty" colspan="4" class="font-medium text-brand-dark">Belum ada orang</td>
          <template v-else>
            <td>{{ r.name }}</td>
            <td class="text-mute">{{ r.email_approval }}</td>
            <td class="whitespace-nowrap">{{ period(r) }}<span v-if="state[r.state]" class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">{{ state[r.state] }}</span></td>
            <td class="whitespace-nowrap text-right">
              <button class="icon-btn hover:border-blue-600 hover:text-blue-600" title="Ubah" :aria-label="`Ubah ${r.name}`" @click="emit('edit', r)"><Pencil class="h-4 w-4" /></button>
              <button class="icon-btn ml-1.5 hover:border-brand hover:text-brand" title="Hapus" :aria-label="`Hapus ${r.name}`" @click="askDelete(r)"><Trash2 class="h-4 w-4" /></button>
            </td>
          </template>
        </tr>
      </tbody>
    </table>
  </div>
  <ConfirmDelete v-if="deleting" :name="deleting.name" :note="`akan dihapus dari ${deleting.step}.`" @yes="emit('remove', deleting.id, allPermits); deleting = null" @no="deleting = null">
    <label v-if="sama > 1" class="mt-3 flex cursor-pointer items-center gap-2 rounded-md border border-line px-3 py-2 text-left text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
      <input v-model="allPermits" type="checkbox" class="accent-brand" />Hapus juga di semua produk ({{ sama }} produk)
    </label>
  </ConfirmDelete>
  <p v-if="!matrix.length" class="py-10 text-center text-mute">Belum ada produk.</p>
</template>
