<script setup>
import ConfirmDelete from '../../Components/ConfirmDelete.vue';
import { nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Check, ChevronLeft, ChevronRight, LoaderCircle, Paperclip, Pencil, Send, Upload, X } from 'lucide-vue-next';
import AppLayout from '../../Layouts/AppLayout.vue';
import { xsrf } from '../../xsrf';

defineOptions({ layout: AppLayout });
// Form buat dokumen: pilih produk, cari site, unggah berkas
const props = defineProps({ permits: Array, required: Object, draft: Object }); // draft: diisi kalau melanjutkan

// Data form yang dikirim ke server saat disimpan
const d = props.draft;
const form = useForm({ permit_id: d?.permit_id || '', site_id: d?.site_id || '', site_info: { ...(d?.site_info || {}) }, irr_type: d?.irr_type || 'NEW', extra: [], files: {}, reuse_pnl: '' });
// Berkas yang sudah tersimpan di draft yang dilanjutkan
const stored = reactive(Object.fromEntries((d?.attachments || []).filter((a) => a.file_type !== 'OTHER').map((a) => [a.file_type, a.original_name])));
const storedExtra = (d?.attachments || []).filter((a) => a.file_type === 'OTHER');
const history = ref(null); // IRR terakhir site ini (khusus Renewal)
watch(() => form.irr_type, (t) => {
  // Ganti jenis IRR: site tetap, riwayat Renewal dimuat ulang
  form.reuse_pnl = ''; loadHistory(t);
  if (t === 'RENEWAL') { form.extra = []; extraLabels.value = []; } // berkas tambahan tidak berlaku untuk Renewal
  form.files = Object.fromEntries(Object.entries(form.files).filter(([k]) => k in props.required[t])); // buang berkas yang kotaknya tidak tampil
});
// Hasil pencarian site, dan site yang dipilih
const siteQ = ref('');
const sites = ref([]);
const site = ref(d?.site_id ? { site_id: d.site_id, site_name: d.site_info?.site_name } : null);
const siteError = ref(''); // pesan jika API hot pipeline gagal dihubungi

// Ambil data JSON dari server tanpa pindah halaman
const getJson = (url) => fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json());

// Daftar site muncul saat kolom diklik; diketik => disaring (jeda 250 ms)
const listOpen = ref(false);
const loading = ref(false);
let t;
const pager = ref({ total: 0, from: 0, to: 0, page: 1, last_page: 1 });
let urutan = 0; // nomor pencarian terakhir; jawaban pencarian lama diabaikan
async function findSites(page = 1) {
  const ini = ++urutan;
  loading.value = true;
  siteError.value = '';
  // jaringan putus atau balasan bukan JSON: tampilkan pesan, jangan macet di "Memuat…"
  const res = await getJson(`/sites/search?q=${encodeURIComponent(siteQ.value)}&page=${page}&irr_type=${form.irr_type}`)
    .catch(() => ({ message: 'Pencarian site gagal. Periksa koneksi, lalu klik kolom Site lagi.' }));
  if (ini !== urutan) return;
  if (res.data) { sites.value = res.data; pager.value = res; }
  else { sites.value = []; siteError.value = res.message || 'Pencarian site gagal.'; }
  loading.value = false;
}
const openSites = () => { listOpen.value = true; findSites(); };
// Daftar baru ditutup kalau fokus keluar dari kolom dan daftarnya, supaya bisa dipilih lewat Tab
// Dicek sesaat kemudian: tombol Ganti hilang saat diklik, fokusnya baru pindah ke kolom sesudah itu
const leaveSites = (e) => { const kotak = e.currentTarget; setTimeout(() => { if (!kotak.contains(document.activeElement)) closeSites(); }); };
// Tombol halaman tidak dinonaktifkan saat memuat: fokusnya akan hilang dan daftar tertutup
const toPage = (p) => { if (!loading.value && p >= 1 && p <= pager.value.last_page) findSites(p); };
// Site sudah dipilih: daftar hanya dibuka lagi lewat tombol Ganti
const changing = ref(false);
const siteInput = ref(null);
const changeSite = () => { changing.value = true; nextTick(() => siteInput.value.focus()); };
const closeSites = () => { listOpen.value = false; changing.value = false; };
watch(siteQ, () => { clearTimeout(t); listOpen.value = true; t = setTimeout(() => findSites(), 250); });
// Kolom info site: [kunci, label]
const siteFields = [['site_name', 'Nama site'], ['address', 'Alamat'], ['region', 'Area'], ['building_type', 'Tipe gedung'], ['total_floor', 'Total lantai'], ['building_tower_count', 'Jumlah tower']];
const locked = ['site_name', 'address', 'building_type']; // ikut hot pipeline, tidak boleh diubah
// Pilih site dari hasil pencarian: isi form dengan datanya
// Renewal: ambil IRR terakhir site yang dipilih
const histYears = ref(5); // rentang riwayat (tahun ke belakang); 0 = semua
const loadHistory = async (type = form.irr_type) => {
  history.value = null;
  if (type === 'RENEWAL' && form.site_id) history.value = (await getJson(`/documents/site-history?site_id=${encodeURIComponent(form.site_id)}&years=${histYears.value}`)).history;
};
const pick = (s) => {
  form.reuse_pnl = '';
  site.value = s; form.site_id = s.site_id; form.site_info = Object.fromEntries(siteFields.map(([k]) => [k, s[k] ?? ''])); listOpen.value = false; siteQ.value = ''; changing.value = false; histYears.value = 5; loadHistory();
};
// Info site bisa diubah lewat tombol Ubah; disimpan setelah dikonfirmasi
const draft = ref(null); // salinan yang sedang diubah, null = hanya lihat
const confirmEdit = ref(false);
const applyEdit = () => { form.site_info = draft.value; draft.value = null; confirmEdit.value = false; };
watch(() => form.site_id, () => (draft.value = null)); // ganti site => batal ubah
// Simpan berkas per jenis; addExtra untuk berkas tambahan; drop untuk drag & drop
// Samakan dengan FILE_RULE di server; dicek di sini karena simpan otomatis tidak menampilkan error
const fileError = ref({}); // pesan per jenis berkas, 'extra' untuk berkas tambahan
const checkFile = (f) => (!/\.(pdf|xlsx?|csv|docx?|jpe?g|png|gif|webp|zip)$/i.test(f.name) ? `${f.name}: jenis berkas tidak didukung.`
  : f.size > 10 * 1024 * 1024 ? `${f.name}: ukurannya lebih dari 10 MB.` : '');
// P&L yang sudah diambil dari riwayat tidak bisa diunggah lagi
const taken = (type) => type === 'PNL_HISTORY' && !!form.reuse_pnl;
const setFile = (type, file) => {
  if (!file || taken(type)) return;
  fileError.value[type] = checkFile(file);
  if (fileError.value[type]) return;
  form.files = { ...form.files, [type]: file };
};
// Pilih riwayat P&L membatalkan berkas yang baru diunggah
const useHistory = () => {
  const { PNL_HISTORY, ...rest } = form.files; form.files = rest;
  // P&L lama di draft ikut dibuang, supaya kotaknya tidak tampak terisi
  if (stored.PNL_HISTORY) { saved.PNL_HISTORY ||= 'lama'; delete stored.PNL_HISTORY; }
};
const extraName = ref(''); // nama berkas tambahan, wajib diisi sebelum memilih berkas
const extraLabels = ref([]); // nama tiap berkas tambahan, urutannya sama dengan form.extra
const nameError = ref('');
// Pemilih berkas baru terbuka kalau nama sudah diisi
const guardExtra = (e) => { if (!extraName.value.trim()) { e.preventDefault(); nameError.value = 'Isi nama berkas dulu, baru pilih berkasnya.'; document.getElementById('extra-name')?.focus(); } };
const addExtra = (e) => {
  nameError.value = '';
  const baru = [...e.target.files]; const nama = extraName.value.trim(); extraName.value = '';
  // pasangan [berkas, nama]: berkas lama tetap dengan namanya, berkas baru memakai nama yang baru diisi
  const pairs = [...form.extra.map((f, i) => [f, extraLabels.value[i] ?? '']), ...baru.map((f) => [f, nama])];
  const files = pairs.map(([f]) => f); e.target.value = '';
  const errors = files.map(checkFile).filter(Boolean);
  const okPairs = pairs.filter(([f]) => !checkFile(f));
  if (okPairs.length > 10) errors.push('Berkas tambahan maksimal 10.');
  form.extra = okPairs.slice(0, 10).map(([f]) => f); extraLabels.value = okPairs.slice(0, 10).map(([, l]) => l); fileError.value.extra = errors.join(' ');
};
const drop = (type, e) => setFile(type, e.dataTransfer.files[0]);
const removing = ref(null); // nomor berkas yang mau dihapus
// Draft otomatis: tiap perubahan langsung disimpan ke server (butuh produk dan site), jadi aman kalau tab/laptop mati
let done = false; // sudah dikirim atau sengaja dibatalkan
let timer;
let running = null; // simpanan yang sedang berjalan; hanya satu dalam satu waktu
let saved = {}; // isi yang sudah ada di server
const draftId = ref(d?.id ?? null);
const saveState = ref('');
const slots = [...new Set([...Object.keys(props.required.NEW), ...Object.keys(props.required.RENEWAL)])];
const sig = (f) => (f ? `${f.name}|${f.size}|${f.lastModified}` : '');
const snapshot = () => ({
  info: JSON.stringify([form.permit_id, form.site_id, form.irr_type, form.site_info]),
  ...Object.fromEntries(slots.map((k) => [k, sig(form.files[k]) || (k === 'PNL_HISTORY' && form.reuse_pnl ? `lama-${form.reuse_pnl}-${form.site_id}` : '')])),
  OTHER: form.extra.map((f, i) => `${sig(f)}|${(extraLabels.value[i] || '').trim()}`).join(),
});
if (d) { saved.info = snapshot().info; loadHistory(); }
// Yang dikirim hanya berkas yang berubah; 'clear' = berkas lama di server yang harus dibuang dulu
function draftBody(now, withFiles) {
  const fd = new FormData();
  fd.append('send', 0); fd.append('autosave', 1);
  if (draftId.value) fd.append('draft_id', draftId.value);
  storedExtra.forEach((a) => fd.append('keep[]', a.id));
  ['permit_id', 'site_id', 'irr_type'].forEach((k) => fd.append(k, form[k]));
  Object.entries(form.site_info).forEach(([k, v]) => fd.append(`site_info[${k}]`, v ?? ''));
  if (!withFiles) return fd;
  [...slots, 'OTHER'].filter((k) => now[k] !== (saved[k] ?? '')).forEach((k) => {
    if (saved[k]) fd.append('clear[]', k);
    if (k === 'OTHER') form.extra.forEach((f, i) => { fd.append('extra[]', f); fd.append('extra_labels[]', (extraLabels.value[i] || '').trim()); });
    else if (form.files[k]) fd.append(`files[${k}]`, form.files[k]);
    else if (k === 'PNL_HISTORY' && form.reuse_pnl) fd.append('reuse_pnl', form.reuse_pnl);
  });
  return fd;
}
function save(closing = false) {
  clearTimeout(timer);
  if (running || done) return;
  // draft baru dibuat begitu ada satu saja yang diisi
  if (!draftId.value && !form.permit_id && !form.site_id && !Object.keys(form.files).length && !form.extra.length) return;
  const now = snapshot();
  if (Object.keys(now).every((k) => now[k] === (saved[k] ?? ''))) return;
  // Tab ditutup: kiriman dibatasi ±64 KB, jadi berkas besar tidak ikut (sudah terunggah saat dipilih)
  const withFiles = !closing || [...Object.values(form.files), ...form.extra].reduce((n, f) => n + f.size, 0) < 60000;
  saveState.value = 'Menyimpan draft…';
  running = fetch('/documents', { method: 'POST', body: draftBody(now, withFiles), keepalive: closing, headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() } })
    .then(async (res) => {
      const json = await res.json().catch(() => ({}));
      if (!res.ok) throw Object.assign(new Error(json.message), { status: res.status });
      // Catat id draft di alamat halaman, supaya Back melanjutkan draft ini (bukan membuat baru)
      if (!draftId.value && window.location.pathname === '/documents/create') router.replace({ url: `/documents/create?draft=${json.id}`, preserveState: true, preserveScroll: true });
      draftId.value = json.id; saved = withFiles ? now : { ...saved, info: now.info };
      saveState.value = 'Draft tersimpan';
      running = null;
      if (withFiles) save(); // ada perubahan lagi selama menyimpan
    })
    .catch((e) => {
      running = null;
      // ditolak server (mis. data tidak valid): tampilkan; koneksi/server bermasalah: coba lagi
      if (e.status && e.status < 500) { saveState.value = `Draft belum tersimpan: ${e.message}`; return; }
      saveState.value = 'Draft belum tersimpan, koneksi bermasalah. Mencoba lagi…';
      timer = setTimeout(save, 5000);
    });
}
watch(() => JSON.stringify(snapshot()), () => { clearTimeout(timer); timer = setTimeout(save, 800); });
const onHide = () => save(true);
const onOnline = () => save();
window.addEventListener('pagehide', onHide);
window.addEventListener('online', onOnline);
onBeforeUnmount(() => { window.removeEventListener('pagehide', onHide); window.removeEventListener('online', onOnline); save(); });

// Simpan lalu langsung kirim (dikonfirmasi dulu)
const sending = ref(false);
const send = async () => {
  sending.value = false; done = true; clearTimeout(timer);
  await running;
  const clear = Object.keys(saved).filter((k) => k !== 'info' && saved[k]); // semua berkas dikirim ulang
  form.transform((d) => ({ ...d, send: 1, draft_id: draftId.value, clear, keep: storedExtra.map((a) => a.id), extra_labels: extraLabels.value.map((l) => l.trim()) })).post('/documents', { forceFormData: true, onError: () => (done = false) });
};
// Batal: tanya dulu kalau form sudah diisi; draft yang terlanjur tersimpan ikut dihapus
const leaving = ref(false);
const leave = () => (form.isDirty && !d ? (leaving.value = true) : router.visit('/documents'));
const discard = async () => {
  done = true; leaving.value = false; clearTimeout(timer);
  await running;
  if (draftId.value) router.delete(`/documents/${draftId.value}`);
  else router.visit('/documents');
};
</script>

<template>
  <div class="mb-5">
    <h1 class="text-[28px] font-bold leading-9">Buat dokumen IRR</h1>
    <p class="mt-2 text-[15px] text-mute">Kolom bertanda <span class="text-brand">*</span> wajib diisi. Isian langsung tersimpan sebagai draft.</p>
  </div>

  <form @submit.prevent>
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

        <div @focusout="leaveSites" @keydown.esc="closeSites">
          <label class="label" for="site">Site <span class="text-brand">*</span></label>
          <div v-if="site && !changing" class="flex items-center justify-between gap-3">
            <p class="field min-w-0 bg-paper font-medium">{{ site.site_id }} - {{ site.site_name }}</p>
            <button type="button" class="btn-ghost shrink-0 rounded-lg" @click="changeSite">Ganti</button>
          </div>
          <input v-else id="site" ref="siteInput" v-model="siteQ" autocomplete="off" placeholder="Klik untuk melihat daftar, atau ketik Site ID / nama" class="field"
            @focus="listOpen || openSites()" @click="listOpen || openSites()" />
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
                <button type="button" class="icon-btn h-7 w-7 bg-white aria-disabled:opacity-40" aria-label="Halaman sebelumnya" :aria-disabled="loading || pager.page <= 1" @click="toPage(pager.page - 1)"><ChevronLeft class="h-4 w-4" /></button>
                <span class="font-medium text-ink">{{ pager.page }} / {{ pager.last_page }}</span>
                <button type="button" class="icon-btn h-7 w-7 bg-white aria-disabled:opacity-40" aria-label="Halaman berikutnya" :aria-disabled="loading || pager.page >= pager.last_page" @click="toPage(pager.page + 1)"><ChevronRight class="h-4 w-4" /></button>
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
              <div v-for="[k, l] in siteFields" :key="k" :class="['site_name', 'address'].includes(k) && 'sm:col-span-2'">
                <dt class="text-xs text-mute">{{ l }}</dt>
                <dd class="break-words text-sm font-medium">{{ form.site_info[k] || '-' }}</dd>
                <p v-if="form.errors[`site_info.${k}`]" class="err">{{ form.errors[`site_info.${k}`] }}</p>
              </div>
            </dl>
            <div v-else class="mt-2 grid gap-3 sm:grid-cols-2" @keydown.enter.prevent>
              <div v-for="[k, l] in siteFields" :key="k" :class="['site_name', 'address'].includes(k) && 'sm:col-span-2'">
                <label class="label !text-xs !text-mute" :for="`si-${k}`">{{ l }}</label>
                <input :id="`si-${k}`" v-model="draft[k]" :disabled="locked.includes(k)" :type="['total_floor', 'building_tower_count'].includes(k) ? 'number' : 'text'" min="0" class="field" />
              </div>
              <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" class="btn-ghost rounded-lg !py-1.5" @click="draft = null">Batal</button>
                <button type="button" class="btn-brand rounded-lg !py-1.5" @click="confirmEdit = true"><Check class="h-4 w-4" />Simpan perubahan</button>
              </div>
            </div>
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

        <p class="rounded-md bg-paper px-4 py-3 text-sm text-mute">Nomor dokumen dibuat otomatis saat dokumen dikirim. Draft belum bernomor.</p>
      </section>

      <section class="min-w-0 space-y-4">
        <div class="space-y-3 rounded-md border border-line bg-white p-5">
          <h2 class="font-semibold">Berkas pendukung <span class="text-brand">*</span></h2>
          <p class="text-xs text-mute">Wajib saat dikirim, boleh menyusul untuk draft. PDF, Excel, Word, ZIP, atau gambar (jpg, png, gif, webp), maksimal 10 MB per berkas.</p>
          <label v-for="(label, type) in required[form.irr_type]" :key="type" class="flex min-w-0 items-center gap-3 rounded-md border px-3 py-2.5 text-sm" :aria-disabled="taken(type)"
            :class="[form.files[type] || stored[type] || taken(type) ? 'border-emerald-300 bg-emerald-50' : 'border-dashed border-line', taken(type) ? 'cursor-not-allowed' : 'cursor-pointer hover:border-ink']" @dragover.prevent @drop.prevent="drop(type, $event)">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md" :class="form.files[type] || stored[type] || taken(type) ? 'bg-emerald-500 text-white' : 'bg-paper text-mute'"><component :is="form.files[type] || stored[type] || taken(type) ? Check : Upload" class="h-4 w-4" /></span>
            <span class="min-w-0">
              <span class="block font-medium">{{ label }} <span class="text-brand">*</span></span>
              <span class="block truncate text-xs text-mute" :title="form.files[type]?.name || (taken(type) ? undefined : stored[type])">{{ taken(type) ? 'Sudah diambil dari riwayat lama' : form.files[type]?.name || stored[type] || 'Seret berkas ke sini atau klik' }}</span>
              <span v-if="fileError[type] || form.errors[`files.${type}`]" role="alert" class="err block">{{ fileError[type] || form.errors[`files.${type}`] }}</span>
            </span>
            <input type="file" class="sr-only" :disabled="taken(type)" @change="setFile(type, $event.target.files[0]); $event.target.value = ''" />
          </label>
        </div>
        <div v-if="form.irr_type !== 'RENEWAL'" class="space-y-2 rounded-md border border-line bg-white p-5">
          <h2 class="font-semibold">Berkas tambahan <span class="text-sm font-normal text-mute">(opsional)</span></h2>
          <p class="text-xs text-mute">Berkas ini boleh tidak ada. Kalau ditambahkan, nama berkasnya wajib diisi supaya jelas isinya.</p>
          <ul v-if="form.extra.length" class="divide-y divide-line text-sm">
            <li v-for="(f, i) in form.extra" :key="i" class="flex min-w-0 items-center justify-between gap-3 py-1.5">
              <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                <input v-model="extraLabels[i]" type="text" maxlength="100" placeholder="Nama berkas" :aria-label="`Nama berkas ${f.name}`" class="field !w-56 !py-1 text-sm" :aria-invalid="form.errors[`extra_labels.${i}`] ? 'true' : undefined" />
                <span class="flex min-w-0 items-center gap-1.5 text-xs text-mute"><Paperclip class="h-3.5 w-3.5 shrink-0" /><span class="min-w-0 truncate" :title="f.name">{{ f.name }}</span></span>
              </span>
              <button type="button" class="icon-btn h-7 w-7 hover:border-brand hover:text-brand" title="Hapus" :aria-label="`Hapus ${f.name}`" @click="removing = i"><X class="h-3.5 w-3.5" /></button>
            </li>
          </ul>
          <p v-for="a in storedExtra" :key="a.id" class="flex min-w-0 items-center gap-1.5 text-xs text-mute"><Paperclip class="h-3.5 w-3.5 shrink-0" /><span class="truncate">{{ a.original_name }} (tersimpan)</span></p>
          <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-0 flex-1 basis-56">
              <label class="label" for="extra-name">Nama berkas <span class="text-brand" aria-hidden="true">*</span></label>
              <input id="extra-name" v-model="extraName" type="text" maxlength="100" placeholder="Contoh: Surat izin gedung" class="field" aria-required="true" :aria-invalid="nameError ? 'true' : undefined" aria-describedby="extra-name-err" @input="nameError = ''" />
            </div>
            <label class="btn-ghost shrink-0 cursor-pointer rounded-lg" @click="guardExtra"><Paperclip class="h-4 w-4" />Pilih berkas<input type="file" multiple class="sr-only" @change="addExtra" /></label>
          </div>
          <p v-if="nameError" id="extra-name-err" role="alert" class="err">{{ nameError }}</p>
          <p v-if="fileError.extra" role="alert" class="err">{{ fileError.extra }}</p>
          <p v-for="(m, k) in form.errors" :key="k" v-show="String(k).startsWith('extra')" class="err">{{ m }}</p>
        </div>
      </section>
    </div>

    <!-- Renewal: riwayat site ini; semua baris sama bentuknya, terbaru paling atas -->
    <div v-if="history" class="mt-4 overflow-hidden rounded-md border border-line bg-white text-sm">
          <div class="flex flex-wrap items-center justify-between gap-2 bg-paper px-3 py-2">
            <span class="font-medium">Riwayat site ini</span>
            <label class="ml-auto flex items-center gap-2 text-xs text-mute">Tampilkan
              <select v-model.number="histYears" class="rounded-md border border-line bg-white px-2 py-1 text-xs text-ink" @change="form.reuse_pnl = ''; loadHistory()"><option :value="5">5 tahun terakhir</option><option :value="10">10 tahun terakhir</option><option :value="15">15 tahun terakhir</option><option :value="0">Semua</option></select></label>
            <span v-if="history.dummy" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">Berisi data contoh</span>
          </div>
          <p v-if="!history.list.length" class="px-3 py-3 text-xs text-mute">Tidak ada riwayat dalam {{ histYears }} tahun terakhir. Pilih rentang yang lebih lama di atas.</p>
          <ul class="divide-y divide-line">
            <li v-for="h in history.list" :key="h.document_no" class="flex items-center gap-x-3 whitespace-nowrap px-3 py-2">
              <input :id="`pnl-${h.year}`" v-model="form.reuse_pnl" type="radio" name="reuse_pnl" :value="h.pnl_id" :disabled="!h.pnl_id" :aria-label="`Pakai P&L ${h.year}`" :title="h.pnl_id ? `Pakai P&L ${h.year}` : 'P&L tidak ada di dokumen ini'" @change="useHistory" />
              <label :for="`pnl-${h.year}`" class="w-44 shrink-0" :class="h.pnl_id && 'cursor-pointer'"><span class="block font-medium">{{ h.year }} <span v-if="h.asli" class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Asli</span></span><span class="block break-all font-mono text-xs text-mute">{{ h.document_no }}</span></label>
              <span class="order-3 flex shrink-0 gap-1.5">
                <template v-for="[u, l] in [[h.pnl_url, 'P&L'], [h.summary_url, 'Summary']]" :key="l">
                  <a v-if="u" :href="u" target="_blank" class="btn-ghost rounded-lg !px-2.5 !py-1 text-xs">{{ l }}</a>
                  <button v-else type="button" disabled class="btn-ghost cursor-not-allowed rounded-lg !px-2.5 !py-1 text-xs opacity-40" :title="`${l} tidak ada di dokumen ini`">{{ l }}</button>
                </template>
              </span>
              <!-- berkas pendukung: hanya dilihat -->
              <span class="order-2 flex min-w-0 flex-1 gap-x-3 text-xs">
                <span class="text-mute">Lihat:</span>
                <template v-for="f in h.docs" :key="f.label">
                  <a v-if="f.url" :href="f.url" target="_blank" :title="f.label" class="min-w-0 truncate text-blue-600 hover:underline">{{ f.label }}</a>
                  <span v-else class="min-w-0 cursor-not-allowed truncate text-mute opacity-60" :title="`${f.label}: ${f.note}`">{{ f.label }}</span>
                </template>
              </span>
            </li>
          </ul>
          <label v-if="history.list.length" class="flex cursor-pointer items-center gap-2 border-t border-line bg-paper px-3 py-2.5"><input v-model="form.reuse_pnl" type="radio" name="reuse_pnl" value="" @change="useHistory" />
            <span class="font-medium">Tidak pakai riwayat, unggah P&amp;L sendiri</span></label>
        </div>

    <div class="mt-4 flex justify-end gap-2 border-t border-line pt-4">
      <span v-if="draft" class="self-center text-xs text-mute">Selesaikan dulu perubahan info site.</span>
      <span role="status" class="mr-auto self-center text-xs text-mute">{{ saveState }}</span>
      <button type="button" class="btn-ghost rounded-lg" @click="leave">Batal</button>
      <button type="button" :disabled="form.processing || !!draft" class="btn-brand rounded-lg" @click="sending = true"><LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" /><Send v-else class="h-4 w-4" />{{ form.processing ? 'Menyimpan…' : 'Simpan &amp; kirim' }}</button>
    </div>
  </form>

  <ConfirmDelete v-if="removing !== null" :name="form.extra[removing].name" note="akan dihapus dari daftar unggahan." @yes="form.extra.splice(removing, 1); extraLabels.splice(removing, 1); removing = null" @no="removing = null" />
  <ConfirmDelete v-if="sending" title="Simpan dan kirim?" yes="Ya, kirim" :icon="Send" name="Dokumen ini" note="akan dikirim ke Verifikasi 1 dan tidak bisa dihapus lagi." @yes="send" @no="sending = false" />
  <ConfirmDelete v-if="confirmEdit" title="Simpan perubahan info site?" yes="Ya, simpan" :icon="Check" :name="form.site_id" note="akan memakai data yang Anda ubah." @yes="applyEdit" @no="confirmEdit = false" />
  <ConfirmDelete v-if="leaving" title="Batalkan pembuatan dokumen?" yes="Ya, batalkan" :icon="X" name="Isian form" note="akan dibuang, termasuk draft yang sudah tersimpan." @yes="discard" @no="leaving = false" />
</template>
