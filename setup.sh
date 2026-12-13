#!/usr/bin/env bash
# MTWA - Management Tools Whitelist Address
# Pemakaian:  sudo bash setup.sh        (MTWA_YES=1 untuk melewati konfirmasi password contoh)
set -euo pipefail
cd "$(dirname "$0")"
say(){ printf '\033[1;36m> %s\033[0m\n' "$*"; }
warn(){ printf '\033[1;33m! %s\033[0m\n' "$*"; }
die(){ printf '\033[1;31mx %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "Jalankan sebagai root:  sudo bash setup.sh"
command -v docker >/dev/null 2>&1 || die "Docker belum terpasang"
if docker compose version >/dev/null 2>&1; then DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then DC="docker-compose"
else die "Docker Compose belum terpasang"; fi

[ -f .env ] || { cp .env.example .env; warn ".env dibuat dari .env.example"; }
if grep -q 'CHANGE_ME' .env; then
  warn "File .env masih memakai password CONTOH (CHANGE_ME_...). Ganti sebelum dipakai di produksi."
  if [ "${MTWA_YES:-0}" != "1" ] && [ -t 0 ]; then
    read -r -p "Lanjut dengan password contoh? [y/N] " a
    [[ "$a" =~ ^[Yy]$ ]] || die "Dibatalkan. Edit .env lalu jalankan ulang setup.sh"
  fi
fi

say "Menyiapkan folder & permission"
mkdir -p php/logs nginx/logs mariadb/logs mariadb/data
chown -R 999:999 mariadb/data mariadb/logs      # user mysql di container
chown -R 82:82 php/logs nginx/html              # www-data (php-fpm alpine) -> menu Development bisa menulis
chmod 777 nginx/logs

say "Membangun & menjalankan container"
$DC up -d --build

PORT="$(grep -E '^HTTP_PORT=' .env | tail -n1 | cut -d= -f2- | tr -d '[:space:]')"; PORT="${PORT:-8080}"
if command -v curl >/dev/null 2>&1; then
  say "Menunggu aplikasi siap (maks 90 detik)"
  for _ in $(seq 1 45); do curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/" 2>/dev/null && break; sleep 2; done
fi
say "Selesai. Buka  http://IP-SERVER:${PORT}"
say "Login awal: admin  /  nilai ADMIN_PASS di .env  (segera ganti di menu Profile)"
