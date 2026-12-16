SMARTSTUDY — PROJECT TERINTEGRASI PHP + MYSQL + PYTHON + 9ROUTER
==============================================================

AI memakai 9Router (endpoint OpenAI-compatible). Tidak ada jalur Gemini.
Panduan lengkap: README.md (utama) dan README_9ROUTER.md (konfigurasi AI).

STRUKTUR
- index.html, style.css, script.js, dataset-search.js: antarmuka aplikasi.
- api/index.php: autentikasi, tugas, check-in, dataset, kelas & laporan dosen.
- api/ai.php: chat, kuis, simpan kuis (9Router).
- api/config.php: koneksi MySQL + zona waktu + pembaca .env.
- database.sql, database_dosen.sql, database_weekly.sql: skema (jalankan berurutan).
- cron_weekly_snapshot.sh / .sql: snapshot mingguan (launchd).
- tests/weekly.sh: 15 pemeriksaan laporan mingguan.
- python_dataset/olah_dataset.py: pembersihan dan ringkasan dataset dengan pandas.
- python_dataset/data/: tempat CSV asli Kaggle.
- python_dataset/output/: hasil CSV bersih dan ringkasan JSON.

MENJALANKAN DI XAMPP (macOS)
1. Salin folder ini ke /Applications/XAMPP/xamppfiles/htdocs/NAMA_FOLDER
2. Nyalakan Apache dan MySQL dari XAMPP.
3. Jalankan skema berurutan:
     M=/Applications/XAMPP/xamppfiles/bin/mariadb
     $M -h127.0.0.1 -P3306 -uroot < database.sql
     $M -h127.0.0.1 -P3306 -uroot smartstudy < database_dosen.sql
     $M -h127.0.0.1 -P3306 -uroot smartstudy < database_weekly.sql
   (database_dosen.sql hanya sekali; menjalankan ulang gagal Duplicate column name)
4. Periksa api/config.php. Default XAMPP: host 127.0.0.1, port 3306, user root, password kosong.
5. Buka http://localhost/NAMA_FOLDER/
6. Daftar akun baru, lalu login.

MENGAKTIFKAN AI (9ROUTER)
1. Salin .env.example menjadi .env di root aplikasi.
2. Isi NINE_ROUTER_KEY dengan key dari dashboard 9Router lewat tunnel.
3. Opsional: AI_BASE_URL, AI_MODEL, AI_FALLBACK_MODEL, AI_TIMEOUT.
4. Pastikan ekstensi curl aktif di php.ini (extension=curl), lalu restart Apache.
5. Jangan menaruh key di JavaScript atau membagikan .env.
   .env, *.sql, *.sh, *.md, *.txt ditolak web oleh .htaccess root.
6. Uji: curl -s -b cookie.txt -X POST -d '{"mode":"chat","message":"hai"}' \
        http://127.0.0.1/NAMA_FOLDER/api/ai.php

PENGOLAHAN DATASET PYTHON
1. Letakkan student_performance_dataset.csv di python_dataset/data/
2. Buka terminal pada folder python_dataset.
3. Jalankan:
   python3 -m pip install -r requirements.txt
   python3 olah_dataset.py
4. Hasilnya ada di python_dataset/output/student_performance_clean.csv
5. Login SmartStudy, buka menu Dataset Mahasiswa.
6. Pilih CSV bersih tadi lalu klik Import ke Database.
7. Ringkasan jumlah data, rata-rata nilai, waktu belajar, kehadiran, dan distribusi nilai akan tampil.

FITUR TERHUBUNG
- Daftar, login, logout dan sesi PHP.
- Manajemen tugas dan status tugas.
- Check-in sesi belajar.
- Chat AI dan pembuatan kuis 5 soal lewat 9Router.
- Penyimpanan hasil kuis ke MySQL.
- Import dataset hasil Python ke MySQL dan ringkasan statistik dataset.
- Kelas dosen: buat kelas, daftarkan mahasiswa, dashboard 14 hari.
- Laporan mingguan: snapshot tombol + cron launchd Senin 01:00 + grafik tren.

CATATAN
- CSV asli tidak wajib; contohnya sudah ada di python_dataset/data/.
- Python tidak menjalankan server terpisah; Python hanya mengolah CSV. PHP tetap backend utama.
- Halaman Mata Kuliah masih statis (belum ada CRUD); tabel study_plans ada di skema tetapi belum punya endpoint.
- Untuk pemakaian publik: HTTPS, kredensial database khusus, batasi pendaftaran role dosen, dan jangan pakai konfigurasi default XAMPP.
