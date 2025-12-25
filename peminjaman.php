<?php
session_start();
require 'config.php';

$user_id = $_SESSION['user_id'] ?? 0;

// Ambil data keranjang (misal disimpan di session)
$keranjang = $_SESSION['keranjang'] ?? [];

// Ambil data peminjaman user
$stmt = $conn->prepare("SELECT p.*, b.judul, b.penulis, b.gambar_path, 
                        DATEDIFF(p.tanggal_kembali, CURDATE()) AS sisa_hari 
                        FROM peminjaman p
                        JOIN books b ON p.buku_id = b.book_id
                        WHERE p.user_id = ? AND p.status IN ('Diproses', 'Dipinjam', 'Diproses_pengembalian', 'Terlambat') ");

$stmt->execute([$user_id]);
$buku_dipinjam = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tampilkan pesan status berdasarkan parameter URL
        if (isset($_GET['return'])) {
            $status_return = $_GET['return'];
            $message = '';
            $alert_type = ''; // 'success', 'warning', 'danger'

            switch ($status_return) {
                case 'success':
                    $message = 'Dimas Ahmad Riyadi Ganteng Bang Pengajuan pengembalian buku berhasil diproses. Mohon tunggu konfirmasi dari admin.';
                    $alert_type = 'success';
                    break;
                case 'failed':
                    $reason = $_GET['reason'] ?? '';
                    if ($reason === 'not_borrowed') {
                        $message = 'Gagal mengajukan pengembalian. Buku mungkin belum dipinjam atau statusnya tidak valid.';
                    } else {
                        $message = 'Gagal mengajukan pengembalian buku. Silakan coba lagi.';
                    }
                    $alert_type = 'warning';
                    break;
                case 'invalid_access':
                    $message = 'Akses tidak valid. Silakan coba lagi.';
                    $alert_type = 'danger';
                    break;
                case 'db_error':
                    $message = 'Terjadi kesalahan database saat memproses pengembalian. Mohon hubungi administrator.';
                    $alert_type = 'danger';
                    break;
                default:
                    $message = ''; // No message
            }

            if (!empty($message)) {
                echo '<div class="alert ' . $alert_type . '">';
                echo htmlspecialchars($message);
                echo '<span class="closebtn" onclick="this.parentElement.style.display=\'none\';">&times;</span>';
                echo '</div>';
            }
        }
        ?>

        <div id="keranjang" class="tab-content active">
            </div>

        </div>
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Peminjaman Buku</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <style>
    * 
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
      .main {
        margin-left: 240px;
        padding: 30px;
      }
      .book-item {
        display: flex;
        background: #fff;
        border-radius: 10px;
        padding: 15px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
        align-items: flex-start;
      }
      .book-item img {
        width: 100px;
        height: 150px;
        border-radius: 6px;
        object-fit: cover;
        margin-right: 20px;
      }
      .book-info {
        flex: 1;
      }
      .book-info h3 {
        margin: 0;
      }
      .book-info p {
        margin: 4px 0;
        color: #555;
        font-size: 14px;
      }
      .book-note {
        margin-top: 10px;
        width: 100%;
        padding: 8px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 14px;
      }
      .delete-btn {
        background-color: transparent;
        color: red;
        border: 1px solid red;
        padding: 6px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: background-color 0.3s;
      }
      .delete-btn:hover {
        background-color: #ffe5e5;
      }
      .pinjam-container {
        position: fixed;
        bottom: 0;
        left: 240px;
        right: 0;
        background-color: #002b5b;
        padding: 15px;
        display: flex;
        justify-content: center;
      }
      .pinjam-btn {
        background-color: #004aad;
        color: #fff;
        padding: 12px 20px;
        font-size: 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background-color 0.3s ease;
      }
      .pinjam-btn:hover {
        background-color: #007bff;
      }

      .modal {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.5);
      }
      .modal-content {
        background-color: #fff;
        margin: 10% auto;
        padding: 20px;
        border-radius: 10px;
        width: 400px;
      }
      .modal-content h3 {
        margin-top: 0;
      }
      .modal select,
      .modal label {
        display: block;
        width: 100%;
        margin-bottom: 10px;
      }
      .modal input[type='checkbox'] {
        margin-right: 8px;
      }
      .modal button {
        padding: 10px 15px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
      }
      .btn-primary {
        background-color: #004aad;
        color: white;
      }
      .btn-primary:disabled {
        background-color: #ccc;
      }
      .btn-secondary {
        background-color: #ccc;
      }

      .badge-sisa, .badge-status {
      background: #ffeaa7;
      color: #2d3436;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 13px;
      display: inline-block;
      margin-top: 8px;
      margin-right: 10px;
    }
    .return-btn {
      background-color: #e84118;
      color: white;
      padding: 8px 14px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      margin-top: 10px;
    }
    .return-btn:hover {
      background-color: #c23616;
    }
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-size: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid transparent; /* Default border */
    }

    .alert.success {
        background-color: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .alert.warning {
        background-color: #fff3cd;
        color: #856404;
        border-color: #ffeeba;
    }

    .alert.danger {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .closebtn {
        margin-left: 15px;
        color: inherit;
        font-weight: bold;
        float: right;
        font-size: 22px;
        line-height: 20px;
        cursor: pointer;
        transition: 0.3s;
    }

    .closebtn:hover {
        color: black;
    }
    .sidebar a i {
    margin-right: 8px; /* Memberi sedikit jarak antara ikon dan teks */
    }
  </style>
</head>
<body>
<div class="sidebar">
  <h2><img src="images/logo-putih.svg" width="25"> Perpustakaan Daffa</h2>
  <a href="home.php"><i class="fas fa-home"></i> Home</a>
  <a href="peminjaman.php" class="active-link"><i class="fas fa-book-reader"></i> Peminjaman</a>
  <a href="akun.php"><i class="fas fa-user-circle"></i> Akun</a>
  <a href="bantuan.php"><i class="fas fa-question-circle"></i> Bantuan</a>
  <a href="keluar.php"><i class="fas fa-sign-out-alt"></i> Keluar</a>
</div>

  <div class="main">

    <!-- Tab Keranjang -->
    <div id="keranjang" class="tab-content active">
      <h3>Keranjang</h3>
      <p>Yuk selesaikan peminjaman kamu</p>

      <?php if (count($keranjang) === 0): ?>
        <p><em>Keranjang kamu kosong.</em></p>
      <?php else: ?>
        <?php foreach ($keranjang as $buku): ?>
          <div class="book-item">
            <img src="<?= htmlspecialchars($buku['cover_image']) ?>" alt="<?= $buku['judul'] ?>" />
            <div class="book-info">
              <h3><?= htmlspecialchars($buku['judul']) ?></h3>
              <p><?= htmlspecialchars($buku['pengarang']) ?> (Pengarang)</p>
              <p>Lokasi Asal: Perpustakaan DAFFA</p>
            </div>
            <button class="delete-btn"><i class="fa fa-trash"></i></button>
          </div>
        <?php endforeach; ?>
        <div class="pinjam-container">
          <button class="pinjam-btn" onclick="openModal()">
            <i class="fa fa-bag-shopping"></i> Pinjam
          </button>
        </div>
      <?php endif; ?>
    </div>

    <!-- Tab Buku yang Dipinjam -->
    <div id="diproses" class="tab-content">
    <h3>Buku yang Dipinjam</h3>
    <?php if (count($buku_dipinjam) === 0): ?>
        <p><em>Kamu belum meminjam buku apapun.</em></p>
    <?php else: ?>
        <?php foreach ($buku_dipinjam as $b):
            // Inisialisasi status_display dengan status asli dari database
            $status_display = htmlspecialchars($b['status']);
            $badge_sisa_class = 'badge-sisa'; // Default class for sisa_hari badge

            // Logika untuk menentukan status 'Terlambat'
            if ($b['status'] === 'Dipinjam' && $b['sisa_hari'] < 0) {
                $status_display = 'Terlambat';
                // Anda bisa menambahkan kelas CSS khusus untuk badge sisa_hari jika terlambat
                $badge_sisa_class = 'badge-status';

            }
        ?>
            <div class="book-item">
                <img src="<?= htmlspecialchars($b['gambar_path']) ?>" alt="<?= $b['judul'] ?>" />
                <div class="book-info">
                    <h3><?= htmlspecialchars($b['judul']) ?></h3>
                    <p><?= htmlspecialchars($b['penulis']) ?> (Pengarang)</p>
                    <p>Lokasi: Perpustakaan DAFFA</p>
                    <span class="<?= $badge_sisa_class ?>">Sisa: <?= $b['sisa_hari'] ?> hari</span>
                    <span class="badge-status">Status: <?= $status_display ?></span>

                    <?php if ($b['status'] === 'Dipinjam'): // Tombol kembalikan hanya jika status asli 'Dipinjam' ?>
                        <form action="proses_pengembalian.php" method="GET" style="margin-top: 10px;">
                            <input type="hidden" name="id" value="<?= $b['pinjam_id'] ?>">
                            <button type="submit" class="delete-btn">Kembalikan Buku</button>
                        </form>
                    <?php elseif ($b['status'] === 'Diproses_pengembalian'): ?>
                        <p style="color: gray; margin-top: 10px;">Serahkan buku yang Anda pinjam kepada Admin Perpustakaan DAFFA untuk menyelesaikan pengembalian...</p>
                        <?php elseif ($b['status'] === 'Terlambat'): ?>
                        <p style="color: gray; margin-top: 10px;">Serahkan buku yang Anda pinjam kepada Admin Perpustakaan DAFFA untuk menyelesaikan pengembalian...</p>
                    <?php elseif ($b['status'] === 'Diproses'): ?>
                        <p style="color: gray; margin-top: 10px;">Silahkan perlihatkan pesan ini kepada Admin Perpustakaan DAFFA untuk mengambil buku yang Anda pilih...</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

  <!-- Modal Peminjaman -->
  <div class="modal" id="pinjamModal">
    <div class="modal-content">
      <h3>Pinjam buku ini?</h3>
      <form action="proses_pinjam.php" method="POST">
        <label for="lokasi">Lokasi Pengambilan *</label>
        <select name="lokasi" required>
          <option value="">--Pilih Lokasi Pengambilan--</option>
          <option value="Perpustakaan DAFFA">Perpustakaan DAFFA </option>
        </select>
        <div style="background: #f0f0f0; padding: 10px; border-radius: 8px;">
          <p>Maks. Peminjaman: 14 Hari</p>
        </div>
        <div style="margin-top: 20px;">
                    <p class="fw-bold text-danger">Mohon baca dan setujui Syarat & Ketentuan sebelum melanjutkan.</p>
                    <input type="checkbox" id="agree" onchange="toggleButton()" />
                    <label for="agree">Dengan ini saya menyetujui <a href="syarat-dan-ketentuan.php" data-bs-toggle="modal" data-bs-target="#termsModal">Syarat & Ketentuan</a></label>
                </div>
        <div style="text-align: right; margin-top: 20px;">
          <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
          <button type="submit" class="btn-primary" id="submitBtn" disabled>Pinjam Buku</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function openModal() {
      document.getElementById('pinjamModal').style.display = 'block';
    }
    function closeModal() {
      document.getElementById('pinjamModal').style.display = 'none';
    }
    function toggleButton() {
      const checkbox = document.getElementById('agree');
      document.getElementById('submitBtn').disabled = !checkbox.checked;
    }
    function switchTab(tab) {
      document.querySelectorAll('.tab-content').forEach(e => e.classList.remove('active'));
      document.querySelectorAll('.tab-btn').forEach(e => e.classList.remove('active'));
      document.getElementById(tab).classList.add('active');
      document.querySelector(`.tab-btn[onclick="switchTab('${tab}')"]`).classList.add('active');
    }
  </script>
</body>
</html>
