import './css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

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
