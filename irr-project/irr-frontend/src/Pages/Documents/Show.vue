<script setup>
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Check, CircleCheck, Download, Eye, FileText, History, LoaderCircle, OctagonX, Paperclip, Pencil, Printer, RefreshCw, Save,Send, Trash2, Upload, X } from 'lucide-vue-next';
import ConfirmDelete from '../../Components/ConfirmDelete.vue';
import RupiahInput from '../../Components/RupiahInput.vue';
import DecimalInput from '../../Components/DecimalInput.vue';
const RichText = defineAsyncComponent(() => import('../../Components/RichText.vue')); // CKEditor dimuat hanya saat form edit tampil
import DynamicRows from '../../Components/DynamicRows.vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import { xsrf } from '../../xsrf';
import vDialog from '../../dialog';
import StatusBadge from '../../Components/StatusBadge.vue';

defineOptions({ layout: AppLayout });
// Halaman detail dokumen; tombol yang tampil mengikuti daftar "actions" dari server
const props = defineProps({ technicalView: String, doc: Object, siteData: Object, waiting: Array, levels: Number, actions: Array, required: Object, missing: Array, rejection: Object, printPre: Boolean });

const errors = computed(() => usePage().props.errors); // reaktif: error muncul setelah permintaan ditolak server
// Apakah user boleh melakukan aksi tertentu pada dokumen ini
const has = (a) => props.actions.includes(a);
// Dialog konfirmasi yang sedang terbuka, dan riwayat approval (buka/tutup)
const modal = ref(null); // 'reject' | 'approve' | 'submit' | 'delete'
const historyOpen = ref(false);
// Pemeriksa (bukan pengisi/BR dan bukan approver) harus menekan "Tinjau" dulu sebelum P&L dan berkas tampil.
const reviewed = ref(false);
const isApprover = has('approve'); // approver: semua langsung tampil, berkas dikelompokkan per peran
const gated = computed(() => !reviewed.value && props.actions.length > 0 && !has('upload') && !isApprover);
const pnlDate = computed(() => new Date(props.doc.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' }));
const reason = ref('');
// Helper tampilan: tanggal-jam, ukuran berkas, nama tahap, dan angka/teks kosong jadi "-"
const fmt = (d) => new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const kb = (n) => (n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB');
const stage = (s) => ({ DRAFT: 'Building Relation', VERIF_1: 'Verifikasi 1', VERIF_2: 'Verifikasi 2' }[s] || (s || '').replace('APPROVAL_LVL_', 'Approval '));
const polite = (u) => (u ? `${u.salutation || 'Bapak/Ibu'} ${u.name}` : ''); // nama dengan sapaan
const show = (v) => (v === null || v === undefined || v === '' ? '-' : v);
const rp = (v) => (v === null || v === undefined ? '-' : Number(v).toLocaleString('id-ID'));

// Tujuan tombol Kembali: daftar tempat dokumen ini dibuka (Antrean, Laporan, dll); selain itu Dokumen IRR
const backTo = (() => {
  const prev = sessionStorage.getItem('prevPath') || '';
  const known = [['/inbox', 'Antrean saya'], ['/reports', 'Laporan'], ['/admin/history', 'Riwayat dokumen'], ['/trash', 'Dokumen terhapus'], ['/admin/trash', 'Dokumen terhapus'], ['/dashboard', 'Dashboard']];
  const hit = known.find(([p]) => prev === p || prev.startsWith(p + '?') || prev.startsWith(p + '/'));
  return hit ? { url: prev, label: hit[1] } : { url: prev.startsWith('/documents?') || prev === '/documents' ? prev : '/documents', label: 'Dokumen IRR' };
})();
const back = () => router.visit(backTo.url);
// Budget di Verifikasi 2: Kirim belum ada karena Summary Review belum diunggah
const needSummary = computed(() => has('paraf') && !has('submit') && !parafFile.value);
// Berkas wajib yang belum diunggah oleh pengunggah (Kirim tidak bisa dilanjutkan)
const needFiles = computed(() => has('upload') && !isApprover && props.missing.length > 0);
// Gulir ke bagian yang wajib diisi dan beri sorotan sebentar supaya mudah ditemukan
const goTo = (sel) => {
  const el = document.querySelector(sel);
  if (!el) return;
  el.scrollIntoView({ block: 'center', behavior: 'smooth' });
  el.classList.add('ring-2', 'ring-brand', 'ring-offset-2');
  setTimeout(() => el.classList.remove('ring-2', 'ring-brand', 'ring-offset-2'), 2000);
};
// Tombol Kirim: kalau berkas wajib belum lengkap, arahkan ke tempat unggah, bukan membuka konfirmasi
const trySubmit = () => (needFiles.value ? goTo('[data-wajib]') : (modal.value = 'submit'));
const busy = ref(false); // cegah klik ganda saat permintaan berjalan
// Kirim aksi alur (submit/approve/reject) ke server; tombol dikunci selama proses
const doAction = (path, data = {}) => router.post(`/documents/${props.doc.id}/${path}`, data, { onStart: () => (busy.value = true), onFinish: () => (busy.value = false), onSuccess: () => { modal.value = null; reason.value = ''; }, preserveScroll: true });
// Konfirmasi untuk aksi penting; semuanya memicu email pemberitahuan.
const confirms = computed(() => ({
  reject: { icon: OctagonX, tone: 'bg-brand-soft text-brand-dark', title: 'Tolak dokumen?', warn: 'Dokumen dikembalikan untuk revisi dan email pemberitahuan terkirim. Pastikan alasan sudah jelas.', btn: 'Ya, tolak', cls: 'btn-brand' },
  approve: { icon: CircleCheck, tone: 'bg-emerald-100 text-emerald-700', title: 'Setujui dokumen?', warn: 'Anda menyetujui dokumen ini. Tindakan ini tidak dapat dibatalkan dan email pemberitahuan terkirim.', btn: 'Ya, setujui', cls: 'btn bg-emerald-600 text-white hover:bg-emerald-700' },
  submit: { icon: Send, tone: 'bg-brand-soft text-brand-dark', title: props.doc.status === 'REVISION_REQUIRED' ? 'Kirim ulang dokumen?' : 'Kirim dokumen?', warn: 'Dokumen dikirim ke tahap berikutnya dan email pemberitahuan terkirim. Pastikan data dan berkas sudah benar.', btn: 'Ya, kirim', cls: 'btn-brand' },
  delete: { icon: Trash2, tone: 'bg-brand-soft text-brand-dark', title: 'Hapus draft?', warn: 'Draft hilang dari daftar dan antrean. Nomor dokumennya tidak dipakai ulang.', btn: 'Ya, hapus', cls: 'btn-brand' },
}[modal.value]));
// Hapus draft; server mengarahkan kembali ke daftar dokumen
const deleteDraft = () => router.delete(`/documents/${props.doc.id}`, { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
// Tombol "Ya" di dialog: jalankan aksi sesuai dialog yang terbuka
const confirmAction = async () => {
  if (['submit', 'reject'].includes(modal.value)) { // simpan dulu isian yang belum tersimpan
    const res = await autoSave();
    if (res && !res.ok) { modal.value = null; return saveData(); } // tampilkan error isiannya
  }
  return (modal.value === 'reject' ? doAction('reject', { reason: reason.value }) : modal.value === 'approve' ? doAction('approve', { note: reason.value }) : modal.value === 'delete' ? deleteDraft() : doAction('submit', revising.value ? { note: reason.value } : {}));
};
// Unggah berkas wajib, berkas tambahan, dan PDF paraf
const upload = (type, e) => { const file = e.target.files[0]; if (file) router.post(`/documents/${props.doc.id}/attachments`, { file_type: type, file }, { forceFormData: true, preserveScroll: true }); e.target.value = ''; };
const extraName = ref(''); // nama berkas tambahan, wajib diisi sebelum memilih berkas
const nameError = ref('');
// Pemilih berkas baru terbuka kalau nama sudah diisi
const guardExtra = (e) => { if (!extraName.value.trim()) { e.preventDefault(); nameError.value = 'Isi nama berkas dulu, baru pilih berkasnya.'; document.getElementById('extra-name')?.focus(); } };
const addExtra = (e) => { const files = [...e.target.files]; nameError.value = ''; if (files.length) router.post(`/documents/${props.doc.id}/extra`, { files, label: extraName.value.trim() }, { forceFormData: true, preserveScroll: true, onSuccess: () => (extraName.value = ''), onError: (er) => (nameError.value = er.label || '') }); e.target.value = ''; };
const uploadParaf = (e) => { const file = e.target.files[0]; if (file) router.post(`/documents/${props.doc.id}/paraf`, { file }, { forceFormData: true, preserveScroll: true }); e.target.value = ''; };
// Berkas paraf terbaru yang masih berlaku
const parafFile = computed(() => props.doc.attachments.filter((a) => a.file_type === 'INITIALED_PARAF' && a.is_current).at(-1));

// Rel progres alur: posisi dokumen di antara tahap (hanya nama tahap dan waktunya, tanpa nama jabatan).
const histTime = (pred) => { const h = props.doc.histories.filter(pred).at(-1); return h ? fmt(h.acted_at) : null; };
const steps = computed(() => [
  { label: 'Draft', done: 'Submitted', at: histTime((h) => h.stage === 'DRAFT') },
  { label: 'Verification 1', done: 'Verified 1', at: histTime((h) => h.stage === 'VERIF_1' && h.action === 'SUBMIT') },
  { label: 'Verification 2', done: 'Verified 2', at: histTime((h) => h.stage === 'VERIF_2' && h.action !== 'REJECT') },
  ...Array.from({ length: props.levels }, (_, i) => ({ label: `Approval ${i + 1}`, done: `Approved ${i + 1}`, at: histTime((h) => h.stage === `APPROVAL_LVL_${i + 1}` && h.action === 'APPROVE') })),
  { label: 'Approved', at: props.doc.status === 'APPROVED' ? histTime((h) => h.action === 'APPROVE') : null },
]);
// Indeks tahap di rel progres, termasuk pemegang revisi saat ditolak
const current = computed(() => {
  const d = props.doc;
  if (d.status === 'APPROVED') return steps.value.length;
  if (d.status === 'REVISION_REQUIRED') {
    const from = d.rejected_from_stage || '';
    return from.startsWith('APPROVAL_LVL_') ? 2 : from === 'VERIF_2' ? 1 : 0; // pemilik revisi
  }
  return { DRAFT: 0, VERIF_1: 1, VERIF_2: 2, PRE_APPROVED_PARAF: 3 }[d.status] ?? 2 + d.current_approval_level; // tanpa step Summary Review: Approval n = indeks 2 + n
});
// Dokumen sedang menunggu revisi?
const revising = computed(() => props.doc.status === 'REVISION_REQUIRED');
// Catatan perevisi dari kirim ulang terakhir; tampil sampai dokumen disetujui atau ditolak lagi
const revisionNote = computed(() => (revising.value || props.doc.status === 'APPROVED' ? null : props.doc.histories.filter((h) => h.action === 'RESUBMIT' && h.reason).at(-1)));
// Nama yang ditunggu tampil di tahapnya. Siap dikirim: yang ditunggu masih pemeriksa tahap Verification 2.
const nameAt = computed(() => (props.doc.status === 'PRE_APPROVED_PARAF' ? 2 : current.value));
const waitingText = computed(() => {
  if (revising.value) return 'Waiting for revision';
  const s = props.doc.status;
  if (s === 'DRAFT' || s === 'PRE_APPROVED_PARAF') return 'Waiting for submission';
  return s === 'IN_APPROVAL' ? 'Waiting for next approval' : 'Waiting for next verification';
});

// Form data Checker
// Kotak hasil Financial Summary: wajib diisi.
const finResult = [['irr', 'IRR (%)', 'pct'], ['npv', 'NPV'], ['ebitda_margin', 'EBITDA margin (%)', 'pct'], ['payback_year', 'Payback (tahun)']];
const t0 = props.doc.technical_info || {};
const rowsOf = (a) => (Array.isArray(a) ? a.map((x) => ({ ...x })) : []); // data lama berbentuk objek tetap tidak dipakai
// Form data Checker: info teknis, ringkasan finansial, dan footnote
const dataForm = useForm({
  technical: { others: t0.others || '' }, // kunci 'others' dipakai agar data lama tetap terbaca
  financial: { ...Object.fromEntries(finResult.map(([k]) => [k, props.doc.financial_info?.[k] ?? null])), extra: rowsOf(props.doc.financial_info?.extra) },
  footnote: props.doc.footnote || '',
});
const siteFields = [['site_name', 'Nama site'], ['address', 'Alamat'], ['region', 'Area'], ['building_type', 'Tipe gedung'], ['total_floor', 'Total lantai'], ['building_tower_count', 'Jumlah tower']];
const locked = ['site_name', 'address', 'building_type']; // ikut hot pipeline, tidak boleh diubah
// Form info site (diedit pembuat dokumen)
const siteForm = useForm({ site_info: Object.fromEntries(siteFields.map(([k]) => [k, props.siteData[k] ?? ''])) });
// Info site: lihat dulu, ubah lewat tombol Ubah, dan simpan setelah dikonfirmasi
const editSite = ref(false);
const confirmSite = ref(false);
const cancelSite = () => { siteForm.reset(); siteForm.clearErrors(); editSite.value = false; };
const saveSite = () => { confirmSite.value = false; siteForm.put(`/documents/${props.doc.id}/site`, { preserveScroll: true, onSuccess: () => (editSite.value = false) }); };
// Lihat langsung di tab baru hanya untuk PDF dan gambar; Excel/Word cukup diunduh.
const viewable = (a) => /^(application\/pdf|image\/)/.test(a.mime_type || '');
// Hanya versi berkas yang berlaku; versi lama ada di older()
// Urutan tetap walau berkas diganti: jenis wajib mengikuti urutan daftar wajib, lalu Summary Review,
// lalu berkas tambahan menurut berkas pertamanya (rantai penggantian ditelusuri sampai awal)
const rootId = (a) => { let o = a; for (let n = 0; o.replaces_id && n < 50; n++) { const p = props.doc.attachments.find((x) => x.id === o.replaces_id); if (!p) break; o = p; } return o.id; };
const slot = (a) => { const i = Object.keys(props.required).indexOf(a.file_type); return i >= 0 ? i : a.file_type === 'INITIALED_PARAF' ? 1000 : 2000 + rootId(a); };
const currentFiles = computed(() => props.doc.attachments.filter((a) => a.is_current).sort((x, y) => slot(x) - slot(y)));
const emptyTypes = computed(() => Object.keys(props.required).filter((t) => !currentFiles.value.some((a) => a.file_type === t)));
// Approver: berkas dikelompokkan menurut peran pengunggah versi pertama, jadi berkas yang diganti
// tetap di kelompok asalnya; kelompok kosong tidak ditampilkan
const firstVersion = (a) => [...older(a), a].sort((x, y) => x.version - y.version)[0];
const ownerOf = (a) => (a.file_type === 'INITIALED_PARAF' ? 'budget' : { CHECKER1: 'cf', CHECKER2: 'budget' }[firstVersion(a).uploader?.role] || 'br');
const boxes = computed(() => [['br', 'Building Relation'], ['cf', 'Corporate Finance'], ['budget', 'Budget']]
  .map(([k, role]) => ({ k, role, files: currentFiles.value.filter((a) => ownerOf(a) === k) }))
  .filter((b) => b.files.length));
// Boleh menambah berkas tambahan (tidak berlaku untuk Renewal)
const canAddExtra = (has('upload') || has('edit')) && props.doc.irr_type !== 'RENEWAL';
// Berkas wajib dan berkas tambahan ditampilkan di kotak terpisah; kotak tambahan hanya muncul kalau ada isinya atau bisa diisi
const fileGroups = computed(() => {
  if (gated.value) return [];
  const base = isApprover ? boxes.value
    : [{ k: 'all', files: currentFiles.value.filter((a) => !(has('paraf') && a.file_type === 'INITIALED_PARAF')) }]; // Budget: Summary Review sudah tampil di bagiannya sendiri
  return base.flatMap(({ k, role, files }) => {
    const wajib = files.filter((a) => a.file_type !== 'OTHER');
    const tambahan = files.filter((a) => a.file_type === 'OTHER');
    return [
      (!isApprover || wajib.length) && { key: k, extra: false, title: isApprover ? `Berkas ${role}` : 'Berkas pendukung wajib', files: wajib },
      (tambahan.length || (!isApprover && canAddExtra)) && { key: `${k}-tambahan`, extra: true, title: isApprover ? `Berkas tambahan ${role}` : 'Berkas tambahan', files: tambahan },
    ].filter(Boolean);
  });
});
// Berkas tambahan: telusuri rantai penggantinya; jenis lain: semua versi lama berjenis sama
const older = (a) => {
  if (a.file_type !== 'OTHER') return props.doc.attachments.filter((o) => !o.is_current && o.file_type === a.file_type);
  const chain = [];
  for (let o = a; (o = props.doc.attachments.find((x) => x.id === o.replaces_id));) chain.unshift(o);
  return chain;
};
// Riwayat keputusan + ganti berkas (versi 2 ke atas), urut waktu
const roleStage = { INITIATOR: 'DRAFT', CHECKER1: 'VERIF_1', CHECKER2: 'VERIF_2' };
const timeline = computed(() => [
  ...props.doc.histories,
  ...props.doc.attachments.filter((a) => a.version > 1).map((a) => {
    const old = props.doc.attachments.find((o) => (a.replaces_id ? o.id === a.replaces_id : o.file_type === a.file_type && o.version === a.version - 1));
    const label = props.required[a.file_type] || (a.label ? `Tambahan: ${a.label}` : { INITIALED_PARAF: 'Summary Review', OTHER: 'Tambahan' }[a.file_type]) || a.file_type;
    return { id: `file-${a.id}`, acted_at: a.created_at, user: a.uploader, stage: roleStage[a.uploader?.role], action: 'REPLACE', reason: `${label}: ${old ? `${old.original_name} → ` : ''}${a.original_name} (v${a.version})` };
  }),
].sort((x, y) => new Date(x.acted_at) - new Date(y.acted_at)));
const myRole = usePage().props.auth.user.role;
const can = (p) => usePage().props.auth.user.can.includes(p); // ceklis hak akses peran
// Cetak Pre-IRR dan ganti berkas hanya saat dokumen ada di giliran user
const myTurn = has('edit') || has('paraf') || has('approve');
// Peran yang dicentang boleh mengganti semua berkas pendukung; selain itu hanya berkas tambahan perannya
const canReplace = (a) => a.file_type !== 'INITIALED_PARAF' && ((can('replace_files') && myTurn) || (a.file_type === 'OTHER' && (has('upload') || has('edit')) && a.uploader?.role === myRole));
// Budget: berkas tambahan tidak bisa diganti (nama harus diisi ulang), cukup dihapus (milik peran mana pun)
const isBudgetExtra = (a) => has('paraf') && a.file_type === 'OTHER';
const removing = ref(null); // berkas tambahan yang menunggu konfirmasi hapus
const removeFile = () => router.delete(`/attachments/${removing.value.id}`, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => { busy.value = false; removing.value = null; } });
// Ganti isi berkas dengan versi baru
const replaceFile = (a, e) => { const file = e.target.files[0]; if (file) router.post(`/attachments/${a.id}/replace`, { file }, { forceFormData: true, preserveScroll: true }); e.target.value = ''; };
// Urutan dan format tampilan baca mengikuti lembar P&L cetak.
const val = (v, kind) => (v === null || v === undefined || v === '' || Number(v) === 0 ? '-' : Number(v).toLocaleString('id-ID') + (kind === 'pct' ? '%' : ''));
const siteRows = computed(() => [['Nama site', props.siteData.site_name, true], ['Alamat', props.siteData.address, true], ['Area', props.siteData.region], ['Tipe gedung', props.siteData.building_type],
  ['Status', props.doc.irr_type === 'RENEWAL' ? 'Renewal Site' : 'New Site'], ['Total lantai', props.siteData.total_floor], ['Jumlah tower', props.siteData.building_tower_count]].map(([l, v, w]) => [l, show(v), w]));
// Nama kejadian audit log yang ramah dibaca
const LOG_LABELS = { CREATE_DOC: 'Dokumen dibuat', UPDATE_DATA: 'Data P&L diubah', UPLOAD_FILE: 'Berkas diunggah', DELETE_FILE: 'Berkas dihapus', UPLOAD_PARAF: 'Summary Review diunggah', DELETE_DOC: 'Draft dihapus', RESTORE_DOC: 'Dokumen dikembalikan', DOWNLOAD_FILE: 'Berkas dilihat/diunduh', EMAIL_NOTIFICATION: 'Email terkirim', PRINT_PRE_IRR: 'Pre-IRR dicetak', PRINT_FINAL_IRR: 'Versi final dicetak', APPROVE: 'Disetujui', REJECT: 'Ditolak', RESUBMIT: 'Dikirim ulang' };
const logLabel = (e) => LOG_LABELS[e] || (e?.startsWith('SUBMIT_') ? 'Dikirim' : e);
// Keterangan log hanya untuk kejadian yang labelnya belum cukup jelas
const logDetail = (l) => (['APPROVE', 'REJECT', 'RESUBMIT', 'CREATE_DOC', 'UPDATE_DATA', 'PRINT_PRE_IRR', 'PRINT_FINAL_IRR'].includes(l.event_type) || l.event_type?.startsWith('SUBMIT_') ? '' : l.description);
const filled = (a) => a.filter((x) => x.title?.trim() || x.value?.trim()); // baris kosong dibuang
// Simpan data; baris tambahan yang kosong dibuang dulu
const saveData = () => dataForm.transform((d) => ({ ...d, financial: { ...d.financial, extra: filled(d.financial.extra) } }))
  .put(`/documents/${props.doc.id}/data`, { preserveScroll: true, onError: () => nextTick(() => document.querySelector('#ubah .err')?.scrollIntoView({ block: 'center', behavior: 'smooth' })) }); // geser ke kolom yang salah
// Draft otomatis Checker: isian P&L yang berubah disimpan saat pindah halaman atau tab ditutup (boleh belum lengkap)
async function autoSave() {
  if (!has('edit') || !dataForm.isDirty || dataForm.processing) return;
  const d = JSON.parse(JSON.stringify(dataForm.data())); // salinan isi yang dikirim
  const body = bodyOf(d);
  const res = await fetch(`/documents/${props.doc.id}/data`, { method: 'PUT', body, keepalive: new Blob([body]).size < BATAS_KEEPALIVE,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf() } })
    .catch(() => ({ ok: false })); // jaringan putus
  saveFailed = !res.ok;
  if (res.ok) dataForm.defaults(d); // ketikan sesudah pengiriman tetap dianggap belum tersimpan
  return res;
}
const bodyOf = (d) => JSON.stringify({ ...d, financial: { ...d.financial, extra: filled(d.financial.extra) }, autosave: true });
const BATAS_KEEPALIVE = 60000; // batas browser untuk kiriman saat tab ditutup
const GAGAL = 'Isian belum tersimpan. Periksa koneksi atau muat ulang setelah menyalin isiannya.';
let saveFailed = false;
let leaving = false; // sudah boleh pindah: disimpan, atau pengguna memilih membuang isian
// Pindah halaman atau keluar: simpan dulu; kalau gagal, tanya sebelum isian hilang
const stopGuard = router.on('before', (e) => {
  const { url, method } = e.detail.visit;
  if (leaving || !has('edit') || !dataForm.isDirty || url.pathname === location.pathname || (method !== 'get' && url.pathname !== '/logout')) return;
  const visit = e.detail.visit;
  autoSave().then((res) => {
    if (res && !res.ok && !window.confirm(`${GAGAL}\n\nTetap tinggalkan halaman ini?`)) return;
    leaving = true;
    router.visit(url, { method, data: visit.data, replace: visit.replace, preserveScroll: visit.preserveScroll, preserveState: visit.preserveState });
  });
  return false;
});
// Tab ditutup atau dimuat ulang: peringatkan kalau isian kemungkinan tidak sampai ke server
const warnUnload = (e) => {
  if (has('edit') && dataForm.isDirty && (saveFailed || !navigator.onLine || new Blob([bodyOf(dataForm.data())]).size >= BATAS_KEEPALIVE)) e.preventDefault();
};
window.addEventListener('beforeunload', warnUnload);
window.addEventListener('pagehide', autoSave);
onBeforeUnmount(() => {
  stopGuard();
  window.removeEventListener('beforeunload', warnUnload);
  window.removeEventListener('pagehide', autoSave);
  // tombol Back browser tidak lewat penjaga di atas: minimal beri tahu kalau gagal
  if (!leaving) autoSave().then((res) => { if (res && !res.ok) window.alert(GAGAL); });
});
</script>

<template>
  <!-- Kepala dokumen -->
  <button type="button" class="btn-ghost mb-4 rounded-lg !px-4 !py-2 print:hidden" @click="back"><ArrowLeft class="h-4 w-4" />Kembali ke {{ backTo.label }}</button>
  <div class="mb-6">
    <!-- nomor dokumen dan tombol aksi satu baris -->
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
      <div class="flex flex-wrap items-center gap-3">
        <h1 class="font-mono text-2xl font-bold">{{ doc.document_no }}<span v-if="doc.histories.some((h) => h.action === 'RESUBMIT')" class="ml-2 text-mute print:hidden">(rev)</span></h1>
        <StatusBadge :status="doc.status" />
      </div>
      <div class="flex flex-wrap gap-2">
        <button class="btn-ghost rounded-lg" @click="historyOpen = true"><History class="h-4 w-4" />Riwayat</button>
        <template v-if="!gated">
          <!-- Hapus draft: hanya muncul untuk pembuat selagi status Draft -->
          <button v-if="has('delete')" class="btn-ghost rounded-lg !text-brand-dark" @click="modal = 'delete'"><Trash2 class="h-4 w-4" />Hapus draft</button>
          <button v-if="has('reject')" class="btn-ghost rounded-lg !border-brand !text-brand-dark hover:!bg-brand-soft" @click="modal = 'reject'"><X class="h-4 w-4" />Tolak</button>
          <button v-if="has('approve')" class="btn rounded-lg bg-emerald-600 text-white hover:bg-emerald-700" @click="modal = 'approve'"><Check class="h-4 w-4" />Setujui</button>
          <button v-if="has('submit')" class="btn-brand rounded-lg" @click="trySubmit"><Send class="h-4 w-4" />{{ doc.status === 'REVISION_REQUIRED' ? 'Kirim ulang' : 'Kirim' }}</button>
        <!-- Budget: Kirim baru aktif setelah Summary Review diunggah -->
        <button v-else-if="needSummary" class="btn-brand rounded-lg opacity-60" title="Summary Review wajib diunggah dulu. Klik untuk menuju ke sana" @click="goTo('#summary-review')"><Send class="h-4 w-4" />Kirim</button>
        </template>
      </div>
    </div>
    <p class="mt-1 text-sm text-mute">{{ siteData.site_name }}, {{ doc.permit?.permit_desc }}, {{ doc.irr_type === 'RENEWAL' ? 'Renewal' : 'New' }}</p>
  </div>


  <div v-if="errors.action" role="alert" class="mb-4 rounded-md border border-brand/40 bg-brand-soft px-4 py-2.5 text-sm font-medium text-brand-dark">{{ errors.action }}</div>
  <div v-if="rejection" class="mb-4 rounded-md border border-brand/40 bg-brand-soft px-4 py-3 text-sm">
    <div class="font-medium text-brand-dark">Ditolak di {{ stage(rejection.stage) }} oleh {{ polite(rejection.user) }}</div>
    <div class="mt-0.5">{{ rejection.reason }}</div>
  </div>

  <div v-if="revisionNote" class="mb-4 rounded-md border border-line bg-paper px-4 py-3 text-sm">
    <div class="font-medium">Catatan revisi dari {{ polite(revisionNote.user) }} <span class="font-normal text-mute">{{ fmt(revisionNote.acted_at) }}</span></div>
    <div class="mt-0.5 whitespace-pre-line break-words">{{ revisionNote.reason }}</div>
  </div>

  <div class="space-y-6">
    <div class="space-y-6">
      <!-- Informasi site (BR): lihat dulu, ubah lewat tombol -->
      <section v-if="has('upload')" id="ubah" class="scroll-mt-4 rounded-md border border-line bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="card-title !mb-0">Informasi site</h2>
            <p class="text-sm text-mute">Terisi dari hot pipeline. Tekan <b>Ubah</b> kalau data di lapangan berbeda.</p>
          </div>
          <button v-if="!editSite" type="button" class="btn-ghost rounded-lg" @click="editSite = true"><Pencil class="h-4 w-4" />Ubah</button>
        </div>
        <dl v-if="!editSite" class="mt-4 grid gap-x-6 gap-y-3 rounded-md bg-paper p-4 sm:grid-cols-2 lg:grid-cols-4">
          <div v-for="[k, l] in siteFields" :key="k" :class="['site_name', 'address'].includes(k) && 'sm:col-span-2'"><dt class="text-xs font-medium text-slate-600">{{ l }}</dt><dd class="mt-0.5 break-words text-sm font-medium">{{ show(siteData[k]) }}</dd></div>
        </dl>
        <form v-else class="mt-4 grid gap-3 rounded-md border border-brand/30 bg-brand-soft/40 p-4 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="confirmSite = true">
          <div v-for="[k, l] in siteFields" :key="k" :class="['site_name', 'address'].includes(k) && 'sm:col-span-2'">
            <label class="label !text-xs !text-mute" :for="`s-${k}`">{{ l }}</label>
            <input :id="`s-${k}`" v-model="siteForm.site_info[k]" :disabled="locked.includes(k)" :type="['total_floor', 'building_tower_count'].includes(k) ? 'number' : 'text'" min="0" class="field" />
            <p v-if="siteForm.errors[`site_info.${k}`]" class="err">{{ siteForm.errors[`site_info.${k}`] }}</p>
          </div>
          <div class="flex justify-end gap-2 sm:col-span-2 lg:col-span-4">
            <button type="button" class="btn-ghost rounded-lg" :disabled="siteForm.processing" @click="cancelSite">Batal</button>
            <button :disabled="siteForm.processing" class="btn-brand rounded-lg"><LoaderCircle v-if="siteForm.processing" class="h-4 w-4 animate-spin" /><Save v-else class="h-4 w-4" />Simpan perubahan</button>
          </div>
        </form>
      </section>

      <!-- Gerbang tinjau: P&L dan berkas baru tampil setelah Tinjau -->
      <section v-if="gated" class="rounded-md border border-line bg-white p-6 text-center">
        <h2 class="card-title">Dokumen menunggu tinjauan Anda</h2>
        <p class="mb-4 text-sm text-mute">Lembar P&amp;L dan berkas pendukung tampil setelah Anda menekan Tinjau. Tombol Kirim, Tolak, atau Setujui juga baru muncul sesudahnya.</p>
        <div class="flex justify-center gap-2">
          <button class="btn-brand rounded-lg" @click="reviewed = true"><Eye class="h-4 w-4" />Tinjau dokumen</button>
        </div>
      </section>

      <!-- Lembar P&L -->
      <section v-if="!gated" class="rounded-md border border-line bg-white p-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-base font-semibold">Lembar P&amp;L <span class="text-sm font-normal text-mute">Tanggal {{ pnlDate }}</span></h2>
          <a v-if="doc.status === 'APPROVED'" :href="`/documents/${doc.id}/pre-irr?final=1`" target="_blank" class="btn-ghost rounded-lg"><Printer class="h-4 w-4" />Cetak versi final (berbarcode)</a>
          <!-- di luar tahap isian Budget; haknya ditentukan server -->
          <a v-else-if="printPre && !has('paraf')" :href="`/documents/${doc.id}/pre-irr`" target="_blank" class="btn-ghost rounded-lg"><Printer class="h-4 w-4" />Cetak Pre-IRR</a>
        </div>

        <form v-if="has('edit')" id="ubah" class="scroll-mt-4 space-y-5" @submit.prevent="saveData">
          <div class="flex items-center gap-2 rounded-md bg-brand-soft px-4 py-2.5 text-sm text-brand-dark"><Pencil class="h-4 w-4 shrink-0" />Anda sedang mengubah data. Kolom bertanda <span class="font-bold">*</span> wajib diisi.</div>
          <div class="grid gap-6 md:grid-cols-2 [&>*]:min-w-0">
            <div class="space-y-3">
              <h3 class="text-xs font-semibold uppercase tracking-wider text-blue-800">Technical Information</h3>
              <RichText v-model="dataForm.technical.others" placeholder="Tulis informasi teknis, misalnya lokasi, cakupan, perangkat, dan durasi kontrak." />
              <p class="text-xs text-mute">Tips: ketik <b>-</b> lalu spasi untuk membuat daftar poin, atau <b>1.</b> lalu spasi untuk daftar bernomor.</p>
            </div>
            <div class="space-y-3">
              <h3 class="text-xs font-semibold uppercase tracking-wider text-blue-800">Financial Summary</h3>
              <div class="grid gap-3 sm:grid-cols-2 [&>*]:min-w-0">
                <div v-for="[k, l] in finResult" :key="k"><label class="label !text-xs !text-mute" :for="`fr-${k}`">{{ l }} <span class="text-brand-dark">*</span></label>
                  <RupiahInput v-if="k === 'npv'" v-model="dataForm.financial[k]" /><DecimalInput v-else v-model="dataForm.financial[k]" />
                  <p v-if="dataForm.errors[`financial.${k}`]" class="err">{{ dataForm.errors[`financial.${k}`] }}</p></div>
              </div>
              <DynamicRows v-model="dataForm.financial.extra" />
            </div>
          </div>
          <div class="min-w-0"><span class="label">Notes</span>
            <RichText v-if="has('paraf')" v-model="dataForm.footnote" />
            <template v-else><div class="rich rounded-md bg-paper px-4 py-3 text-sm" v-html="doc.footnote || '-'"></div><p class="mt-1 text-xs text-mute">Hanya Budget yang bisa mengisi Notes.</p></template>
          </div>
          <p v-if="Object.keys(dataForm.errors).length" role="alert" class="rounded-md border border-brand/40 bg-brand-soft px-4 py-2.5 text-sm font-medium text-brand-dark">Data belum bisa disimpan. Periksa kolom yang diberi pesan merah di atas.</p>
          <p v-for="(m, k) in dataForm.errors" v-show="!String(k).startsWith('financial.') || String(k).startsWith('financial.extra')" :key="k" class="text-sm text-brand-dark">{{ m }}</p>
          <!-- tanpa tombol simpan: draft otomatis; Budget menyimpan lewat tombol di dekat Cetak Pre-IRR -->
          <p class="border-t border-line pt-4 text-xs text-mute">Isian tersimpan otomatis saat Anda pindah halaman, menutup tab, atau menekan Kirim.</p>
        </form>

        <!-- Tampilan baca: meniru lembar P&L cetak -->
        <div v-else class="overflow-hidden rounded-md [&_.kv]:border-[#B4BAC4] [&_.kv]:px-1.5 [&_.kv:nth-child(odd)]:bg-slate-50 border border-[#9AA1AD]">
          <div class="grid md:grid-cols-3 md:divide-x md:divide-[#9AA1AD] [&>*]:min-w-0">
            <div>
              <h3 class="border-b border-[#9AA1AD] bg-blue-100 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-blue-800">Site Information</h3>
              <dl class="grid grid-cols-2 gap-x-3 px-4 py-1 text-sm">
                <div v-for="[l, v, wide] in siteRows" :key="l" class="border-b border-[#B4BAC4] py-2 last:border-b-0" :class="wide ? 'col-span-2' : ''"><dt class="text-xs font-medium text-slate-600">{{ l }}</dt><dd class="mt-0.5 break-words">{{ v }}</dd></div>
              </dl>
            </div>
            <div class="border-t border-[#9AA1AD] md:border-t-0">
              <h3 class="border-b border-[#9AA1AD] bg-blue-100 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-blue-800">Technical Information</h3>
              <div class="min-w-0 px-3 py-2">
                <div class="rich break-words py-1" v-html="technicalView || '-'"></div>
              </div>
            </div>
            <div class="border-t border-[#9AA1AD] md:border-t-0">
              <h3 class="border-b border-[#9AA1AD] bg-blue-100 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-blue-800">Financial Summary <span class="font-normal text-mute">(Rp)</span></h3>
              <div class="px-4 py-2 text-sm">
                <div v-for="(x, i) in doc.financial_info?.extra || []" :key="`x${i}`" class="kv"><span>{{ x.title }}</span><span class="tabular-nums">{{ show(x.value) }}</span></div>
                <p v-if="!doc.financial_info?.extra?.length" class="py-1 text-mute">-</p>
                <div class="mt-3 rounded border border-ink px-3 py-1">
                  <div v-for="[k, l, kind] in finResult" :key="k" class="kv !border-[#B4BAC4] font-semibold"><span class="!text-ink">{{ l.replace(' (%)', '') }}</span><span class="tabular-nums">{{ val(doc.financial_info?.[k], kind) }}</span></div>
                </div>
              </div>
            </div>
          </div>
          <div class="border-t border-[#9AA1AD] px-4 py-3 text-sm">
            <div class="font-semibold">Notes</div>
            <div class="rich mt-1" v-html="doc.footnote || '-'"></div>
          </div>
        </div>
      </section>

      <!-- Pre-IRR dan Summary Review -->
      <section v-if="has('paraf')" id="summary-review" class="scroll-mt-4 rounded-md border border-line bg-white p-6">
        <h2 class="card-title">Summary Review dan Pre-IRR</h2>
        <ol class="space-y-4 text-sm">
          <li><span class="font-medium">1. Cetak lembar P&amp;L</span> bila perlu diparaf.
            <!-- simpan dulu supaya yang tercetak data terbaru; cetak dikunci selama ada isian belum disimpan -->
            <div class="mt-2 flex flex-wrap items-center gap-2">
              <button type="button" class="btn-brand rounded-lg disabled:opacity-40" :disabled="!dataForm.isDirty || dataForm.processing" @click="saveData"><LoaderCircle v-if="dataForm.processing" class="h-4 w-4 animate-spin" /><Save v-else class="h-4 w-4" />Simpan data</button>
              <template v-if="can('print_pre')">
              <button v-if="dataForm.isDirty" type="button" class="btn-ghost cursor-not-allowed rounded-lg opacity-40" disabled><Printer class="h-4 w-4" />Cetak Pre-IRR</button>
              <a v-else :href="`/documents/${doc.id}/pre-irr`" target="_blank" class="btn-ghost rounded-lg"><Printer class="h-4 w-4" />Cetak Pre-IRR</a>
              </template>
              <span v-if="dataForm.isDirty" class="text-xs text-mute">Simpan dulu supaya yang tercetak data terbaru.</span>
            </div>
          </li>
          <li><span class="font-medium">2. Unggah Summary Review</span> (PDF, wajib).<div class="mt-2"><label class="btn-ghost cursor-pointer rounded-lg"><Upload class="h-4 w-4" />{{ parafFile ? 'Ganti Summary Review' : 'Pilih berkas PDF' }}<input type="file" accept="application/pdf" class="sr-only" @change="uploadParaf" /></label></div></li>
        </ol>
        <p v-if="parafFile" class="mt-4 flex min-w-0 flex-wrap items-center gap-1.5 text-sm text-emerald-700 [overflow-wrap:anywhere]"><Check class="h-4 w-4 shrink-0" />Summary Review: {{ parafFile.original_name }}<a :href="`/attachments/${parafFile.id}/view`" target="_blank" class="icon-btn ml-2 hover:border-blue-600 hover:text-blue-600" title="Lihat" aria-label="Lihat Summary Review"><Eye class="h-4 w-4" /></a><a v-if="can('download')" :href="`/attachments/${parafFile.id}/download`" class="icon-btn ml-1.5 hover:border-blue-600 hover:text-blue-600" title="Unduh" aria-label="Unduh Summary Review"><Download class="h-4 w-4" /></a></p>
        <p v-else class="mt-4 text-sm text-mute">Tombol Kirim muncul setelah Summary Review diunggah.</p>
      </section>

      <!-- Berkas -->
      <section v-for="g in fileGroups" :key="g.key" class="rounded-md border border-[#9AA1AD] bg-white p-6">
        <h2 class="card-title">{{ g.title }}</h2>
        <ul class="divide-y divide-[#B4BAC4] text-sm">
          <li v-for="a in g.files" :key="a.id" class="min-w-0 py-2">
            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-0.5 sm:grid-cols-[minmax(0,1fr)_12rem_4.5rem_11rem]">
              <span class="flex min-w-0 items-center gap-2 font-medium"><FileText class="h-4 w-4 shrink-0 text-mute" /><span class="truncate" :title="a.original_name">{{ a.original_name }}</span><span v-if="a.version > 1" class="rounded bg-paper px-1.5 text-xs font-normal text-mute">v{{ a.version }}</span></span>
              <span class="order-3 col-span-2 pl-6 text-mute sm:order-none sm:col-span-1 sm:pl-0">{{ required[a.file_type] || (a.label ? `Tambahan: ${a.label}` : { INITIALED_PARAF: 'Summary Review', OTHER: 'Tambahan' }[a.file_type]) || a.file_type }}<span v-if="a.uploader" class="block text-xs">oleh {{ a.uploader.name }}, {{ fmt(a.created_at) }}</span></span>
              <span class="hidden text-right tabular-nums text-mute sm:block">{{ kb(a.file_size) }}</span>
              <span class="flex justify-end gap-2">
                <a v-if="viewable(a)" :href="`/attachments/${a.id}/view`" target="_blank" class="icon-btn hover:border-blue-600 hover:text-blue-600" title="Lihat" :aria-label="`Lihat ${a.original_name}`"><Eye class="h-4 w-4" /></a>
                <a v-if="can('download')" :href="`/attachments/${a.id}/download`" class="icon-btn hover:border-blue-600 hover:text-blue-600" title="Unduh" :aria-label="`Unduh ${a.original_name}`"><Download class="h-4 w-4" /></a>
                <!-- ganti berkas: BR untuk berkas wajib, pemeriksa sesuai canReplace -->
                <label v-if="(has('upload') && required[a.file_type]) || (canReplace(a) && !isBudgetExtra(a))" class="icon-btn cursor-pointer focus-within:ring-2 focus-within:ring-blue-600 hover:border-blue-600 hover:text-blue-600" title="Ganti berkas"><RefreshCw class="h-4 w-4" /><input type="file" class="sr-only" :aria-label="`Ganti ${a.original_name}`" @change="has('upload') && required[a.file_type] ? upload(a.file_type, $event) : replaceFile(a, $event)" /></label>
                <button v-if="isBudgetExtra(a)" type="button" class="icon-btn cursor-pointer hover:border-brand hover:text-brand" title="Hapus berkas" :aria-label="`Hapus ${a.original_name}`" @click="removing = a"><Trash2 class="h-4 w-4" /></button>
              </span>
            </div>
            <details v-if="older(a).length" class="mt-1 text-xs text-mute">
              <summary class="cursor-pointer pl-6">Versi sebelumnya ({{ older(a).length }})</summary>
              <!-- kolomnya sama dengan baris di atas; nama panjang dipotong (lengkapnya lewat tooltip) -->
              <div v-for="o in older(a)" :key="o.id" class="mt-1 grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 sm:grid-cols-[minmax(0,1fr)_12rem_4.5rem_11rem]">
                <span class="flex min-w-0 gap-2 pl-6"><span class="shrink-0">v{{ o.version }}</span><span class="truncate" :title="o.original_name">{{ o.original_name }}</span></span>
                <span class="hidden sm:block">{{ fmt(o.created_at) }}</span>
                <span class="hidden text-right tabular-nums sm:block">{{ kb(o.file_size) }}</span>
                <span class="flex justify-end gap-3">
                  <a v-if="viewable(o)" :href="`/attachments/${o.id}/view`" target="_blank" class="underline">Lihat</a>
                  <a v-if="can('download')" :href="`/attachments/${o.id}/download`" class="underline">Unduh</a>
                </span>
              </div>
            </details>
          </li>
          <li v-if="!g.files.length" class="py-2 text-mute">Belum ada berkas.</li>
        </ul>
        <p v-if="!g.extra && !isApprover && missing.length" class="mt-3 text-sm text-brand-dark">Belum diunggah: {{ missing.map((t) => required[t]).join(', ') }}.</p>
        <!-- unggah berkas wajib yang belum ada; yang sudah ada diganti lewat tombol di barisnya -->
        <div v-if="!g.extra && !isApprover && has('upload') && emptyTypes.length" data-wajib class="mt-4 rounded-md border-t border-[#B4BAC4] pt-4 text-sm">
          <div class="grid gap-3 grid-cols-[repeat(auto-fit,minmax(13rem,1fr))]">
            <label v-for="type in emptyTypes" :key="type" class="flex min-w-0 cursor-pointer items-center gap-3 rounded-md border border-dashed border-[#9AA1AD] px-3 py-2.5 hover:border-ink focus-within:ring-2 focus-within:ring-blue-600">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-paper text-mute"><Upload class="h-4 w-4" /></span>
              <span class="min-w-0"><span class="block font-medium">{{ required[type] }}</span><span class="block text-xs text-mute">Klik untuk pilih berkas</span></span>
              <input type="file" class="sr-only" @change="upload(type, $event)" />
            </label>
          </div>
        </div>
        <div v-if="g.extra && !isApprover && canAddExtra" class="mt-4 border-t border-[#B4BAC4] pt-4 text-sm">
          <span class="label">Tambah berkas pendukung <span class="font-normal text-mute">(opsional)</span></span>
          <p class="mb-2 text-xs text-mute">Berkas ini boleh tidak ada. Kalau ditambahkan, nama berkasnya wajib diisi supaya jelas isinya.</p>
          <div class="flex flex-wrap items-end gap-2">
            <div class="min-w-0 flex-1 basis-56">
              <label class="label" for="extra-name">Nama berkas <span class="text-brand" aria-hidden="true">*</span></label>
              <input id="extra-name" v-model="extraName" type="text" maxlength="100" placeholder="Contoh: Surat izin gedung" class="field" aria-required="true" :aria-invalid="nameError ? 'true' : undefined" aria-describedby="extra-name-err" @input="nameError = ''" />
            </div>
            <label class="btn-ghost shrink-0 cursor-pointer rounded-lg" @click="guardExtra"><Paperclip class="h-4 w-4" />Pilih berkas<input id="extra" type="file" multiple class="sr-only" @change="addExtra" /></label>
          </div>
          <p v-if="nameError" id="extra-name-err" role="alert" class="err">{{ nameError }}</p>
        </div>
      </section>
    </div>

    <!-- Rel samping -->
      <!-- Posisi dokumen: strip horizontal -->
      <section class="overflow-x-auto rounded-md border border-line bg-white px-2 py-4 sm:px-4" aria-label="Document progress">
        <ol class="flex min-w-[640px]">
          <li v-for="(s, i) in steps" :key="s.label" class="relative flex min-w-0 flex-1 flex-col items-center px-0.5 text-center [overflow-wrap:anywhere]">
            <span v-if="i < steps.length - 1" class="absolute left-1/2 top-2.5 h-0.5 w-full" :class="i < current ? 'bg-ink' : 'bg-line'"></span>
            <span class="relative z-10 flex h-5 w-5 items-center justify-center rounded-full border-2 text-xs"
              :class="i < current ? 'border-ink bg-ink text-white' : i === current ? (revising ? 'border-brand bg-brand-soft' : 'border-brand bg-white') : 'border-line bg-white'">
              <Check v-if="i < current" class="h-3 w-3" /><span v-else-if="i === current" class="h-1.5 w-1.5 rounded-full bg-brand"></span>
            </span>
            <div class="mt-1 text-[10px] leading-tight sm:text-xs" :class="i === current ? 'font-semibold' : i < current ? '' : 'text-mute'">{{ i < current && s.done ? s.done : s.label }}</div>
            <!-- satu orang satu kotak; diawali "- " kalau lebih dari satu -->
            <template v-if="i === nameAt"><div v-for="n in waiting" :key="n" class="mt-1 w-fit rounded border border-line bg-white px-1.5 py-0.5 text-[10px] leading-tight text-mute sm:text-xs">{{ waiting.length > 1 ? '- ' : '' }}{{ n }}</div></template>
            <div v-if="i < current && i !== nameAt && s.at" class="text-[10px] leading-tight text-mute sm:text-xs">{{ s.at }}</div>
          </li>
        </ol>
        <p v-if="waiting.length" class="mt-2 border-t border-line pt-2 text-sm" :class="revising ? 'font-medium text-brand-dark' : ''">{{ waitingText }}</p>
      </section>

    <aside class="grid items-start gap-6 md:grid-cols-2">
      <details v-if="doc.logs" class="rounded-md border border-line bg-white p-5 md:col-span-2">
        <summary class="cursor-pointer text-base font-semibold">Jejak aktivitas <span class="text-sm font-normal text-mute">({{ doc.logs.length }})</span></summary>
        <p class="mt-2 text-sm text-mute">Catatan otomatis semua yang terjadi pada dokumen ini, termasuk berkas yang diunggah, dilihat, dan dicetak. Dipakai bila perlu menelusuri siapa melakukan apa dan kapan. Keputusan setuju dan tolak ada di Riwayat keputusan.</p>
        <div class="mt-3 max-h-96 overflow-y-auto rounded-md border border-line">
          <table class="w-full text-left text-sm">
            <thead class="sticky top-0 bg-blue-100 text-xs uppercase tracking-wider text-blue-800"><tr><th class="px-3 py-2.5">Waktu</th><th class="px-3 py-2.5">Oleh</th><th class="px-3 py-2.5">Kegiatan</th></tr></thead>
            <tbody class="divide-y divide-line">
              <tr v-for="l in doc.logs" :key="l.id" class="align-top">
                <td class="whitespace-nowrap px-3 py-2 text-mute">{{ fmt(l.created_at) }}</td>
                <td class="px-3 py-2">{{ l.user_name || 'Sistem' }}</td>
                <td class="px-3 py-2"><span class="font-medium">{{ logLabel(l.event_type) }}</span><span v-if="logDetail(l)" class="text-mute">: {{ logDetail(l) }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </details>
    </aside>
  </div>

  <!-- Modal riwayat keputusan -->
  <div v-if="historyOpen" class="fixed inset-0 z-20 flex items-center justify-center bg-ink/50 p-4" @click.self="historyOpen = false">
    <!-- lebar sedang: cukup untuk 5 kolom, catatan panjang turun baris -->
    <div v-dialog="() => (historyOpen = false)" class="w-full max-w-3xl rounded-lg bg-white p-5 shadow-2xl" role="dialog" aria-modal="true" aria-label="Riwayat keputusan">
      <div class="mb-4 flex items-center justify-between"><h3 class="flex items-center gap-2 text-lg font-semibold"><History class="h-5 w-5 text-brand" />Riwayat keputusan</h3><button type="button" class="icon-btn border-transparent hover:bg-paper" title="Tutup" aria-label="Tutup" @click="historyOpen = false"><X class="h-4 w-4" /></button></div>
      <p v-if="!timeline.length" class="text-sm text-mute">Belum ada keputusan.</p>
      <div v-else class="max-h-[60vh] overflow-auto rounded-md border border-line">
        <table class="w-full text-left text-sm">
          <thead class="sticky top-0 bg-blue-100 text-xs uppercase tracking-wider text-blue-800"><tr><th class="px-3 py-2.5">Waktu</th><th class="px-3 py-2.5">Oleh</th><th class="px-3 py-2.5">Tahap</th><th class="px-3 py-2">Keputusan</th><th class="px-3 py-2">Alasan / catatan</th></tr></thead>
          <tbody class="divide-y divide-line">
            <tr v-for="h in timeline" :key="h.id" class="align-top">
              <td class="whitespace-nowrap px-3 py-2.5 text-mute">{{ fmt(h.acted_at) }}</td>
              <td class="px-3 py-2">{{ h.user?.name }}</td>
              <td class="px-3 py-2">{{ stage(h.stage) || (h.user?.role === 'APPROVER' ? 'Approval' : '-') }}</td>
              <td class="px-3 py-2"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="{ REJECT: 'bg-brand-soft text-brand-dark', APPROVE: 'bg-emerald-50 text-emerald-800' }[h.action] || 'bg-slate-100 text-slate-700'">{{ { SUBMIT: 'Dikirim', APPROVE: 'Disetujui', REJECT: 'Ditolak', RESUBMIT: 'Dikirim ulang', REPLACE: 'Ganti berkas' }[h.action] }}</span></td>
              <td class="px-3 py-2 [overflow-wrap:anywhere]">{{ h.reason || '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Pop up konfirmasi: tolak / setujui / kirim / hapus -->
  <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
    <div v-if="modal" class="fixed inset-0 z-30 flex items-center justify-center bg-ink/60 p-4 backdrop-blur-sm" @click.self="modal = null">
      <form v-dialog="() => (modal = null)" class="w-full max-w-md animate-[pop_.2s_ease-out] rounded-xl bg-white p-6 text-center shadow-2xl" role="alertdialog" aria-modal="true" @submit.prevent="confirmAction">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full" :class="confirms.tone"><component :is="confirms.icon" class="h-7 w-7" /></span>
        <h3 class="mt-3 text-xl font-semibold">{{ confirms.title }}</h3>
        <p class="mt-1 text-sm text-mute">{{ confirms.warn }}</p>
        <div v-if="modal === 'reject' || modal === 'approve' || (modal === 'submit' && revising)" class="mt-4 text-left">
          <label class="label" for="why">{{ { reject: 'Alasan penolakan (wajib)', submit: 'Catatan revisi: apa yang sudah diperbaiki? (opsional)' }[modal] || 'Catatan (opsional)' }}</label>
          <textarea id="why" v-model="reason" :required="modal === 'reject'" rows="3" class="field" data-autofocus />
          <p v-if="modal === 'reject'" class="mt-1 text-xs text-mute">Tulis alasan yang jelas, minimal 5 huruf atau angka.</p>
          <p v-if="errors.reason" role="alert" class="mt-1 text-sm text-brand-dark">{{ errors.reason }}</p>
        </div>
        <p v-if="errors.action" role="alert" class="mt-3 rounded border border-brand/40 bg-brand-soft px-3 py-2 text-sm text-brand-dark">{{ errors.action }}</p>
        <div class="mt-5 flex justify-center gap-3">
          <button type="button" class="btn-ghost min-w-28 rounded-lg" data-autofocus :disabled="busy" @click="modal = null">Batal</button>
          <button :disabled="busy" :class="confirms.cls" class="min-w-28 rounded-lg"><LoaderCircle v-if="busy" class="h-4 w-4 animate-spin" />{{ busy ? 'Memproses…' : confirms.btn }}</button>
        </div>
      </form>
    </div>
  </Transition>
  <ConfirmDelete v-if="removing" :name="removing.original_name" :busy="busy" @yes="removeFile" @no="removing = null" />
  <ConfirmDelete v-if="confirmSite" title="Simpan perubahan info site?" yes="Ya, simpan" :icon="Save" :name="siteData.site_name || doc.document_no" note="akan memakai data yang Anda ubah." @yes="saveSite" @no="confirmSite = false" />
</template>
