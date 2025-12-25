<?php
require_once 'config.php';

try {
    $stmt = $conn->prepare("
        SELECT 
            users.username,
            login_logs.email,
            login_logs.login_time,
            users.telepon
        FROM login_logs
        JOIN users ON users.user_id = login_logs.user_id
        ORDER BY login_logs.login_time DESC
    ");
    $stmt->execute();
    $logins = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body { overflow-x:hidden; }
    #sidebar { width:250px; height: 700px;}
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
    #activityContainer {
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid #ddd;
    border-radius: 8px;
    }
    #activityContainer::-webkit-scrollbar {
    width: 8px;
    }

    #activityContainer::-webkit-scrollbar-thumb {
    background-color: rgba(0,0,0,0.2);
    border-radius: 4px;
    }
  </style>
</head>
<body>
<div class="d-flex" id="wrapper">
  <!-- Sidebar -->
  <div class="bg-primary" id="sidebar">
    <div class="text-center text-white fw-bold py-4 fs-5 border-bottom border-light">
      <h2><img src="images/logo-putih.svg" width="50"> Perpustakaan Daffa</h2>
    </div>
    <div class="list-group list-group-flush">
      <a href="admin.php" class="list-group-item list-group-item-action bg-primary text-white active"><i class="fa fa-chart-line me-2"></i>Dashboard</a>
      <a href="katalog.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-tags me-2"></i>Katalog</a>
      <a href="buku.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-book me-2"></i>Buku</a>
      <a href="masukan.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-envelope me-2"></i>Masukan</a>
      <a href="keluar.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-sign-out-alt me-2"></i>Keluar</a>
    </div>
  </div>

  <!-- Page Content -->
  <div class="flex-grow-1">
    <nav class="navbar navbar-light bg-light border-bottom px-3">
      <button class="btn btn-primary" id="sidebarToggle"><i class="fa fa-bars"></i></button>
      <div class="ms-auto fw-semibold"><i class="fa fa-user-circle me-1"></i>Admin</div>
    </nav>

    <div class="container-fluid py-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Aktivitas Login Pengguna</h4>
        <input type="text" id="searchInput" class="form-control" placeholder="Cari pengguna...">
      </div>
      <div class="table-responsive" id="activityContainer">
        <table class="table table-striped align-middle" id="activityTable">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nama Pengguna</th>
              <th>Email</th>
              <th>Waktu Login</th>
              <th>No. Telepon</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $no = 1; foreach ($logins as $row): ?>
              <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['username']); ?></td>
                <td><?= htmlspecialchars($row['email']); ?></td>
                <td><?= htmlspecialchars($row['login_time']); ?></td>
                <td><?= htmlspecialchars($row['telepon']); ?></td>
                <td class="text-center table-actions">
                  <i class="fa fa-trash text-danger" data-bs-toggle="tooltip" title="Hapus"></i>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Sidebar toggle
  $("#sidebarToggle").on('click', function(e){
    e.preventDefault();
    $('#sidebar').toggleClass('d-none');
  });

  // Delete row (dummy)
  $('#activityTable').on('click', '.fa-trash', function(){
    if(confirm('Hapus data pengguna ini?')){
      $(this).closest('tr').fadeOut(300, function(){ $(this).remove(); });
    }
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
</script>
</body>
</html>
