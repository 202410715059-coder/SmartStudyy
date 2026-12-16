<?php
require_once __DIR__ . '/config.php';

try {
    db();
    echo "KONEKSI DATABASE BERHASIL!";
} catch (Throwable $e) {
    echo "KONEKSI GAGAL: " . $e->getMessage();
}