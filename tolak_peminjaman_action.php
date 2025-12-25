<?php
require 'config.php';

if (!isset($_GET['id'])) {
    die("ID peminjaman tidak ditemukan.");
}

$pinjam_id = $_GET['id'];

try {
    // Ubah status jadi Ditolak
    $stmt = $conn->prepare("UPDATE peminjaman SET status = 'Ditolak' WHERE pinjam_id = ?");
    $stmt->execute([$pinjam_id]);

    // (Opsional) Tambahkan kembali stok bukunya karena peminjaman ditolak
    $getBook = $conn->prepare("SELECT buku_id FROM peminjaman WHERE pinjam_id = ?");
    $getBook->execute([$pinjam_id]);
    $buku = $getBook->fetch();

    if ($buku) {
        $updateStok = $conn->prepare("UPDATE books SET stok = stok + 1 WHERE book_id = ?");
        $updateStok->execute([$buku['buku_id']]);
    }

    header("Location: katalog.php?success=tolak");
    exit;
} catch (PDOException $e) {
    die("Gagal menolak peminjaman: " . $e->getMessage());
}
?>
