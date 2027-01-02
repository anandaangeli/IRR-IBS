# IRR Document Management

Sistem pengajuan dan persetujuan dokumen Internal Rate of Return (IRR) PT Infrastruktur Bisnis Sejahtera.
Backend: Laravel 11. Frontend: Vue 3, Inertia.js, Tailwind CSS.

## Struktur repo

```
project-ibs/
├── database/                   compose MySQL + phpMyAdmin (data di database/mysql-irr, tidak masuk git)
├── reverse-proxy/              compose nginx pintu masuk port 80
└── irr-project/                konteks build Docker (.dockerignore ada di sini)
    ├── docker-compose.yml      frontend + backend (database terpisah)
    ├── irr-frontend/           Vue 3 + Inertia
    │   ├── src/                Pages, Components, Layouts, css, app.js
    │   ├── Dockerfile          build Vite, disajikan nginx
    │   └── nginx.conf          file statis; permintaan lain diteruskan ke backend
    └── irr-backend/            Laravel (logika, database)
        ├── app/  config/  database/  routes/  tests/
        ├── resources/views     Blade (shell Inertia, email, halaman verifikasi)
        ├── sys-config/         .env Docker, uploads.ini, remoteip.conf, entrypoint.sh
        └── Dockerfile
```

Container `frontend` (nginx) menyajikan aset hasil build dan meneruskan permintaan lain ke container `backend` (Laravel).

## Menjalankan (Docker)

Pertama kali: salin `irr-project/irr-backend/sys-config/.env.example` menjadi `.env` di folder yang sama, lalu isi `APP_KEY`. Untuk mencari site, isi juga `HOT_PIPELINE_TOKEN`.

Database ada di compose terpisah (folder `database`) dan tersambung lewat network `app-network`. Jalankan database lebih dulu.

```
docker network create app-network      # sekali saja, lewati kalau sudah ada
# sekali saja: salin database/.env.example menjadi database/.env, lalu isi DB_PASSWORD
cd database
docker compose up -d                   # tambah --profile alat kalau perlu phpMyAdmin
cd ../irr-project
docker compose up -d --build
cd ../reverse-proxy                    # lewati kalau port 80 sudah dipakai proxy lain
docker compose up -d
cd ../irr-project
docker compose exec backend php artisan db:seed --force   # sekali saja, data contoh
```

- Aplikasi: http://localhost:8081, atau http://irr.localhost lewat reverse proxy
- phpMyAdmin (hanya untuk pengembangan): http://localhost/pmaIRR/, dinyalakan dengan `docker compose --profile alat up -d` di folder `database`
- Akun contoh: lihat [Akun contoh](#akun-contoh)
- Password database diisi di `database/.env` (`DB_PASSWORD`). Mengganti isinya setelah database terbentuk juga harus diikuti `ALTER USER` di MySQL.

Mengulang dari bersih (menghapus semua data): jalankan `docker compose down -v` di `irr-project` (file unggahan), lalu hapus isi folder `database/mysql-irr` setelah database dimatikan.

## Akun contoh

Dibuat oleh perintah `db:seed`. Masuk memakai NIK, password semuanya `password`. Hanya untuk uji coba, ganti sebelum dipakai sungguhan.

| NIK | Email | Peran |
|---|---|---|
| 111000 | admin@ibs.id | Admin |
| 111001 | br@ibs.id | Initiator (BR) |
| 111002 | cf@ibs.id | Checker 1 (Corporate Finance) |
| 111003 | budget@ibs.id | Checker 2 (Budget) |
| 111004 - 111008 | approver1@ibs.id - approver5@ibs.id | Approval tahap 1 - 5 |

Menjalankan `db:seed` lagi mengembalikan password akun-akun ini ke `password`.

## Environment dan keamanan

- `database` dan `irr-project/irr-backend/sys-config` punya `.env.example` (`reverse-proxy` tidak memakai `.env`). Salin menjadi `.env` dan isi sesuai environment (dev, staging, production). Pengaturan aplikasi ada di `irr-project/irr-backend/sys-config/.env`.
- Berkas `.env` tidak boleh di-commit.

## Produksi

- Jangan jalankan `db:seed`. Buat admin pertama dengan perintah di bawah, lalu isi pengguna, produk, dan approval matrix lewat menu Admin.
  ```
  cd irr-project
  docker compose exec backend php artisan irr:buat-admin
  ```
- phpMyAdmin tidak menyala secara bawaan. Kalau sebelumnya pernah menyala, matikan: `docker rm -f phpmyadmin-irr`.
- Di `sys-config/.env`, isi `PNL_HISTORY_DUMMY=false` dan kosongkan `EMAIL_API_REDIRECT_TO`.
- Login terkunci 1 menit setelah 5 kali salah. Log aplikasi disimpan 14 hari.

## Backup

Jalankan dari folder repo saat database dan aplikasi menyala (di Windows lewat Git Bash):

```
sh backup.sh
```

Hasilnya dua berkas di `backups/`: isi database (`.sql.gz`) dan berkas unggahan (`.tar.gz`). Salin ke komputer lain, dan simpan juga kedua berkas `.env` di tempat aman (`APP_KEY` dibutuhkan untuk memeriksa QR dokumen cetak). Backup lama tidak dihapus otomatis.

Jadwal harian di server Linux (`crontab -e`): `0 1 * * * cd /path/project-ibs && sh backup.sh >> backups/backup.log 2>&1`

Memulihkan (menimpa data yang ada):

```
gunzip -c backups/db-TANGGAL.sql.gz | docker exec -i mysql-irr sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"'
docker exec -i irr-system-backend-1 tar -C /var/www/html/storage/app -xzf - < backups/berkas-TANGGAL.tar.gz
```

## Email notifikasi

Diatur di `irr-project/irr-backend/sys-config/.env`, lalu diterapkan dengan `docker compose up -d`.

- **API email kantor** (`EMAIL_VIA=api`, bawaan): isi `ENDPOINT_API_POST_EMAIL`, `USER_EMAIL_API_AUTH`, dan `PASS_EMAIL_API_AUTH`. Alamat internal hanya terjangkau dari jaringan kantor atau VPN.
- **SMTP** (`EMAIL_VIA=smtp`), untuk uji coba di luar kantor: isi `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, dan `MAIL_FROM_NAME`. Gmail memakai `smtp.gmail.com`, port `587`, dan App Password.
- `EMAIL_API_REDIRECT_TO`: kalau diisi, semua email dialihkan ke alamat itu (berlaku untuk API dan SMTP). Kosongkan agar sampai ke penerima asli.

## Riwayat P&L (Renewal)

Data riwayat lama masih berupa data contoh, dinyalakan lewat `PNL_HISTORY_DUMMY` di `irr-project/irr-backend/sys-config/.env`. Matikan kalau sumber aslinya sudah ada.

## QR di dokumen cetak

QR berisi tautan verifikasi yang diawali `APP_URL` di `irr-project/irr-backend/sys-config/.env`. Agar bisa dipindai dari HP:

1. Isi `APP_URL` dengan alamat yang bisa dijangkau HP, misalnya `http://192.168.1.10:8081`, bukan `localhost`.
2. Terapkan dengan `docker compose up -d` di folder `irr-project`.
3. Sambungkan HP ke jaringan yang sama, lalu cetak ulang dokumennya.

Jika alamat berubah (misalnya IP Wi-Fi berganti), QR pada cetakan lama tidak bisa dibuka lagi. Untuk dokumen resmi, pakai domain atau IP tetap.

## Pengembangan

Semua dijalankan lewat Docker, dengan pengaturan aplikasi di `irr-project/irr-backend/sys-config/.env` dan password database di `database/.env`. Tidak ada `.env` untuk jalan tanpa Docker.
Setelah mengubah kode backend atau frontend: `docker compose up -d --build` di `irr-project` (frontend dan backend perlu ikut di-rebuild).

Tes dijalankan dengan PHP lokal dari `irr-project/irr-backend`: buat berkas kosong `database/database.sqlite`, isi environment variable `APP_KEY`, lalu `php artisan test`.

## Berkas penting

| Lokasi | Isi |
|---|---|
| `irr-project/irr-backend/app/Services/WorkflowEngine.php` | Mesin alur: status, reject, resubmit, hak aksi per peran |
| `irr-project/irr-backend/app/Services/DocumentNumberService.php` | Penomoran `IRR/{PRODUK}/{MM}/{YYYY}/{0001}`, urutan bersama, reset tahunan |
| `irr-project/irr-backend/app/Services/NotificationService.php` | Email dengan tautan langsung |
| `irr-project/irr-backend/app/Services/AuditLogService.php` | Audit trail ke `irr_activity_logs` |
| `irr-project/irr-backend/app/Http/Controllers/AdminController.php` | CRUD master data generik |
| `irr-project/irr-backend/app/Http/Controllers/IrrReportController.php` | Laporan Timeline dan Riwayat, export Excel |
| `irr-project/irr-frontend/src/Pages` | Halaman Vue (Inertia) |
| `irr-project/irr-backend/tests/Feature` | Tes alur, akses, laporan, admin |
