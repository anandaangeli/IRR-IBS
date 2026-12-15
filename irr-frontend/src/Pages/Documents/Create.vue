<script setup>
import ConfirmDelete from '../../Components/ConfirmDelete.vue';
import { ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Check, ChevronLeft, ChevronRight, LoaderCircle, Paperclip, Pencil, Save, Send, Upload, X } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });
// Form buat dokumen: pilih produk, cari site, unggah berkas
const props = defineProps({ permits: Array, required: Object });

const now = new Date();
const month = now.getMonth() + 1; // bulan dan tahun otomatis (hanya untuk pratinjau nomor; server memakai tanggal sekarang)
const year = now.getFullYear();
// Data form yang dikirim ke server saat disimpan
const form = useForm({ permit_id: '', site_id: '', site_info: {}, irr_type: 'NEW', extra: [], files: {} });
watch(() => form.irr_type, (t) => {
  // Ganti tipe IRR: pilihan site dikosongkan
  site.value = null; form.site_id = ''; form.site_info = {}; sites.value = []; siteError.value = '';
  if (t === 'RENEWAL') form.extra = []; // berkas tambahan tidak berlaku untuk Renewal
  form.files = Object.fromEntries(Object.entries(form.files).filter(([k]) => k in props.required[t])); // buang berkas yang kotaknya tidak tampil
});
// Contoh nomor dokumen, hasil pencarian site, dan site yang dipilih
const preview = ref('');
const siteQ = ref('');
const sites = ref([]);
const site = ref(null);
const siteError = ref(''); // pesan jika API hot pipeline gagal dihubungi

// Ambil data JSON dari server tanpa pindah halaman
const getJson = (url) => fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json());

// Pilih produk => tampilkan contoh nomor dokumen
watch(() => form.permit_id, async () => {
  preview.value = form.permit_id ? (await getJson(`/documents/preview-number?permit_id=${form.permit_id}&month=${month}&year=${year}`)).document_no : '';
});
// Daftar site muncul saat kolom diklik; diketik => disaring (jeda 250 ms)
const listOpen = ref(false);
const loading = ref(false);
let t;
const pager = ref({ total: 0, from: 0, to: 0, page: 1, last_page: 1 });
async function findSites(page = 1) {
  loading.value = true;
  siteError.value = '';
  const res = await getJson(`/sites/search?q=${encodeURIComponent(siteQ.value)}&page=${page}&irr_type=${form.irr_type}`);
  if (res.data) { sites.value = res.data; pager.value = res; }
  else { sites.value = []; siteError.value = res.message || 'Pencarian site gagal.'; }
  loading.value = false;
}
const openSites = () => { listOpen.value = true; findSites(); };
watch(siteQ, () => { clearTimeout(t); listOpen.value = true; t = setTimeout(() => findSites(), 250); });
// Kolom info site: [kunci, label]
const siteFields = [['site_name', 'Nama site'], ['address', 'Alamat'], ['region', 'Area'], ['building_type', 'Tipe gedung'], ['total_floor', 'Total lantai'], ['building_tower_count', 'Jumlah tower']];
// Pilih site dari hasil pencarian: isi form dengan datanya
const pick = (s) => { site.value = s; form.site_id = s.site_id; form.site_info = Object.fromEntries(siteFields.map(([k]) => [k, s[k] ?? ''])); listOpen.value = false; siteQ.value = ''; };
// Info site bisa diubah lewat tombol Ubah; disimpan setelah dikonfirmasi
const draft = ref(null); // salinan yang sedang diubah, null = hanya lihat
const confirmEdit = ref(false);
const applyEdit = () => { form.site_info = draft.value; draft.value = null; confirmEdit.value = false; };
watch(() => form.site_id, () => (draft.value = null)); // ganti site => batal ubah
// Simpan berkas per jenis; addExtra untuk berkas tambahan; drop untuk drag & drop
const setFile = (type, file) => { if (file) form.files = { ...form.files, [type]: file }; };
const addExtra = (e) => { form.extra = [...form.extra, ...e.target.files]; e.target.value = ''; };
const drop = (type, e) => setFile(type, e.dataTransfer.files[0]);
const removing = ref(null); // nomor berkas yang mau dihapus
// Simpan sebagai draft, atau simpan lalu langsung kirim (dikonfirmasi dulu)
const sending = ref(false);
const mode = ref(''); // tombol mana yang sedang diproses
const save = (send) => { sending.value = false; mode.value = send ? 'send' : 'draft'; form.transform((d) => ({ ...d, send: send ? 1 : 0 })).post('/documents', { forceFormData: true }); };
// Batal: tanya dulu kalau form sudah diisi
const leaving = ref(false);
const leave = () => (form.isDirty ? (leaving.value = true) : router.visit('/documents'));
</script>

<template>
  <div class="mb-5">
    <h1 class="text-2xl font-bold">Buat dokumen IRR</h1>
    <p class="text-sm text-mute">Kolom bertanda <span class="text-brand">*</span> wajib diisi. Berkas boleh menyusul kalau disimpan sebagai draft.</p>
  </div>

  <form @submit.prevent="save(false)">
    <div class="grid items-start gap-4 lg:grid-cols-[1fr_380px]">
      <section class="space-y-5 rounded-md border border-line bg-white p-5">
        <h2 class="font-semibold">Informasi dokumen</h2>
        <div>
          <span class="label">Jenis IRR <span class="text-brand">*</span></span>
          <div class="inline-flex rounded-md border border-line p-0.5" role="group">
            <button v-for="[v, l] in [['NEW', 'New'], ['RENEWAL', 'Renewal']]" :key="v" type="button" class="rounded px-5 py-1.5 text-sm font-medium"
              :class="form.irr_type === v ? 'bg-brand text-white' : 'text-mute hover:text-ink'" :aria-pressed="form.irr_type === v" @click="form.irr_type = v">{{ l }}</button>
          </div>
        </div>

        <div>
          <label class="label" for="permit">Produk <span class="text-brand">*</span></label>
          <select id="permit" v-model="form.permit_id" class="field">
            <option value="">Pilih produk</option>
            <option v-for="p in permits" :key="p.permit_id" :value="p.permit_id">{{ p.permit_id }} - {{ p.permit_desc }}</option>
          </select>
          <p v-if="form.errors.permit_id" class="err">{{ form.errors.permit_id }}</p>
        </div>

        <div class="rounded-md bg-paper px-4 py-3 text-sm">
          <span class="text-mute">Nomor dokumen (otomatis)</span>
          <div class="font-mono text-base font-medium">{{ preview || '-' }}</div>
          <div v-if="preview" class="text-xs text-mute">Nomor final ditetapkan saat disimpan.</div>
        </div>

        <div>
          <label class="label" for="site">Site <span class="text-brand">*</span></label>
          <input id="site" v-model="siteQ" autocomplete="off" :placeholder="site ? `${site.site_id} - ${site.site_name}` : 'Klik untuk melihat daftar, atau ketik Site ID / nama'" class="field"
            @focus="openSites" @click="listOpen || openSites()" @blur="listOpen = false" @keydown.esc="listOpen = false" />
          <!-- daftar ikut mendorong isi di bawahnya, bukan menutupi -->
          <div v-if="listOpen && !siteError" class="mt-1 overflow-hidden rounded-md border border-line bg-white" @mousedown.prevent>
            <ul :key="pager.page" class="max-h-52 divide-y divide-line overflow-y-auto overscroll-contain [scrollbar-width:thin]">
              <li v-if="loading" class="px-3 py-2 text-sm text-mute">Memuat…</li>
              <li v-else-if="!sites.length" class="px-3 py-2 text-sm text-mute">Site tidak ditemukan.</li>
              <template v-else>
                <li v-for="s in sites" :key="s.site_id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-paper" @click="pick(s)">{{ s.site_id }} - {{ s.site_name }} <span class="text-mute">{{ s.region || s.building_type }}</span></button></li>
              </template>
            </ul>
            <!-- jumlah data dan pindah halaman -->
            <div v-if="pager.total" class="flex items-center justify-between gap-2 border-t border-line bg-paper px-3 py-1.5 text-xs text-mute">
              <span>Menampilkan {{ pager.from }}–{{ pager.to }} dari {{ pager.total.toLocaleString('id-ID') }} site</span>
              <span class="flex items-center gap-1.5">
                <button type="button" class="icon-btn h-7 w-7 bg-white disabled:opacity-40" aria-label="Halaman sebelumnya" :disabled="loading || pager.page <= 1" @click="findSites(pager.page - 1)"><ChevronLeft class="h-4 w-4" /></button>
                <span class="font-medium text-ink">{{ pager.page }} / {{ pager.last_page }}</span>
                <button type="button" class="icon-btn h-7 w-7 bg-white disabled:opacity-40" aria-label="Halaman berikutnya" :disabled="loading || pager.page >= pager.last_page" @click="findSites(pager.page + 1)"><ChevronRight class="h-4 w-4" /></button>
              </span>
            </div>
          </div>
          <p v-if="siteError" role="alert" class="err">{{ siteError }}</p>
          <p v-if="form.errors.site_id" class="err">{{ form.errors.site_id }}</p>
          <!-- info site: lihat dulu, ubah lewat tombol -->
          <div v-if="site" class="mt-3 rounded-md border border-line bg-paper p-4">
            <div class="flex items-center justify-between gap-3">
              <p class="text-xs text-mute">Informasi site dari hot pipeline</p>
              <button v-if="!draft" type="button" class="btn-ghost rounded-lg !px-3 !py-1.5 text-xs" @click="draft = { ...form.site_info }"><Pencil class="h-3.5 w-3.5" />Ubah</button>
            </div>
            <dl v-if="!draft" class="mt-2 grid gap-x-4 gap-y-3 sm:grid-cols-2">
              <div v-for="[k, l] in siteFields" :key="k" :class="k === 'address' && 'sm:col-span-2'">
                <dt class="text-xs text-mute">{{ l }}</dt>
                <dd class="break-words text-sm font-medium">{{ form.site_info[k] || '-' }}</dd>
                <p v-if="form.errors[`site_info.${k}`]" class="err">{{ form.errors[`site_info.${k}`] }}</p>
              </div>
            </dl>
            <div v-else class="mt-2 grid gap-3 sm:grid-cols-2" @keydown.enter.prevent>
              <div v-for="[k, l] in siteFields" :key="k" :class="k === 'address' && 'sm:col-span-2'">
                <label class="label !text-xs !text-mute" :for="`si-${k}`">{{ l }}</label>
                <input :id="`si-${k}`" v-model="draft[k]" :type="['total_floor', 'building_tower_count'].includes(k) ? 'number' : 'text'" min="0" class="field" />
              </div>
              <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" class="btn-ghost rounded-lg !py-1.5" @click="draft = null">Batal</button>
                <button type="button" class="btn-brand rounded-lg !py-1.5" @click="confirmEdit = true"><Check class="h-4 w-4" />Simpan perubahan</button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="min-w-0 space-y-4">
        <div class="space-y-3 rounded-md border border-line bg-white p-5">
          <h2 class="font-semibold">Berkas pendukung <span class="text-brand">*</span></h2>
          <p class="text-xs text-mute">Wajib saat dikirim, boleh menyusul untuk draft. PDF, Excel, Word, atau gambar (jpg, png, gif, webp), maksimal 10 MB per berkas.</p>
          <label v-for="(label, type) in required[form.irr_type]" :key="type" class="flex min-w-0 cursor-pointer items-center gap-3 rounded-md border px-3 py-2.5 text-sm hover:border-ink"
            :class="form.files[type] ? 'border-emerald-300 bg-emerald-50' : 'border-dashed border-line'" @dragover.prevent @drop.prevent="drop(type, $event)">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md" :class="form.files[type] ? 'bg-emerald-500 text-white' : 'bg-paper text-mute'"><component :is="form.files[type] ? Check : Upload" class="h-4 w-4" /></span>
            <span class="min-w-0">
              <span class="block font-medium">{{ label }} <span class="text-brand">*</span></span>
              <span class="block truncate text-xs text-mute" :title="form.files[type]?.name">{{ form.files[type]?.name || 'Seret berkas ke sini atau klik' }}</span>
              <span v-if="form.errors[`files.${type}`]" class="err block">{{ form.errors[`files.${type}`] }}</span>
            </span>
            <input type="file" class="sr-only" @change="setFile(type, $event.target.files[0])" />
          </label>
        </div>
        <div v-if="form.irr_type !== 'RENEWAL'" class="space-y-2 rounded-md border border-line bg-white p-5">
          <h2 class="font-semibold">Berkas tambahan <span class="text-sm font-normal text-mute">(opsional)</span></h2>
          <ul v-if="form.extra.length" class="divide-y divide-line text-sm">
            <li v-for="(f, i) in form.extra" :key="i" class="flex min-w-0 items-center justify-between gap-3 py-1.5">
              <span class="flex min-w-0 items-center gap-1.5"><Paperclip class="h-3.5 w-3.5 shrink-0 text-mute" /><span class="min-w-0 truncate" :title="f.name">{{ f.name }}</span></span>
              <button type="button" class="icon-btn h-7 w-7 hover:border-brand hover:text-brand" title="Hapus" :aria-label="`Hapus ${f.name}`" @click="removing = i"><X class="h-3.5 w-3.5" /></button>
            </li>
          </ul>
          <label class="btn-ghost cursor-pointer rounded-lg"><Paperclip class="h-4 w-4" />Pilih berkas<input type="file" multiple class="sr-only" @change="addExtra" /></label>
          <p v-for="(m, k) in form.errors" :key="k" v-show="String(k).startsWith('extra')" class="err">{{ m }}</p>
        </div>
      </section>
    </div>

    <div class="mt-4 flex justify-end gap-2 border-t border-line pt-4">
      <span v-if="draft" class="self-center text-xs text-mute">Selesaikan dulu perubahan info site.</span>
      <button type="button" class="btn-ghost rounded-lg" @click="leave">Batal</button>
      <button :disabled="form.processing || !!draft" class="btn-ghost rounded-lg"><LoaderCircle v-if="form.processing && mode === 'draft'" class="h-4 w-4 animate-spin" /><Save v-else class="h-4 w-4" />{{ form.processing && mode === 'draft' ? 'Menyimpan…' : 'Simpan sebagai draft' }}</button>
      <button type="button" :disabled="form.processing || !!draft" class="btn-brand rounded-lg" @click="sending = true"><LoaderCircle v-if="form.processing && mode === 'send'" class="h-4 w-4 animate-spin" /><Send v-else class="h-4 w-4" />{{ form.processing && mode === 'send' ? 'Menyimpan…' : 'Simpan &amp; kirim' }}</button>
    </div>
  </form>

  <ConfirmDelete v-if="removing !== null" :name="form.extra[removing].name" note="akan dihapus dari daftar unggahan." @yes="form.extra.splice(removing, 1); removing = null" @no="removing = null" />
  <ConfirmDelete v-if="sending" title="Simpan dan kirim?" yes="Ya, kirim" :icon="Send" name="Dokumen ini" note="akan dikirim ke Verifikasi 1 dan tidak bisa dihapus lagi." @yes="save(true)" @no="sending = false" />
  <ConfirmDelete v-if="confirmEdit" title="Simpan perubahan info site?" yes="Ya, simpan" :icon="Check" :name="form.site_id" note="akan memakai data yang kamu ubah." @yes="applyEdit" @no="confirmEdit = false" />
  <ConfirmDelete v-if="leaving" title="Batalkan pembuatan dokumen?" yes="Ya, batalkan" :icon="X" name="Isian form" note="akan hilang dan tidak disimpan." @yes="router.visit('/documents')" @no="leaving = false" />
</template>
