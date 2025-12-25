<?php
session_start();
require 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
  header("Location: auth.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Hitung transaksi
$stmtTransaksi = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE user_id = ?");
$stmtTransaksi->execute([$user_id]);
$totalTransaksi = $stmtTransaksi->fetchColumn();

// Hitung pelanggaran (pengembalian terlambat)
$stmtTerlambat = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE user_id = ? AND tanggal_kembali < NOW() AND status = 'Terlambat'");
$stmtTerlambat->execute([$user_id]);
$totalPelanggaran = $stmtTerlambat->fetchColumn();

// Ambil data terakhir join
$tanggalBergabung = date('d F Y', strtotime($user['created_at'] ?? date('Y-m-d')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Akun Saya</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" />
  <style>
    body {
      margin: 0; font-family: Arial, sans-serif;
      background-color: #f5f6fa; color: #2f3640;
    }
    .sidebar {
      width: 220px; background-color: #3498db; height: 100vh; position: fixed;
      top: 0; left: 0; padding: 20px; color: #fff;
    }
    .sidebar h2 { font-size: 20px; margin-bottom: 30px; }
    .sidebar a {
      display: block; color: #fff; text-decoration: none;
      margin: 15px 0; padding: 8px 12px; border-radius: 8px;
    }
    .sidebar a.active-link,
    .sidebar a:hover { background-color: #fff; color: #3498db; }
    .sidebar a i { margin-right: 8px; }
    .main { margin-left: 240px; padding: 30px; }
    .profile-header { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
    .profile-initial {
      width: 80px; height: 80px; background-color: #dcdde1;
      color: #2f3640; font-size: 28px; font-weight: bold;
      display: flex; align-items: center; justify-content: center;
      border-radius: 10px;
    }
    .status-badge {
      background-color: #e1b12c; color: white; padding: 4px 10px;
      font-size: 13px; border-radius: 8px; margin-left: 10px;
    }
    .profile-info h3 { margin: 0; }
    .member-stats { margin-top: 10px; display: flex; gap: 20px; }
    .stat-box {
      background-color: #fff; border-radius: 10px; padding: 10px 20px;
      box-shadow: 0 0 5px rgba(0, 0, 0, 0.05); text-align: center; flex: 1;
    }
    .stat-box.transaksi { border-left: 5px solid #2ecc71; }
    .stat-box.pelanggaran { border-left: 5px solid #e74c3c; }
    .biodata-box {
      margin-top: 30px; background: #fff; padding: 20px;
      border-radius: 10px; box-shadow: 0 0 8px rgba(0, 0, 0, 0.05);
    }
    .biodata-row {
      display: flex; justify-content: space-between; margin-bottom: 10px;
    }
    .biodata-label { color: #888; }
    .edit-button {
      display: inline-block; padding: 10px 15px;
      background-color: #3498db; color: #fff; border: none;
      border-radius: 8px; text-decoration: none; font-size: 14px;
      margin-top: 30px; float: right; cursor: pointer;
    }
    .modal {
  display: none;
  position: fixed;
  z-index: 999;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background-color: rgba(0,0,0,0.5);
}

.modal-content {
  background-color: #fff;
  margin: 100px auto;
  padding: 30px;
  border-radius: 12px;
  width: 400px;
  box-shadow: 0 5px 10px rgba(0,0,0,0.2);
  position: relative;
}

.close {
  position: absolute;
  top: 10px;
  right: 16px;
  font-size: 20px;
  font-weight: bold;
  cursor: pointer;
}
</style>

<script>
function showModal() {
  document.getElementById("modalForm").style.display = "block";
}

function closeModal() {
  document.getElementById("modalForm").style.display = "none";
}

window.onclick = function(event) {
  const modal = document.getElementById("modalForm");
  if (event.target == modal) {
    modal.style.display = "none";
  }
}
</script>

</head>
<body>
<div class="sidebar">
  <h2><img src="images/logo-putih.svg" width="25"> Perpustakaan Daffa</h2>
  <a href="home.php"><i class="fas fa-home"></i> Home</a>
  <a href="peminjaman.php"><i class="fas fa-book-reader"></i> Peminjaman</a>
  <a href="akun.php" class="active-link"><i class="fas fa-user-circle"></i> Akun</a>
  <a href="bantuan.php"><i class="fas fa-question-circle"></i> Bantuan</a>
  <a href="keluar.php"><i class="fas fa-sign-out-alt"></i> Keluar</a>
</div>

<!-- Modal Form -->
<div id="modalForm" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <h3>Lengkapi Data Profil</h3>

      <?php if (!$user['alamat']): ?>
        <div class="form-group">
          <label for="alamat">Alamat Lengkap</label>
          <input type="text" id="alamat" name="alamat">
        </div>
      <?php endif; ?>

      <button type="submit" class="save-button">Simpan</button>
    </form>
  </div>
</div>

<div class="main">
  <div class="profile-header">
    <div class="profile-initial"><?php echo strtoupper(substr($user['username'], 0, 2)); ?></div>
    <div class="profile-info">
      <h3><?php echo htmlspecialchars($user['username']); ?> </h3>
      <p>Status Anggota: Reguler</p>
      <p>Bergabung: <?php echo $tanggalBergabung; ?></p>
    </div>
  </div>

  <div class="member-stats">
    <div class="stat-box transaksi">
      <strong><?php echo $totalTransaksi; ?></strong>
      <p>Transaksi</p>
    </div>
    <div class="stat-box pelanggaran">
      <strong><?php echo $totalPelanggaran; ?></strong>
      <p>Pelanggaran</p>
    </div>
  </div>

  <div class="biodata-box">
    <h3 style="margin-bottom: 20px">Biodata </h3>
    <div class="biodata-row">
    <span class="biodata-label">Nama Lengkap</span>
    <span>
        <?php
        $nama_lengkap = '';
        if (isset($user['nama_depan'])) {
            $nama_lengkap .= htmlspecialchars($user['nama_depan']);
        }
        if (isset($user['nama_belakang']) && $user['nama_belakang'] !== null && $user['nama_belakang'] !== '') {
            if (!empty($nama_lengkap)) { // Tambahkan spasi jika nama_depan tidak kosong
                $nama_lengkap .= ' ';
            }
            $nama_lengkap .= htmlspecialchars($user['nama_belakang']);
        }
        echo $nama_lengkap;
        ?>
    </span>
    </div>
    <div class="biodata-row"><span class="biodata-label">Email</span><span><a href="mailto:<?php echo $user['email']; ?>"><?php echo htmlspecialchars($user['email']); ?></a></span></div>
    <div class="biodata-row"><span class="biodata-label">No. WhatsApp</span><span><?php echo htmlspecialchars($user['telepon'] ?? '-'); ?></span></div>
    <div class="biodata-row"><span class="biodata-label">Alamat Lengkap</span><span><?php echo htmlspecialchars($user['alamat'] ?? '-'); ?></span></div>
    <button class="edit-button" onclick="showModal()">Lengkapi Data</button>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['nama', 'email', 'no_telepon', 'alamat'];
    $updates = [];
    $params = [];

    foreach ($fields as $field) {
        if (!empty($_POST[$field]) && empty($user[$field])) {
            $updates[] = "$field = ?";
            $params[] = $_POST[$field];
        }
    }

    if ($updates) {
        $params[] = $user['user_id']; // untuk WHERE
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        header("Location: akun.php"); // refresh agar data baru muncul
        exit;
    }
    }
    ?>
  </div>
</div>
</body>
</html>
