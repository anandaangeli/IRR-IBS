<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChartColumn, FileText, Inbox, LayoutDashboard, LogOut, Settings } from 'lucide-vue-next';

const page = usePage();
const user = computed(() => page.props.auth.user);
// Nama jabatan yang tampil di bawah nama user
const roleLabel = { INITIATOR: 'Building Relation', CHECKER1: 'Corporate Finance', CHECKER2: 'Budget', APPROVER: 'Approver', ADMIN: 'Admin' };
// Menu per peran: Admin melihat Dashboard, Laporan, Admin; peran lain tanpa Laporan
const baseMenu = [
  { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
  { label: 'Antrean saya', href: '/inbox', icon: Inbox },
  { label: 'Dokumen IRR', href: '/documents', icon: FileText },
  { label: 'Laporan', href: '/reports', icon: ChartColumn },
];
const adminMenu = [baseMenu[0], baseMenu[3], { label: 'Admin', href: '/admin', icon: Settings }];
const userMenu = baseMenu.slice(0, 3); // Laporan hanya untuk admin
const menu = computed(() => (user.value.role === 'ADMIN' ? adminMenu : userMenu));
// Menu aktif jika alamat halaman diawali alamat menu
const active = (href) => page.url.split('?')[0].startsWith(href);
// Submenu Admin, tampil di bawah menu Admin saat halaman admin dibuka
const adminSub = [['settings', 'Pengaturan alur'], ['permits', 'Produk'], ['approvals', 'Approval matrix'], ['users', 'Pengguna'], ['trash', 'Dokumen terhapus']];
const inAdmin = computed(() => page.url.startsWith('/admin'));
const subActive = (k) => page.url.split('?')[0] === `/admin/${k}`;
</script>

<template>
  <div class="min-h-screen lg:flex">
    <!-- Menu samping (layar lebar) -->
    <aside class="hidden w-60 shrink-0 flex-col border-r border-line bg-white lg:sticky lg:top-0 lg:flex lg:h-screen">
      <Link href="/dashboard" class="flex items-center gap-3 px-5 py-5">
        <img src="/ibs-logo.png" alt="" class="h-9 w-9" />
        <span class="leading-tight"><span class="block font-semibold">IRR</span><span class="block text-xs text-mute">Document Management</span></span>
      </Link>
      <nav class="flex-1 space-y-0.5 px-3" aria-label="Menu utama">
        <template v-for="m in menu" :key="m.href">
          <Link :href="m.href" class="flex items-center gap-3 rounded border-l-2 px-3 py-2 text-sm font-medium"
            :class="active(m.href) ? 'border-brand bg-paper text-ink' : 'border-transparent text-mute hover:bg-paper hover:text-ink'">
            <component :is="m.icon" class="h-4 w-4" />{{ m.label }}
          </Link>
          <div v-if="m.href === '/admin' && inAdmin" class="ml-7 space-y-0.5 border-l border-line pl-2">
            <Link v-for="[k, l] in adminSub" :key="k" :href="`/admin/${k}`" class="block rounded px-3 py-1.5 text-sm"
              :class="subActive(k) ? 'bg-paper font-medium text-ink' : 'text-mute hover:bg-paper hover:text-ink'">{{ l }}</Link>
          </div>
        </template>
      </nav>
      <div class="border-t border-line p-4">
        <div class="text-sm font-medium leading-tight">{{ user.name }}</div>
        <div class="mb-3 text-xs text-mute">{{ roleLabel[user.role] }}</div>
        <button class="btn-ghost w-full !justify-start" @click="router.post('/logout')"><LogOut class="h-4 w-4" />Keluar</button>
      </div>
    </aside>

    <div class="min-w-0 flex-1">
      <!-- Menu atas (layar kecil) -->
      <header class="border-b border-line bg-white lg:hidden">
        <div class="flex items-center justify-between px-4 py-3">
          <Link href="/dashboard" class="flex items-center gap-2"><img src="/ibs-logo.png" alt="" class="h-7 w-7" /><span class="font-semibold">IRR</span></Link>
          <button class="btn-ghost !px-2.5" aria-label="Keluar" @click="router.post('/logout')"><LogOut class="h-4 w-4" /></button>
        </div>
        <nav class="flex gap-4 overflow-x-auto px-4" aria-label="Menu utama">
          <Link v-for="m in menu" :key="m.href" :href="m.href" class="-mb-px whitespace-nowrap border-b-2 py-2 text-sm font-medium"
            :class="active(m.href) ? 'border-brand text-ink' : 'border-transparent text-mute'">{{ m.label }}</Link>
        </nav>
        <!-- Submenu Admin di layar kecil -->
        <nav v-if="inAdmin" class="flex gap-4 overflow-x-auto border-t border-line px-4" aria-label="Menu admin">
          <Link v-for="[k, l] in adminSub" :key="k" :href="`/admin/${k}`" class="-mb-px whitespace-nowrap border-b-2 py-2 text-sm"
            :class="subActive(k) ? 'border-brand font-medium text-ink' : 'border-transparent text-mute'">{{ l }}</Link>
        </nav>
      </header>

      <main class="mx-auto max-w-6xl px-6 py-8">
        <div v-if="page.props.flash.success" class="mb-5 rounded border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ page.props.flash.success }}</div>
        <slot />
      </main>
    </div>
  </div>
</template>
