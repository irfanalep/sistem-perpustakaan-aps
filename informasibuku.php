<?php
require 'config.php';

// Memulai session di awal file
session_start();

// Cek apakah pengguna sudah login
$isLoggedIn = isset($_SESSION['user_id']);

if (!isset($_GET['id'])) {
    echo "ID buku tidak ditemukan.";
    exit;
}

$book_id = $_GET['id'];

try {
    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        echo "Buku tidak ditemukan.";
        exit;
    }
} catch (PDOException $e) {
    echo "Terjadi kesalahan: " . $e->getMessage();
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Informasi Buku - <?= htmlspecialchars($book['judul']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous"/>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f5f6fa;
            color: #2f3640;
        }
        .sidebar {
            width: 220px;
            background-color: #3498db;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 20px;
            color: #fff;
        }
        .sidebar h2 {
            font-size: 20px;
            margin-bottom: 30px;
        }
        .sidebar a {
            display: block;
            color: #fff;
            text-decoration: none;
            margin: 15px 0;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
        }
        .sidebar a.active-link,
        .sidebar a:hover {
            background-color: #fff;
            color: #3498db;
        }
        /* Style untuk tombol login di sidebar */
        .sidebar .login-btn {
            display: block;
            background-color: #2ecc71; /* Warna hijau untuk tombol login */
            color: #fff;
            text-align: center;
            padding: 10px 12px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 20px;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .sidebar .login-btn:hover {
            background-color: #27ae60;
            color: #fff; /* Pastikan teks tetap putih saat hover */
        }
        .main-content { margin-left:240px;padding:30px; }
        .container { display:flex;flex-wrap:wrap;gap:30px; }
        .book-cover { flex:1;min-width:250px;max-width:350px; }
        .book-cover img { width:100%;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.1); }
        .book-info { flex:2; }
        .book-info h2 { margin-top:0; }
        .tag { display:inline-block;padding:5px 12px;background-color:#ffe6e6;color:#3498db;border-radius:15px;font-size:12px;margin-bottom:10px; }
        .info-table { border-collapse:collapse;width:100%;margin-top:15px; }
        .info-table td { padding:8px 12px;border-bottom:1px solid #ddd; }
        .info-table td:first-child { font-weight:bold;width:160px;color:#555; }
        .section { padding-top:30px; }
        .section h3 { margin-top:0;color:#3498db; }
        .availability { background-color:#dfffe3;border:1px solid #b2f2bb;padding:12px;border-radius:8px;margin-bottom:15px; }
        .availability p { margin:0;font-weight:bold;color:#2f3640; }
        
        /* Perubahan untuk tombol */
        .button-group {
            display: flex;
            flex-direction: column; /* Mengubah tata letak menjadi kolom */
            gap: 15px; /* Jarak antara tombol */
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            align-items: flex-start; /* Atur posisi tombol ke kiri */
        }

        .button-group button {
            padding: 12px 25px; /* Padding lebih besar untuk tombol */
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 15px; /* Ukuran font sedikit lebih besar */
            display: flex;
            align-items: center;
            gap: 8px; /* Jarak antara ikon dan teks */
        }

        .btn-fav {
            background-color: #e0e0e0;
            color: #2f3640;
        }
        .btn-fav:hover {
            background-color: #d1d1d1; /* Sedikit lebih gelap saat hover */
        }
        .btn-borrow {
            background-color: #005eff;
            color: #fff;
        }
        .btn-borrow:hover {
            background-color: #004ac9; /* Sedikit lebih gelap saat hover */
        }
        .btn-disabled {
            background-color: #cccccc;
            color: #666666;
            cursor: not-allowed;
        }
        .sidebar a i {
            margin-right: 8px; /* Memberi sedikit jarak antara ikon dan teks */
        }
        .warning-message {
            color: #e84118; /* Warna merah untuk peringatan */
            font-size: 14px;
            margin-top: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><img src="images/logo-putih.svg" width="25"> Perpustakaan Daffa</h2>
        <a href="home.php" class="active-link">
            <i class="fas fa-home"></i> Home
        </a>
        <?php if ($isLoggedIn): // Tampilkan menu ini jika user sudah login ?>
            <a href="peminjaman.php">
                <i class="fas fa-book-reader"></i> Peminjaman
            </a>
            <a href="akun.php">
                <i class="fas fa-user-circle"></i> Akun
            </a>
            <a href="bantuan.php">
                <i class="fas fa-question-circle"></i> Bantuan
            </a>
            <a href="keluar.php">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        <?php else: // Tampilkan tombol login jika user belum login ?>
            <a href="auth.php" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        <?php endif; ?>
    </div>
    <div class="main-content">
        <div class="container">
            <div class="book-cover">
            <img src="<?= htmlspecialchars($book['gambar_path']) ?>" alt="<?= htmlspecialchars($book['judul']); ?>" />
            </div>

            <div class="book-info">
                <h2><?= htmlspecialchars($book['judul']); ?></h2>
                <p><?= htmlspecialchars($book['penulis']); ?> (Penulis)</p>
                <span class="tag"><?= htmlspecialchars($book['kategori']); ?></span>

                <table class="info-table">
                    <tr><td>Penerbit</td><td><?= htmlspecialchars($book['penerbit']); ?></td></tr>
                    <tr><td>Bahasa</td><td><?= htmlspecialchars($book['bahasa']); ?></td></tr>
                </table>
            </div>
        </div>

        <div class="section">
            <h3>Tersedia di:</h3>
            <div class="availability">
                <p> Perpustakaan Daffa </p>
                <span>Dapat Dipinjam: <strong><?= htmlspecialchars($book['stok']); ?></strong></span>
            </div>
        </div>

        <div class="section">
            <h3>Deskripsi</h3>
            <p><?= htmlspecialchars($book['deskripsi']); ?></p>
        </div>

        <div class="button-group">
            <?php if ($isLoggedIn): // Tombol pinjam hanya aktif jika user sudah login ?>
                <?php if ($book['stok'] > 0): ?>
                    <form action="tambah_keranjang.php" method="POST">
                        <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                        <button class="btn-borrow" name="pinjam"><i class="fa-solid fa-plus"></i> Pinjam Buku Ini</button>
                    </form>
                <?php else: ?>
                    <button class="btn-disabled" disabled><i class="fa-solid fa-ban"></i> Stok Tidak Tersedia</button>
                <?php endif; ?>
            <?php else: // Jika user belum login ?>
                <button class="btn-disabled" disabled><i class="fa-solid fa-plus"></i> Pinjam Buku Ini</button>
                <p class="warning-message">Anda harus login untuk meminjam buku.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>