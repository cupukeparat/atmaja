#!/usr/bin/env bash
# =============================================================================
#  Pemasangan / pembaruan Sistem Manajemen Atmaja Global Edu di VPS Ubuntu
#
#  Pemakaian (sebagai root, dari folder hasil git clone / ekstrak zip):
#     bash atmaja/deploy.sh app.atmajaku.my.id email@anda.com
#     bash atmaja/deploy.sh app.atmajaku.my.id email@anda.com --demo   # + data contoh
#
#  Aman dijalankan ulang: bila sistem sudah terpasang, skrip hanya memperbarui
#  kode, menjalankan migrasi, dan build ulang (.env, database, unggahan tetap).
#  Diuji untuk Ubuntu 22.04 dan 24.04.
# =============================================================================
set -euo pipefail

DOMAIN="${1:-}"
EMAIL="${2:-}"
DEMO="${3:-}"
APP_DIR=/var/www/atmaja
SRC_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DB_NAME=atmaja
DB_USER=atmaja
PHP=8.3
CRED_FILE=/root/atmaja-kredensial.txt

say()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m[x] %s\033[0m\n' "$*"; exit 1; }

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root (sudo bash deploy.sh ...)."
[[ -n "$DOMAIN" ]] || die "Pemakaian: bash deploy.sh <domain> <email> [--demo]"
[[ -f "$SRC_DIR/artisan" ]] || die "deploy.sh harus berada di dalam folder proyek atmaja."
. /etc/os-release
[[ "$ID" == "ubuntu" ]] || warn "Skrip ini dibuat untuk Ubuntu; terdeteksi $PRETTY_NAME."

UPDATE=0
[[ -f "$APP_DIR/.env" ]] && UPDATE=1

# -----------------------------------------------------------------------------
say "1/9 Paket sistem (PHP $PHP, PostgreSQL, Nginx, Node 22, Certbot)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y ca-certificates curl gnupg unzip git rsync software-properties-common nginx postgresql ufw cron certbot python3-certbot-nginx dnsutils
if ! apt-cache show "php$PHP-fpm" >/dev/null 2>&1; then
  add-apt-repository -y ppa:ondrej/php   # Ubuntu 22.04 belum punya PHP 8.3 bawaan
  apt-get update -y
fi
apt-get install -y php$PHP-fpm php$PHP-cli php$PHP-pgsql php$PHP-mbstring php$PHP-xml php$PHP-curl php$PHP-zip php$PHP-intl php$PHP-gd php$PHP-bcmath
if ! command -v node >/dev/null || [[ "$(node -v | cut -d. -f1 | tr -d v)" -lt 20 ]]; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi
if ! command -v composer >/dev/null; then
  EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  [[ "$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")" == "$EXPECTED" ]] || die "Tanda tangan installer Composer tidak cocok."
  php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

# -----------------------------------------------------------------------------
say "2/9 Salin kode ke $APP_DIR"
mkdir -p "$APP_DIR"
rsync -a --delete \
  --exclude '.git/' --exclude '.env' --exclude 'storage/app/' --exclude 'storage/logs/' --exclude 'vendor/' --exclude 'node_modules/' \
  --exclude 'public/storage' --exclude 'public/build/' \
  "$SRC_DIR/" "$APP_DIR/"
mkdir -p "$APP_DIR/storage/app/public" "$APP_DIR/storage/logs" "$APP_DIR"/storage/framework/{cache,sessions,views} "$APP_DIR/bootstrap/cache"

# -----------------------------------------------------------------------------
say "3/9 Database PostgreSQL"
systemctl enable --now postgresql
if [[ $UPDATE -eq 0 ]]; then
  DB_PASS="$(openssl rand -hex 16)"
  if sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='$DB_USER'" | grep -q 1; then
    sudo -u postgres psql -c "ALTER USER $DB_USER WITH PASSWORD '$DB_PASS';"
  else
    sudo -u postgres psql -c "CREATE USER $DB_USER WITH PASSWORD '$DB_PASS';"
  fi
  sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='$DB_NAME'" | grep -q 1 \
    || sudo -u postgres psql -c "CREATE DATABASE $DB_NAME OWNER $DB_USER;"
fi

# -----------------------------------------------------------------------------
say "4/9 File .env"
cd "$APP_DIR"
setenv() { # setenv KEY VALUE  -> ganti atau tambah baris di .env
  if grep -qE "^#?\s*$1=" .env; then sed -i -E "s|^#?\s*$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}
if [[ $UPDATE -eq 0 ]]; then
  cp .env.example .env
  setenv APP_ENV production
  setenv APP_DEBUG false
  setenv APP_URL "http://$DOMAIN"      # diubah ke https setelah sertifikat terpasang
  setenv LOG_LEVEL warning
  setenv DB_CONNECTION pgsql
  setenv DB_HOST 127.0.0.1
  setenv DB_PORT 5432
  setenv DB_DATABASE "$DB_NAME"
  setenv DB_USERNAME "$DB_USER"
  setenv DB_PASSWORD "$DB_PASS"
  setenv SESSION_SECURE_COOKIE false   # diubah ke true setelah HTTPS aktif
  umask 077
  {
    echo "Atmaja Global Edu — kredensial server ($(date '+%F %T'))"
    echo "URL           : https://$DOMAIN"
    echo "Database      : $DB_NAME"
    echo "User database : $DB_USER"
    echo "Pass database : $DB_PASS"
    echo "File .env     : $APP_DIR/.env"
  } > "$CRED_FILE"
  umask 022
fi

# -----------------------------------------------------------------------------
say "5/9 Dependensi PHP & build tampilan"
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

# -----------------------------------------------------------------------------
say "6/9 Migrasi database"
[[ $UPDATE -eq 0 ]] && php artisan key:generate --force
php artisan migrate --force
if [[ $UPDATE -eq 0 ]]; then
  php artisan db:seed --force                     # bagan akun saja (produksi)
  if [[ "$DEMO" == "--demo" ]]; then
    warn "Mengisi data contoh (akun contoh berkata sandi atmaja123 — ganti/nonaktifkan!)."
    php artisan db:seed --class='Database\Seeders\MasterSeeder' --force
  fi
fi
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan optimize:clear >/dev/null
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
chown root:www-data .env && chmod 640 .env
chmod -R ug+rwX storage bootstrap/cache

# -----------------------------------------------------------------------------
say "7/9 Nginx"
cat > /etc/nginx/sites-available/atmaja <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAIN;
    root $APP_DIR/public;
    index index.php;
    client_max_body_size 12M;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php$PHP-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
    location ~ /\.(?!well-known).* { deny all; }
    location /build/ { expires 30d; access_log off; }
}
NGINX
ln -sf /etc/nginx/sites-available/atmaja /etc/nginx/sites-enabled/atmaja
rm -f /etc/nginx/sites-enabled/default
sed -i 's/^upload_max_filesize.*/upload_max_filesize = 10M/; s/^post_max_size.*/post_max_size = 12M/' /etc/php/$PHP/fpm/php.ini
nginx -t
systemctl enable --now php$PHP-fpm nginx
systemctl reload php$PHP-fpm nginx

ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable >/dev/null

# -----------------------------------------------------------------------------
say "8/9 HTTPS (Let's Encrypt)"
SERVER_IP="$(curl -fsS4 https://api.ipify.org || hostname -I | awk '{print $1}')"
DNS_IP="$(dig +short A "$DOMAIN" | tail -n1)"
if [[ -z "$EMAIL" ]]; then
  warn "Email tidak diisi — HTTPS dilewati. Jalankan ulang dengan email untuk memasang sertifikat."
elif [[ "$DNS_IP" != "$SERVER_IP" ]]; then
  warn "DNS $DOMAIN mengarah ke '${DNS_IP:-belum ada}', bukan ke server ini ($SERVER_IP)."
  warn "Buat A record '$DOMAIN -> $SERVER_IP', tunggu beberapa menit, lalu jalankan ulang skrip ini."
else
  certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$EMAIL" --redirect
  setenv APP_URL "https://$DOMAIN"
  setenv SESSION_SECURE_COOKIE true
  php artisan config:cache
fi

# -----------------------------------------------------------------------------
say "9/9 Backup database harian (03.00, simpan 14 hari)"
mkdir -p /var/backups/atmaja && chmod 700 /var/backups/atmaja
cat > /etc/cron.d/atmaja-backup <<'CRON'
0 3 * * * postgres pg_dump -Fc atmaja > /var/backups/atmaja/atmaja-$(date +\%F).dump && find /var/backups/atmaja -name '*.dump' -mtime +14 -delete
CRON
chown postgres:postgres /var/backups/atmaja

# -----------------------------------------------------------------------------
say "Selesai"
if [[ $UPDATE -eq 1 ]]; then
  echo "Sistem diperbarui: https://$DOMAIN"
else
  echo "Sistem terpasang di http(s)://$DOMAIN"
  echo "Kredensial database tersimpan di $CRED_FILE (hanya root yang bisa membaca)."
  echo
  echo "LANGKAH BERIKUTNYA — buat akun direktur pertama:"
  echo "   cd $APP_DIR && php artisan atmaja:direktur email@anda.com \"Nama Anda\""
fi
echo
echo "Isi kunci Xendit & token WhatsApp di $APP_DIR/.env, lalu: cd $APP_DIR && php artisan config:cache"
echo "URL webhook Xendit: https://$DOMAIN/webhooks/xendit"
