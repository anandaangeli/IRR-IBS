import './css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

// Titik awal aplikasi: Inertia memetakan nama halaman dari server ke file di folder Pages
createInertiaApp({
    title: (t) => (t ? `${t} - IRR` : 'IRR Document Management'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    progress: false, // loading ditampilkan di tengah layar (lihat AppLayout)
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
});

// Tombol Back/Forward: ambil data terbaru dari server. Salinan lama dari riwayat browser
// kalau dipakai lagi bisa menimpa simpanan yang lebih baru.
// setTimeout: jalan setelah Inertia, yang membatalkan semua kunjungan saat popstate
window.addEventListener('popstate', () => setTimeout(() => router.visit(window.location.href, { replace: true, preserveState: false, preserveScroll: true })));
