# IRR Document Management

Sistem pengajuan dan persetujuan dokumen Internal Rate of Return (IRR) PT Infrastruktur Bisnis Sejahtera.
Backend: Laravel 11. Frontend: Vue 3, Inertia.js, Tailwind CSS.

## Struktur repo

```
irr-system/
├── backend/            Laravel (API, logika, database)
│   ├── app/            Controllers, Models, Services, Support
│   ├── config/  database/  routes/  storage/  tests/
│   ├── resources/views Blade (shell Inertia, email, halaman verifikasi)
│   ├── public/         Entry point; hasil build frontend ada di public/build
│   ├── docker/         entrypoint.sh
│   └── Dockerfile
├── frontend/           Vue 3 + Inertia
│   ├── src/            Pages, Components, Layouts, css, app.js
│   └── package.json  vite.config.js  tailwind.config.js
├── docs/               Dokumentasi dan aset referensi
└── docker-compose.yml  app + db (MySQL)
```

Frontend dibangun oleh Vite ke `backend/public/build`, lalu disajikan oleh Laravel (Inertia).

## Menjalankan (Docker)

```
docker compose --env-file backend/.env up -d --build
docker compose --env-file backend/.env exec app php artisan db:seed --force   # sekali saja, data contoh
```

- Aplikasi: http://localhost:8081
- Akun contoh: lihat `../docs/panduan-uji-coba.md` (password `password`, hanya untuk uji coba)

Mengulang dari bersih (menghapus semua data): `docker compose down -v`.

## Pengembangan lokal

```
cd backend  && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed
cd frontend && npm install
```

Jalankan dua terminal: `php artisan serve` (di `backend`) dan `npm run dev` (di `frontend`).
Build produksi: `npm run build` di `frontend`. Tes: `php artisan test` di `backend`.

## Berkas penting

| Lokasi | Isi |
|---|---|
| `backend/app/Services/WorkflowEngine.php` | Mesin alur: status, reject, resubmit, hak aksi per peran |
| `backend/app/Services/DocumentNumberService.php` | Penomoran `IRR/{PRODUK}/{MM}/{YYYY}/{0001}`, urutan bersama, reset tahunan |
| `backend/app/Services/NotificationService.php` | Email dengan tautan langsung dan CC |
| `backend/app/Services/AuditLogService.php` | Audit trail ke `irr_activity_logs` |
| `backend/app/Http/Controllers/AdminController.php` | CRUD master data generik |
| `backend/app/Http/Controllers/IrrReportController.php` | Laporan Timeline dan Riwayat, export Excel |
| `frontend/src/Pages` | Halaman Vue (Inertia) |
| `backend/tests/Feature` | Tes alur, akses, laporan, admin |
