# IRR Document Management

Sistem pengajuan dan persetujuan dokumen Internal Rate of Return (IRR) PT Infrastruktur Bisnis Sejahtera.
Backend: Laravel 11. Frontend: Vue 3, Inertia.js, Tailwind CSS.

## Struktur repo

```
irr-system/
├── irr-frontend/           Vue 3 + Inertia
│   ├── src/                Pages, Components, Layouts, css, app.js
│   ├── Dockerfile          build Vite, disajikan nginx
│   └── nginx.conf          file statis; permintaan lain diteruskan ke backend
├── irr-backend/            Laravel (logika, database)
│   ├── app/  config/  database/  routes/  tests/
│   ├── resources/views     Blade (shell Inertia, email, halaman verifikasi)
│   ├── sys-config/         .env Docker, uploads.ini, remoteip.conf, entrypoint.sh
│   ├── Dockerfile
│   └── docker-compose.yml  frontend + backend + db (MySQL)
└── docs/                   Dokumentasi dan aset referensi
```

Container `frontend` (nginx) menyajikan aset hasil build dan meneruskan permintaan lain ke container `backend` (Laravel).

## Menjalankan (Docker)

Pertama kali: salin `irr-backend/sys-config/.env.example` menjadi `.env` di folder yang sama, lalu isi `APP_KEY`.

```
cd irr-backend
docker compose up -d --build
docker compose exec backend php artisan db:seed --force   # sekali saja, data contoh
```

- Aplikasi: http://localhost:8081
- Akun contoh: lihat `../docs/panduan-uji-coba.md` (password `password`, hanya untuk uji coba)
- Password database selain bawaan: isi `DB_PASSWORD` di `sys-config/.env`, lalu tambahkan `--env-file sys-config/.env` pada perintah `docker compose`.

Mengulang dari bersih (menghapus semua data): `docker compose down -v`.

## Pengembangan lokal

```
cd irr-backend  && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed
cd irr-frontend && npm install
```

Jalankan dua terminal: `php artisan serve` (di `irr-backend`) dan `npm run dev` (di `irr-frontend`).
Build produksi: `npm run build` di `irr-frontend`. Tes: `php artisan test` di `irr-backend`.

## Berkas penting

| Lokasi | Isi |
|---|---|
| `irr-backend/app/Services/WorkflowEngine.php` | Mesin alur: status, reject, resubmit, hak aksi per peran |
| `irr-backend/app/Services/DocumentNumberService.php` | Penomoran `IRR/{PRODUK}/{MM}/{YYYY}/{0001}`, urutan bersama, reset tahunan |
| `irr-backend/app/Services/NotificationService.php` | Email dengan tautan langsung dan CC |
| `irr-backend/app/Services/AuditLogService.php` | Audit trail ke `irr_activity_logs` |
| `irr-backend/app/Http/Controllers/AdminController.php` | CRUD master data generik |
| `irr-backend/app/Http/Controllers/IrrReportController.php` | Laporan Timeline dan Riwayat, export Excel |
| `irr-frontend/src/Pages` | Halaman Vue (Inertia) |
| `irr-backend/tests/Feature` | Tes alur, akses, laporan, admin |
