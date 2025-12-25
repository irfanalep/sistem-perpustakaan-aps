<?php
require_once 'config.php'; // Your PDO database connection

try {
    $stmt = $conn->prepare("
        SELECT
            b.bantuan_id,
            u.username,        -- Assuming a 'users' table with 'username' and 'user_id'
            b.jenis_masalah,
            b.isi,
            b.kontak_user,
            b.waktu_kirim
        FROM bantuan b
        LEFT JOIN users u ON u.user_id = b.user_id -- Join with users table to get username
        ORDER BY b.waktu_kirim DESC
    ");
    $stmt->execute();
    $masukan = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin · Perpustakaan Daffa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body { overflow-x:hidden; }
    #sidebar { width:250px; height: 100vh; position: fixed; top: 0; left: 0; } /* Set height to 100vh and fixed position */
    #sidebar .list-group-item {
      border: none;
      transition: background-color 0.3s, color 0.3s;
    }
    #sidebar .list-group-item:hover {
      background-color: #fff !important;
      color: #3498db !important;
    }
    #sidebar .list-group-item.active {
      background:#3498db;
      color:#fff;
    }
    .table-actions i {
      cursor: pointer;
      transition: color 0.3s;
    }
    .table-actions i:hover {
      color: #bd2130 !important;
    }
    #searchInput { max-width: 300px; }
    .main-content { margin-left: 250px; } /* Adjust margin for sidebar width */
    @media (max-width: 768px) {
        #sidebar { display: none; width: 0; }
        .main-content { margin-left: 0; }
    }
  </style>
</head>
<body>
<div class="d-flex" id="wrapper">
  <div class="bg-primary" id="sidebar">
    <div class="text-center text-white fw-bold py-4 fs-5 border-bottom border-light">
      <h2><img src="images/logo-putih.svg" width="50"> Perpustakaan Daffa</h2>
    </div>
    <div class="list-group list-group-flush">
      <a href="admin.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-chart-line me-2"></i>Dashboard</a>
      <a href="katalog.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-tags me-2"></i>Katalog</a>
      <a href="buku.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-book me-2"></i>Buku</a>
      <a href="masukan.php" class="list-group-item list-group-item-action bg-primary text-white active"><i class="fa fa-envelope me-2"></i>Masukan</a>
      <a href="keluar.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-sign-out-alt me-2"></i>Keluar</a>
    </div>
  </div>

  <div class="flex-grow-1 main-content">
    <nav class="navbar navbar-light bg-light border-bottom px-3">
      <button class="btn btn-primary" id="sidebarToggle"><i class="fa fa-bars"></i></button>
      <div class="ms-auto fw-semibold"><i class="fa fa-user-circle me-1"></i>Admin</div>
    </nav>

    <div class="container-fluid py-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Masukan Pengguna</h4>
        <input type="text" id="searchInput" class="form-control" placeholder="Cari masukan...">
      </div>
      <div class="table-responsive">
        <table class="table table-striped align-middle" id="activityTable">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Pengirim</th>
              <th>Jenis Masalah</th>
              <th>Pesan</th>
              <th>Kontak User</th>
              <th>Waktu Kirim</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($masukan as $row): ?>
              <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['username'] ?? 'Guest'); ?></td> <td><?= htmlspecialchars($row['jenis_masalah']); ?></td>
                <td><?= htmlspecialchars(mb_strimwidth($row['isi'], 0, 70, "...")); ?></td> <td><?= htmlspecialchars($row['kontak_user']); ?></td>
                <td><?= htmlspecialchars($row['waktu_kirim']); ?></td>
                <td class="text-center table-actions">
                  <a href="#" class="text-info me-2" data-bs-toggle="modal" data-bs-target="#viewMessageModal" data-message="<?= htmlspecialchars($row['isi']); ?>" data-sender="<?= htmlspecialchars($row['username'] ?? 'Guest'); ?>" data-type="<?= htmlspecialchars($row['jenis_masalah']); ?>"><i class="fa fa-eye" data-bs-toggle="tooltip" title="Lihat"></i></a>
                  <a href="masukan.php?delete_id=<?= $row['bantuan_id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus masukan ini?');" class="text-danger"><i class="fa fa-trash" data-bs-toggle="tooltip" title="Hapus"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($masukan)): ?>
                <tr>
                    <td colspan="7" class="text-center">Belum ada masukan yang diterima.</td>
                </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="viewMessageModal" tabindex="-1" aria-labelledby="viewMessageModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewMessageModalLabel">Detail Masukan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p><strong>Pengirim:</strong> <span id="modalSender"></span></p>
        <p><strong>Jenis Masalah:</strong> <span id="modalType"></span></p>
        <p><strong>Pesan:</strong></p>
        <p id="modalMessage" class="px-2 py-1 bg-light border rounded"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Sidebar toggle
  $("#sidebarToggle").on('click', function(e){
    e.preventDefault();
    $('#sidebar').toggleClass('d-none'); // Toggles visibility for small screens
    $('.main-content').toggleClass('margin-adjust'); // Optional: adjust main content margin
  });

  // Search functionality
  $('#searchInput').on('keyup', function() {
    var value = $(this).val().toLowerCase();
    $('#activityTable tbody tr').filter(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
    });
  });

  // Enable tooltips
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });

  // Populate modal with message details
  var viewMessageModal = document.getElementById('viewMessageModal');
  viewMessageModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget; // Button that triggered the modal
    var message = button.getAttribute('data-message');
    var sender = button.getAttribute('data-sender');
    var type = button.getAttribute('data-type');

    var modalMessage = viewMessageModal.querySelector('#modalMessage');
    var modalSender = viewMessageModal.querySelector('#modalSender');
    var modalType = viewMessageModal.querySelector('#modalType');

    modalMessage.textContent = message;
    modalSender.textContent = sender;
    modalType.textContent = type;
  });

</script>
</body>
</html>