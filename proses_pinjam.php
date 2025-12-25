<?php
session_start();
require 'config.php';

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    die("Anda belum login.");
}

$user_id = $_SESSION['user_id'];
$lokasi = $_POST['lokasi'] ?? null;

// Cek validitas data
if (!$lokasi || empty($_SESSION['keranjang'])) {
    die("Data tidak lengkap.");
}

try {
    $conn->beginTransaction();

    foreach ($_SESSION['keranjang'] as $buku) {
        $book_id = $buku['book_id'];

        // Tanggal pinjam & kembali (14 hari)
        $tanggal_pinjam = date('Y-m-d');
        $tanggal_kembali = date('Y-m-d', strtotime('+14 days'));

        // Masukkan ke tabel peminjaman dengan status 'Diproses'
        $stmt = $conn->prepare("INSERT INTO peminjaman 
            (user_id, buku_id, tanggal_pinjam, tanggal_kembali, tempat_pengambilan, status)
            VALUES (?, ?, ?, ?, ?, 'Diproses')");
        $stmt->execute([$user_id, $book_id, $tanggal_pinjam, $tanggal_kembali, $lokasi]);

        // Kurangi stok sementara jika stok > 0
        $update = $conn->prepare("UPDATE books SET stok = stok - 1 WHERE book_id = ? AND stok > 0");
        $update->execute([$book_id]);
    }

    $conn->commit();

    // Kosongkan keranjang
    unset($_SESSION['keranjang']);

    header("Location: peminjaman.php?success=1");
    exit;
} catch (PDOException $e) {
    $conn->rollBack();
    die("Terjadi kesalahan: " . $e->getMessage());
}
?>
