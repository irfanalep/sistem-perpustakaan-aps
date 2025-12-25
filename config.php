<?php
$host = 'localhost';        // Ganti jika menggunakan hosting atau server lain
$dbname = 'perpustakaan_daffa'; // Sesuaikan dengan nama database kamu
$username = 'root';         // Ganti jika username database berbeda
$password = '';             // Ganti jika ada password database

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Set error mode agar bisa menampilkan exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

date_default_timezone_set('Asia/Jakarta');
