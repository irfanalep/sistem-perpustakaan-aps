<?php
session_start();
require 'config.php'; // Pastikan file config.php sudah benar

$user_id = $_SESSION['user_id'] ?? 0;
$peminjaman_id = $_GET['id'] ?? 0;

if (!$user_id || !$peminjaman_id) {
    // Redirect ke halaman peminjaman dengan pesan error jika akses tidak valid
    header("Location: peminjaman.php?error=invalid_access");
    exit;
}

try {
    // Pertama, ambil detail peminjaman untuk memeriksa tanggal kembali dan status
    $stmt_check = $conn->prepare("SELECT tanggal_kembali FROM peminjaman WHERE pinjam_id = ? AND user_id = ? AND status = 'Dipinjam'");
    $stmt_check->execute([$peminjaman_id, $user_id]);
    $peminjaman_data = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if ($peminjaman_data) {
        $tanggal_kembali_str = $peminjaman_data['tanggal_kembali'];
        $tanggal_kembali = new DateTime($tanggal_kembali_str);
        $tanggal_sekarang = new DateTime();

        // Hitung selisih hari
        $interval = $tanggal_sekarang->diff($tanggal_kembali);
        $sisa_hari = (int)$interval->format('%R%a'); // %R untuk tanda (+/-), %a untuk total hari

        $new_status = 'Diproses_pengembalian'; // Status default

        // Jika sisa hari kurang dari 0 (sudah lewat tanggal kembali)
        if ($sisa_hari <= 0) {
            $new_status = 'Terlambat';
        }

        // Perbarui status peminjaman
        $stmt_update = $conn->prepare("UPDATE peminjaman
                                        SET status = ?
                                        WHERE pinjam_id = ? AND user_id = ? AND status = 'Dipinjam'");
        $stmt_update->execute([$new_status, $peminjaman_id, $user_id]);

        // Periksa apakah ada baris yang terpengaruh (artinya update berhasil)
        if ($stmt_update->rowCount() > 0) {
            header("Location: peminjaman.php?return=success&status=" . $new_status);
        } else {
            // Jika tidak ada baris yang terpengaruh, mungkin status buku bukan 'Dipinjam'
            // atau peminjaman_id/user_id tidak cocok
            header("Location: peminjaman.php?return=failed&reason=not_borrowed");
        }
    } else {
        // Peminjaman tidak ditemukan atau tidak dalam status 'Dipinjam'
        header("Location: peminjaman.php?return=failed&reason=not_found_or_not_borrowed");
    }
    exit;

} catch (PDOException $e) {
    // Tangani error database
    error_log("Error updating loan status: " . $e->getMessage()); // Log error untuk debugging
    header("Location: peminjaman.php?error=db_error");
    exit;
}
?>