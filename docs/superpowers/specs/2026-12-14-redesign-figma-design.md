# Redesign tampilan IRR Document Management (Figma dulu)

Tanggal: 2026-12-14

## Tujuan

Menyegarkan tampilan sistem IRR mengikuti gaya dashboard admin modern dari dua referensi Dribbble, dikerjakan di Figma lebih dulu sebelum diterapkan ke kode Vue (`irr-frontend`). Fokus referensi: jelas dalam sekali lihat, mudah dipindai, alur kerja yang rumit tetap terasa rapi.

Referensi:
- Real Estate Admin Dashboard (Zain's Studio): https://dribbble.com/shots/27033607-Real-Estate-Admin-Dashboard
- Pulse Clinic Healthcare Admin Dashboard (Ilias Miah): https://dribbble.com/shots/27635520-Pulse-Clinic-Healthcare-Admin-Dashboard

## Sasaran

- Semua halaman sistem punya desain baru di Figma dengan satu gaya yang konsisten.
- Desain dibangun dari komponen dan variabel warna di Figma, supaya mudah diubah dan mudah diterjemahkan ke Tailwind.

## Bukan sasaran

- Belum mengubah kode Vue/Laravel. Penerapan ke kode adalah tahap terpisah setelah desain disetujui.
- Tidak mengubah alur bisnis (status dokumen, peran, approval).
- Tidak menambah fitur atau data yang tidak ada di sistem.

## Gagal kalau

- Warna brand hilang atau diganti (logo IBS merah tetap jadi identitas).
- Warna status berubah arti dari yang sudah dikenal pengguna.
- Desain memuat data atau menu yang tidak ada di sistem sehingga tidak bisa dibangun.

## Batasan (keputusan user)

- Warna: merah dan biru dari sistem sekarang. Merah `#D9232D` (dark `#B51C25`, soft `#FCEBEC`) sebagai warna utama; biru sebagai warna kedua.
- Halaman lain yang tidak ada di referensi (Login, detail, form, admin) disesuaikan dengan gaya yang sama.

## Pendekatan

- **A. Fondasi dulu, lalu halaman (dipilih).** Variabel warna, gaya teks, dan komponen (sidebar, top bar, kartu angka, tabel, pil status, tombol, input) dibuat dulu, lalu halaman disusun dari komponen itu. Perubahan menyebar ke semua halaman, dan mudah diterjemahkan ke Tailwind. Layar pertama sedikit lebih lama jadi.
- B. Langsung menggambar halaman. Paling cepat terlihat, tapi tiap halaman berdiri sendiri dan sulit dijaga konsisten.
- C. Salin halaman sekarang ke Figma lalu poles. Isi pasti sesuai, tapi struktur lama ikut terbawa padahal tujuannya desain ulang.

User menyerahkan pilihan; A dipilih karena desain akan dibawa ke kode Vue.

## Arah visual

Gabungan dua referensi:
- Latar halaman abu-abu sangat terang (`#F3F4F6`, token `paper`), konten di kartu putih, sudut membulat 12px, border tipis `#DCDFE4` (token `line`), hampir tanpa bayangan.
- Sidebar putih: logo IBS + "IRR / Document Management" di atas, menu berkelompok dengan label kecil huruf kapital (gaya Pulse Clinic), ikon garis Lucide, menu aktif berlatar abu-abu dengan aksen merah. Profil pengguna (nama + jabatan) dan tombol Keluar di bawah.
- Top bar: breadcrumb di kiri, kotak cari, ikon notifikasi, avatar.
- Kepala halaman: label kecil kapital + judul sapaan ("Selamat sore, {nama}") dan subjudul, tombol aksi di kanan (gaya Pulse Clinic).
- Kartu angka: ikon dalam kotak kecil berwarna lembut, label kecil kapital, angka besar dengan IBM Plex Mono (sudah dipakai sistem), keterangan kecil di bawah.
- Grafik batang: batang abu-abu/bergaris, satu batang sorotan berwarna (biru).
- Tabel: judul kolom abu-abu, baris lega, pil status warna lembut, kotak cari + filter + tombol utama merah di kepala tabel (gaya Real Estate).
- Font: Public Sans untuk teks, IBM Plex Mono untuk angka dan kode dokumen.

Warna:
- Merah: tombol utama, menu aktif, logo, status "Perlu revisi".
- Biru (Tailwind blue: `#2563EB` utama, `#EFF6FF` lembut): grafik, link, ikon info, kartu angka.
- Status tetap seperti `StatusBadge.vue`: Draft abu-abu, Verifikasi 1/2 kuning, Siap dikirim biru muda (sky), Dalam approval biru, Disetujui hijau, Perlu revisi merah, Terhapus abu-abu.
- Teks: `ink #1D2229`, `mute #5F6875`.

## Halaman yang didesain

Desktop lebar 1440px, isi berbahasa Indonesia dengan contoh data yang realistis (site, produk CMP/IBC/OPN, status).

1. Login
2. Dashboard
3. Antrean saya (Inbox)
4. Dokumen IRR: daftar
5. Dokumen IRR: buat / edit (form)
6. Dokumen IRR: detail (info, file, timeline status, kotak review per pemeriksa, tombol aksi)
7. Laporan: Timeline
8. Admin: Pengaturan alur, Produk, Approval matrix, Pengguna (satu pola halaman Resource), Dokumen terhapus

Urutan kerja: fondasi dan komponen, lalu Login, Dashboard, Dokumen IRR daftar, Detail dokumen (ditunjukkan ke user dulu), baru sisanya.

Menu sidebar mengikuti peran seperti sekarang: pengguna biasa melihat Dashboard, Antrean saya, Dokumen IRR; admin melihat Dashboard, Laporan, Admin (dengan submenu).

## Diserahkan ke pembuat

- Isi persis kartu angka dan grafik di Dashboard, selama datanya ada di sistem (jumlah dokumen per status, dokumen per bulan).
- Detail spasi, ukuran ikon, dan tata letak di dalam kartu.
- Tampilan layar kecil (mobile) belum dibuat di tahap ini; ditambah kalau user minta.
