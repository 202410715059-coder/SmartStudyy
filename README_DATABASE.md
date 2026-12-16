# SmartStudy — Database & Backend (PHP + MySQL)

Paket ini menambahkan database MySQL dan API PHP ke UI SmartStudy. Autentikasi, daftar tugas, status tugas, dan check-in sesi tersimpan di server/database, bukan hanya di browser.

## Teknologi
- PHP 8.1+ dengan PDO
- MySQL 8+ atau MariaDB (XAMPP)
- HTML, CSS, JavaScript yang sudah ada

## Cara menjalankan menggunakan XAMPP
1. Salin folder `smartstudy_ui` ke `C:\xampp\htdocs\smartstudy_ui`.
2. Buka XAMPP Control Panel, lalu nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih tab **Import**, pilih file `database.sql` dari folder `smartstudy_ui`, lalu tekan **Import/Go**. File SQL membuat database `smartstudy` beserta tabelnya.
5. Buka `api/config.php`. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` jika konfigurasi MySQL kamu berbeda. Konfigurasi XAMPP standar biasanya `root` tanpa password.
6. Buka `http://localhost/smartstudy_ui/` — jangan membuka `index.html` dengan klik dua kali karena PHP API membutuhkan Apache.
7. Pilih **Daftar sekarang**, buat akun dengan email dan kata sandi minimal 8 karakter. Setelah berhasil, kamu akan masuk ke dashboard.

## Tabel yang tersedia
- `users`: akun mahasiswa, email unik, hash kata sandi.
- `courses`: mata kuliah milik pengguna.
- `tasks`: tugas, mata kuliah, tenggat, tingkat kesulitan, prioritas, status.
- `study_sessions`: durasi, fokus, hasil belajar, kendala, waktu check-in.
- `study_plans`: jadwal belajar manual/adaptif.
- `quiz_results`: hasil kuis.
- `user_preferences`: preferensi waktu, durasi sesi, target mingguan, privasi analitik.
- `audit_logs`: catatan tindakan penting.

## Keamanan dan batasan
- Kata sandi disimpan dengan `password_hash()` dan diverifikasi dengan `password_verify()`; kata sandi asli tidak disimpan.
- Query database menggunakan prepared statements PDO.
- Setiap tugas/check-in dibatasi berdasarkan ID pengguna yang sedang login.
- Gunakan HTTPS dan password MySQL yang kuat saat deploy ke hosting; jangan memakai konfigurasi lokal XAMPP untuk server publik.
- Dashboard masih memiliki beberapa angka/grafik ilustrasi prototipe. Backend yang terhubung saat ini mencakup login/daftar, tugas, status tugas, dan check-in. Fitur Planner, coaching/kuis, dan beberapa preferensi masih berupa prototipe UI.

## Troubleshooting
- **Terjadi kesalahan server**: cek Apache/PHP error log dan pastikan nama database serta kredensial di `api/config.php` benar.
- **404 untuk API**: pastikan folder berada di `htdocs/smartstudy_ui` dan buka lewat `http://localhost/smartstudy_ui/`.
- **Tidak bisa konek MySQL**: nyalakan MySQL dari XAMPP dan pastikan database `smartstudy` sudah diimpor.
