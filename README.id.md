<div align="center">

# 🛡️ MTWA — Management Tools Whitelist Address

**Whitelist IP mandiri untuk tim Anda, otomatis tersinkron ke Cloudflare.**
Biarkan setiap orang whitelist IP-nya sendiri yang sering berganti — tanpa memberi akses Cloudflare. 🚀

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-alpine-009639?logo=nginx&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Lists-F38020?logo=cloudflare&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

[🇬🇧 English](README.md) · 🇮🇩 Bahasa Indonesia

</div>

---

## ✨ Kenapa MTWA?

Tim remote sering berganti IP (ganti provider, hotspot, rumah ↔ kantor). Memberi semua orang akses Cloudflare itu berisiko, sedangkan mengedit daftar izin manual itu lambat. **MTWA** menyediakan satu halaman sederhana, **"White My Address"**, dan menjaga **IP List** Cloudflare Anda tetap sinkron secara otomatis.

## 🎯 Fitur

| | |
|---|---|
| ⚡ **Whitelist satu klik** | Deteksi IP saat ini (IPv4/IPv6) atau ketik manual; satu IP per user, IP baru menggantikan yang lama |
| ☁️ **Sinkron ke Cloudflare** | Hanya mengirim *delta* ke **IP List** Cloudflare; **Sync Now** menyamakan semuanya |
| 🧠 **Database sebagai sumber utama** | IP yang dipakai bersama aman; IP keluar dari Cloudflare hanya jika tak ada yang memakainya |
| 🌐 **White Subnet** | Whitelist IP atau blok CIDR (IPv4 `/8–/32`, IPv6 `/12–/128`), bisa dicari dan dipaging |
| 🏢 **Multi-organisasi** | User, IP, subnet, history, dan akun Cloudflare terpisah per client |
| 👥 **Role & izin dinamis** | Bawaan `admin`, `operator`, `user` + buat role sendiri dengan matriks izin |
| 🔑 **2FA (TOTP)** | Diwajibkan per user oleh admin; pendaftaran QR, 10 kode pemulihan, kunci setelah 5 kali salah |
| 🔐 **Kebijakan password** | Min 8 karakter, huruf besar/kecil, angka, karakter spesial, wajib ganti, rotasi opsional (N hari) |
| 📜 **Audit log** | 500 kejadian terakhir per organisasi, filter aksi/user/detail, paging, rotasi otomatis |
| 🛠️ **Menu Development** | Unggah update source (zip delta) **tanpa scp/ssh**, backup satu klik (source + database) dan rollback |
| 🌗 **Dark / Light + ramah mobile** | Default light, UI responsif (tabel menjadi kartu di ponsel) |
| 🐳 **Docker Compose** | `PHP-FPM + Nginx + MariaDB`: unduh, ubah `.env`, jalankan `setup.sh` |

## 🧭 Cara kerja

```mermaid
flowchart LR
  U[👤 User klik<br/>White My Address] --> W[(🗄️ Database MTWA<br/>sumber utama)]
  W -->|hanya delta| C[☁️ Cloudflare IP List<br/>comment: MTWA]
  C --> R[🛡️ WAF Rule<br/>ip.src in $list → allow]
  A[👑 Admin] -->|Sync Now| W
```

## 🚀 Mulai cepat

```bash
git clone this repo .git && cd mtwa
cp .env.example .env        # optional: change port / app name / DB names
nano .env                 # change the sample passwords (CHANGE_ME_...)
bash setup.sh               # generates random secrets, prepares folders, starts the stack
```

Buka **http://IP-SERVER:8080**, login sebagai **`admin`** dengan `ADMIN_PASS` dari `.env`. 🎉
> ⚠️ `.env` dikirim dengan nilai **contoh** (`CHANGE_ME_...`) agar langsung bisa jalan. `setup.sh` memberi peringatan bila masih dipakai: **ganti sebelum aplikasi diakses publik**, dan ganti password admin di **Profile** setelah login pertama.

**Kebutuhan:** server Linux, Docker + Docker Compose v2, akses HTTPS keluar ke `api.cloudflare.com`, jam server akurat (NTP).

## ☁️ Setup Cloudflare (3 menit)

1. **Buat IP List**: *Manage Account → Configurations → Lists*, tipe **IP**, misalnya `internal_address`.
2. **Buat API token**: *My Profile → API Tokens → Create Custom Token* dengan izin **Account → Account Filter Lists → Edit**.
3. Di MTWA buka **Configure**: isi *Account ID*, *nama list*, *API token* → **Simpan** → **Test Koneksi** → **Test Tulis**.
4. **Pakai list di WAF custom rule**, misalnya `ip.src in $internal_address` → *Skip/Allow*.

> 💡 MTWA hanya menghapus item list yang comment-nya diawali `MTWA` (penanda lama `WMT` juga dikenali). Item yang Anda tambahkan manual tidak pernah disentuh.

## 🗺️ Menu

`Dashboard` · `White Subnet` (termasuk **Synchronize**) · `Configure` (Cloudflare) · `Profile` (akun, 2FA, ganti password) · `System ▸ User · Roles · Setting · Audit Log · Organization · Development`

## 👥 Role bawaan

| Kemampuan | 👑 admin | 🛠️ operator | 👤 user |
|---|:--:|:--:|:--:|
| Whitelist IP sendiri, Profile, Audit Log sendiri | ✅ | ✅ | ✅ |
| White Subnet (tambah/edit/hapus CIDR) | ✅ | ✅ | ❌ |
| Sync Now, Configure, Setting, User, Roles, Organization, Development | ✅ | ❌ | ❌ |

Role dapat diubah penuh di **System ▸ Roles** (role `admin` terkunci). Admin bersifat global; role lain milik satu organisasi.

## 🔁 Logika whitelist

| Kejadian | Database | Cloudflare |
|---|---|---|
| IP baru, belum ada di DB | disimpan | ➕ ditambahkan |
| IP sudah ada di DB (user lain) | disimpan | — (sudah ada) |
| User ganti IP, IP lama dipakai orang lain | diperbarui | IP lama **dipertahankan** |
| User ganti IP, IP lama tidak dipakai | diperbarui | IP lama ➖ dihapus |
| User di-disable / dihapus | whitelist dicabut | dihapus hanya jika tidak dipakai |
| **Sync Now** | — | menambah yang kurang, menghapus item `MTWA` yang tidak ada di DB |

## ⚙️ Konfigurasi (`.env`)

| Variabel | Fungsi |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASS` | Database aplikasi (berlaku saat database pertama kali dibuat) |
| `DB_ROOT_PASS` | Password root MariaDB |
| `ADMIN_PASS` | Password awal akun `admin` (hanya saat start pertama) |
| `HTTP_PORT` | Port host untuk web UI (default `8080`) |

Pengaturan Cloudflare disimpan di database (per organisasi) dan dikelola di **Configure**. API token disimpan **terenkripsi** (AES-256-CBC, kunci diturunkan dari `DB_PASS`): jika `DB_PASS` diganti, isi ulang token dan daftarkan ulang 2FA.

## 📁 Struktur

```
mtwa/
├── docker-compose.yml  setup.sh  .env  .env.example  LICENSE
├── php/        Dockerfile (php-fpm + pdo_mysql, ini yang diperketat), logs/
├── nginx/      default.conf, html/ (source aplikasi), logs/
└── mariadb/    init.sql, my.cnf, data/, logs/
```

## 🧰 Operasional

```bash
# Update aplikasi: ganti nginx/html (git pull), atau unggah zip di System ▸ Development
git pull && docker compose restart php nginx

# Backup / restore: System ▸ Development ▸ Backup (source + database, 3 terakhir disimpan)
# Dump database manual:
docker compose exec mariadb sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa' > mtwa-backup.sql

# Reset password admin (CLI)
docker compose exec php php -r 'echo password_hash("PasswordBaruKuat!1", PASSWORD_DEFAULT), PHP_EOL;'
docker compose exec mariadb sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" mtwa'
#   > UPDATE users SET password_hash='<HASH>', must_change=1 WHERE username='admin';
```
Log: `nginx/logs`, `php/logs`, `mariadb/logs`. Upgrade skema berjalan otomatis saat halaman pertama dibuka: **backup dulu sebelum upgrade**.

## 🛡️ Catatan keamanan

- ✅ Password di-hash (`password_hash`), token CSRF, prepared statement, cookie sesi diperketat (`HttpOnly`, `SameSite=Lax`), header keamanan, file tersembunyi/cadangan diblokir Nginx.
- ✅ Tidak ada secret di repositori: `.env` hanya berisi nilai **contoh**; token Cloudflare tersimpan terenkripsi di database.
- ⚠️ **Jalankan di belakang HTTPS** (Cloudflare proxy, Caddy, Traefik…). MTWA tidak menangani TLS sendiri. Set `session.cookie_secure=1` setelah HTTPS aktif.
- ⚠️ User bisa mengetik IP public *apa saja*, tidak hanya miliknya: MTWA mengasumsikan tim yang dipercaya; periksa Audit Log berkala.
- ⚠️ Menu **Development** dapat mengganti kode aplikasi dan memulihkan database: berikan hanya kepada admin tepercaya (dan wajibkan 2FA). Backup berisi hash password dan token terenkripsi.
- ⚠️ Belum ada pembatasan percobaan login (2FA punya kunci). Batasi lewat VPN/IP jika terbuka ke publik.
- IP klien dibaca dari `CF-Connecting-IP`, lalu `REMOTE_ADDR`; sesuaikan bila memakai reverse proxy lain.

## 🩺 Troubleshooting

| Gejala | Solusi |
|---|---|
| `x509: certificate has expired or is not yet valid` saat pull image | Jam server salah → `timedatectl set-ntp true` |
| `Authentication error (10000)` / `Unauthorized (9109)` | Token tidak punya **Account → Account Filter Lists → Edit**, Account ID salah, atau scope account salah |
| *List "…" tidak ditemukan* | Nama harus persis sama dan tipe list harus **IP** |
| "IP tidak valid / bukan IP public" | Rentang private/reserved (`10.x`, `192.168.x`, `172.16–31.x`) ditolak |
| IP terdeteksi berupa alamat Docker (`172.x`) | Anda mengetes dari dalam LAN/host: ketik IP public manual |
| Development: folder tidak bisa ditulis | `sudo chown -R 82:82 nginx/html` (`setup.sh` sudah melakukannya) |
| Upload gagal 413 / ukuran | Batas 20 MB (Nginx 22m, PHP 20M) |
| Halaman kosong / error SQL setelah update | Lihat `php/logs/php_error.log`; pulihkan backup dari **Development** |

## 🗺️ Roadmap

- [ ] 🚦 Pembatasan percobaan login
- [ ] 📤 Export audit log ke CSV
- [ ] ⏳ IP whitelist otomatis kedaluwarsa (TTL)
- [ ] 🔔 Notifikasi (email / Slack / Telegram)
- [ ] 🌍 Pilihan bahasa UI (EN/ID)

### 📸 Screenshots
![Dashboard MTWA](https://github.com/kiritokun-id/mtwa/blob/main/dashboard.bmp)
![Role MTWA](https://github.com/kiritokun-id/mtwa/blob/main/role.bmp)
![Sync MTWA](https://github.com/kiritokun-id/mtwa/blob/main/configure.bmp)

## 🤝 Berkontribusi

Issue dan pull request sangat diterima! 💜 Fork → branch fitur → PR. Jelaskan *alasannya*, dan uji pada `docker compose up` yang bersih serta pada upgrade dari versi sebelumnya.

## 📄 Lisensi

[MIT](LICENSE): bebas dipakai, diubah, dan dibagikan. Kalau MTWA membantu Anda, ⭐ di repo sangat berarti!
