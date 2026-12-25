# Panduan Deploy Produksi VPS — Dashboard PA × BPL

Panduan ini disusun khusus untuk server **Ubuntu 24.04 LTS** (rekomendasi: **Biznet Gio NEO Lite MS 4.2** — 2 vCPU, 4 GB RAM, 60 GB SSD, lokasi Indonesia) dengan stack **Nginx + PHP 8.3-FPM + PostgreSQL 16 + Node.js 20 + Certbot + systemd**.

---

## Ringkasan Daftar Periksa Sebelum Online (Semua Terpenuhi)

| No | Item Keamanan & Operasional | Implementasi di Repositori |
|----|-----------------------------|----------------------------|
| 1 | Batas unggahan (4 PDF × 5 MB dalam 1 form LK I) | `deploy/nginx-pabpl.conf` (`client_max_body_size 25M`) + `deploy/php-pabpl.ini` (`upload_max_filesize=10M`, `post_max_size=25M`, `memory_limit=256M`) |
| 2 | Retensi backup tidak memenuhi SSD VPS | `deploy/backup-vps.sh` (retensi lokal **7 hari**, opsional enkripsi GPG AES-256 + sinkronisasi off-site ke **Biznet Gio Object Storage** retensi 30 hari) |
| 3 | Backup asli bukan hanya tombol `.json` dasbor | Tombol `.json` di dasbor hanya backup parsial (tanpa `users` & PDF/foto). Gunakan `deploy/backup-vps.sh` (`pg_dump` + arsip `storage/app/private` & `public`) + uji pulih lewat `deploy/restore-test.sh` |
| 4 | Cron Laravel untuk pengingat otomatis | Terpasang otomatis via `deploy/setup-vps-ubuntu24.sh` di `/etc/cron.d/pabpl-scheduler` (`* * * * * ... artisan schedule:run`) |
| 5 | `wa-gateway` menyala terus & port 3001 tertutup | `deploy/pabpl-wa-gateway.service` (terkunci ke `127.0.0.1:3001`, UFW hanya membuka 22/80/443, proteksi `Authorization: Bearer` + antrean *anti-ban pacing*) |
| 6 | Bebas data contoh & sandi `Demo1234` | `ContohSeeder` diblokir keras saat `APP_ENV=production`; `IntiSeeder` mengabaikan `PABPL_SEED_DEMO_PASSWORD` di produksi |
| 7 | Pembatasan `trustProxies` | `bootstrap/app.php` memakai `TRUSTED_PROXIES=127.0.0.1,::1` (tidak lagi `*`) sehingga batas percobaan masuk per IP tidak bisa dipalsukan |
| 8 | Konfigurasi `.env` produksi & salinan `APP_KEY` | Dijelaskan di Bagian 3 di bawah (jangan pernah unggah `.env` ke GitHub!) |
| 9 | Hardening server (SSH key, UFW, Fail2Ban, patch otomatis) | `deploy/setup-vps-ubuntu24.sh` mengaktifkan UFW (22/80/443), Fail2Ban, `unattended-upgrades`, dan mematikan login sandi SSH bila kunci SSH sudah terpasang |

---

## Langkah 1 — Kunci SSH & Provisioning Server

1. Dari komputer lokal, salin kunci SSH Anda ke VPS sebelum mematikan login sandi:
   ```bash
   ssh-copy-id root@IP_VPS_ANDA
   ```
2. Masuk ke VPS lalu clone repositori dan jalankan skrip setup Ubuntu 24.04 LTS:
   ```bash
   mkdir -p /var/www
   git clone https://github.com/Habibsuprayoga325/paxbpl.git /var/www/dashboard-pa-bpl
   sudo bash /var/www/dashboard-pa-bpl/deploy/setup-vps-ubuntu24.sh
   ```

---

## Langkah 2 — Buat Database PostgreSQL 16

Ganti `<SANDI_DB_KUAT>` dengan kata sandi acak minimal 24 karakter:

```bash
sudo -u postgres psql <<'SQL'
CREATE USER pabpl WITH PASSWORD '<SANDI_DB_KUAT>';
CREATE DATABASE pabpl OWNER pabpl;
REVOKE ALL ON DATABASE pabpl FROM PUBLIC;
SQL
```

Untuk keperluan backup & uji pulih otomatis tanpa menaruh sandi di skrip, buat `/root/.pgpass` (`chmod 600`):

```bash
echo "127.0.0.1:5432:*:pabpl:<SANDI_DB_KUAT>" > /root/.pgpass
chmod 600 /root/.pgpass
```

---

## Langkah 3 — Buat File `.env` Produksi (Jangan Pernah Commit ke Git)

Buat `/var/www/dashboard-pa-bpl/.env` (`chmod 600`) dengan template aman berikut (isi seluruh nilai `<...>` dengan kredensial asli Anda):

```ini
APP_NAME="Dashboard PA x BPL"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://pabpl.domain-anda.or.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

# Wajib dibatasi hanya proxy lokal Nginx (jangan pernah diisi *)
TRUSTED_PROXIES=127.0.0.1,::1

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pabpl
DB_USERNAME=pabpl
DB_PASSWORD=<SANDI_DB_KUAT>

# Sesi terenkripsi & cookie khusus HTTPS
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database

# SMTP Email (mis. Gmail App Password)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=<EMAIL_PENGIRIM>
MAIL_PASSWORD=<APP_PASSWORD_16_KARAKTER>
MAIL_FROM_ADDRESS=<EMAIL_PENGIRIM>
MAIL_FROM_NAME="Bidang PA HMI Kab. Bekasi"

# WhatsApp Gateway lokal (terkunci ke 127.0.0.1:3001 + Bearer token rahasia)
WHATSAPP_ENABLED=true
WHATSAPP_PROVIDER=webhook
WHATSAPP_ENDPOINT=http://127.0.0.1:3001/send
WHATSAPP_TOKEN=<TOKEN_ACAK_32_BYTE>
WHATSAPP_FOOTER="Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi"

# KOSONGKAN di produksi (jangan pernah pakai Demo1234!)
PABPL_SEED_DEMO_PASSWORD=
```

Lalu buat kunci enkripsi aplikasi dan **simpan salinan `APP_KEY` di pengelola kata sandi / brankas aman di luar server** (hilangnya `APP_KEY` membuat data terenkripsi tidak dapat dibaca kembali):

```bash
cd /var/www/dashboard-pa-bpl
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
grep '^APP_KEY=' .env   # Catat & simpan di tempat aman di luar VPS!
```

---

## Langkah 4 — Inisialisasi Database (Tanpa Data Contoh)

Jalankan **hanya** migrasi dan `IntiSeeder` (JANGAN jalankan `ContohSeeder`):

```bash
cd /var/www/dashboard-pa-bpl
php artisan migrate --force
php artisan db:seed --class=IntiSeeder --force
```

> Catatan: `IntiSeeder` akan membuat akun awal **Super Admin**, **Admin PA**, dan **Admin BPL** dengan sandi acak kuat (dicetak ke terminal saat seeder berjalan) dan status `wajib_ganti_sandi = true`. Catat sandi awal tersebut, lalu segera ganti pada login pertama!

---

## Langkah 5 — Pasang Nginx, HTTPS (Certbot), & Layanan `systemd`

1. Terbitkan sertifikat HTTPS gratis via Certbot terlebih dahulu (pastikan DNS A record sudah mengarah ke IP VPS) agar berkas sertifikat sudah tersedia sebelum Nginx HTTPS dimuat:
   ```bash
   systemctl stop nginx
   certbot certonly --standalone -d pabpl.domain-anda.or.id
   ```
2. Salin konfigurasi Nginx, ganti domain placeholder dengan domain organisasi Anda, lalu nyalakan kembali Nginx + pasang *deploy hook* perpanjangan otomatis:
   ```bash
   cp /var/www/dashboard-pa-bpl/deploy/nginx-pabpl.conf /etc/nginx/sites-available/pabpl
   sed -i 's/pabpl\.contoh-domain\.or\.id/pabpl.domain-anda.or.id/g' /etc/nginx/sites-available/pabpl
   ln -sf /etc/nginx/sites-available/pabpl /etc/nginx/sites-enabled/pabpl
   rm -f /etc/nginx/sites-enabled/default
   nginx -t && systemctl start nginx
   cat >/etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh <<'EOF'
   #!/usr/bin/env bash
   systemctl reload nginx
   EOF
   chmod +x /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
   ```
3. Siapkan token rahasia untuk `wa-gateway` (harus **sama persis** dengan `WHATSAPP_TOKEN` di `.env` Laravel):
   ```bash
   cat >/var/www/dashboard-pa-bpl/wa-gateway/.env <<'EOF'
   WA_GATEWAY_TOKEN=<TOKEN_ACAK_32_BYTE>
   WA_SEND_DELAY_MS=1000
   EOF
   chown www-data:www-data /var/www/dashboard-pa-bpl/wa-gateway/.env
   chmod 600 /var/www/dashboard-pa-bpl/wa-gateway/.env
   ```
4. Pasang dependensi & aktifkan layanan `systemd`:
   ```bash
   bash /var/www/dashboard-pa-bpl/deploy/deploy-vps.sh
   cp /var/www/dashboard-pa-bpl/deploy/pabpl-worker.service /etc/systemd/system/
   cp /var/www/dashboard-pa-bpl/deploy/pabpl-wa-gateway.service /etc/systemd/system/
   systemctl daemon-reload
   systemctl enable --now pabpl-worker pabpl-wa-gateway
   ```
5. Tautkan **nomor WhatsApp khusus organisasi** (jangan nomor pribadi pengurus) dengan memindai QR dari log `systemd`:
   ```bash
   journalctl -u pabpl-wa-gateway -f
   ```
   Verifikasi `wa-gateway` hanya terbuka di localhost:
   ```bash
   ss -tulpn | grep 3001   # Harus menampilkan 127.0.0.1:3001 (BUKAN 0.0.0.0:3001)
   ```

---

## Langkah 6 — Backup Off-Site (Biznet Gio Object Storage) & Uji Pulih Wajib

1. Konfigurasikan remote `rclone` bernama `biznetgio` (pilih provider `s3` -> `Other` -> endpoint `https://nos.wjv-1.neo.id` + Access Key/Secret Key bucket Anda):
   ```bash
   rclone config
   ```
2. Buat `/etc/pabpl-backup.env` (`chmod 600`) untuk mengaktifkan unggah otomatis ke Object Storage dan enkripsi AES-256:
   ```ini
   LOCAL_RETENTION_DAYS=7
   REMOTE_RETENTION_DAYS=30
   RCLONE_REMOTE="biznetgio:pabpl-backups"
   BACKUP_GPG_PASSPHRASE="<FRASA_SANDI_ENKRIPSI_BACKUP_SIMPAN_DI_LUAR_VPS>"
   ```
3. Jalankan backup pertama dan **wajib lakukan uji pulih sebelum sistem dipakai**:
   ```bash
   chmod +x /var/www/dashboard-pa-bpl/deploy/*.sh
   sudo /var/www/dashboard-pa-bpl/deploy/backup-vps.sh
   sudo /var/www/dashboard-pa-bpl/deploy/restore-test.sh
   ```
   Pastikan `restore-test.sh` berakhir dengan pesan `UJI PULIH BERHASIL 100%`.

---

## Pembaruan Kode di Masa Depan

Setiap kali ada pembaruan baru di GitHub (`origin/main`), cukup jalankan satu perintah di VPS:

```bash
sudo bash /var/www/dashboard-pa-bpl/deploy/deploy-vps.sh
```
