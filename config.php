<?php
// ponytail: satu zona (WIB) untuk PHP & MySQL. Kalau server pindah zona, ubah di sini + my.cnf.
date_default_timezone_set('Asia/Jakarta');
// ponytail: .env hanya dibaca bila ada (getenv menang, cocok untuk plist Apache tanpa sudo). File tidak ada -> default XAMPP.
if (is_file(__DIR__ . '/../.env')) {
    foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k); $v = trim($v);
        if ($k !== '' && getenv($k) === false) putenv("$k=$v");
    }
}
// Edit sesuai konfigurasi MySQL lokal (XAMPP default: 127.0.0.1:3306, root tanpa password).
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306; // ubah ke 3307 bila memakai instance di luar XAMPP
const DB_NAME = 'smartstudy';
const DB_USER = 'root';
const DB_PASS = '';
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
