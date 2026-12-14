<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import ApprovalFlow from '../../Components/ApprovalFlow.vue';
import SearchBar from '../../Components/SearchBar.vue';

defineOptions({ layout: AppLayout });
// Satu halaman untuk semua master data (produk, approval matrix, pengguna); kolomnya datang dari server
const props = defineProps({ resource: String, config: Object, rows: Object, filters: Object, matrix: Array, searchBy: Array, selects: Array });
// Ada pencarian/penyaring aktif? Dipakai untuk pesan tabel kosong
const filtered = computed(() => Object.values(props.filters).some(Boolean));

// Produk yang dipilih di approval matrix; jika produknya hilang dari daftar, pindah ke produk pertama
const permitId = ref(props.matrix?.[0]?.permit_id ?? '');
watch(() => props.matrix, (m) => { if (m && !m.some((p) => p.permit_id === permitId.value)) permitId.value = m[0]?.permit_id ?? ''; });

// Cari/saring di server tanpa pindah halaman
const search = (v) => router.get(`/admin/${props.resource}`, v, { preserveState: true, replace: true });

// Kolom yang tampil di tabel (yang bertanda list)
const listFields = computed(() => props.config.fields.filter((f) => f.list));
const editing = ref(null); // null | 'new' | id
const confirmDelete = ref(null);
// Nilai awal form kosong (checkbox default dicentang); permit_ids dipakai approval matrix saat menambah
const blank = () => ({
  ...Object.fromEntries(props.config.fields.map((f) => [f.name, f.type === 'checkbox' ? true : ''])),
  ...(props.resource === 'approvals' && { permit_ids: [] }),
});
// Form tambah/ubah data
const form = useForm(blank());

// Buka form: tambah baru (tanpa row) atau ubah data (dengan row)
function open(row) {
  editing.value = row ? row.id : 'new';
  form.clearErrors();
  form.defaults(row ? Object.fromEntries(props.config.fields.map((f) => [f.name, f.type === 'password' ? '' : row[f.name] ?? (f.type === 'checkbox' ? false : '')])) : blank()).reset();
}
// Tambah orang di approval matrix dengan produk yang sudah terpilih
function addFor(permitId) { open(null); form.defaults({ ...blank(), permit_ids: [permitId] }).reset(); }
// Matrix approval: gabungkan "Tipe" + "Level" jadi satu pilihan "Langkah"
const isMatrix = computed(() => props.resource === 'approvals');
// Saat menambah, pilihan produk diganti kotak centang (bisa lebih dari satu)
const manyPermits = computed(() => isMatrix.value && editing.value === 'new');
const permitOptions = computed(() => props.config.fields.find((f) => f.name === 'permit_id')?.options ?? []);
const formFields = computed(() => (isMatrix.value
  ? props.config.fields.filter((f) => !['type', 'lvl_approval', ...(manyPermits.value ? ['permit_id'] : [])].includes(f.name))
  : props.config.fields));
// Pilihan "Langkah" = gabungan tipe dan level, mis. APPROVAL|2
const langkahOptions = [
  { v: 'CHECKER1|1', l: 'Checker 1' }, { v: 'CHECKER2|1', l: 'Checker 2' },
  ...[1, 2, 3, 4, 5, 6, 7, 8].map((n) => ({ v: `APPROVAL|${n}`, l: `Approval tahap ${n}` })),
  { v: 'CC|1', l: 'CC (hanya terima salinan email)' },
];
// Memecah/menggabung pilihan Langkah ke field type dan lvl_approval
const langkah = computed({
  get: () => (form.type ? `${form.type}|${form.lvl_approval || 1}` : ''),
  set: (v) => { const [t, l] = v ? v.split('|') : ['', '']; form.type = t; form.lvl_approval = l ? Number(l) : ''; },
});
// Setelah simpan berhasil, tutup form
const done = { preserveScroll: true, onSuccess: () => (editing.value = null) };
// Simpan: POST jika baru, PUT jika mengubah
const save = () => (editing.value === 'new' ? form.post(`/admin/${props.resource}`, done) : form.put(`/admin/${props.resource}/${editing.value}`, done));
// Hapus data lalu tutup dialog konfirmasi
const remove = (id) => router.delete(`/admin/${props.resource}/${id}`, { preserveScroll: true, onFinish: () => (confirmDelete.value = null) });
// Isi sel tabel: checkbox jadi Ya/Tidak, kosong jadi "-"
const cell = (f, row) => (f.type === 'checkbox' ? (row[f.name] ? 'Ya' : 'Tidak') : row[f.name] ?? '-');
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Admin</h1>
  <div class="mb-4 flex items-center justify-between gap-3">
    <!-- Keterangan dibuat selebar menu -->
    <div class="min-w-0 flex-1"><h2 class="text-base font-semibold">{{ config.title }}</h2><p v-if="config.hint" class="text-sm text-mute">{{ config.hint }}</p></div>
    <!-- Approval matrix: tambah orang ke produk yang sedang dipilih -->
    <button class="btn-brand shrink-0" :disabled="matrix && !matrix.length" @click="matrix ? addFor(permitId) : open(null)">Tambah</button>
  </div>
  <!-- Approval matrix cukup pilih produk, tanpa pencarian -->
  <div v-if="matrix" class="mb-4">
    <select v-model="permitId" aria-label="Produk" class="field !w-auto">
      <option v-for="p in matrix" :key="p.permit_id" :value="p.permit_id">{{ p.permit_desc }} ({{ p.permit_id }})</option>
    </select>
  </div>
  <!-- key: tiap master data punya kotak cari sendiri -->
  <SearchBar v-else :key="resource" class="mb-4" :q="filters.q" :by="filters.by" :options="searchBy" :selects="selects" :values="filters" @search="search" />
  <div v-if="$page.props.errors.delete" role="alert" class="mb-4 rounded border border-brand/40 bg-brand-soft px-4 py-2 text-sm text-brand-dark">{{ $page.props.errors.delete }}</div>

  <ApprovalFlow v-if="matrix" :matrix="matrix" :permit-id="permitId" @edit="open" @remove="remove" />
  <div v-else class="card overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line text-mute"><tr><th v-for="f in listFields" :key="f.name" class="px-4 py-3">{{ f.label }}</th><th class="px-4 py-3"></th></tr></thead>
      <tbody class="divide-y divide-line">
        <tr v-for="row in rows.data" :key="row.id" class="hover:bg-paper">
          <td v-for="f in listFields" :key="f.name" class="px-4 py-2.5">{{ cell(f, row) }}</td>
          <td class="whitespace-nowrap px-4 py-2.5 text-right">
            <button class="text-sm font-medium hover:text-brand" @click="open(row)">Ubah</button>
            <template v-if="config.deletable">
              <button v-if="confirmDelete !== row.id" class="ml-4 text-sm text-mute hover:text-brand-dark" @click="confirmDelete = row.id">Hapus</button>
              <span v-else class="ml-4 text-sm">Yakin? <button class="font-medium text-brand-dark" @click="remove(row.id)">Hapus</button> <button class="ml-2 text-mute" @click="confirmDelete = null">Batal</button></span>
            </template>
          </td>
        </tr>
        <tr v-if="!rows.data.length"><td :colspan="listFields.length + 1" class="px-4 py-10 text-center text-mute">{{ filtered ? 'Tidak ada data yang cocok.' : 'Belum ada data. Klik Tambah untuk memulai.' }}</td></tr>
      </tbody>
    </table>
  </div>
  <div v-if="!matrix && rows.last_page > 1"class="mt-4 flex flex-wrap gap-1.5">
    <Link v-for="l in rows.links" :key="l.label" :href="l.url || ''" class="rounded px-3 py-1 text-sm" :class="l.active ? 'bg-ink text-white' : 'border border-line bg-white'" preserve-scroll><span v-html="l.label" /></Link>
  </div>

  <div v-if="editing" class="fixed inset-0 z-20 flex items-center justify-center overflow-y-auto bg-ink/50 p-4" @click.self="editing = null">
    <!-- Dua kolom di layar lebar agar form tidak memanjang -->
    <form class="card my-8 grid w-full max-w-xl gap-3 p-6 sm:grid-cols-2" @submit.prevent="save">
      <h3 class="text-base font-semibold sm:col-span-2">{{ editing === 'new' ? 'Tambah' : 'Ubah' }} {{ config.title.toLowerCase() }}</h3>
      <div v-if="isMatrix">
        <label class="label" for="f-langkah">Langkah</label>
        <select id="f-langkah" v-model="langkah" class="field"><option value="">Pilih</option><option v-for="o in langkahOptions" :key="o.v" :value="o.v">{{ o.l }}</option></select>
        <p v-if="form.errors.type || form.errors.lvl_approval" class="mt-1 text-sm text-brand-dark">{{ form.errors.type || form.errors.lvl_approval }}</p>
      </div>
      <fieldset v-if="manyPermits" class="sm:col-span-2">
        <legend class="label">Produk</legend>
        <div class="flex flex-wrap gap-4">
          <label v-for="p in permitOptions" :key="p" class="flex items-center gap-2 text-sm"><input v-model="form.permit_ids" type="checkbox" :value="p" class="accent-brand" /> {{ p }}</label>
        </div>
        <p v-if="form.errors.permit_ids" class="mt-1 text-sm text-brand-dark">{{ form.errors.permit_ids }}</p>
      </fieldset>
      <div v-for="f in formFields" :key="f.name" :class="{ 'sm:col-span-2': ['textarea', 'checkbox'].includes(f.type) }">
        <label v-if="f.type === 'checkbox'" class="flex items-center gap-2 text-sm"><input v-model="form[f.name]" type="checkbox" class="accent-brand" /> {{ f.label }}</label>
        <template v-else>
          <label class="label" :for="`f-${f.name}`">{{ f.label }}</label>
          <select v-if="f.type === 'select'" :id="`f-${f.name}`" v-model="form[f.name]" class="field"><option value="">Pilih</option><option v-for="o in f.options" :key="o" :value="o">{{ o }}</option></select>
          <textarea v-else-if="f.type === 'textarea'" :id="`f-${f.name}`" v-model="form[f.name]" rows="3" class="field" />
          <input v-else :id="`f-${f.name}`" v-model="form[f.name]" :type="f.type" :autocomplete="f.type === 'password' ? 'new-password' : 'off'" class="field" />
        </template>
        <p v-if="form.errors[f.name]" class="mt-1 text-sm text-brand-dark">{{ form.errors[f.name] }}</p>
      </div>
      <div class="flex justify-end gap-2 pt-2 sm:col-span-2"><button type="button" class="btn-ghost" @click="editing = null">Batal</button><button :disabled="form.processing" class="btn-primary">Simpan</button></div>
    </form>
  </div>
</template>
