<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import IbsLoader from '../Components/IbsLoader.vue';
import NavIcon from '../Components/NavIcon.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const roleLabel = { INITIATOR: 'Building Relation', CHECKER1: 'Corporate Finance', CHECKER2: 'Budget', APPROVER: 'Approver', ADMIN: 'Admin' };
const initials = computed(() => user.value.name.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase());

// Menu per peran: [judul grup, [label, alamat, ikon]]
const menu = computed(() => (user.value.role === 'ADMIN'
  ? [['Utama', [['Dashboard', '/dashboard', 'dashboard'], ['Laporan', '/reports', 'laporan']]],
     ['Admin', [['Pengaturan alur', '/admin/settings', 'alur'], ['Produk', '/admin/permits', 'produk'], ['Approval matrix', '/admin/approvals', 'approval'], ['Hak akses peran', '/admin/permissions', 'akses'], ['Pengguna', '/admin/users', 'pengguna']]]]
  : [['Utama', [['Dashboard', '/dashboard', 'dashboard'], ['Antrean saya', '/inbox', 'antrean'], ['Dokumen IRR', '/documents', 'dokumen']]]]));
// Sampah (dokumen terhapus) dipisah di bawah
const trash = computed(() => ['Dokumen terhapus', user.value.role === 'ADMIN' ? '/admin/trash' : '/trash', 'sampah']);

// Loader: simpan/hapus langsung muncul (minimal 0,5 detik) menutupi seluruh layar; pindah halaman
// menutupi area konten saja (menu tetap bisa diklik). Ganti halaman: langsung muncul minimal
// DURASI_PINDAH supaya animasinya terlihat utuh; cari/filter: hanya bila lebih dari 300 ms
const DURASI_PINDAH = 1800; // milidetik; kecilkan bila terasa lambat
let minimal = 0; // lama tampil minimal untuk kunjungan yang sedang berjalan
const busy = ref('');
let shownAt = 0;
sessionStorage.removeItem('prevPath'); // dibuka langsung/dimuat ulang: belum ada halaman sebelumnya
let timer; // jeda menyembunyikan spinner
let delay; // jeda sebelum spinner pindah halaman muncul
const isGet = ref(true); // true = pindah halaman, false = simpan/hapus
const off = [];
onMounted(() => {
  off.push(router.on('start', (e) => {
    clearTimeout(timer);
    clearTimeout(delay);
    document.activeElement?.blur(); // tombol yang sedang fokus tidak bisa ditekan Enter lagi
    isGet.value = e.detail.visit.method === 'get';
    // Simpan halaman asal untuk tombol Kembali. Dicatat saat mulai pindah, karena halaman
    // tujuan sudah membacanya sebelum event 'navigate' jalan
    const gantiHalaman = isGet.value && e.detail.visit.url.pathname !== location.pathname;
    minimal = gantiHalaman ? DURASI_PINDAH : isGet.value ? 0 : 500;
    if (gantiHalaman) sessionStorage.setItem('prevPath', location.pathname + location.search);
    const show = () => { shownAt = Date.now(); busy.value = isGet.value ? 'Membuka halaman…' : 'Memproses, mohon tunggu…'; };
    // Cari/filter di halaman yang sama: ditunda 300 ms; ganti halaman dan simpan/hapus: langsung
    if (isGet.value && !gantiHalaman) delay = setTimeout(show, 300); else show();
  }));
  off.push(router.on('finish', () => {
    clearTimeout(delay); // halaman sudah siap sebelum 300 ms: spinner tidak jadi muncul
    // Tahan sampai lama tampil minimal terpenuhi
    timer = setTimeout(() => (busy.value = ''), Math.max(0, minimal - (Date.now() - shownAt)));
  }));
});
onUnmounted(() => off.forEach((f) => f()));

// Riwayat dokumen adalah tab di dalam Laporan
const active = (href) => page.url.split('?')[0].startsWith(href) || (href === '/reports' && page.url.startsWith('/admin/history'));
// Breadcrumb [label, alamat]: grup > menu aktif > halaman di dalamnya; yang terakhir tidak bisa diklik
const crumbs = computed(() => {
  const path = page.url.split('?')[0];
  const found = menu.value.flatMap(([group, items]) => items.map((m) => [group, m])).find(([, m]) => active(m[1]));
  if (!found) return active(trash.value[1]) ? [['Sampah'], [trash.value[0]]] : [['IRR']];
  const [group, [label, href]] = found;
  const sub = path === '/documents/create' ? 'Buat dokumen' : /^\/documents\/\d+/.test(path) ? 'Detail dokumen' : null;
  return [[group, group === 'Utama' ? '/dashboard' : '/admin/settings'], [label, href], ...(sub ? [[sub]] : [])];
});
const allItems = computed(() => [...menu.value.flatMap(([, items]) => items), trash.value]);
</script>

<template>
  <!-- Layar lebar: tinggi pas layar, yang di-scroll cuma isi halaman -->
  <div class="relative min-h-screen bg-paper lg:flex lg:h-screen lg:overflow-clip">
    <!-- Sidebar (layar lebar) -->
    <aside class="hidden w-64 shrink-0 flex-col gap-6 px-4 py-4 lg:flex">
      <Link href="/dashboard" class="flex items-center gap-2.5">
        <span class="flex h-10 w-10 items-center justify-center rounded-[10px] border border-line bg-white"><img src="/ibs-logo.png" alt="" class="h-7 w-7" /></span>
        <span class="leading-tight"><span class="block font-semibold">IRR</span><span class="block text-xs text-mute">Document Management</span></span>
      </Link>

      <nav class="flex-1 space-y-5 overflow-y-auto [scrollbar-color:#DCDFE4_transparent] [scrollbar-width:thin]" aria-label="Menu utama">
        <div v-for="[group, items] in menu" :key="group" class="space-y-1">
          <p class="px-2 pb-1 text-xs font-semibold uppercase tracking-wider text-mute">{{ group }}</p>
          <Link v-for="[label, href, icon] in items" :key="href" :href="href" class="nav-item" :class="{ 'nav-active': active(href) }">
            <span class="nav-tile"><NavIcon :name="icon" class="h-5 w-5" /></span>{{ label }}
          </Link>
        </div>
      </nav>

      <div class="border-t border-line pt-3">
        <Link :href="trash[1]" class="nav-item" :class="{ 'nav-active': active(trash[1]) }">
          <span class="nav-tile"><NavIcon :name="trash[2]" class="h-5 w-5" /></span>{{ trash[0] }}
        </Link>
      </div>

      <!-- profil + tombol keluar -->
      <div class="rounded-xl border border-line bg-white p-2.5">
        <div class="flex items-center gap-2.5">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-brand text-xs font-medium text-white">{{ initials }}</span>
          <span class="min-w-0 flex-1 leading-tight"><span class="block truncate text-sm font-medium">{{ user.name }}</span><span class="block text-xs text-mute">{{ roleLabel[user.role] }}</span></span>
        </div>
        <button class="mt-2.5 flex w-full items-center justify-center gap-2 rounded-lg border border-brand/30 bg-brand-soft py-2 text-sm font-medium text-brand-dark hover:border-brand hover:bg-brand hover:text-white" @click="router.post('/logout')">
          <NavIcon name="keluar" class="h-[18px] w-[18px]" />Keluar
        </button>
      </div>
    </aside>

    <!-- Panel isi -->
    <div class="flex min-h-screen min-w-0 flex-1 flex-col bg-white lg:min-h-0 lg:border-l lg:border-line">
      <!-- Menu atas (layar kecil) -->
      <header class="border-b border-line lg:hidden">
        <div class="flex items-center justify-between px-4 py-3">
          <Link href="/dashboard" class="flex items-center gap-2"><img src="/ibs-logo.png" alt="" class="h-7 w-7" /><span class="font-semibold">IRR</span></Link>
          <button class="flex items-center gap-1.5 rounded-lg border border-brand/30 bg-brand-soft px-3 py-1.5 text-sm font-medium text-brand-dark" @click="router.post('/logout')"><NavIcon name="keluar" class="h-4 w-4" />Keluar</button>
        </div>
        <nav class="flex gap-4 overflow-x-auto overflow-y-hidden px-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Menu utama">
          <Link v-for="[label, href] in allItems" :key="href" :href="href" class="-mb-px whitespace-nowrap border-b-2 py-2 text-sm font-medium"
            :class="active(href) ? 'border-brand text-ink' : 'border-transparent text-mute'">{{ label }}</Link>
        </nav>
      </header>

      <!-- Breadcrumb -->
      <div class="hidden h-14 shrink-0 items-center gap-2 border-b border-line px-8 lg:flex">

        <template v-for="([label, href], i) in crumbs" :key="i">
          <ChevronRight v-if="i" class="h-3.5 w-3.5 text-mute" />
          <component :is="href && i < crumbs.length - 1 ? Link : 'span'" :href="href"
            :class="[i ? 'text-[15px] font-medium' : 'text-xs font-semibold uppercase tracking-wider text-mute', href && i < crumbs.length - 1 && 'hover:text-brand hover:underline', i && i < crumbs.length - 1 && 'text-mute']">{{ label }}</component>
        </template>
      </div>

      <!-- pembungkus relatif supaya loader hanya menutupi area konten -->
      <div class="relative flex min-h-0 flex-1 flex-col">
        <!-- scroll-region: posisi scroll diatur Inertia saat pindah halaman -->
        <main scroll-region class="flex-1 overflow-y-auto px-4 py-5 lg:px-8 lg:py-6">
          <!-- wadah selalu ada supaya pesan sukses terbaca pembaca layar -->
          <div role="status"><div v-if="page.props.flash.success" class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ page.props.flash.success }}</div></div>
          <slot />
        </main>
        <!-- loader pindah halaman; sticky agar tetap terlihat saat halaman panjang di layar kecil -->
        <div v-if="busy && isGet" class="absolute inset-0 z-30 cursor-wait bg-white/90" aria-busy="true">
          <div class="sticky top-0 flex h-full max-h-screen items-center justify-center"><IbsLoader :text="busy" /></div>
        </div>
      </div>
    </div>
  </div>
  <!-- layar loading simpan/hapus: menutupi seluruh layar, klik tidak tembus -->
  <Teleport to="body">
    <div v-if="busy && !isGet" class="fixed inset-0 z-[60] flex cursor-wait items-center justify-center bg-ink/40 backdrop-blur-sm" role="alertdialog" aria-busy="true" aria-live="assertive" aria-label="Sedang memuat" @keydown.prevent>
      <div class="rounded-2xl bg-white px-6 py-2 shadow-2xl">
        <IbsLoader :text="busy" />
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.nav-item { @apply flex items-center gap-2.5 rounded-[10px] border border-transparent py-1.5 pl-1.5 pr-2.5 text-[15px] font-medium text-mute hover:text-ink; }
.nav-tile { @apply flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line bg-white; }
.nav-active { @apply border-line bg-white text-ink; }
.nav-active .nav-tile { @apply border-brand bg-brand text-white; }
</style>
