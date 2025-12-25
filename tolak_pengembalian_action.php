<?php
require 'config.php';

if (!isset($_GET['id'])) {
    die("ID pengembalian tidak ditemukan.");
}

$pinjam_id = $_GET['id'] ?? 0;

if (!$pinjam_id) {
    header("Location: katalog.php?status=error&message=ID peminjaman tidak valid untuk ditolak.");
    exit;
}

try {
    // Memulai transaksi
    $conn->beginTransaction();

    // Update status peminjaman menjadi 'Dipinjam'
    // Ini hanya akan berlaku jika status saat ini adalah 'Diproses_pengembalian'
    $stmt_tolak_pengembalian = $conn->prepare("UPDATE peminjaman SET status = 'Ditolak' WHERE pinjam_id = ? AND status = 'Diproses_pengembalian'");
    $stmt_tolak_pengembalian->execute([$pinjam_id]);

    if ($stmt_tolak_pengembalian->rowCount() > 0) {
        // Commit transaksi jika berhasil
        $conn->commit();
        header("Location: katalog.php?status=success&message=Pengajuan pengembalian berhasil ditolak. Buku dikembalikan ke database Sistem Perpustakaan.");
        exit;
    } else {
        // Rollback jika tidak ada baris yang terpengaruh (misalnya, ID tidak ditemukan atau status sudah berubah)
        $conn->rollBack();
        header("Location: katalog.php?status=error&message=Gagal menolak pengajuan pengembalian. Mungkin status buku sudah berubah.");
        exit;
    }

} catch (PDOException $e) {
    // Rollback transaksi jika terjadi error
    $conn->rollBack();
    // Log error untuk debugging (penting!)
    error_log("Error rejecting return for pinjam_id " . $pinjam_id . ": " . $e->getMessage());
    header("Location: katalog.php?status=error&message=Terjadi kesalahan saat menolak pengajuan pengembalian. Mohon coba lagi. (Detail: " . $e->getMessage() . ")");
    exit;
}
?>
