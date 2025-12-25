<?php
require 'config.php';

if (!isset($_GET['id'])) {
    die("ID peminjaman tidak ditemukan.");
}

$pinjam_id = $_GET['id'];

try {
    $stmt = $conn->prepare("UPDATE peminjaman SET status = 'Dipinjam' WHERE pinjam_id = ?");
    $stmt->execute([$pinjam_id]);

    header("Location: katalog.php?success=setujui");
    exit;
} catch (PDOException $e) {
    die("Gagal menyetujui peminjaman: " . $e->getMessage());
}
?>
