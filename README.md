# IRR Document Management

Sistem pengajuan dan persetujuan dokumen Internal Rate of Return (IRR) PT Infrastruktur Bisnis Sejahtera.
Laravel 11, Inertia.js, Vue 3, Tailwind CSS.

## Menjalankan (Docker)

```
docker compose up -d --build
docker compose exec app php artisan db:seed --force   # sekali saja, data contoh
```

- Aplikasi: http://localhost:8081
- Akun contoh: lihat `../docs/panduan-uji-coba.md` (password `password`, hanya untuk uji coba)

Mengulang dari bersih (menghapus semua data): `docker compose down -v`.

## Pengembangan lokal

```
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run dev          # atau: npm run build
php artisan test
```

## Struktur penting

| Lokasi | Isi |
|---|---|
| `app/Services/WorkflowEngine.php` | Mesin alur: status, reject, resubmit, hak aksi per peran |
| `app/Services/DocumentNumberService.php` | Penomoran `IRR/{PRODUK}/{MM}/{YYYY}/{0001}`, urutan bersama, reset tahunan |
| `app/Services/NotificationService.php` | Email dengan tautan langsung dan CC |
| `app/Services/AuditLogService.php` | Audit trail ke `irr_activity_logs` |
| `app/Http/Controllers/AdminController.php` | CRUD master data generik |
| `app/Http/Controllers/IrrReportController.php` | Laporan Timeline dan Riwayat, export Excel |
| `resources/js/Pages` | Halaman Vue (Inertia) |
| `tests/Feature` | Tes alur, akses, laporan, admin |

## Dokumentasi

Di folder `../docs`: panduan uji coba, daftar pertanyaan ke tim, spesifikasi, dan dokumen referensi.
