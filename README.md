<div align="center">

# 🛡️ MTWA — Management Tools Whitelist Address

**Self-service IP whitelisting for your team, synced to Cloudflare.**
Let people whitelist their own, ever-changing IPs — without handing out Cloudflare access. 🚀

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Lists-F38020?logo=cloudflare&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

</div>

---

## ✨ Why MTWA?

Remote teams change IPs all the time (ISP, mobile hotspot, home ↔ office). Giving everyone Cloudflare access is risky; editing an allow-list by hand is slow. **MTWA** gives every person one button — **White My Address** — and keeps a Cloudflare **IP List** in sync automatically, so your WAF rule (`ip.src in $list`) always matches the people who should get in.

> ℹ️ The web UI is currently in **Indonesian** (an EN/ID toggle is on the roadmap). All documentation is in English.

## 🎯 Features

| | |
|---|---|
| ⚡ **One-click whitelist** | Detects your current IPv4/IPv6 (or type one); one IP per user, a new IP replaces the old one |
| ☁️ **Cloudflare sync** | Pushes only the *delta* to a Cloudflare **IP List**; **Sync Now** reconciles everything |
| 🧠 **Database is the source of truth** | Shared IPs are safe — an IP leaves Cloudflare only when nobody uses it any more |
| 🌐 **White Subnet** | Whitelist IPs or CIDR blocks (IPv4 `/8–/32`, IPv6 `/12–/128`), searchable and paginated |
| 🏢 **Multi-organization** | Users, IPs, subnets, history and Cloudflare account are isolated per client |
| 👥 **Dynamic roles** | Built-in `admin`, `operator`, `user` + your own roles with a permission matrix |
| 🔑 **2FA (TOTP)** | Enforced per user by admins; QR enrollment, 10 recovery codes, lockout after 5 failures |
| 🔐 **Password policy** | Min 8 chars with upper/lower/digit/special, forced reset, optional rotation |
| 📜 **Audit log** | Last 500 events per organization, filter by action/user/detail, optional auto-rotation |
| 🛠️ **Development menu** | Upload a source update (zip) **without scp/ssh**, one-click backup of source + database, rollback |
| 🌍 **Reverse-proxy aware** | Real visitor IP behind Nginx Proxy Manager, Traefik, Cloudflare… |
| 🌗 **Dark / Light + mobile** | Light by default, responsive UI (tables become cards on phones) |
| 🐳 **Docker Compose** | `PHP-FPM + Nginx + MariaDB` — clone, edit `.env`, run `setup.sh` |

## 🧭 How it works

```mermaid
flowchart LR
  U[👤 User clicks<br/>White My Address] --> W[(🗄️ MTWA database<br/>source of truth)]
  W -->|delta only| C[☁️ Cloudflare IP List<br/>item comment: MTWA]
  C --> R[🛡️ WAF rule<br/>ip.src in $list → allow]
  A[👑 Admin] -->|Sync Now| W
```

## 🚀 Quick start

```bash
git clone https://github.com/<your-user>/mtwa.git
cd mtwa
nano .env                       # review / change the sample values
sudo bash setup.sh              # folders, permissions, docker compose up
```

Open **http://SERVER-IP:8080** and sign in as **`admin`** with the `ADMIN_PASS` from `.env`. 🎉

> ⚠️ `.env` ships with **sample** values (`CHANGE_ME_…`) so the stack runs out of the box, and `setup.sh` warns while they are still in use.
> For a **fresh install** you can let the script create strong secrets for you:
> ```bash
> sudo bash setup.sh --gen-secrets     # replaces every CHANGE_ME value; prints the generated ADMIN_PASS
> ```
> Keep a copy of `APP_KEY` — see [Configuration](#️-configuration-env).
>
> Once `.env` holds real secrets, keep it out of Git: `git update-index --skip-worktree .env`.

**Requirements:** Linux server, Docker + Docker Compose v2, outbound HTTPS to `api.cloudflare.com`, an accurate clock (NTP).

## ⚙️ Configuration (`.env`)

Every variable is passed explicitly to the service that uses it in `docker-compose.yml` (no blanket `env_file`), so unused ones are easy to spot.

| Variable | Used by | Purpose |
|---|---|---|
| `APP_NAME` | php | Name shown in the header, login page, browser title and authenticator apps |
| `HTTP_PORT` | nginx | Host port of the web UI (default `8080`) |
| `DEVELOPMENT` | php, `setup.sh` | `ENABLE` shows **System ▸ Development** to admins; `DISABLE` (or empty) hides it, `/update.php` returns 404, and `setup.sh` makes the source folder read-only |
| `DB_NAME`, `DB_USER`, `DB_PASS` | mariadb, php | Application database. Applied only when the database is **first created** |
| `DB_ROOT_PASS` | mariadb | MariaDB root password (first creation only) |
| `ADMIN_PASS` | php | Initial password of `admin` (first start only; there is no built-in default) |
| `APP_KEY` | php | Encrypts **2FA secrets** and the **Cloudflare API token** (AES-256-CBC + HMAC-SHA256). Generate with `openssl rand -hex 32` and **never change it after first use** — changing it invalidates stored tokens and 2FA enrollments |

Cloudflare settings themselves live in the database (per organization) and are edited in **Configure**, not in `.env`.

## ☁️ Cloudflare setup (3 minutes)

1. **Create an IP List** — *Manage Account → Configurations → Lists* → type **IP**, e.g. `internal_address`.
2. **Create an API token** — *My Profile → API Tokens → Create Custom Token* with **Account → Account Filter Lists → Edit**.
3. In MTWA open **Configure**: enter *Account ID*, *list name* and *API token* → **Simpan** (Save) → **Test Koneksi** (read check) → **Test Tulis** (write check; adds and removes the test IP `192.0.2.250`).
4. **Use the list in a WAF custom rule**, e.g. `ip.src in $internal_address` → *Skip / Allow*.

> 💡 MTWA only deletes list items whose comment starts with `MTWA` (the legacy marker `WMT` is also recognised). Items you added by hand are never touched.

## 🗺️ Menus & roles

`Dashboard` · `White Subnet` (includes **Synchronize**) · `Configure` (Cloudflare) · `Profile` (account, 2FA, change password) · `System ▸ User · Roles · Setting · Audit Log · Organization · Development`

| Capability | 👑 admin | 🛠️ operator | 👤 user |
|---|:--:|:--:|:--:|
| Whitelist own IP, Profile, own Audit Log | ✅ | ✅ | ✅ |
| White Subnet (add / edit / delete CIDR) | ✅ | ✅ | ❌ |
| Sync Now, Configure, Setting, User, Roles, Organization, Development | ✅ | ❌ | ❌ |

Roles are fully editable in **System ▸ Roles** (the `admin` role is locked; *Sync Now* is the extra permission `sync.run`). Admins are global; every other account belongs to one organization. Admins switch organizations from the sidebar.

## 🔁 Whitelist logic

| Event | Database | Cloudflare |
|---|---|---|
| New IP, not yet in the DB | saved | ➕ added |
| IP already in the DB (another user) | saved | — (already there) |
| User changes IP, old IP used by someone else | updated | old IP **kept** |
| User changes IP, old IP unused | updated | old IP ➖ removed |
| User disabled / deleted | whitelist removed | removed only if unused |
| **Sync Now** | — | adds what is missing, removes `MTWA` items that are not in the DB |

## 🌐 Behind a reverse proxy (Nginx Proxy Manager, Cloudflare, …)

MTWA must know the **visitor's** IP, not the proxy's. Two equivalent ways — use either:

1. **In the app (no SSH needed):** *System ▸ Setting ▸ Proxy & Deteksi IP*. Add the IP/CIDR of your proxy under *trusted proxies*; the panel shows `REMOTE_ADDR`, the proxy headers it received and the resulting IP, so you can verify it. Loopback, private ranges and Cloudflare ranges are trusted automatically. Header priority: `CF-Connecting-IP` → `X-Real-IP` → `X-Forwarded-For`.
2. **In Nginx:** uncomment the `set_real_ip_from` / `real_ip_header` block in `nginx/default.conf`, set your proxy IP, then `docker compose restart nginx`. The real IP then also appears in the access log.

If a header is missing in the panel, make your proxy send it (Nginx Proxy Manager → host → *Advanced*: `proxy_set_header X-Real-IP $remote_addr;`).

## 🛠️ Development menu (update, backup, rollback)

Available when `DEVELOPMENT=ENABLE`.

- **Upload Update** accepts a **delta zip** (only new/changed files are written, nothing is deleted) **or** a **full backup** created by this menu (source + database are restored; files missing from the backup are removed). A preview is shown first; every apply first creates an automatic safety backup; PHP files are syntax-checked before anything is written.
- **Backup** creates one zip with all source files plus a database dump. The **3 most recent** backups are kept (`php/logs/deploy-backups`, outside the web root); you can Rollback, Download or Delete each.
- Limits: 500 files / 20 MB; allowed types `php css js json txt md html png jpg jpeg gif svg ico webp woff woff2`; hidden files and `..` paths are rejected.

## 📁 Project structure

```
mtwa/
├── docker-compose.yml  setup.sh  .env  .env.example  LICENSE  SECURITY.md
├── php/        Dockerfile (php-fpm + pdo_mysql, hardened php.ini)
├── nginx/      default.conf, html/ (application source), logs/
└── mariadb/    init.sql, my.cnf, data/, logs/
```

Logs: `nginx/logs`, `php/logs`, `mariadb/logs`. Database schema upgrades run automatically on the first page load after an update — **back up before upgrading**.

## 🧰 Operations

```bash
# Update the app: git pull (source is bind-mounted), or upload a zip in System ▸ Development
git pull && docker compose restart php nginx

# Apply a changed .env (a plain restart does NOT reload it)
docker compose up -d --force-recreate php

# Manual database dump
docker compose exec mariadb sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa' > mtwa-backup.sql

# Reset the admin password (CLI)
docker compose exec php php -r 'echo password_hash("NewStrongPass!1", PASSWORD_DEFAULT), PHP_EOL;'
docker compose exec mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa'
#   > UPDATE users SET password_hash='<HASH>', must_change=1 WHERE username='admin';
```

## 🛡️ Security notes

- ✅ Passwords hashed with `password_hash`, CSRF tokens on every form, prepared statements, hardened session cookies (`HttpOnly`, `SameSite=Lax`), security headers, hidden/backup files blocked by Nginx.
- ✅ No secret ships in the repository: `.env` contains **sample** values only; the Cloudflare token is stored **encrypted** in the database.
- ⚠️ **Run behind HTTPS** (Cloudflare proxy, Caddy, Traefik, NPM…) — MTWA does not terminate TLS. Set `session.cookie_secure=1` once HTTPS is in place.
- ⚠️ Users can type *any* public IP, not only their own: MTWA assumes a trusted team. Review the Audit Log.
- ⚠️ The Development menu can replace application code and restore the database. Set `DEVELOPMENT=DISABLE` in production when you are not deploying, and enforce 2FA for admins. Backups contain password hashes and encrypted tokens — store them safely.
- ⚠️ No login rate limiting yet (2FA has its own lockout). Restrict access by VPN / IP allow-list if the UI is public.
- Found a vulnerability? See [SECURITY.md](SECURITY.md).

## 🩺 Troubleshooting

| Symptom | Fix |
|---|---|
| `x509: certificate has expired or is not yet valid` while pulling images | Server clock is wrong → `timedatectl set-ntp true` |
| `Authentication error (10000)` / `Unauthorized (9109)` | Token lacks **Account → Account Filter Lists → Edit**, wrong Account ID, or wrong account |
| *List "…" not found* | The name must match exactly and the list type must be **IP** |
| "IP tidak valid / bukan IP public" | Private/reserved ranges (`10.x`, `192.168.x`, `172.16–31.x`) are rejected |
| Detected IP is the proxy's IP | See [Behind a reverse proxy](#-behind-a-reverse-proxy-nginx-proxy-manager-cloudflare-) |
| Development menu is missing | Set `DEVELOPMENT=ENABLE`, then `sudo bash setup.sh` (or `docker compose up -d --force-recreate php`) |
| Development says the folder is not writable | Run `sudo bash setup.sh` with `DEVELOPMENT=ENABLE` (it runs `chown -R 82:82 nginx/html`) |
| Upload fails with 413 | Limit is 20 MB (Nginx `22m`, PHP `20M`) |
| `ADMIN_PASS belum diisi` on first start | `ADMIN_PASS` is empty in `.env` |
| Blank page / SQL error after an update | Check `php/logs/php_error.log`; restore a backup from **Development** |

## 🗺️ Roadmap

- [ ] 🌍 UI language toggle (EN / ID)
- [ ] 🚦 Login rate limiting
- [ ] 📤 Export audit log to CSV
- [ ] ⏳ Auto-expire whitelisted IPs (TTL)
- [ ] 🔔 Notifications (email / Slack / Telegram)

## 🤝 Contributing

Issues and pull requests are welcome! 💜 Fork → feature branch → PR. Please explain the *why*, and test on a clean `docker compose up` **and** on an upgrade from the previous version.

## 📄 License

[MIT](LICENSE) — free to use, modify and share. If MTWA helps you, a ⭐ is much appreciated!

### 📸 Screenshots
![Dashboard MTWA](https://github.com/kiritokun-id/mtwa/blob/main/dashboard.bmp)
![Role MTWA](https://github.com/kiritokun-id/mtwa/blob/main/role.bmp)
![Sync MTWA](https://github.com/kiritokun-id/mtwa/blob/main/configure.bmp)

