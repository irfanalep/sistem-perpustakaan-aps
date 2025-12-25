<?php
session_start();
require 'config.php'; // Pastikan jalur ke file config.php sudah benar

// --- Opsional: Periksa apakah pengguna adalah admin (SANGAT DISARANKAN) ---
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header("Location: login.php");
//     exit;
// }

// Hanya periksa apakah ada user_id di sesi (berarti sudah login)
if (!isset($_SESSION['user_id'])) {
    header("Location: katalog.php"); // Arahkan ke halaman login jika belum diautentikasi
    exit;
}

$pinjam_id = $_GET['id'] ?? 0;

if (!$pinjam_id) {
    header("Location: katalog.php?status=error&message=ID peminjaman tidak valid untuk dihapus.");
    exit;
}

try {
    // 1. Dapatkan informasi buku terkait peminjaman (jika perlu mengembalikan stok)
    // Skenario: Jika buku belum dikembalikan (status 'Dipinjam' atau 'Diproses'),
    // dan Anda menghapusnya, stoknya tidak akan kembali otomatis.
    // Jika Anda ingin stok dikembalikan saat dihapus dari 'Dipinjam', Anda perlu logika tambahan di sini.
    // Untuk saat ini, kita hanya menghapus entri.

    // PENTING: Pertimbangkan konsekuensi penghapusan permanen.
    // Jika statusnya 'Dipinjam', menghapus ini berarti buku "hilang" dari sistem
    // tanpa dikembalikan, dan stoknya tidak bertambah.
    // Jika statusnya 'Dikembalikan', menghapus ini berarti riwayat pengembalian hilang.

    $stmt_delete = $conn->prepare("DELETE FROM peminjaman WHERE pinjam_id = ?");
    $stmt_delete->execute([$pinjam_id]);

    if ($stmt_delete->rowCount() > 0) {
        header("Location: katalog.php?status=success&message=Data peminjaman berhasil dihapus.");
        exit;
    } else {
        header("Location: katalog.php?status=error&message=Gagal menghapus data peminjaman atau ID tidak ditemukan.");
        exit;
    }

} catch (PDOException $e) {
    // Log error untuk debugging
    error_log("Error deleting loan for pinjam_id " . $pinjam_id . ": " . $e->getMessage());
    header("Location: katalog.php?status=error&message=Terjadi kesalahan saat menghapus data peminjaman. Mohon coba lagi. (Detail: " . $e->getMessage() . ")");
    exit;
}
?>