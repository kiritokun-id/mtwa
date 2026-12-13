<div align="center">

# 🛡️ MTWA — Management Tools Whitelist Address

**Self-service IP whitelisting for your team, synced to Cloudflare.**
Let people whitelist their own changing IPs — without handing out Cloudflare access. 🚀

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Lists-F38020?logo=cloudflare&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

🇬🇧 English · [🇮🇩 Bahasa Indonesia](README.id.md)

</div>

---

## ✨ Why MTWA?

Remote teams change IPs all the time (ISP, mobile hotspot, home ↔ office). Giving everyone Cloudflare access is risky; editing an allow-list by hand is slow. **MTWA** gives every person a simple page — **"White My Address"** — and keeps your Cloudflare **IP List** in sync automatically.

## 🎯 Features

| | |
|---|---|
| ⚡ **One-click whitelist** | Auto-detect your current IP (IPv4/IPv6) or type one; one IP per user, new IP replaces the old |
| ☁️ **Cloudflare sync** | Pushes only the *delta* to a Cloudflare **IP List**; **Sync Now** reconciles everything |
| 🧠 **Database is the source of truth** | Shared IPs are safe — an IP leaves Cloudflare only when nobody uses it |
| 🌐 **White Subnet** | Whitelist IPs or CIDR blocks (IPv4 `/8–/32`, IPv6 `/12–/128`), searchable and paginated |
| 🏢 **Multi-organization** | Users, IPs, subnets, history and Cloudflare account are isolated per client |
| 👥 **Dynamic roles & permissions** | Built-in `admin`, `operator`, `user` + create your own roles with a permission matrix |
| 🔑 **2FA (TOTP)** | Enforced per user by admins; QR enrollment, 10 recovery codes, lockout after 5 failures |
| 🔐 **Password policy** | Min 8 chars, upper/lower/digit/special, force reset, optional rotation (N days) |
| 📜 **Audit log** | Last 500 events per org, filter by action/user/detail, paginated, auto-rotation |
| 🛠️ **Development menu** | Upload a source update (delta zip) **without scp/ssh**, one-click backup (source + database) and rollback |
| 🌗 **Dark / Light + mobile friendly** | Light by default, responsive UI (tables turn into cards on phones) |
| 🐳 **Docker Compose** | `PHP-FPM + Nginx + MariaDB` — download, edit `.env`, run `setup.sh` |

## 🧭 How it works

```mermaid
flowchart LR
  U[👤 User clicks<br/>White My Address] --> W[(🗄️ MTWA Database<br/>source of truth)]
  W -->|delta only| C[☁️ Cloudflare IP List<br/>comment: MTWA]
  C --> R[🛡️ WAF Rule<br/>ip.src in $list → allow]
  A[👑 Admin] -->|Sync Now| W
```

## 🚀 Quick start

```bash
git clone this repo .git && cd mtwa
cp .env.example .env        # optional: change port / app name / DB names
nano .env                 # change the sample passwords (CHANGE_ME_...)
bash setup.sh               # generates random secrets, prepares folders, starts the stack
```

Open **http://SERVER-IP:8080** and log in as **`admin`** with the `ADMIN_PASS` from `.env`. 🎉
> ⚠️ `.env` ships with **sample** values (`CHANGE_ME_...`) so the stack runs out of the box. `setup.sh` warns you if they are still in use — **change them before exposing the app**, and change the admin password in **Profile** after first login.

**Requirements:** Linux server, Docker + Docker Compose v2, outbound HTTPS to `api.cloudflare.com`, accurate clock (NTP).

## ☁️ Cloudflare setup (3 minutes)

1. **Create an IP List** — *Manage Account → Configurations → Lists* → type **IP**, e.g. `internal_address`.
2. **Create an API token** — *My Profile → API Tokens → Create Custom Token* with **Account → Account Filter Lists → Edit**.
3. In MTWA open **Configure**: paste *Account ID*, *list name*, *API token* → **Save** → **Test Koneksi** → **Test Tulis**.
4. **Use the list in a WAF custom rule**, e.g. `ip.src in $internal_address` → *Skip/Allow*.

> 💡 MTWA only deletes list items whose comment starts with `MTWA` (legacy `WMT` is also recognised). Items you added by hand are never touched.

## 🗺️ Menus

`Dashboard` · `White Subnet` (includes **Synchronize**) · `Configure` (Cloudflare) · `Profile` (account, 2FA, change password) · `System ▸ User · Roles · Setting · Audit Log · Organization · Development`

## 👥 Default roles

| Capability | 👑 admin | 🛠️ operator | 👤 user |
|---|:--:|:--:|:--:|
| Whitelist own IP, Profile, own Audit Log | ✅ | ✅ | ✅ |
| White Subnet (add/edit/delete CIDR) | ✅ | ✅ | ❌ |
| Sync Now, Configure, Setting, User, Roles, Organization, Development | ✅ | ❌ | ❌ |

Roles are fully editable in **System ▸ Roles** (the `admin` role is locked). Admins are global; other roles belong to one organization.

## 🔁 Whitelist logic

| Event | Database | Cloudflare |
|---|---|---|
| New IP, not yet in DB | saved | ➕ added |
| IP already in DB (another user) | saved | — (already there) |
| User changes IP, old IP used by someone else | updated | old IP **kept** |
| User changes IP, old IP unused | updated | old IP ➖ removed |
| User disabled / deleted | whitelist removed | removed only if unused |
| **Sync Now** | — | adds missing, removes `MTWA` items not in DB |

## ⚙️ Configuration (`.env`)

| Variable | Purpose |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASS` | Application database (applied when the database is first created) |
| `DB_ROOT_PASS` | MariaDB root password |
| `ADMIN_PASS` | Initial password of `admin` (first start only) |
| `HTTP_PORT` | Host port of the web UI (default `8080`) |

Cloudflare settings live in the database (per organization), managed in **Configure**. The API token is stored **encrypted** (AES-256-CBC, key derived from `DB_PASS`) — if you change `DB_PASS`, re-enter the token and re-enroll 2FA.

## 📁 Structure

```
mtwa/
├── docker-compose.yml  setup.sh  .env  .env.example  LICENSE
├── php/        Dockerfile (php-fpm + pdo_mysql, hardened ini), logs/
├── nginx/      default.conf, html/ (application source), logs/
└── mariadb/    init.sql, my.cnf, data/, logs/
```

## 🧰 Operations

```bash
# Update the app: replace nginx/html (git pull), or upload a zip in System ▸ Development
git pull && docker compose restart php nginx

# Backup / restore: System ▸ Development ▸ Backup (source + database, last 3 kept)
# Manual database dump:
docker compose exec mariadb sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa' > mtwa-backup.sql

# Reset the admin password (CLI)
docker compose exec php php -r 'echo password_hash("NewStrongPass!1", PASSWORD_DEFAULT), PHP_EOL;'
docker compose exec mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa'
#   > UPDATE users SET password_hash='<HASH>', must_change=1 WHERE username='admin';
```
Logs: `nginx/logs`, `php/logs`, `mariadb/logs`. Schema upgrades run automatically on the first page load — **back up before upgrading**.

## 🛡️ Security notes

- ✅ Passwords hashed (`password_hash`), CSRF tokens, prepared statements, session cookie hardening (`HttpOnly`, `SameSite=Lax`), security headers, hidden/backup files blocked by Nginx.
- ✅ No secrets are stored in the repository: `.env` contains **sample** values only; Cloudflare tokens live encrypted in the database.
- ⚠️ **Run behind HTTPS** (Cloudflare proxy, Caddy, Traefik…). MTWA does not terminate TLS. Set `session.cookie_secure=1` once HTTPS is in place.
- ⚠️ Users can type *any* public IP, not only their own — MTWA assumes a trusted team; review the Audit Log.
- ⚠️ The **Development** menu can replace application code and restore the database — grant it only to trusted admins (and enforce 2FA for them). Backups contain password hashes and encrypted tokens.
- ⚠️ No login rate limiting yet (2FA has a lockout). Restrict access by VPN/IP if exposed publicly.
- Client IP is read from `CF-Connecting-IP`, then `REMOTE_ADDR`; adjust for other reverse proxies.

## 🩺 Troubleshooting

| Symptom | Fix |
|---|---|
| `x509: certificate has expired or is not yet valid` pulling images | Server clock is wrong → `timedatectl set-ntp true` |
| `Authentication error (10000)` / `Unauthorized (9109)` | Token lacks **Account → Account Filter Lists → Edit**, wrong Account ID, or wrong account scope |
| *List "…" not found* | Name must match exactly and the list type must be **IP** |
| "IP tidak valid / bukan IP public" | Private/reserved ranges (`10.x`, `192.168.x`, `172.16–31.x`) are rejected |
| Detected IP is a Docker address (`172.x`) | Testing from inside LAN/host — type your public IP manually |
| Development says folder is not writable | `sudo chown -R 82:82 nginx/html` (`setup.sh` already does this) |
| Upload fails with 413 / size error | Limit is 20 MB (Nginx 22m, PHP 20M) |
| Blank page / SQL error after update | See `php/logs/php_error.log`; restore a backup from **Development** |

## 🗺️ Roadmap

- [ ] 🚦 Login rate limiting
- [ ] 📤 Export audit log to CSV
- [ ] ⏳ Auto-expire whitelisted IPs (TTL)
- [ ] 🔔 Notifications (email / Slack / Telegram)
- [ ] 🌍 UI language toggle (EN/ID)

### 📸 Screenshots
![Dashboard MTWA](https://github.com/kiritokun-id/mtwa/blob/main/dashboard.bmp)
![Role MTWA](https://github.com/kiritokun-id/mtwa/blob/main/role.bmp)
![Sync MTWA](https://github.com/kiritokun-id/mtwa/blob/main/configure.bmp)

## 🤝 Contributing

Issues and pull requests are welcome! 💜 Fork → feature branch → PR. Please describe the *why*, and test on a clean `docker compose up` and on an upgrade from the previous version.

## 📄 License

[MIT](LICENSE) — free to use, modify and share. If MTWA helps you, a ⭐ is much appreciated!
