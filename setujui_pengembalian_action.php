<?php
session_start();
require 'config.php'; // Pastikan file config.php sudah benar

// Pastikan PDO Error Mode diatur untuk menampilkan exceptions
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Pastikan hanya admin yang bisa mengakses halaman ini
if (!isset($_SESSION['user_id'])) {
    // Tampilkan pesan error langsung di halaman ini
    echo "<!DOCTYPE html><html><head><title>Akses Ditolak</title></head><body>";
    echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
    echo "Akses tidak diizinkan. Silakan login sebagai admin.";
    echo "</div>";
    echo "<p><a href='login.php'>Kembali ke Halaman Login</a></p>";
    echo "</body></html>";
    exit;
}

$pinjam_id = $_GET['id'] ?? 0;

if (!$pinjam_id) {
    // Tampilkan pesan error langsung di halaman ini
    echo "<!DOCTYPE html><html><head><title>ID Tidak Valid</title></head><body>";
    echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
    echo "ID peminjaman tidak valid.";
    echo "</div>";
    echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>";
    echo "</body></html>";
    exit;
}

try {
    $conn->beginTransaction();

    // 1. Ambil book_id dan status peminjaman saat ini
    $stmt_get_book_id = $conn->prepare("SELECT buku_id, status FROM peminjaman WHERE pinjam_id = ? AND (status = 'Diproses_pengembalian' OR status = 'Terlambat')");
    $stmt_get_book_id->execute([$pinjam_id]);
    $peminjaman = $stmt_get_book_id->fetch(PDO::FETCH_ASSOC);

    if (!$peminjaman) {
        $conn->rollBack();
        echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
        echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
        echo "Peminjaman tidak ditemukan atau tidak dalam status yang dapat disetujui untuk pengembalian.";
        echo "</div>";
        echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>";
        echo "</body></html>";
        exit;
    }

    $book_id = $peminjaman['buku_id'];
    $current_status = $peminjaman['status']; // Ambil status saat ini untuk pesan sukses

    // 2. Update status peminjaman menjadi 'Dikembalikan' dan set tanggal_dikembalikan_aktual ke tanggal hari ini
    $stmt_update_loan = $conn->prepare("UPDATE peminjaman SET status = 'Dikembalikan', tanggal_dikembalikan_aktual = CURDATE() WHERE pinjam_id = ? AND (status = 'Diproses_pengembalian' OR status = 'Terlambat')");
    $stmt_update_loan->execute([$pinjam_id]);

    if ($stmt_update_loan->rowCount() === 0) {
        $conn->rollBack();
        echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
        echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
        echo "Gagal memperbarui status peminjaman. Mungkin sudah Dikembalikan atau status lainnya.";
        echo "</div>";
        echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>";
        echo "</body></html>";
        exit;
    }

    // 3. Tambahkan kembali stok buku
    $stmt_update_stock = $conn->prepare("UPDATE books SET stok = stok + 1 WHERE book_id = ?");
    $stmt_update_stock->execute([$book_id]);

    if ($stmt_update_stock->rowCount() === 0) {
        $conn->rollBack();
        echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
        echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
        echo "Gagal memperbarui stok buku. Mungkin book_id tidak ditemukan.";
        echo "</div>";
        echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>";
        echo "</body></html>";
        exit;
    }

    $conn->commit();

    // Pesan sukses yang lebih informatif
    $success_message = "Pengembalian buku berhasil disetujui.";
    if ($current_status == 'Terlambat') {
        $success_message .= " Buku dikembalikan dengan status sebelumnya: **Terlambat**.";
    } else {
        $success_message .= " Buku dikembalikan tepat waktu.";
    }

    // Tampilkan pesan sukses langsung di halaman ini
    echo "<!DOCTYPE html><html><head><title>Sukses</title></head><body>";
    echo "<div style='color: green; padding: 20px; border: 1px solid green; margin: 20px;'>";
    echo $success_message;
    echo "</div>";
    echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>"; // Berikan opsi untuk kembali
    echo "</body></html>";
    exit;

} catch (PDOException $e) {
    $conn->rollBack();
    error_log("Error in setujui_pengembalian.php: " . $e->getMessage()); // Log error

    // Tampilkan pesan error PDO yang sebenarnya (untuk debugging) atau pesan umum
    echo "<!DOCTYPE html><html><head><title>Terjadi Kesalahan</title></head><body>";
    echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
    echo "Terjadi kesalahan database: " . $e->getMessage(); // Tampilkan detail error
    echo "</div>";
    echo "<p><a href='katalog.php'>Kembali ke Halaman Katalog</a></p>";
    echo "</body></html>";
    exit;
}
?>