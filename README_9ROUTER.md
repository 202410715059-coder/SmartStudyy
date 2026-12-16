# SmartStudy — AI lewat tunnel OpenAI-compatible

`api/ai.php` memanggil `POST https://rz3qanw.abc-tunnel.us/v1/chat/completions`. Ini satu-satunya jalur AI — tidak ada Gemini atau OpenAI lokal.

## Konfigurasi
Dua cara, urutan prioritas: environment proses → `.env` di root aplikasi.

**Cara termudah: `.env`** (dibaca `api/config.php` sekali per request)
```bash
cp .env.example .env
$EDITOR .env        # isi NINE_ROUTER_KEY
```
`.env` ditolak web oleh `.htaccess` root dan `api/.htaccess`.

**Cara alternatif: environment proses Apache** — dipakai bila `.env` tidak boleh ada di disk; `getenv()` menang atas `.env`.

- `NINE_ROUTER_KEY` - wajib (nama tidak boleh diawali angka; `9ROUTER_API_KEY` gagal di shell)
- `AI_MODEL` - opsional, default `Free-LLM-AI`
- `AI_FALLBACK_MODEL` - opsional, default `top-tier`; dipakai sekali ulang bila model utama mengembalikan jawaban kosong/loop penolakan
- `AI_BASE_URL` - opsional, untuk pindah endpoint

Endpoint ini adalah dashboard 9Router yang di-expose lewat tunnel publik. Salinan key dari
instance LAN `192.168.x.x:20128` tidak berlaku di sini: butuh deployment key global yang dibuat
di dashboard 9Router lewat tunnel tersebut.

## Cek endpoint
```bash
curl -s https://rz3qanw.abc-tunnel.us/v1/models -H "Authorization: Bearer $KEY" | head -c 300
```
- `200` + daftar model = key benar.
- `401 {"error":"API key required for remote API access"}` = key tidak ada/ditolak.

## Catatan
- `stream:false` + header `Accept: application/json` WAJIB. Tanpa itu 9Router menjawab dengan
  `content-type: text/event-stream` dan body JSON-nya ditempel `data: [DONE]` di akhir, sehingga
  `json_decode()` gagal (`Extra data: line 1 column N`).
- Apache/XAMPP harus bisa keluar ke HTTPS internet.
- Jika router menolak `response_format=json_object`, kuis tetap jalan karena prompt sudah meminta JSON.

## Menjalankan di XAMPP (tanpa sudo)

GUI `/Applications/XAMPP/manager-osx` tidak bisa dipakai karena `var/mysql` milik user `_mysql`
dan `htdocs` milik `root:admin`, sedangkan akun ini tanpa sudo. Jalankan komponen XAMPP langsung
dengan datadir + log di `/tmp`:

```bash
# 1) MariaDB XAMPP di port 3306, datadir baru
mkdir -p /tmp/xmy
printf '[mysqld]\ndatadir=/tmp/xmy/data\nsocket=/tmp/xmy/mysqld.sock\nport=3306\nbind-address=127.0.0.1\nuser=%s\n' "$USER" > /tmp/xmy.cnf
/Applications/XAMPP/xamppfiles/bin/mariadb-install-db --defaults-file=/tmp/xmy.cnf \
  --auth-root-authentication-method=normal --basedir=/Applications/XAMPP/xamppfiles
/Applications/XAMPP/xamppfiles/sbin/mariadbd --defaults-file=/tmp/xmy.cnf &

# 2) impor database
/Applications/XAMPP/xamppfiles/bin/mariadb -h127.0.0.1 -P3306 -uroot -e 'CREATE DATABASE smartstudy CHARACTER SET utf8mb4'
/Applications/XAMPP/xamppfiles/bin/mariadb -h127.0.0.1 -P3306 -uroot smartstudy < database.sql
```

Apache XAMPP pakai config terpisah (DocumentRoot langsung ke folder aplikasi, port 8080):

```
ServerRoot "/Applications/XAMPP/xamppfiles"
Listen 8080
User <nama-user>          # jangan root/_mysql
Group staff
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule unixd_module      modules/mod_unixd.so
LoadModule dir_module        modules/mod_dir.so
LoadModule mime_module       modules/mod_mime.so
LoadModule log_config_module modules/mod_log_config.so
LoadModule alias_module      modules/mod_alias.so
LoadModule php_module        modules/libphp.so
ErrorLog /tmp/xampp-test/error_log
DocumentRoot "/Applications/XAMPP/xamppfiles/htdocs/HBDJaxxe/smartstudy"
<Directory "/Applications/XAMPP/xamppfiles/htdocs/HBDJaxxe/smartstudy"> Options Indexes FollowSymLinks
  AllowOverride All
  Require all granted
</Directory>
DirectoryIndex index.html index.php
AddType application/x-httpd-php .php
```

```bash
cd /Applications/XAMPP/xamppfiles
# tanpa .env: bin/httpd -f /tmp/xampp-test.conf -k start
# dengan .env: NINE_ROUTER_KEY=<key> AI_MODEL=<model> bin/httpd -f /tmp/xampp-test.conf -k start
# buka http://127.0.0.1:8080
```

Catatan: `httpd.conf` XAMPP memuat `modules/libphp.so` dari `etc/extra/httpd-xampp.conf`;
tanpa baris itu semua `.php` disajikan mentah. Env var di atas berlaku karena diwarisi proses httpd.


## Render jawaban

`api/ai.php` memanggil `plainMath()` yang meratakan LaTeX (`\frac{a}{b}` -> `a / b`, `\text{...}` -> teks, `$`/brace dibuang) sebelum jawaban dikirim ke frontend. `script.js` punya `smallMd()`: bubble chat menampilkan **tebal** dan baris baru, tanpa `innerHTML` untuk teks model. Jadi `$$...$$` tidak muncul mentah lagi.
