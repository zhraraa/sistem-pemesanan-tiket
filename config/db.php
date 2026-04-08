<?php
$host = 'localhost';          // Server Laragon
$dbname = 'db_tiket_konser';  // Nama database di phpMyAdmin kamu
$user = 'root';               // Username bawaan Laragon
$pass = '';                   // Password bawaan Laragon (kosongkan)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>