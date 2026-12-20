#!/usr/bin/env bash
# MTWA - Management Tools Whitelist Address
# Usage:  sudo bash setup.sh [--gen-secrets]
#   --gen-secrets  fresh install only: replace every CHANGE_ME value in .env with random secrets
#   MTWA_YES=1     do not ask for confirmation when sample passwords are still in use
#   MTWA_NOWAIT=1  do not wait for the web UI to come up
set -euo pipefail
cd "$(dirname "$0")"
say(){ printf '\033[1;36m> %s\033[0m\n' "$*"; }
warn(){ printf '\033[1;33m! %s\033[0m\n' "$*"; }
die(){ printf '\033[1;31mx %s\033[0m\n' "$*" >&2; exit 1; }

GEN=0
for a in "$@"; do case "$a" in --gen-secrets) GEN=1;; -h|--help) sed -n '2,7p' "$0"; exit 0;; *) die "Unknown option: $a";; esac; done

[ "$(id -u)" -eq 0 ] || die "Run as root:  sudo bash setup.sh"
command -v docker >/dev/null 2>&1 || die "Docker is not installed"
if docker compose version >/dev/null 2>&1; then DC="docker compose"
elif command -v docker-compose >/dev/null 2>&1; then DC="docker-compose"
else die "Docker Compose is not installed"; fi

[ -f .env ] || { cp .env.example .env; warn ".env created from .env.example"; }
getenv(){ grep -E "^$1=" .env | tail -n1 | cut -d= -f2- | tr -d '[:space:]'; }
setenv(){ sed -i "s|^$1=.*|$1=$2|" .env; }
rand(){ od -An -N"$(( ($1 + 1) / 2 ))" -tx1 /dev/urandom | tr -d ' \n' | cut -c1-"$1"; }

if [ "$GEN" = 1 ]; then
  if [ -n "$(ls -A mariadb/data 2>/dev/null | grep -v '^\.gitkeep$' || true)" ]; then
    die "--gen-secrets is for a fresh install only (mariadb/data is not empty)"
  fi
  for k in DB_PASS DB_ROOT_PASS; do getenv "$k" | grep -q CHANGE_ME && setenv "$k" "$(rand 28)"; done
  if getenv ADMIN_PASS | grep -q CHANGE_ME; then AP="$(rand 20)"; setenv ADMIN_PASS "$AP"; say "Generated ADMIN_PASS: $AP  (also saved in .env)"; fi
  getenv APP_KEY | grep -q CHANGE_ME && setenv APP_KEY "$(rand 64)"
  say "Secrets generated and saved to .env - keep a copy of APP_KEY somewhere safe"
elif grep -Eq '^[A-Z_]+=.*CHANGE_ME' .env; then
  warn "Sample values (CHANGE_ME_...) are still in .env. Change them before using this in production."
  warn "APP_KEY encrypts 2FA secrets and the Cloudflare token - set it BEFORE first use and never change it later."
  if [ "${MTWA_YES:-0}" != "1" ] && [ -t 0 ]; then
    read -r -p "Continue with the sample values? [y/N] " a
    [[ "$a" =~ ^[Yy]$ ]] || die "Aborted. Edit .env (or use --gen-secrets) and run setup.sh again"
  fi
fi

say "Preparing folders and permissions"
mkdir -p php/logs nginx/logs mariadb/logs mariadb/data
chown -R 999:999 mariadb/data mariadb/logs      # mysql user inside the container
chown -R 82:82 php/logs                         # www-data (php-fpm alpine): logs, tmp, backups
chmod 777 nginx/logs
DEVMODE="$(getenv DEVELOPMENT | tr '[:lower:]' '[:upper:]')"
if [ "$DEVMODE" = "ENABLE" ]; then
  chown -R 82:82 nginx/html                     # the Development menu may write source files
  say "DEVELOPMENT=ENABLE: Development menu is available to admins"
else
  chown -R root:root nginx/html; chmod -R go-w nginx/html
  say "DEVELOPMENT=DISABLE: source is read-only and the Development menu is hidden"
fi

say "Building and starting containers"
$DC up -d --build

PORT="$(getenv HTTP_PORT)"; PORT="${PORT:-8080}"
if [ "${MTWA_NOWAIT:-0}" != "1" ] && command -v curl >/dev/null 2>&1; then
  say "Waiting for the web UI (max 90 s)"
  for _ in $(seq 1 45); do curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/" 2>/dev/null && break; sleep 2; done
fi
say "Done. Open  http://SERVER-IP:${PORT}"
say "First login: admin  /  the ADMIN_PASS value in .env  (change it in Profile)"
