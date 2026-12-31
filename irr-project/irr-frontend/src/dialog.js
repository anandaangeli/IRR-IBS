// Direktif v-dialog untuk popup: fokus masuk ke popup, Tab tidak keluar, Esc menutup, fokus kembali saat ditutup
const bisaFokus = 'input:not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), a[href]';

export default {
    mounted(el, binding) {
        const sebelumnya = document.activeElement;
        el.tabIndex = -1; // klik di area kosong popup tetap menahan fokus di dalam
        (el.querySelector('[data-autofocus]') ?? el.querySelector('input:not([disabled]), select, textarea') ?? el).focus();
        el._tutup = binding.value;
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { e.stopPropagation(); el._tutup(); return; }
            if (e.key !== 'Tab') return;
            const daftar = [...el.querySelectorAll(bisaFokus)];
            const [awal, akhir] = [daftar[0], daftar[daftar.length - 1]];
            if (e.shiftKey && (document.activeElement === awal || document.activeElement === el)) { e.preventDefault(); akhir?.focus(); }
            else if (!e.shiftKey && document.activeElement === akhir) { e.preventDefault(); awal?.focus(); }
        });
        el._kembali = () => sebelumnya?.isConnected && sebelumnya.focus();
    },
    updated(el, binding) { el._tutup = binding.value; },
    unmounted(el) { el._kembali(); },
};
