# UAT Sistem IRR: Naskah dan Alur

## A. Naskah untuk Disampaikan

### Pembukaan

> Selamat pagi/siang, Bapak dan Ibu. Terima kasih sudah meluangkan waktu di tengah kesibukan untuk mengikuti UAT sistem IRR.

### Tujuan

> Sistem ini dibuat supaya proses pengajuan dan persetujuan dokumen IRR, baik New maupun Renewal, berjalan dalam satu tempat. Posisi dokumen bisa dipantau, dan riwayatnya tersimpan rapi.
>
> Lewat UAT ini kami ingin memastikan alurnya sudah sesuai dengan cara kerja Bapak dan Ibu sehari-hari, sebelum sistem dipakai secara resmi.

### Permintaan masukan

> Silakan mencoba seperti pemakaian sehari-hari. Kalau ada tampilan yang membingungkan, alur yang kurang pas, atau data yang tidak sesuai, mohon langsung disampaikan. Yang kami uji adalah sistemnya, bukan penggunanya, jadi tidak perlu khawatir salah klik.

### Penutup

> Terima kasih, Bapak dan Ibu, atas waktu dan masukannya. Hasil UAT hari ini akan kami rangkum dan tindak lanjuti. Kami juga mohon konfirmasi, apakah alur utamanya sudah bisa disetujui, atau masih ada catatan yang perlu diselesaikan dulu?

---

## B. Alur Dokumen IRR

### Siapa melakukan apa

| Urutan | Peran | Yang dilakukan | Status dokumen setelahnya |
|---|---|---|---|
| 1 | **Building Relation** | Membuat pengajuan, memilih produk dan site, melampirkan berkas, lalu mengirim | Verifikasi 1 |
| 2 | **Corporate Finance** | Memeriksa dokumen, mengisi data finansial, lalu mengirim | Verifikasi 2 |
| 3 | **Budget** | Memeriksa, mengisi catatan bila perlu, memberi paraf | Siap dikirim |
| 4 | **Budget** | Mengirim ke approval | Dalam approval |
| 5 | **Approver** (bertingkat) | Menyetujui satu per satu sesuai level | Disetujui (setelah level terakhir) |

### Gambaran alur

```mermaid
flowchart TD
    A[Building Relation<br>buat dan kirim] --> B[Corporate Finance<br>Verifikasi 1]
    B --> C[Budget<br>Verifikasi 2 dan paraf]
    C --> D[Approver level 1]
    D --> E[Approver level berikutnya]
    E --> F([Disetujui])

    B -. ditolak .-> A
    C -. ditolak .-> B
    D -. ditolak .-> C
    E -. ditolak .-> C
```

### Kalau dokumen ditolak

Status dokumen menjadi **Perlu revisi**, dan alasan penolakan wajib diisi.

| Yang menolak | Dikembalikan ke | Setelah diperbaiki, lanjut ke |
|---|---|---|
| Corporate Finance | Building Relation | Verifikasi 1 |
| Budget | Corporate Finance | Verifikasi 2 |
| Approver | Budget | Approval (level penolak atau diulang dari level 1, sesuai pengaturan Admin) |

### Berkas wajib

| Berkas | New | Renewal |
|---|:---:|:---:|
| Customer and Revenue Projection | Wajib | Wajib |
| Layout Building | Wajib | Wajib |
| Data Antenna & Pole Existing | Wajib | Wajib |
| Riwayat P&L | Tidak | Wajib |

Ukuran tiap berkas maksimal 10 MB.

### Hal yang perlu diketahui

- Pengajuan yang belum dikirim tersimpan sebagai **draft**.
- **Nomor dokumen** baru dibuat saat dokumen dikirim.
- Dokumen yang menunggu tindakan Anda ada di menu **Inbox**.
- Pihak berikutnya mendapat **email pemberitahuan**.

---

## C. Skenario Uji

| No | Skenario | Hasil yang diharapkan | Sesuai? | Catatan |
|---|---|---|:---:|---|
| 1 | Masuk memakai NIK | Masuk ke Dashboard | ☐ | |
| 2 | Building Relation membuat pengajuan **New** dan mengirim | Nomor dokumen muncul, status Verifikasi 1 | ☐ | |
| 3 | Building Relation membuat pengajuan **Renewal** | Riwayat IRR site tampil | ☐ | |
| 4 | Corporate Finance mengisi data dan mengirim | Status Verifikasi 2 | ☐ | |
| 5 | Budget memberi paraf dan mengirim | Status Dalam approval | ☐ | |
| 6 | Approver menyetujui sampai level terakhir | Status Disetujui | ☐ | |
| 7 | Salah satu pihak menolak dokumen | Status Perlu revisi, kembali ke pihak yang benar | ☐ | |
| 8 | Melihat laporan Timeline dan mengunduhnya | Perjalanan dokumen tampil dan bisa diunduh | ☐ | |

---

## D. Masukan Peserta

| Nama | Halaman / menu | Masukan | Tindak lanjut |
|---|---|---|---|
| | | | |
| | | | |
| | | | |
