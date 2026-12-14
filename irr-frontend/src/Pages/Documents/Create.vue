<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Paperclip } from 'lucide-vue-next';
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
// Cari site setelah mengetik minimal 2 huruf (jeda 250 ms)
let t;
watch(siteQ, (v) => {
  clearTimeout(t);
  t = setTimeout(async () => {
    siteError.value = '';
    if (v.length < 2) { sites.value = []; return; }
    const res = await getJson(`/sites/search?q=${encodeURIComponent(v)}&irr_type=${form.irr_type}`);
    if (Array.isArray(res)) sites.value = res;
    else { sites.value = []; siteError.value = res.message || 'Pencarian site gagal.'; }
  }, 250);
});
// Kolom info site: [kunci, label]
const siteFields = [['site_name', 'Nama site'], ['address', 'Alamat'], ['region', 'Area'], ['building_type', 'Tipe gedung'], ['total_floor', 'Total lantai'], ['building_tower_count', 'Jumlah tower']];
// Pilih site dari hasil pencarian: isi form dengan datanya
const pick = (s) => { site.value = s; form.site_id = s.site_id; form.site_info = Object.fromEntries(siteFields.map(([k]) => [k, s[k] ?? ''])); sites.value = []; siteQ.value = ''; };
// Simpan berkas per jenis; addExtra untuk berkas tambahan; drop untuk drag & drop
const setFile = (type, file) => { if (file) form.files = { ...form.files, [type]: file }; };
const addExtra = (e) => { form.extra = [...form.extra, ...e.target.files]; e.target.value = ''; };
const drop = (type, e) => setFile(type, e.dataTransfer.files[0]);
</script>

<template>
  <h1 class="mb-5 text-2xl font-semibold">Buat dokumen IRR</h1>
  <form class="grid items-start gap-6 lg:grid-cols-[1fr_380px]" @submit.prevent="form.post('/documents', { forceFormData: true })">
    <section class="card space-y-5 p-6">
      <div>
        <span class="label">Jenis IRR</span>
        <div class="inline-flex rounded border border-line p-0.5" role="group">
          <button v-for="[v, l] in [['NEW', 'New'], ['RENEWAL', 'Renewal']]" :key="v" type="button" class="rounded px-5 py-1.5 text-sm font-medium"
            :class="form.irr_type === v ? 'bg-ink text-white' : 'text-mute hover:text-ink'" :aria-pressed="form.irr_type === v" @click="form.irr_type = v">{{ l }}</button>
        </div>
      </div>

      <div>
          <label class="label" for="permit">Produk</label>
          <select id="permit" v-model="form.permit_id" class="field">
            <option value="">Pilih produk</option>
            <option v-for="p in permits" :key="p.permit_id" :value="p.permit_id">{{ p.permit_id }} - {{ p.permit_desc }}</option>
          </select>
          <p v-if="form.errors.permit_id" class="mt-1 text-sm text-brand-dark">{{ form.errors.permit_id }}</p>
      </div>

      <div class="rounded bg-paper px-4 py-3 text-sm">
        <span class="text-mute">Nomor dokumen</span>
        <div class="font-mono text-base font-medium">{{ preview || '-' }}</div>
        <div v-if="preview" class="text-xs text-mute">Nomor final ditetapkan saat disimpan.</div>
      </div>

      <div class="relative">
        <label class="label" for="site">Site</label>
        <input id="site" v-model="siteQ" autocomplete="off" :placeholder="site ? `${site.site_id} - ${site.site_name}` : 'Ketik Site ID atau nama site (hot pipeline)'" class="field" />
        <ul v-if="sites.length" class="card absolute z-10 mt-1 w-full shadow-lg">
          <li v-for="s in sites" :key="s.site_id"><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-paper" @click="pick(s)">{{ s.site_id }} - {{ s.site_name }} <span class="text-mute">{{ s.region || s.building_type }}</span></button></li>
        </ul>
        <p v-if="siteError" role="alert" class="mt-1 text-sm text-brand-dark">{{ siteError }}</p>
        <div v-if="site" class="mt-3 grid gap-3 border-l-2 border-brand pl-3 sm:grid-cols-2">
          <p class="text-sm text-mute sm:col-span-2">Terisi dari hot pipeline. Ubah bila data di lapangan berbeda.</p>
          <div v-for="[k, l] in siteFields" :key="k" :class="k === 'address' ? 'sm:col-span-2' : ''">
            <label class="label !text-xs !text-mute" :for="`si-${k}`">{{ l }}</label>
            <input :id="`si-${k}`" v-model="form.site_info[k]" :type="['total_floor', 'building_tower_count'].includes(k) ? 'number' : 'text'" class="field" />
            <p v-if="form.errors[`site_info.${k}`]" class="text-sm text-brand-dark">{{ form.errors[`site_info.${k}`] }}</p>
          </div>
        </div>
        <p v-if="form.errors.site_id" class="mt-1 text-sm text-brand-dark">{{ form.errors.site_id }}</p>
      </div>
    </section>

    <section class="min-w-0 space-y-4">
      <div class="card space-y-3 p-6">
        <h2 class="card-title !mb-0">Berkas pendukung</h2>
        <p class="text-sm text-mute">Semuanya wajib. PDF, Excel, Word, atau gambar (jpg, png, gif, webp), maksimal 10 MB per berkas.</p>
        <label v-for="(label, type) in required[form.irr_type]" :key="type" class="block min-w-0 cursor-pointer rounded border border-dashed border-line px-4 py-3 text-sm hover:border-ink"
          :class="form.files[type] ? 'border-solid bg-paper' : ''" @dragover.prevent @drop.prevent="drop(type, $event)">
          <span class="font-medium">{{ label }}</span>
          <span class="mt-0.5 flex min-w-0 items-center gap-1.5" :class="form.files[type] ? 'text-ink' : 'text-mute'"><Paperclip class="h-3.5 w-3.5 shrink-0" /><span class="min-w-0 truncate" :title="form.files[type]?.name">{{ form.files[type]?.name || 'Seret berkas ke sini atau klik' }}</span></span>
          <input type="file" class="sr-only" @change="setFile(type, $event.target.files[0])" />
          <span v-if="form.errors[`files.${type}`]" class="mt-1 block text-brand-dark">{{ form.errors[`files.${type}`] }}</span>
        </label>
      </div>
      <div v-if="form.irr_type !== 'RENEWAL'" class="card space-y-2 p-6">
        <h2 class="card-title !mb-0">Berkas tambahan</h2>
        <p class="text-sm text-mute">Opsional. Tambahkan berkas pendukung lain jika ada.</p>
        <ul v-if="form.extra.length" class="divide-y divide-line text-sm">
          <li v-for="(f, i) in form.extra" :key="i" class="flex min-w-0 items-center justify-between gap-3 py-1.5"><span class="flex min-w-0 items-center gap-1.5"><Paperclip class="h-3.5 w-3.5 shrink-0 text-mute" /><span class="min-w-0 truncate" :title="f.name">{{ f.name }}</span></span><button type="button" class="shrink-0 text-mute hover:text-brand-dark" @click="form.extra.splice(i, 1)">Hapus</button></li>
        </ul>
        <label class="btn-ghost cursor-pointer">Pilih berkas<input type="file" multiple class="sr-only" @change="addExtra" /></label>
        <p v-for="(m, k) in form.errors" :key="k" v-show="String(k).startsWith('extra')" class="text-sm text-brand-dark">{{ m }}</p>
      </div>
      <button :disabled="form.processing" class="btn-brand w-full">Simpan sebagai draft</button>
    </section>
  </form>
</template>
