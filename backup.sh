#!/bin/sh
# Backup database dan berkas unggahan IRR ke folder backups/
set -eu
export MSYS_NO_PATHCONV=1 # Git Bash di Windows: jangan ubah path di dalam container
cd "$(dirname "$0")"
mkdir -p backups
umask 077 # hasil backup berisi data asli, hanya pemilik yang boleh membaca
waktu=$(date +%Y%m%d-%H%M%S)
db="backups/db-$waktu.sql"
berkas="backups/berkas-$waktu.tar.gz"
# Berkas setengah jadi dibuang kalau ada langkah yang gagal
trap 'rm -f "$db" "$db.gz.part" "$berkas.part"' EXIT

# Password diambil dari dalam container, tidak ditulis di sini
docker exec mysql-irr sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' > "$db"
gzip -c "$db" > "$db.gz.part"
mv "$db.gz.part" "$db.gz"

docker compose -f irr-project/docker-compose.yml exec -T backend tar -C /var/www/html/storage/app -czf - private > "$berkas.part"
mv "$berkas.part" "$berkas"

echo "Backup selesai: $db.gz dan $berkas"
