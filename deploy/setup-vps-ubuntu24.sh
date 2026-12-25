#!/usr/bin/env bash
# Script Provisioning & Hardening VPS Ubuntu 24.04 LTS — Dashboard PA × BPL
# Rekomendasi Server: Biznet Gio NEO Lite MS 4.2 (2 vCPU, 4 GB RAM, 60 GB SSD, Ubuntu 24.04 LTS)
# Jalankan SEKALI pada VPS baru sebagai root: sudo bash setup-vps-ubuntu24.sh

set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan skrip ini sebagai root (sudo bash $0)." >&2
    exit 1
fi

APP_DIR="/var/www/dashboard-pa-bpl"

echo "=== [1/9] Pembaruan sistem, zona waktu WIB, & swap 2 GB ==="
timedatectl set-timezone Asia/Jakarta
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get upgrade -y
apt-get install -y curl git unzip gnupg2 ca-certificates lsb-release software-properties-common \
    ufw fail2ban unattended-upgrades apt-listchanges rclone

if ! swapon --show | grep -q '/swapfile'; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    sysctl -w vm.swappiness=10
    grep -q 'vm.swappiness' /etc/sysctl.conf || echo 'vm.swappiness=10' >> /etc/sysctl.conf
fi

echo "=== [2/9] Aktifkan pembaruan keamanan otomatis (unattended-upgrades) ==="
cat >/etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
APT::Periodic::AutocleanInterval "7";
EOF
systemctl enable --now unattended-upgrades

echo "=== [3/9] Konfigurasi Firewall UFW (HANYA port 22, 80, 443; port 3001 & 5432 tertutup) ==="
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp comment 'SSH'
ufw allow 80/tcp comment 'HTTP Certbot & redirect'
ufw allow 443/tcp comment 'HTTPS Nginx'
ufw --force enable

echo "=== [4/9] Hardening SSH & Fail2Ban ==="
SSH_HARDEN_FILE="/etc/ssh/sshd_config.d/99-pabpl-hardening.conf"
AUTHORIZED_EXISTS=0
if [ -s "/root/.ssh/authorized_keys" ] || find /home -maxdepth 3 -path '*/.ssh/authorized_keys' -size +0c 2>/dev/null | grep -q .; then
    AUTHORIZED_EXISTS=1
fi

cat >"${SSH_HARDEN_FILE}" <<EOF
# Hardening SSH otomatis — Dashboard PA x BPL
PermitRootLogin prohibit-password
PubkeyAuthentication yes
MaxAuthTries 3
X11Forwarding no
AllowAgentForwarding no
ClientAliveInterval 300
ClientAliveCountMax 2
EOF

if [ "${AUTHORIZED_EXISTS}" -eq 1 ]; then
    echo "PasswordAuthentication no" >>"${SSH_HARDEN_FILE}"
    echo "KbdInteractiveAuthentication no" >>"${SSH_HARDEN_FILE}"
    echo "   -> Kunci SSH terdeteksi: login sandi SSH dinonaktifkan otomatis."
else
    echo "   -> PERINGATAN: Belum ada authorized_keys terdeteksi! Salin kunci SSH Anda dulu lalu setel PasswordAuthentication no di ${SSH_HARDEN_FILE}."
fi
sshd -t && systemctl reload ssh || true

cat >/etc/fail2ban/jail.d/pabpl.local <<'EOF'
[DEFAULT]
bantime = 1h
findtime = 10m
maxretry = 5
banaction = ufw

[sshd]
enabled = true
maxretry = 4

[nginx-limit-req]
enabled = true
port = http,https
logpath = /var/log/nginx/error.log
maxretry = 10
EOF
systemctl enable --now fail2ban

echo "=== [5/9] Pasang Nginx, Certbot, & PHP 8.3-FPM + ekstensi wajib ==="
apt-get install -y nginx certbot python3-certbot-nginx \
    php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml \
    php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath php8.3-curl

echo "=== [6/9] Pasang PostgreSQL 16 (terkunci ke localhost) ==="
apt-get install -y postgresql postgresql-contrib
systemctl enable --now postgresql

echo "=== [7/9] Pasang Node.js 20 LTS & Composer ==="
if ! command -v node >/dev/null 2>&1 || [ "$(node -v | sed 's/^v//' | cut -d. -f1)" -lt 20 ]; then
    curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
    apt-get install -y nodejs
fi

if ! command -v composer >/dev/null 2>&1; then
    EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"
    if [ "${EXPECTED_CHECKSUM}" != "${ACTUAL_CHECKSUM}" ]; then
        rm -f composer-setup.php
        echo "GALAT: Checksum installer Composer tidak cocok!" >&2
        exit 1
    fi
    php composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f composer-setup.php
fi

echo "=== [8/9] Pasang konfigurasi PHP 8.3 produksi (jika repositori sudah di-clone) ==="
if [ -f "${APP_DIR}/deploy/php-pabpl.ini" ]; then
    cp "${APP_DIR}/deploy/php-pabpl.ini" /etc/php/8.3/fpm/conf.d/99-pabpl.ini
    cp "${APP_DIR}/deploy/php-pabpl.ini" /etc/php/8.3/cli/conf.d/99-pabpl.ini
    systemctl reload php8.3-fpm
fi

echo "=== [9/9] Pasang Cron Laravel Scheduler & Backup Harian ==="
cat >/etc/cron.d/pabpl-scheduler <<'EOF'
# Pengingat otomatis Dashboard PA x BPL (Rakor +3 hari, Agenda H-1, Absensi H+1/H+3)
* * * * * www-data cd /var/www/dashboard-pa-bpl && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
EOF
chmod 644 /etc/cron.d/pabpl-scheduler

cat >/etc/cron.d/pabpl-backup <<'EOF'
# Backup harian PostgreSQL 16 + arsip dokumen privat pukul 02.00 WIB (retensi lokal 7 hari + off-site Object Storage)
0 2 * * * root /var/www/dashboard-pa-bpl/deploy/backup-vps.sh >> /var/log/pabpl-backup.log 2>&1
EOF
chmod 644 /etc/cron.d/pabpl-backup

echo "=== PROVISIONING & HARDENING UBUNTU 24.04 LTS SELESAI ==="
echo "Langkah berikutnya: ikuti panduan di deploy/PANDUAN_DEPLOY_VPS.md"
