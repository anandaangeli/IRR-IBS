<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import ApprovalFlow from '../../Components/ApprovalFlow.vue';
import SearchBar from '../../Components/SearchBar.vue';
import Pager from '../../Components/Pager.vue';
import ConfirmDelete from '../../Components/ConfirmDelete.vue';
import vDialog from '../../dialog';
import DateField from '../../Components/DateField.vue';

defineOptions({ layout: AppLayout });
// Satu halaman untuk produk, approval matrix, dan pengguna; kolomnya dari server
const props = defineProps({ resource: String, config: Object, rows: Object, filters: Object, matrix: Array, searchBy: Array, selects: Array });

const filtered = computed(() => Object.values(props.filters).some(Boolean));
const search = (v) => router.get(`/admin/${props.resource}`, v, { preserveState: true, replace: true });

// Produk terpilih di approval matrix
const permitId = ref(props.matrix?.[0]?.permit_id ?? '');
watch(() => props.matrix, (m) => { if (m && !m.some((p) => p.permit_id === permitId.value)) permitId.value = m[0]?.permit_id ?? ''; });

// Kata benda di tombol dan pesan; halaman lain tetap memakai teks umum
const noun = computed(() => (props.resource === 'users' ? ' pengguna' : ''));
const listFields = computed(() => props.config.fields.filter((f) => f.list));
const editing = ref(null); // null | 'new' | id
const editRow = ref(null); // baris approval matrix yang sedang diubah
const confirmDelete = ref(null);
const blank = () => ({
  ...Object.fromEntries(props.config.fields.map((f) => [f.name, f.type === 'checkbox' ? true : ''])),
  ...(props.resource === 'approvals' && { permit_ids: [], lvl_approval: 1, all_permits: false }),
});
const form = useForm(blank());

// Buka form tambah (tanpa row) atau ubah (dengan row)
function open(row) {
  editing.value = row ? row.id : 'new';
  editRow.value = row ?? null;
  form.clearErrors();
  form.defaults(row ? Object.fromEntries(props.config.fields.map((f) => [f.name, f.type === 'password' ? '' : row[f.name] ?? (f.type === 'checkbox' ? false : '')])) : blank()).reset();
}
// Tambah orang ke produk yang sedang dipilih
function addFor(id) { open(null); form.defaults({ ...blank(), permit_ids: [id] }).reset(); }

// Approval matrix: Level dan Langkah diisi terpisah, dan produk bisa lebih dari satu saat menambah
const isMatrix = computed(() => props.resource === 'approvals');
const manyPermits = computed(() => isMatrix.value && editing.value === 'new');
const permitOptions = computed(() => props.config.fields.find((f) => f.name === 'permit_id')?.options ?? []);
const formFields = computed(() => (isMatrix.value
  ? props.config.fields.filter((f) => !['permit_id', 'type', 'lvl_approval'].includes(f.name))
  : [...props.config.fields].sort((a, b) => (a.name === 'is_active') - (b.name === 'is_active')))); // saklar Aktif paling bawah
// Level: 1 Checker 1, 2 Checker 2, 3 Approval. Langkah: urutan approval
const levelOptions = [
  { v: 'CHECKER1', l: 'Level 1' }, { v: 'CHECKER2', l: 'Level 2' },
  { v: 'APPROVAL', l: 'Level 3' },
];
// Jumlah produk yang punya baris sama persis (orang, level, langkah, masa berlaku) dengan yang sedang diubah
const samaEdit = computed(() => {
  const d = editRow.value;
  if (!isMatrix.value || !d || editing.value === 'new') return 0;
  const key = (i) => [i.nik, i.type, i.lvl_approval, i.valid_fr, i.valid_to].join('|');
  return (props.matrix ?? []).filter((p) => p.steps.some((s) => s.items.some((i) => key(i) === key(d)))).length;
});
const pakaiLangkah = computed(() => form.type === 'APPROVAL');
// Checker selalu langkah 1; Approval default langkah 1 kalau belum diisi
watch(() => form.type, (t) => { if (isMatrix.value && (t !== 'APPROVAL' || !form.lvl_approval)) form.lvl_approval = 1; });

// Lebar tetap kolom pendek di tabel pengguna, sisa ruang dibagi untuk Nama dan Email
const lebarKolom = computed(() => (props.resource === 'users'
  ? { nik: 'w-20', salutation: 'w-20', department: 'w-32', role: 'w-28', is_active: 'w-[72px]' }
  : {}));

// Judul bagian dan kolom yang lebar penuh, per halaman
const bagian = {
  approvals: { nik: 'Orang yang bertugas', valid_fr: 'Masa berlaku (kosongkan kalau berlaku terus)' },
  users: { nik: 'Data diri', department: 'Akses akun' },
}[props.resource] ?? {};
const lebar = (f) => ['textarea', 'checkbox', 'password'].includes(f.type) || (isMatrix.value && f.name === 'nik') || (props.resource === 'users' && ['name', 'email'].includes(f.name));
// Password hanya wajib saat menambah
const wajib = (f) => (f.type === 'password' ? editing.value === 'new' : f.required);
// Tutup form; kalau isian sudah diubah, tanya dulu
const confirmClose = ref(false);
const close = () => { if (form.isDirty) confirmClose.value = true; else editing.value = null; };
const discard = () => { confirmClose.value = false; editing.value = null; };
// Peringatan browser kalau halaman dimuat ulang/ditutup saat isian belum disimpan
const warn = (e) => { if (editing.value && form.isDirty) e.preventDefault(); };
onMounted(() => window.addEventListener('beforeunload', warn));
onUnmounted(() => window.removeEventListener('beforeunload', warn));
// Gagal simpan: pindahkan kursor ke kolom error pertama
const formEl = ref(null);
const toError = () => nextTick(() => formEl.value?.querySelector('[aria-invalid="true"]')?.focus());
// Atribut aksesibilitas tiap kolom: wajib diisi dan sambungan ke pesan error
const a11y = (name, required) => ({
  name, 'aria-required': required ? 'true' : undefined,
  'aria-invalid': form.errors[name] ? 'true' : undefined, 'aria-describedby': form.errors[name] ? `err-${name}` : undefined,
});
const done = { preserveScroll: true, onSuccess: () => (editing.value = null), onError: toError };
const save = () => (editing.value === 'new' ? form.post(`/admin/${props.resource}`, done) : form.put(`/admin/${props.resource}/${editing.value}`, done));
const removing = ref(false);
const remove = (id, allPermits) => router.delete(`/admin/${props.resource}/${id}${allPermits ? '?all_permits=1' : ''}`, { preserveScroll: true, onStart: () => (removing.value = true), onFinish: () => { removing.value = false; confirmDelete.value = null; } });
// Delegasi yang masa berlakunya sudah lewat (semua produk), bisa dihapus sekaligus
const expired = computed(() => (props.matrix ?? []).flatMap((p) => p.steps.flatMap((s) => s.items.filter((i) => i.state === 'expired'))));
const confirmExpired = ref(false);
const removeExpired = () => router.delete('/admin/approvals/expired', { preserveScroll: true, onStart: () => (removing.value = true), onFinish: () => { removing.value = false; confirmExpired.value = false; } });
// Nama data yang mau dihapus, tampil di popup
const deleting = computed(() => props.rows?.data.find((r) => r.id === confirmDelete.value));
</script>

<template>
  <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0 flex-1">
      <h1 class="text-[28px] font-bold leading-9">{{ config.title }}</h1>
      <p v-if="config.hint" class="mt-2 text-[15px] text-mute">{{ config.hint }}</p>
    </div>
    <button class="btn-brand rounded-lg" :disabled="matrix && !matrix.length" @click="matrix ? addFor(permitId) : open(null)"><Plus class="h-4 w-4" />Tambah{{ noun }}</button>
  </div>

  <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-paper p-3">
    <!-- approval matrix cukup pilih produk, tanpa pencarian -->
    <select v-if="matrix" v-model="permitId" aria-label="Produk" class="field !w-auto">
      <option v-for="p in matrix" :key="p.permit_id" :value="p.permit_id">{{ p.permit_desc }} ({{ p.permit_id }})</option>
    </select>
    <SearchBar v-else :key="resource" :q="filters.q" :by="filters.by" :options="searchBy" :selects="selects" :values="filters" @search="search" />
    <button v-if="expired.length" type="button" class="btn-ghost rounded-lg" @click="confirmExpired = true"><Trash2 class="h-4 w-4" />Hapus delegasi kedaluwarsa ({{ expired.length }})</button>
  </div>
  <div v-if="$page.props.errors.delete" role="alert" class="mb-4 rounded-md border border-brand/40 bg-brand-soft px-4 py-2.5 text-sm font-medium text-brand-dark">{{ $page.props.errors.delete }}</div>

  <ApprovalFlow v-if="matrix" :matrix="matrix" :permit-id="permitId" @edit="open" @remove="remove" />
  <div v-else class="overflow-x-auto rounded-md border border-line bg-white">
    <table class="w-full table-fixed break-words text-left text-[13px]" :class="resource !== 'users' && 'min-w-[800px]'">
      <thead class="bg-blue-100 text-[11px] uppercase tracking-wider text-blue-800">
        <tr class="[&>th]:whitespace-nowrap [&>th]:py-2.5" :class="resource === 'users' ? '[&>th]:px-3' : '[&>th]:px-4'">
          <th v-for="f in listFields" :key="f.name" :class="lebarKolom[f.name]">{{ f.label }}</th><th class="w-28 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-line">
        <tr v-for="row in rows.data" :key="row.id" class="[&>td]:py-2 hover:bg-paper" :class="resource === 'users' ? '[&>td]:px-3' : '[&>td]:px-4'">
          <td v-for="f in listFields" :key="f.name" :class="f.name === 'nik' && 'tabular-nums'">
            <span v-if="f.type === 'checkbox'" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="row[f.name] ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600'">{{ row[f.name] ? 'Ya' : 'Tidak' }}</span>
            <!-- garis bawah jadi spasi supaya CORPORATE_FINANCE turun baris per kata -->
            <template v-else-if="f.name === 'department'">{{ row[f.name]?.replaceAll('_', ' ') ?? '-' }}</template>
            <template v-else>{{ row[f.name] ?? '-' }}</template>
          </td>
          <td class="whitespace-nowrap text-right">
            <button class="icon-btn hover:border-blue-600 hover:text-blue-600" title="Ubah" :aria-label="`Ubah ${row.name || row.permit_id}`" @click="open(row)"><Pencil class="h-4 w-4" /></button>
            <button v-if="config.deletable" class="icon-btn ml-1.5 hover:border-brand hover:text-brand" title="Hapus" :aria-label="`Hapus ${row.name || row.permit_id}`" @click="confirmDelete = row.id"><Trash2 class="h-4 w-4" /></button>
          </td>
        </tr>
        <tr v-if="!rows.data.length"><td :colspan="listFields.length + 1" class="px-4 py-10 text-center text-mute">{{ filtered ? `Tidak ada${noun || ' data'} yang cocok. Ubah kata kunci atau filternya.` : `Belum ada${noun || ' data'}. Klik Tambah${noun} untuk memulai.` }}</td></tr>
      </tbody>
    </table>
  </div>
  <Pager v-if="!matrix" :page="rows" unit="data" />

  <ConfirmDelete v-if="deleting" :name="deleting.name || deleting.permit_id" :note="noun ? 'tidak bisa masuk lagi dan dikeluarkan dari approval matrix. Riwayat dokumennya tetap tersimpan.' : undefined" :busy="removing" :yes="noun ? `Hapus${noun}` : undefined" @yes="remove(deleting.id)" @no="confirmDelete = null" />

  <ConfirmDelete v-if="confirmExpired" :name="`${expired.length} delegasi kedaluwarsa`" note="di semua produk akan dihapus dan tidak bisa dikembalikan." :busy="removing" @yes="removeExpired" @no="confirmExpired = false" />

  <ConfirmDelete v-if="confirmClose" title="Buang isian?" name="Perubahan" note="yang belum disimpan akan hilang." yes="Buang isian" :icon="X" @yes="discard" @no="confirmClose = false" />

  <!-- popup tambah / ubah -->
  <div v-if="editing" class="fixed inset-0 z-20 flex items-center justify-center bg-ink/40 p-4 backdrop-blur-sm" @click.self="close">
    <form ref="formEl" v-dialog="close" class="flex max-h-full w-full max-w-lg flex-col overflow-hidden rounded-lg bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="judul-form" @submit.prevent="save">
      <div class="flex items-center gap-3 border-b border-line px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand"><component :is="editing === 'new' ? Plus : Pencil" class="h-[18px] w-[18px]" /></span>
        <div class="min-w-0 flex-1">
          <h2 id="judul-form" class="font-semibold leading-tight">{{ editing === 'new' ? 'Tambah' : 'Ubah' }} {{ config.title.toLowerCase() }}</h2>
          <p class="text-xs text-mute">Kolom bertanda <span class="text-brand">*</span> wajib diisi.</p>
        </div>
        <button type="button" class="icon-btn border-transparent hover:bg-paper" title="Tutup" aria-label="Tutup" @click="close"><X class="h-4 w-4" /></button>
      </div>

      <div class="grid gap-4 overflow-y-auto overscroll-contain p-5 sm:grid-cols-2">
        <!-- approval matrix: produk dulu, lalu level dan langkah -->
        <template v-if="isMatrix">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-mute sm:col-span-2">Produk dan giliran</p>
          <fieldset v-if="manyPermits" class="sm:col-span-2">
            <legend class="label">Produk <span class="text-brand">*</span></legend>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
              <label v-for="p in permitOptions" :key="p" class="flex cursor-pointer items-center gap-2 rounded-md border border-line px-3 py-2 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-soft"><input v-model="form.permit_ids" type="checkbox" :value="p" v-bind="a11y('permit_ids')" class="accent-brand" />{{ p }}</label>
            </div>
            <p v-if="form.errors.permit_ids" id="err-permit_ids" class="err">{{ form.errors.permit_ids }}</p>
          </fieldset>
          <div v-else class="sm:col-span-2">
            <label class="label" for="f-permit">Produk <span class="text-brand">*</span></label>
            <select id="f-permit" v-model="form.permit_id" v-bind="a11y('permit_id', true)" class="field"><option value="">Pilih</option><option v-for="p in permitOptions" :key="p" :value="p">{{ p }}</option></select>
            <p v-if="form.errors.permit_id" id="err-permit_id" class="err">{{ form.errors.permit_id }}</p>
          </div>
          <div :class="!pakaiLangkah && 'sm:col-span-2'">
            <label class="label" for="f-level">Level <span class="text-brand">*</span></label>
            <select id="f-level" v-model="form.type" v-bind="a11y('type', true)" class="field"><option value="">Pilih</option><option v-for="o in levelOptions" :key="o.v" :value="o.v">{{ o.l }}</option></select>
            <p v-if="form.errors.type" id="err-type" class="err">{{ form.errors.type }}</p>
          </div>
          <div v-if="pakaiLangkah">
            <label class="label" for="f-langkah">Langkah <span class="text-brand">*</span></label>
            <input id="f-langkah" v-model="form.lvl_approval" v-bind="a11y('lvl_approval', true)" type="number" min="1" class="field" />
            <p v-if="form.errors.lvl_approval" id="err-lvl_approval" class="err">{{ form.errors.lvl_approval }}</p>
          </div>
          <!-- keterangan selebar form supaya dua kolom di atas tetap sejajar -->
          <p v-if="pakaiLangkah" class="-mt-2 text-xs text-mute sm:col-span-2">Langkah adalah urutan giliran approval: 1 dulu, baru 2, dan seterusnya.</p>
        </template>
        <template v-for="f in formFields" :key="f.name">
        <!-- judul bagian -->
        <p v-if="bagian[f.name]" class="border-t border-line pt-3 first:border-0 first:pt-0 text-[11px] font-semibold uppercase tracking-wider text-mute sm:col-span-2">{{ bagian[f.name] }}</p>
        <div :class="{ 'sm:col-span-2': lebar(f) }">
          <!-- checkbox jadi saklar -->
          <label v-if="f.type === 'checkbox'" class="flex cursor-pointer items-center justify-between rounded-md border border-line px-3 py-2.5 text-sm font-medium">
            {{ f.label }}
            <input v-model="form[f.name]" type="checkbox" class="peer sr-only" />
            <span class="relative h-5 w-9 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand peer-checked:after:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40"></span>
          </label>
          <template v-else>
            <label class="label" :for="`f-${f.name}`">{{ f.label }}
              <span v-if="wajib(f)" class="text-brand" aria-hidden="true">*</span><span v-else class="font-normal text-mute">(opsional)</span></label>
            <select v-if="f.type === 'select'" :id="`f-${f.name}`" v-model="form[f.name]" v-bind="a11y(f.name, wajib(f))" class="field"><option value="">Pilih {{ f.label.toLowerCase() }}</option><option v-for="o in f.options" :key="o" :value="o">{{ o }}</option></select>
            <textarea v-else-if="f.type === 'textarea'" :id="`f-${f.name}`" v-model="form[f.name]" v-bind="a11y(f.name, wajib(f))" :placeholder="f.placeholder" rows="3" class="field" />
            <DateField v-else-if="f.type === 'date'" :id="`f-${f.name}`" v-model="form[f.name]" v-bind="a11y(f.name, wajib(f))" class="field" />
            <input v-else :id="`f-${f.name}`" v-model="form[f.name]" v-bind="a11y(f.name, wajib(f))" :spellcheck="f.type === 'email' || f.name === 'nik' ? 'false' : undefined" :type="f.type" :placeholder="f.placeholder" :autocomplete="f.type === 'password' ? 'new-password' : 'off'" class="field" />
          </template>
          <p v-if="f.type === 'password' && editing !== 'new'" class="mt-1 text-xs text-mute">Kosongkan kalau password tidak diganti.</p>
          <p v-if="form.errors[f.name]" :id="`err-${f.name}`" class="err">{{ form.errors[f.name] }}</p>
        </div>
        </template>
        <!-- ubah sekaligus di semua produk yang barisnya sama persis -->
        <label v-if="samaEdit > 1" class="flex cursor-pointer items-center gap-2 rounded-md border border-line px-3 py-2.5 text-sm has-[:checked]:border-brand has-[:checked]:bg-brand-soft sm:col-span-2">
          <input v-model="form.all_permits" type="checkbox" class="accent-brand" />Ubah juga di semua produk ({{ samaEdit }} produk)
        </label>
      </div>

      <div class="flex justify-end gap-2 border-t border-line bg-paper px-5 py-3">
        <button type="button" class="btn-ghost rounded-lg" @click="close">Batal</button>
        <button :disabled="form.processing" class="btn-brand rounded-lg"><Check class="h-4 w-4" />{{ form.processing ? 'Menyimpan…' : `Simpan${noun}` }}</button>
      </div>
    </form>
  </div>
</template>
