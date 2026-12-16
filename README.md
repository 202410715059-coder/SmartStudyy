# SmartStudy

Aplikasi belajar mahasiswa + dashboard dosen. PHP 8 + MariaDB tanpa framework, tanpa build step: satu HTML, satu CSS, satu JS, satu API.

- **Mahasiswa**: kelola tugas, check-in sesi belajar, kuis AI, coach AI, lihat dataset performa.
- **Dosen**: buat kelas, daftarkan mahasiswa, pantau 14 hari terakhir, snapshot mingguan otomatis tiap Senin.

---

## 1. Fitur

### 1.1 Mahasiswa

| Fitur | UI | Endpoint | Ringkas |
|---|---|---|---|
| Daftar / masuk | `#loginScreen` | `POST ?action=auth` | `mode:"register"` membuat user + 6 mata kuliah awal + baris `user_preferences`. Sandi ≥ 8 karakter, `password_hash(PASSWORD_DEFAULT)`. |
| Sesi & identitas | — | `GET ?action=me`, `POST ?action=logout` | Cookie sesi `httponly`, `SameSite=Lax`, `session_regenerate_id` saat login. |
| Dashboard | `#view-dashboard` | `GET ?action=tasks`, `GET ?action=checkins` | Ringkasan tugas terbuka, check-in terakhir, ajakan coach. |
| Rencana belajar | `#view-planner` | `POST ?action=tasks`, `POST ?action=task-status` | Tugas: judul, mata kuliah, tenggat `YYYY-MM-DD`, kesulitan (`Mudah`/`Sedang`/`Sulit`). Prioritas diturunkan dari kesulitan (`Sulit` → `Tinggi`). |
| Mata kuliah | `#view-courses` | — | Dibaca dari `courses` yang dibuat saat register. Halaman statis, backend belum punya CRUD mata kuliah. |
| Check-in belajar | `#view-checkin` | `GET/POST ?action=checkins` | Durasi 1–600 menit, fokus 1–3, hasil wajib, hambatan opsional. 20 terakhir yang tampil. |
| Monitoring | `#view-progress` | turunan `tasks` + `checkins` | Statistik dihitung di klien dari dua endpoint di atas. |
| Tanya & Kuis (AI) | `#view-coach` | `POST api/ai.php` | `mode:"chat"` (≤ 4000 karakter), `mode:"quiz"` (5 soal, topik ≤ 300 karakter), `mode:"save_quiz"` (skor 0..total, total 1–20). |
| Dataset Mahasiswa | `#view-dataset` | `GET ?action=dataset-summary`, `GET ?action=dataset-search`, `POST ?action=dataset-import` | Ringkasan 1.000 baris, cari per `student_id`, impor CSV hasil Python (≤ 15 MB, 12 kolom wajib, upsert per `student_id`). |
| Profil & pengaturan | `#view-settings` | `POST ?action=delete-my-data` | Hapus `tasks`, `study_sessions`, `study_plans`, `quiz_results`, `courses`, `user_preferences` milik sendiri dalam satu transaksi. Akun tetap ada. |
| Kelas Saya | `#view-kelas` | `GET ?action=dosen-classes` | Untuk akun dosen; akun mahasiswa mendapat `403`. |

### 1.2 Dosen

| Fitur | Endpoint | Ringkas |
|---|---|---|
| Daftar kelas | `GET ?action=dosen-classes` | Nama, semester, jumlah mahasiswa. Hanya kelas milik dosen yang login. |
| Buat kelas | `POST ?action=dosen-class-create` | Nama 3–120 karakter, semester opsional. |
| Daftarkan mahasiswa | `POST ?action=dosen-enroll` | Berdasarkan email. Menolak akun dosen (`422`) dan email tak terdaftar (`404`). `INSERT IGNORE` — daftar dua kali tidak menggandakan baris. |
| Dashboard kelas | `GET ?action=dosen-dashboard&class_id=` | Per mahasiswa: jam belajar 14 hari, jumlah sesi, rata-rata kuis, jumlah kuis, tugas telat. Ringkasan `total`/`active`/`at_risk`/`risk_names`. |
| Snapshot mingguan (tombol) | `POST ?action=dosen-weekly-snapshot` | Body `{class_id, week?}`. `week` opsional, wajib `YYYY-MM-DD`, tidak boleh melewati minggu berjalan. |
| Snapshot mingguan (tampil) | `GET ?action=dosen-weekly-snapshot-view&class_id=` | Menghitung ulang minggu berjalan lalu menyimpannya. |
| Riwayat mingguan | `GET ?action=dosen-weekly-history&class_id=` | 8 minggu terakhir, urut naik. `payload` sudah di-decode jadi objek. |
| Grafik tren | `#weeklyPanel`, `renderWeeklyTrend()` | Memakai `payload.total_hours` dari riwayat. |

Kriteria **berisiko** (sama di PHP, SQL cron, dan dashboard): `sessions = 0` **atau** `overdue >= 2` **atau** `quiz_avg < 60`.

### 1.3 Otomasi

`cron_weekly_snapshot.sh` + `launchd` menulis snapshot minggu berjalan tiap Senin 01:00 lokal, supaya riwayat tetap ada walau tidak ada dosen membuka dashboard. Detail di bagian 6.

---

## 2. Yang dibutuhkan

### 2.1 Wajib

| Komponen | Versi teruji | Catatan |
|---|---|---|
| PHP | 8.3.37 | Ekstensi `pdo_mysql`, `curl`, `json`, `mbstring`, `session`, `fileinfo`. Semua sudah ada di XAMPP. |
| MariaDB | 10.11.19 | MySQL 8.0+ juga jalan. Butuh dukungan `JSON`, `JSON_EXTRACT`, `ON DUPLICATE KEY UPDATE ... VALUES()`. |
| Apache | XAMPP | `mod_rewrite` tidak dipakai; `.htaccess` root memblokir `.env`/SQL/skrip; `api/.htaccess` memblokir `*.local.php` dan listing direktori. |
| Python 3.9+ | — | Hanya untuk `python_dataset/olah_dataset.py` (`pandas`). Aplikasi web tidak butuh Python. |
| macOS `launchd` | — | Hanya untuk cron mingguan. Di Linux ganti dengan `cron`. |

### 2.2 Konfigurasi AI (`.env`)

Salin `.env.example` menjadi `.env`, lalu ganti `isi-key-disini` dengan key asli. `.env` **tidak** disertakan — yang ada hanya `.env.example` berisi placeholder.

| Nama | Default | Dipakai |
|---|---|---|
| `NINE_ROUTER_KEY` | *(kosong)* | **Wajib** untuk fitur AI. Tanpa ini `ai.php` menjawab `503`. |
| `AI_BASE_URL` | `https://rz3qanw.abc-tunnel.us/v1` | Endpoint OpenAI-compatible. |
| `AI_MODEL` | `Free-LLM-AI` | Model utama. |
| `AI_FALLBACK_MODEL` | `top-tier` | Dicoba bila model utama gagal atau menjawab loop penolakan. |
| `AI_TIMEOUT` | `120` | Detik. |

`api/config.php` membaca `.env` di root aplikasi sekali per request; `getenv()` dari plist/env Apache menang lebih dulu, jadi `.env` hanyalah cara termudah untuk XAMPP tanpa sudo. `.env` **tidak** disertakan — hanya `.env.example`. Akses web ke `.env`, `*.sql`, `*.sh`, `*.md`, `*.txt` diblokir `.htaccess` root (sudah diuji: `403`).

### 2.3 Konfigurasi database

`api/config.php` memakai konstanta, bukan `.env`:

```php
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;   // 3307 bila instance di luar XAMPP
const DB_NAME = 'smartstudy';
const DB_USER = 'root';
const DB_PASS = '';
```

Zona waktu dipaksa `Asia/Jakarta` di file yang sama. **Harus** cocok dengan zona MySQL (`SYSTEM`), kalau tidak, batas minggu berbeda antara PHP dan cron selama Senin 00:00–07:00 WIB.

### 2.4 Hak akses

Tanpa sudo, aplikasi hanya bisa dipasang di `htdocs` milik user sendiri. Kebutuhan minimum: tulis ke folder proyek, baca `cron_weekly_snapshot.sh`, dan akses `127.0.0.1:3306`.

---

## 3. Pemasangan

```bash
# 1. taruh folder
cp -R SmartStudy_Lengkap "/Applications/XAMPP/xamppfiles/htdocs/smartstudy"

# 2. skema (urutannya penting: dasar -> dosen -> mingguan)
M=/Applications/XAMPP/xamppfiles/bin/mariadb
$M -h127.0.0.1 -P3306 -uroot < database.sql
$M -h127.0.0.1 -P3306 -uroot smartstudy < database_dosen.sql
$M -h127.0.0.1 -P3306 -uroot smartstudy < database_weekly.sql

# 3. kredensial AI
cp .env.example .env && $EDITOR .env   # isi NINE_ROUTER_KEY; jangan di-commit

# 4. hidupkan Apache + MariaDB dari XAMPP, lalu buka
#    http://127.0.0.1/smartstudy/
```

`database_dosen.sql` berisi `ALTER TABLE users ADD COLUMN role`. Jalankan **sekali**; menjalankannya lagi gagal `Duplicate column name`.

### Impor dataset (opsional)

```bash
cd python_dataset
python3 -m pip install -r requirements.txt
python3 olah_dataset.py        # data/*.csv -> output/student_performance_clean.csv
```

Lalu unggah `output/student_performance_clean.csv` lewat halaman Dataset Mahasiswa. Atau langsung:

```bash
$M -h127.0.0.1 -P3306 -uroot smartstudy \
  --local-infile=1 -e "LOAD DATA LOCAL INFILE '.../student_performance_clean.csv'
  INTO TABLE student_performance_dataset FIELDS TERMINATED BY ',' IGNORE 1 LINES"
```

---

## 4. Struktur berkas

```
smartstudy/
├── index.html               # semua view (dashboard..settings) dalam satu file
├── style.css                # 45 KB, tema ungu
├── script.js                # fetch API, auth, coach, kuis, grafik mingguan
├── dataset-search.js        # pencarian nilai terpisah agar form tidak submit
├── api/
│   ├── index.php            # 17 action CRUD + dosen + mingguan
│   ├── ai.php               # chat, kuis, simpan kuis (OpenAI-compatible)
│   ├── config.php           # koneksi PDO + zona waktu + pembaca .env
│   └── .htaccess            # blokir .env & *.local.php
├── database.sql             # users, courses, tasks, study_sessions,
│                            # study_plans, quiz_results, user_preferences,
│                            # audit_logs, student_performance_dataset
├── database_dosen.sql       # role, classes, enrollments + indeks tambahan
├── database_weekly.sql      # weekly_reports
├── cron_weekly_snapshot.sh  # wrapper launchd (meneruskan exit code)
├── cron_weekly_snapshot.sql # agregasi minggu berjalan untuk semua kelas
├── .env.example             # template kredensial AI (salin ke .env)
├── .htaccess                # blokir .env, *.sql, *.sh, *.md, *.txt dari web
├── tests/weekly.sh          # 15 pemeriksaan, mandiri (daftar akun sendiri)
└── python_dataset/          # pembersihan CSV (pandas) + data + output
```

`study_plans` ada di skema dan ikut dihapus oleh `delete-my-data`, tetapi belum punya endpoint. Halaman Rencana Belajar memakai `tasks`, bukan `study_plans`.

---

## 5. API

Semua respons JSON `{"ok":true|false, ...}`. Error memakai `message` berbahasa Indonesia dan status HTTP yang sesuai.

| Status | Arti |
|---|---|
| `401` | Belum login (`Silakan masuk terlebih dahulu.`) |
| `403` | Bukan dosen (`Halaman ini hanya untuk dosen.`) |
| `404` | Kelas/tugas/endpoint tidak ada atau bukan milik user |
| `409` | Email sudah terdaftar |
| `413` | CSV > 15 MB |
| `422` | Input tidak valid |
| `503` | `NINE_ROUTER_KEY` belum diatur (khusus AI) |

Semua action selain `auth`, `me`, `logout` memerlukan sesi. Semua action dosen memeriksa `classes.dosen_id = user_id` — dosen lain mendapat `404`, bukan `403`, supaya keberadaan kelas tidak bocor.

Contoh:

```bash
B=http://127.0.0.1:8080/api/index.php

# daftar + simpan cookie
curl -s -c dj.txt -H 'Content-Type: application/json' \
  -d '{"mode":"register","name":"Dosen A","email":"a@kampus.ac.id","password":"rahasia123","role":"dosen"}' \
  "$B?action=auth"

# kelas -> snapshot minggu berjalan -> riwayat
curl -s -b dj.txt -H 'Content-Type: application/json' -d '{"name":"Basis Data — Kelas B","term":"2026/2027 Ganjil"}' "$B?action=dosen-class-create"
curl -s -b dj.txt -H 'Content-Type: application/json' -d '{"class_id":1}' "$B?action=dosen-weekly-snapshot"
curl -s -b dj.txt "$B?action=dosen-weekly-history&class_id=1"
```

### Bentuk payload snapshot

```json
{
  "total": 12, "active": 9, "at_risk": 3, "total_hours": 47.5,
  "avg_quiz": 72.4, "overdue": 5,
  "students": [{"id":8,"name":"...","hours":3.5,"sessions":2,
                "quiz_avg":80.0,"overdue":0,"risk":false}],
  "source": "launchd"
}
```

`source` hanya diisi cron. `students` hanya diisi PHP (cron menulis agregat saja), jadi baris lama yang dibuat cron tidak punya daftar per mahasiswa sampai dashboard dibuka lagi.

---

## 6. Cron mingguan (launchd)

| Komponen | Path |
|---|---|
| Job | `~/Library/LaunchAgents/ai.smartstudy.weekly.plist` (Senin 01:00, `RunAtLoad=false`) |
| Wrapper | `cron_weekly_snapshot.sh` → `mariadb < cron_weekly_snapshot.sql` |
| Log | `/tmp/smartstudy_weekly.log` (stdout/stderr terpisah di `/tmp/smartstudy_weekly.{out,err}`) |

```bash
launchctl load ~/Library/LaunchAgents/ai.smartstudy.weekly.plist
launchctl kickstart -k gui/$(id -u)/ai.smartstudy.weekly
tail -3 /tmp/smartstudy_weekly.log     # ... weekly snapshot exit=0
launchctl unload ~/Library/LaunchAgents/ai.smartstudy.weekly.plist
```

SQL menulis **satu baris untuk setiap kelas**, termasuk kelas tanpa mahasiswa (`total: 0`), memakai `LEFT JOIN classes` supaya paritas dengan PHP. Idempoten lewat `UNIQUE KEY uq_class_week` + `ON DUPLICATE KEY UPDATE`.

Batasan yang disengaja:

- **Hanya minggu berjalan.** Minggu yang sudah lewat dibekukan; koreksi data lama tidak memperbarui snapshot lama. Sengaja, agar riwayat tidak berubah isi setiap minggu.
- **`avg_quiz` kumulatif**, bukan per minggu — sama dengan dashboard.
- **Satu zona waktu** (WIB). Server pindah zona → ubah `config.php` *dan* `my.cnf` bersamaan.
- **`total_hours`** dibulatkan per mahasiswa lalu dijumlahkan, sama seperti PHP; angka bisa beda tipis dengan `SUM` mentah.
- Cron **tidak** memakai HTTP/token, jadi logika agregasi ada dua tempat (SQL dan `snapshotClass()`). Keduanya dijaga oleh tes paritas.

---

## 7. Tes

```bash
sh tests/weekly.sh
```

Mandiri: mendaftarkan `uji-dosen-<ts>@ss.test` dan `uji-mahasiswa-<ts>@ss.test`, membuat kelas uji, menjalankan 15 pemeriksaan, lalu menghapus semua jejaknya lewat `trap EXIT` — termasuk saat gagal di tengah. Data asli tidak tersentuh.

| # | Yang diperiksa |
|---|---|
| 1 | `weekStart('2026-11-25')` = `2026-11-23` |
| 2 | Zona PHP = `WIB` |
| 3 | Snapshot dua kali tetap 1 baris (idempoten) |
| 4–6 | `week` salah format, tanggal mustahil, dan minggu depan ditolak `422` |
| 7–9 | Mahasiswa ditolak di ketiga action weekly |
| 10 | Paritas PHP vs SQL: `total/active/at_risk/total_hours/avg_quiz` |
| 11 | Kelas kosong tetap dapat baris dari cron |
| 12 | Exit code `1` diteruskan saat DB tak terjangkau |

Butuh app hidup di `:8080` dan MariaDB di `:3306`. Skrip memakai path absolut XAMPP; di luar macOS ubah `M`, `PHP`, dan `D` di bagian atas.

---

## 8. Keamanan

- Sandi: `password_hash(PASSWORD_DEFAULT)`, `password_verify`. Tidak ada plaintext.
- SQL: seluruh input user lewat prepared statement. Tidak ada string interpolation ke query.
- Sesi: `httponly`, `SameSite=Lax`, `secure` otomatis saat HTTPS, ID di-regenerate saat login, dihancurkan saat logout.
- Otorisasi per baris: `tasks`/`checkins`/`task-status` selalu `WHERE user_id = ?`; kelas selalu dicek `dosen_id`.
- `.htaccess` root menolak `.env`, `*.sql`, `*.sh`, `*.md`, `*.txt`; `api/.htaccess` menolak `*.local.php` dan mematikan listing direktori. Diverifikasi: `403` untuk `.env` dan `database.sql`, `200` untuk `index.html`.
- Audit: `audit_logs` mencatat register, login, logout, create task/checkin, import dataset, create/enroll class, snapshot, hapus data.
- **Batas yang diketahui**: endpoint dosen terbuka untuk semua akun `role='dosen'` yang mendaftar sendiri — tidak ada verifikasi NIDN/domain kampus. Untuk produksi, batasi pendaftaran dosen atau tambahkan allowlist domain.

---

## 9. Troubleshooting

| Gejala | Penyebab / obat |
|---|---|
| `Terjadi kesalahan server. Periksa konfigurasi database.` | `api/config.php` salah host/port/kredensial, atau skema belum dijalankan. Cek `tail /Applications/XAMPP/xamppfiles/logs/error_log`. |
| Fitur AI `503` | `NINE_ROUTER_KEY` tidak terbaca proses Apache. Set di plist/env Apache, restart. |
| AI `400/401/403` | Key atau nama model ditolak router. Cek `README_9ROUTER.md` untuk daftar model. |
| `weekly snapshot exit=1` di log | `mariadb` gagal konek. Skrip sudah meneruskan exit code; baca baris di atasnya untuk pesan MySQL. |
| Batas minggu beda antara dashboard dan cron | Zona PHP ≠ zona MySQL. Samakan `Asia/Jakarta` di keduanya. |
| `Duplicate column name 'role'` | `database_dosen.sql` dijalankan dua kali. Lewati. |
| Kelas baru tidak muncul di grafik | Belum ada snapshot. Tekan tombol snapshot atau tunggu cron Senin, lalu muat ulang. |
| `mariadb` CLI: `Can't connect ... (2)` | Bawaan XAMPP memakai socket yang salah untuk user shell. Selalu tambahkan `-h127.0.0.1 -P3306`. |

---

## 10. Dokumen lain

| Berkas | Isi |
|---|---|
| `README_LENGKAP.txt` | Instalasi XAMPP + aktivasi 9Router dalam teks polos. |
| `README_9ROUTER.md` | Konfigurasi AI: key, model, fallback, cek endpoint. |
| `README_DATABASE.md` | Skema dan relasi. |
| `python_dataset/README.txt` | Kolom CSV dan cara menjalankan pembersihan. |

Bentuk request/response `api/ai.php` ada di §5 di atas. Jalur AI hanya 9Router — tidak ada Gemini/OpenAI lokal.
