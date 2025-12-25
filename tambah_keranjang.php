<?php
session_start();
require 'config.php';

if (!isset($_POST['book_id'])) {
    die("Permintaan tidak valid");
}

$book_id = (int)$_POST['book_id'];

// Ambil detail buku dari database
$stmt = $conn->prepare("SELECT * FROM books WHERE book_id = ?");
$stmt->execute([$book_id]);
$book = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$book) {
    die("Buku tidak ditemukan");
}

// Siapkan data keranjang
$buku_data = [
    'book_id' => $book['book_id'],
    'judul' => $book['judul'],
    'pengarang' => $book['penulis'],
    'cover_image' => $book['gambar_path'],
    'lokasi' => $book['lokasi_asal'] ?? 'Tidak Diketahui'
];

// Tambahkan ke session keranjang
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Hindari duplikasi buku
$already_in_cart = false;
foreach ($_SESSION['keranjang'] as $item) {
    if ($item['book_id'] == $book['book_id']) {
        $already_in_cart = true;
        break;
    }
}

if (!$already_in_cart) {
    $_SESSION['keranjang'][] = $buku_data;
}

header("Location: peminjaman.php");
exit;
?>
