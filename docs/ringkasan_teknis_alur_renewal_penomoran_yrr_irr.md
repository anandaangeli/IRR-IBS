# NOTULENSI & RINGKASAN TEKNIS
## Alur Renewal & Penomoran Dokumen YRR / IRR

Dokumentasi hasil diskusi teknis mengenai mekanisme perpanjangan (*renewal*), penarikan riwayat data (*history*), hak akses dokumen, dan aturan generasi nomor tiket.

| Informasi | Keterangan |
| :--- | :--- |
| **Sumber Referensi** | Rekaman Audio (`20261216_152535.aac`) |
| **Tanggal Rekaman** | 16 Desember 2026 |
| **Topik Utama** | Sistem Renewal & YRR/IRR |

> **Ringkasan Eksekutif:** Diskusi membahas penyesuaian alur kerja pada sistem saat pengguna melakukan *renewal* (perpanjangan) untuk sebuah site (contoh: Menara Hijau). Fokus utama mencakup cara identifikasi site, penarikan data riwayat terbaru secara otomatis, pengelolaan dokumen Summary dan P&L oleh bagian budget, pembedaan akses *view-only* dan *download*, serta waktu pembuatan nomor YRR/IRR baru untuk mencegah tabrakan nomor antar pengguna.

---

## 1. Identitas & Format Penomoran Site

* **Identifikasi Site:** Pencarian dan pemilihan site dalam sistem dapat dilakukan secara fleksibel menggunakan **Nama Site** maupun **Site ID**.
* **Format Nomor YRR/IRR:** Nomor dokumen mengikuti pola standar yang mencakup kode urut, kode unit/tipe, bulan, tahun, dan nomor seri.
  * **Contoh Format:** `01 / CMP / 12 / 2026 / 0009`
* Saat *renewal* dibuat untuk periode baru (misalnya tahun berbeda), sistem harus membentuk nomor YRR/IRR baru yang terpisah dari nomor lama.

---

## 2. Mekanisme Riwayat (History) Saat Renewal

Ketika pengguna memilih menu *renewal* dan menentukan site yang akan diperpanjang, sistem perlu menampilkan referensi data masa lalu secara akurat:

* **Penarikan Data Otomatis:** Setelah site dipilih, sistem secara otomatis menarik dan menampilkan data riwayat YRR/IRR yang pernah terdaftar di *database*.
* **Pengurutan Data (Sorting):** Jika sebuah site memiliki lebih dari satu riwayat (misalnya tahun 2014, 2020, dan 2026), *query* sistem (pengurutan *descending/ascending*) wajib memastikan data yang ditarik sebagai acuan adalah **data paling baru dan relevan**, bukan data lama yang sudah usang.
* **Status Data Lama:** Data lama digunakan sebagai referensi atau riwayat, bukan untuk menyalin mentah-mentah seluruh atribut fisik yang mungkin sudah berubah di lapangan.

---

## 3. Komponen Data & Dokumen yang Terkait

Setiap nomor YRR/IRR yang terbentuk melekat pada beberapa komponen data dan dokumen pendukung berikut:

| Komponen / Dokumen | Keterangan dalam Proses |
| :--- | :--- |
| **Data Customer** | Informasi pelanggan/penyewa yang melekat pada pengajuan site dan nomor YRR/IRR. |
| **Revenue Projection** | Proyeksi pendapatan terkait pengajuan site pada periode berjalan/perpanjangan. |
| **Layout Building** | Dokumen tata letak bangunan/lokasi site yang perlu diperhatikan kesesuaiannya terhadap kondisi terkini. |
| **Data Pole / Antena** | Spesifikasi dan jumlah pole atau antena yang terpasang pada site tersebut. |
| **Summary & P&L** | Dokumen ringkasan (*Summary*) dan laporan laba rugi (*Profit & Loss*) yang diunggah atau diperiksa oleh pihak budget (disebutkan peran terkait seperti Pak Subi / bagian budget). |

---

## 4. Akses Dokumen P&L, Summary, & Penyalinan File

* **Pembedaan Hak Akses:**
  * **Area View Only:** Dokumen atau tampilan data tertentu hanya ditujukan untuk dilihat (*review*) oleh pengguna, bukan untuk disalin langsung ke transaksi baru.
  * **Area History:** Bagian riwayat menyediakan file Summary dan P&L yang dapat diunduh atau direplikasi jika diperlukan sebagai referensi.
* **Penyalinan & Penamaan File:** Jika file dari riwayat disalin/direplikasi ke pengajuan *renewal*, penamaannya perlu dibedakan secara jelas (misalnya menambahkan label `renewal`) agar tidak tertukar atau menimbulkan kebingungan dengan file transaksi lama.
* **Format Tampilan:** Dokumen Summary dan P&L pada riwayat idealnya dapat dibuka langsung dalam format pratinjau PDF yang rapi.

---

## 5. Aturan Generasi Nomor Baru (Mencegah Konflik)

> **Poin Penting Teknis (*Concurrency Issue*)**  
> Nomor YRR/IRR baru **tidak boleh** di-*reserve* atau ditampilkan permanen sejak awal pengguna membuka layar pembuatan *renewal*.

* **Waktu Pembentukan Nomor:** Nomor baru idealnya baru terbentuk dan dikunci oleh sistem pada saat pengguna menekan tombol **submit / input**.
* **Alasan Teknis:** Jika beberapa pengguna membuka halaman *renewal* secara bersamaan, penomoran di awal berisiko memunculkan nomor yang sama (bentrok) atau meninggalkan celah nomor kosong apabila pengguna membatalkan pengajuan.

### Alur yang Disarankan:
1. Pengguna membuka formulir *renewal* dan memilih site (tanpa mengunci nomor baru).
2. Sistem menampilkan riwayat YRR/IRR, Summary, dan P&L terbaru sebagai acuan.
3. Pengguna melengkapi pembaruan data/dokumen yang diperlukan.
4. Saat tombol **submit** ditekan, sistem melakukan validasi dan langsung membentuk nomor YRR/IRR baru secara berurutan.