<script setup>
// Ikon solid dua tone (sama dengan desain Figma); warna ikut warna teks
defineProps({ name: String });
const icons = {
  dashboard: '<rect x="3" y="3" width="8" height="10" rx="2"/><rect x="13" y="3" width="8" height="6" rx="2" opacity=".45"/><rect x="13" y="11" width="8" height="10" rx="2"/><rect x="3" y="15" width="8" height="6" rx="2" opacity=".45"/>',
  antrean: '<path d="M6.5 4h11l2.5 7h-5.8l-1.5 3h-1.4l-1.5-3H4l2.5-7Z" opacity=".45"/><path d="M3 13h5.5l1.5 3h4l1.5-3H21v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Z"/>',
  dokumen: '<path d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Z" opacity=".45"/><path d="M14 2l6 6h-4a2 2 0 0 1-2-2V2Z"/><rect x="7" y="12" width="10" height="2" rx="1"/><rect x="7" y="16" width="7" height="2" rx="1"/>',
  laporan: '<rect x="3" y="12" width="4.5" height="9" rx="1.5" opacity=".45"/><rect x="9.75" y="3" width="4.5" height="18" rx="1.5"/><rect x="16.5" y="8" width="4.5" height="13" rx="1.5" opacity=".45"/>',
  riwayat: '<path d="M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Z" opacity=".45"/><rect x="7" y="6" width="10" height="2" rx="1"/><rect x="7" y="11" width="10" height="2" rx="1"/><rect x="7" y="16" width="6" height="2" rx="1"/>',
  alur: '<rect x="2" y="3" width="8" height="6" rx="2"/><rect x="14" y="3" width="8" height="6" rx="2" opacity=".45"/><rect x="14" y="15" width="8" height="6" rx="2"/><path d="M5 9h2v4a1 1 0 0 0 1 1h6v2H8a3 3 0 0 1-3-3V9Z" opacity=".45"/>',
  produk: '<path d="M12 2l9 4.5-9 4.5-9-4.5L12 2Z"/><path d="M3 8.3l8 4v9.5l-8-4V8.3Z" opacity=".45"/><path d="M21 8.3l-8 4v9.5l8-4V8.3Z" opacity=".7"/>',
  approval: '<path d="M12 2l8 3v6c0 5-3.4 9.3-8 11-4.6-1.7-8-6-8-11V5l8-3Z" opacity=".45"/><path d="M10.6 15.6 7.2 12.2l1.4-1.4 2 2 4.8-4.8 1.4 1.4-6.2 6.2Z"/>',
  // Kunci: dipakai menu Hak akses peran
  akses: '<path fill-rule="evenodd" d="M8 7a6 6 0 1 1 0 12A6 6 0 0 1 8 7Zm-1 4a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/><path d="M13.7 11H22v4h-2v3h-3v-3h-3.3a6 6 0 0 0 0-4Z" opacity=".45"/>',
  pengguna: '<circle cx="9" cy="8" r="4"/><path d="M2 20a7 7 0 0 1 14 0v1H2v-1Z"/><circle cx="17.5" cy="9" r="3" opacity=".45"/><path d="M16 14.3A6 6 0 0 1 22 20v1h-4.2v-1c0-2.2-.7-4.2-1.8-5.7Z" opacity=".45"/>',
  sampah: '<path d="M9 2h6a1 1 0 0 1 1 1v1h4v2H4V4h4V3a1 1 0 0 1 1-1Z"/><path d="M5 8h14l-1 12a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 8Z" opacity=".45"/><rect x="9" y="11" width="2" height="7" rx="1"/><rect x="13" y="11" width="2" height="7" rx="1"/>',
  keluar: '<path d="M4 4a2 2 0 0 1 2-2h7v20H6a2 2 0 0 1-2-2V4Z" opacity=".45"/><path d="M16 7l5 5-5 5v-3.5h-6v-3h6V7Z"/>',
  menunggu: '<circle cx="12" cy="12" r="10" opacity=".45"/><path d="M11 6h2v5.4l3.8 2.2-1 1.7L11 12.6V6Z"/>',
  diproses: '<path d="M22 2 2 9.5l7.5 3 3 7.5L22 2Z" opacity=".45"/><path d="M22 2 9.5 12.5l3 7.5L22 2Z"/>',
  disetujui: '<circle cx="12" cy="12" r="10" opacity=".45"/><path d="m10.5 16.2-4-4 1.4-1.4 2.6 2.6 5.6-5.6 1.4 1.4-7 7Z"/>',
};
</script>

<template>
  <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" v-html="icons[name]" />
</template>
