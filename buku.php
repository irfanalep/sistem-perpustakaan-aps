<?php
require 'config.php';

// Tangani Edit Buku
$edit_buku = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id = :book_id");
    $stmt->bindParam(':book_id', $edit_id);
    $stmt->execute();
    $edit_buku = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Tambah / Edit Buku
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_buku'])) {
    $judul = $_POST['judul'];
    $kategori = $_POST['kategori'];
    $penulis = $_POST['penulis'];
    $penerbit = $_POST['penerbit'];
    $bahasa = $_POST['bahasa'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];
    $gambar_path = ""; // Inisialisasi gambar_path

    // Cek apakah ada file gambar yang diunggah
    if (isset($_FILES['gambar_path']) && $_FILES['gambar_path']['error'] == 0) {
        $target_dir = "uploads/cover_images/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = time() . "_" . basename($_FILES["gambar_path"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["gambar_path"]["tmp_name"], $target_file)) {
            $gambar_path = $target_file;
        } else {
            // Handle error file upload jika diperlukan
            echo "Maaf, ada masalah saat mengunggah file Anda.";
        }
    }

    if (!empty($_POST['edit_id'])) {
        // Mode Edit
        $book_id = $_POST['edit_id'];
        $query = "UPDATE books SET judul=:judul, kategori=:kategori, penulis=:penulis, penerbit=:penerbit, bahasa=:bahasa, stok=:stok, deskripsi=:deskripsi";
        if ($gambar_path) { // Hanya tambahkan gambar_path jika ada file baru diunggah
            $query .= ", gambar_path=:gambar_path";
        }
        $query .= " WHERE book_id=:book_id";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':judul', $judul);
        $stmt->bindParam(':kategori', $kategori);
        $stmt->bindParam(':penulis', $penulis);
        $stmt->bindParam(':penerbit', $penerbit);
        $stmt->bindParam(':bahasa', $bahasa);
        $stmt->bindParam(':stok', $stok);
        $stmt->bindParam(':deskripsi', $deskripsi);
        if ($gambar_path) {
            $stmt->bindParam(':gambar_path', $gambar_path);
        }
        $stmt->bindParam(':book_id', $book_id);
        $stmt->execute();
    } else {
        // Mode Tambah
        $query = "INSERT INTO books (judul, kategori, penulis, penerbit, bahasa, stok, deskripsi, gambar_path)
                  VALUES (:judul, :kategori, :penulis, :penerbit, :bahasa, :stok, :deskripsi, :gambar_path)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':judul', $judul);
        $stmt->bindParam(':kategori', $kategori);
        $stmt->bindParam(':penulis', $penulis);
        $stmt->bindParam(':penerbit', $penerbit);
        $stmt->bindParam(':bahasa', $bahasa);
        $stmt->bindParam(':stok', $stok);
        $stmt->bindParam(':deskripsi', $deskripsi);
        $stmt->bindParam(':gambar_path', $gambar_path);
        $stmt->execute();
    }

    header("Location: buku.php");
    exit;
}

// Hapus Buku
if (isset($_GET['hapus'])) {
    $book_id = $_GET['hapus'];
    // Hapus juga file gambar terkait jika ada
    $stmt = $conn->prepare("SELECT gambar_path FROM books WHERE book_id = :book_id");
    $stmt->bindParam(':book_id', $book_id);
    $stmt->execute();
    $book_to_delete = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($book_to_delete && file_exists($book_to_delete['gambar_path'])) {
        unlink($book_to_delete['gambar_path']);
    }

    $stmt = $conn->prepare("DELETE FROM books WHERE book_id = :book_id");
    $stmt->bindParam(':book_id', $book_id);
    $stmt->execute();
    header("Location: buku.php");
    exit;
}

// Ambil semua data buku
$stmt = $conn->query("SELECT * FROM books");
$bukuList = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manajemen Buku · Perpustakaan Daffa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body { overflow-x: hidden; }
    #sidebar { width: 250px; height: 700px; }
    #sidebar .list-group-item:hover { background-color: #fff !important; color: #3498db !important; }
    #sidebar .list-group-item.active { background: #0d6efd; color: #fff; }
    .table-actions i { cursor: pointer; transition: color 0.3s; }
    .table-actions i.fa-pen:hover { color: #ffc107 !important; } /* Warna hover untuk edit */
    .table-actions i.fa-trash:hover { color: #dc3545 !important; } /* Warna hover untuk hapus */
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
  <div class="bg-primary" id="sidebar">
    <div class="text-center text-white fw-bold py-4 fs-5 border-bottom border-light">
      <h2><img src="images/logo-putih.svg" width="50"> Perpustakaan Daffa</h2>
    </div>
    <div class="list-group list-group-flush">
      <a href="admin.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-chart-line me-2"></i>Dashboard</a>
      <a href="katalog.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-tags me-2"></i>Katalog</a>
      <a href="buku.php" class="list-group-item list-group-item-action bg-primary text-white active"><i class="fa fa-book me-2"></i>Buku</a>
      <a href="masukan.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-envelope me-2"></i>Masukan</a>
      <a href="keluar.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-sign-out-alt me-2"></i>Keluar</a>
    </div>
  </div>

  <div class="flex-grow-1">
    <nav class="navbar navbar-light bg-light border-bottom px-3">
      <button class="btn btn-primary" id="sidebarToggle"><i class="fa fa-bars"></i></button>
      <div class="ms-auto fw-semibold"><i class="fa fa-user-circle me-1"></i>Admin</div>
    </nav>

  <div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2>Daftar Buku</h2>
      <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalBuku" id="tambahBukuBtn">
        <i class="fas fa-plus me-1"></i> Tambah Buku
      </button>
    </div>

    <div class="mb-3">
      <input type="text" class="form-control" id="searchInput" placeholder="Cari buku...">
    </div>
    <div class="table-responsive" id="activityContainer">
    <table class="table table-bordered table-striped" id="bukuTable">
      <thead class="table-primary">
        <tr>
          <th>ID</th><th>Judul</th><th>Kategori</th><th>Bahasa</th><th>Stok</th><th>Sampul</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bukuList as $books): ?>
          <tr>
            <td><?= $books['book_id'] ?></td>
            <td><?= htmlspecialchars($books['judul']) ?></td>
            <td><?= htmlspecialchars($books['kategori']) ?></td>
            <td><?= htmlspecialchars($books['bahasa']) ?></td>
            <td><?= $books['stok'] ?></td>
            <td><img src="<?= htmlspecialchars($books['gambar_path']) ?>" width="50" height="70" alt="Sampul Buku"></td>
            <td class="table-actions">
              <i class="fas fa-pen text-warning me-2" title="edit"
                 data-bs-toggle="modal" data-bs-target="#modalBuku"
                 onclick='editBuku(<?= json_encode($books) ?>)'></i>
              <a href="buku.php?hapus=<?= $books['book_id'] ?>" class="text-danger"
                 onclick="return confirm('Yakin ingin menghapus buku ini? Ini juga akan menghapus gambar sampulnya.')">
                <i class="fas fa-trash"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modalBuku" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data" action="buku.php" id="formBuku">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Buku Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
          <input type="hidden" name="edit_id" id="editId">
          <div class="mb-2">
            <label class="form-label">Judul Buku</label>
            <input type="text" name="judul" class="form-control" id="judul" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Penulis</label>
            <input type="text" name="penulis" class="form-control" id="penulis" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Penerbit</label>
            <input type="text" name="penerbit" class="form-control" id="penerbit" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Bahasa</label>
            <input type="text" name="bahasa" class="form-control" id="bahasa" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Kategori</label>
            <input type="text" name="kategori" class="form-control" id="kategori" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Stok</label>
            <input type="number" name="stok" class="form-control" id="stok" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3" id="deskripsi" required></textarea>
          </div>
          <div class="mb-2">
            <label class="form-label">Sampul Buku</label>
            <input type="file" name="gambar_path" accept="image/*" class="form-control" id="gambar_path_input">
            <small class="form-text text-muted" id="current_image_info"></small>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="tambah_buku" class="btn btn-primary" id="submitBtn">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Sidebar toggle
  $("#sidebarToggle").on('click', function(e){
    e.preventDefault();
    $('#sidebar').toggleClass('d-none');
  });

  // Fungsi untuk mengisi form modal saat tombol edit diklik
  function editBuku(book) {
    document.getElementById('modalTitle').innerText = 'Edit Buku';
    document.getElementById('editId').value = book.book_id;
    document.getElementById('judul').value = book.judul;
    document.getElementById('penulis').value = book.penulis;
    document.getElementById('penerbit').value = book.penerbit;
    document.getElementById('bahasa').value = book.bahasa;
    document.getElementById('kategori').value = book.kategori;
    document.getElementById('stok').value = book.stok;
    document.getElementById('deskripsi').value = book.deskripsi;
    document.getElementById('gambar_path_input').removeAttribute('required'); // Hapus 'required' saat edit
    document.getElementById('current_image_info').innerText = 'Biarkan kosong jika tidak ingin mengubah sampul.';
    document.getElementById('submitBtn').innerText = 'Update';
  }

  // Fungsi untuk mereset form modal saat tombol tambah buku diklik
  document.getElementById('tambahBukuBtn').addEventListener('click', function() {
    document.getElementById('modalTitle').innerText = 'Tambah Buku Baru';
    document.getElementById('formBuku').reset(); // Reset semua input form
    document.getElementById('editId').value = ''; // Pastikan edit_id kosong
    document.getElementById('gambar_path_input').setAttribute('required', 'required'); // Tambahkan 'required' kembali saat tambah
    document.getElementById('current_image_info').innerText = '';
    document.getElementById('submitBtn').innerText = 'Simpan';
  });

  document.getElementById('searchInput').addEventListener('keyup', function () {
    const keyword = this.value.toLowerCase();
    document.querySelectorAll("#bukuTable tbody tr").forEach(row => {
      row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
    });
  });


</script>
</body>
</html>