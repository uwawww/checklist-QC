<?php
// ================================================
// Konfigurasi koneksi database
// GANTI 4 nilai di bawah sesuai database di cPanel/hosting lo
// ================================================
$db_host = 'localhost';
$db_name = 'database_gweh';   // contoh: cpaneluser_checklist
$db_user = 'root';       // contoh: cpaneluser_admin
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Koneksi database gagal. Cek isian di config.php. Detail: ' . $e->getMessage());
}