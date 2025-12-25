<?php
require 'config.php'; // Pastikan file config.php sudah benar

// --- Ambil data Peminjaman yang statusnya 'Diproses' (untuk pengajuan pinjam awal) ---
$peminjaman_diproses = $conn->query("
    SELECT p.pinjam_id, p.user_id, u.username AS nama_pengguna, b.judul,
           p.tanggal_pinjam, p.tanggal_kembali, p.status
    FROM peminjaman p
    JOIN users u ON p.user_id = u.user_id
    JOIN books b ON p.buku_id = b.book_id
    WHERE p.status = 'Diproses'
    ORDER BY p.tanggal_pinjam DESC
")->fetchAll(PDO::FETCH_ASSOC);

// --- Ambil data Pengajuan Pengembalian yang statusnya 'Diproses_pengembalian' ---
$pengajuan_pengembalian = $conn->query("
    SELECT p.pinjam_id, p.user_id, u.username AS nama_pengguna, b.judul,
           p.tanggal_pinjam, p.tanggal_kembali,
           DATEDIFF(CURDATE(), p.tanggal_kembali) AS terlambat_hari, -- Menggunakan alias berbeda untuk menghindari konflik
           p.status
    FROM peminjaman p
    JOIN users u ON p.user_id = u.user_id
    JOIN books b ON p.buku_id = b.book_id
    WHERE p.status = 'Diproses_pengembalian'
    ORDER BY p.tanggal_pinjam DESC
")->fetchAll(PDO::FETCH_ASSOC);

// --- Ambil data Buku Dipinjam (status 'Dipinjam') ---
$buku_dipinjam = $conn->query("
    SELECT p.pinjam_id, p.user_id, u.username AS nama_pengguna, b.judul,
           p.tanggal_pinjam, p.tanggal_kembali,
           DATEDIFF(p.tanggal_kembali, CURDATE()) AS hari_tersisa, -- Menggunakan DATEDIFF(tanggal_kembali, CURDATE())
           p.status
    FROM peminjaman p
    JOIN users u ON p.user_id = u.user_id
    JOIN books b ON p.buku_id = b.book_id
    WHERE p.status = 'Dipinjam'
    ORDER BY p.tanggal_kembali ASC
")->fetchAll(PDO::FETCH_ASSOC);

// --- Modifikasi: Ambil data Pengembalian Terlambat (status 'Terlambat') ---
$pengembalian_terlambat = $conn->query("
    SELECT p.pinjam_id, p.user_id, u.username AS nama_pengguna, b.judul,
           p.tanggal_pinjam, p.tanggal_kembali,
           DATEDIFF(CURDATE(), p.tanggal_kembali) AS terlambat_hari,
           p.status
    FROM peminjaman p
    JOIN users u ON p.user_id = u.user_id
    JOIN books b ON p.buku_id = b.book_id
    WHERE p.status = 'Terlambat'
    ORDER BY p.tanggal_kembali ASC
")->fetchAll(PDO::FETCH_ASSOC);


// --- Ambil data Buku Dikembalikan (status 'Dikembalikan') ---
$buku_dikembalikan = $conn->query("
    SELECT p.pinjam_id, p.user_id, u.username AS nama_pengguna, b.judul,
           p.tanggal_pinjam, p.tanggal_kembali, p.tanggal_dikembalikan_aktual, p.status
    FROM peminjaman p
    JOIN users u ON p.user_id = u.user_id
    JOIN books b ON p.buku_id = b.book_id
    WHERE p.status = 'Dikembalikan'
    ORDER BY p.tanggal_dikembalikan_aktual DESC, p.tanggal_kembali DESC, p.tanggal_pinjam DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog · Perpustakaan Daffa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body{overflow-x:hidden;}
        #sidebar{width:250px; height: 100vh; position: fixed;} /* Pastikan sidebar tetap di tempatnya */
        #sidebar .list-group-item{border:none;transition:background-color .3s,color .3s;}
        #sidebar .list-group-item:hover{background-color:#fff!important;color:#3498db!important;}
        #sidebar .list-group-item.active{background:#0d6efd;color:#fff;}
        .table-actions i{cursor:pointer;transition:color .3s;}
        .table-actions i:hover{color:#bd2130!important;}
        #searchInput{max-width:300px;}
        .nav-pills .nav-link{cursor:pointer;}
        .nav-pills .nav-link:hover{background-color:#e7f1ff;color:#0d6efd;transition:.3s;}
        .main-content { margin-left: 250px; } /* Menambahkan margin kiri untuk konten utama */
        .margin-left-0 { margin-left: 0 !important; } /* Untuk toggle sidebar */


        /* Styles for status badges */
        .badge-status {
            padding: .35em .65em;
            font-size: .75em;
            font-weight: 700;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: .375rem;
        }

        .badge-diproses { background-color: #ffc107; color: #000; } /* Kuning */
        .badge-dipinjam { background-color: #0d6efd; } /* Biru */
        .badge-dikembalikan { background-color: #198754; } /* Hijau */
        .badge-ditolak { background-color: #dc3545; } /* Merah */
        .badge-terlambat { background-color: #dc3545; } /* Merah */
        .badge-akan-terlambat { background-color: #fd7e14; } /* Orange */
        .badge-diproses-pengembalian { background-color: #6f42c1; } /* Ungu untuk 'Diproses_pengembalian' */


        .table-actions .btn-delete {
            color: #dc3545; /* Warna merah untuk ikon hapus */
            cursor: pointer;
            transition: color .3s;
        }
        .table-actions .btn-delete:hover {
            color: #bd2130; /* Warna merah lebih gelap saat hover */
        }

    </style>
</head>
<body>
<div class="d-flex" id="wrapper">
    <div class="bg-primary" id="sidebar">
        <div class="text-center text-white fw-bold py-4 fs-5 border-bottom border-light">
            <h2><img src="images/logo-putih.svg" width="50"></i> Perpustakaan Daffa</h2>
        </div>
        <div class="list-group list-group-flush">
      <a href="admin.php" class="list-group-item list-group-item-action bg-primary text-white active"><i class="fa fa-chart-line me-2"></i>Dashboard</a>
      <a href="katalog.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-tags me-2"></i>Katalog</a>
      <a href="buku.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-book me-2"></i>Buku</a>
      <a href="masukan.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-envelope me-2"></i>Masukan</a>
      <a href="keluar.php" class="list-group-item list-group-item-action bg-primary text-white"><i class="fa fa-sign-out-alt me-2"></i>Keluar</a>
    </div>
    </div>

    <div class="flex-grow-1 main-content">
        <nav class="navbar navbar-light bg-light border-bottom px-3">
            <button class="btn btn-primary" id="sidebarToggle"><i class="fa fa-bars"></i></button>
            <div class="ms-auto fw-semibold"><i class="fa fa-user-circle me-1"></i> Admin</div>
        </nav>

        <div class="container-fluid py-4">
            <?php
            // Tampilkan pesan status berdasarkan parameter URL
            if (isset($_GET['status']) && isset($_GET['message'])) {
                $status_type = $_GET['status']; // success, error
                $message = htmlspecialchars($_GET['message']);
                $alert_class = '';

                if ($status_type === 'success') {
                    $alert_class = 'alert-success';
                } else if ($status_type === 'error') {
                    $alert_class = 'alert-danger';
                }

                if (!empty($alert_class)) {
                    echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
                    echo $message;
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                }
            }

            // Tambahkan bagian ini untuk pesan dari proses_pengembalian.php
            if (isset($_GET['return'])) {
                if ($_GET['return'] == 'success') {
                    $message_from_return = "Proses pengembalian berhasil.";
                    if (isset($_GET['status'])) {
                        if ($_GET['status'] == 'Terlambat') {
                            $message_from_return .= " Buku Anda dikembalikan dengan status **TERLAMBAT**.";
                        } else if ($_GET['status'] == 'Diproses_pengembalian') {
                            $message_from_return .= " Buku Anda sedang dalam proses pengembalian.";
                        }
                    }
                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
                    echo $message_from_return;
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                } elseif ($_GET['return'] == 'failed') {
                    $reason = $_GET['reason'] ?? 'unknown_reason';
                    $errorMessage = "Proses pengembalian gagal. ";
                    if ($reason == 'not_borrowed') {
                        $errorMessage .= "Buku tidak dalam status 'Dipinjam' atau data tidak cocok.";
                    } elseif ($reason == 'not_found_or_not_borrowed') {
                         $errorMessage .= "Peminjaman tidak ditemukan atau tidak dalam status 'Dipinjam'.";
                    } elseif ($reason == 'invalid_access') {
                        $errorMessage .= "Akses tidak valid.";
                    } elseif ($reason == 'db_error') {
                        $errorMessage .= "Terjadi kesalahan database.";
                    }
                    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
                    echo $errorMessage;
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    echo '</div>';
                }
            }
            ?>
            <ul class="nav nav-pills mb-3" id="katalogTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pinjam-tab" data-bs-toggle="pill" data-bs-target="#pinjam" type="button" role="tab" aria-controls="pinjam" aria-selected="true">Peminjaman Baru</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="buku-dipinjam-tab" data-bs-toggle="pill" data-bs-target="#buku-dipinjam" type="button" role="tab" aria-controls="buku-dipinjam" aria-selected="false">Buku Dipinjam</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pengajuan-kembali-tab" data-bs-toggle="pill" data-bs-target="#pengajuan-kembali" type="button" role="tab" aria-controls="pengajuan-kembali" aria-selected="false">Pengajuan Pengembalian</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="terlambat-tab" data-bs-toggle="pill" data-bs-target="#terlambat" type="button" role="tab" aria-controls="terlambat" aria-selected="false">Pengembalian Terlambat</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="dikembalikan-tab" data-bs-toggle="pill" data-bs-target="#dikembalikan" type="button" role="tab" aria-controls="dikembalikan" aria-selected="false">Buku Dikembalikan</button>
                </li>
                <li class="ms-auto d-flex align-items-center">
                    <input type="text" id="searchInput" class="form-control" placeholder="Cari...">
                </li>
            </ul>

            <div class="tab-content" id="katalogContent">
                <div class="tab-pane fade show active" id="pinjam" role="tabpanel" aria-labelledby="pinjam-tab">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="pinjamTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Peminjaman</th>
                                    <th>ID Pengguna</th>
                                    <th>Nama Pengguna</th>
                                    <th>Buku</th>
                                    <th>Tanggal Peminjaman</th>
                                    <th>Jadwal Pengembalian</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($peminjaman_diproses)): ?>
                                    <tr><td colspan="8" class="text-center">Tidak ada pengajuan peminjaman baru.</td></tr>
                                <?php else: ?>
                                    <?php foreach($peminjaman_diproses as $p): ?>
                                    <tr>
                                        <td><?= $p['pinjam_id'] ?></td>
                                        <td><?= $p['user_id'] ?></td>
                                        <td><?= htmlspecialchars($p['nama_pengguna']) ?></td>
                                        <td><?= htmlspecialchars($p['judul']) ?></td>
                                        <td><?= $p['tanggal_pinjam'] ?></td>
                                        <td><?= $p['tanggal_kembali'] ?></td>
                                        <td><span class="badge-status badge-diproses"><?= $p['status'] ?></span></td>
                                        <td class="table-actions">
                                            <a href="setujui_peminjaman_action.php?id=<?= $p['pinjam_id'] ?>" class="btn btn-success btn-sm me-1">Setujui</a>
                                            <a href="tolak_peminjaman_action.php?id=<?= $p['pinjam_id'] ?>" class="btn btn-danger btn-sm">Tolak</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="buku-dipinjam" role="tabpanel" aria-labelledby="buku-dipinjam-tab">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="bukuDipinjamTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Peminjaman</th>
                                    <th>ID Pengguna</th>
                                    <th>Nama Pengguna</th>
                                    <th>Buku</th>
                                    <th>Tanggal Peminjaman</th>
                                    <th>Jadwal Pengembalian</th>
                                    <th>Hari Tersisa / Terlambat</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($buku_dipinjam)): ?>
                                    <tr><td colspan="9" class="text-center">Tidak ada buku yang sedang dipinjam.</td></tr>
                                <?php else: ?>
                                    <?php foreach($buku_dipinjam as $b): ?>
                                    <tr>
                                        <td><?= $b['pinjam_id'] ?></td>
                                        <td><?= $b['user_id'] ?></td>
                                        <td><?= htmlspecialchars($b['nama_pengguna']) ?></td>
                                        <td><?= htmlspecialchars($b['judul']) ?></td>
                                        <td><?= $b['tanggal_pinjam'] ?></td>
                                        <td><?= $b['tanggal_kembali'] ?></td>
                                        <td>
                                            <?php
                                            $sisa_hari_query = $b['hari_tersisa']; // Ini akan bernilai positif jika masih ada hari, negatif jika terlambat
                                            if ($sisa_hari_query < 0) { // Jika hasilnya negatif, berarti sudah terlambat
                                                echo '<span class="badge-status badge-terlambat">' . abs($sisa_hari_query) . ' hari terlambat</span>';
                                            } elseif ($sisa_hari_query > 0) { // Jika hasilnya positif, berarti masih ada hari
                                                echo '<span class="badge-status badge-akan-terlambat">' . $sisa_hari_query . ' hari tersisa</span>';
                                            } else { // Jika 0, berarti hari ini jatuh tempo
                                                echo '<span class="badge-status badge-dipinjam">Hari ini jatuh tempo</span>';
                                            }
                                            ?>
                                        </td>
                                        <td><span class="badge-status badge-dipinjam"><?= $b['status'] ?></span></td>
                                        <td class="table-actions">
                                            <a href="hapus_peminjaman_action.php?id=<?= $b['pinjam_id'] ?>" class="btn btn-link btn-sm btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data peminjaman ini? Tindakan ini tidak dapat dibatalkan.');" title="Hapus Peminjaman"><i class="fa fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>


                <div class="tab-pane fade" id="pengajuan-kembali" role="tabpanel" aria-labelledby="pengajuan-kembali-tab">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="pengajuanKembaliTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Peminjaman</th>
                                    <th>ID Pengguna</th>
                                    <th>Nama Pengguna</th>
                                    <th>Buku</th>
                                    <th>Tanggal Peminjaman</th>
                                    <th>Jadwal Pengembalian</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pengajuan_pengembalian)): ?>
                                    <tr><td colspan="8" class="text-center">Tidak ada pengajuan pengembalian buku.</td></tr>
                                <?php else: ?>
                                    <?php foreach($pengajuan_pengembalian as $r): ?>
                                    <tr>
                                        <td><?= $r['pinjam_id'] ?></td>
                                        <td><?= $r['user_id'] ?></td>
                                        <td><?= htmlspecialchars($r['nama_pengguna']) ?></td>
                                        <td><?= htmlspecialchars($r['judul']) ?></td>
                                        <td><?= $r['tanggal_pinjam'] ?></td>
                                        <td><?= $r['tanggal_kembali'] ?></td>
                                        <td><span class="badge-status badge-diproses-pengembalian"><?= $r['status'] ?></span></td>
                                        <td class="table-actions">
                                            <a href="setujui_pengembalian_action.php?id=<?= $r['pinjam_id'] ?>" class="btn btn-success btn-sm me-1">Setujui Pengembalian</a>
                                            <a href="tolak_pengembalian_action.php?id=<?= $r['pinjam_id'] ?>" class="btn btn-danger btn-sm">Tolak Pengembalian</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="terlambat" role="tabpanel" aria-labelledby="terlambat-tab">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="lateTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Peminjaman</th>
                                    <th>ID Pengguna</th>
                                    <th>Nama Pengguna</th>
                                    <th>Buku</th>
                                    <th>Tanggal Peminjaman</th>
                                    <th>Jadwal Pengembalian</th>
                                    <th>Terlambat</th>
                                    <th>Status</th> <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pengembalian_terlambat)): ?>
                                    <tr><td colspan="9" class="text-center">Tidak ada buku dengan pengembalian terlambat.</td></tr>
                                <?php else: ?>
                                    <?php foreach($pengembalian_terlambat as $r): ?>
                                    <tr>
                                        <td><?= $r['pinjam_id'] ?></td>
                                        <td><?= $r['user_id'] ?></td>
                                        <td><?= htmlspecialchars($r['nama_pengguna']) ?></td>
                                        <td><?= htmlspecialchars($r['judul']) ?></td>
                                        <td><?= $r['tanggal_pinjam'] ?></td>
                                        <td><?= $r['tanggal_kembali'] ?></td>
                                        <td><span class="badge-status badge-terlambat"><?= $r['terlambat_hari'] ?> hari</span></td>
                                        <td><span class="badge-status badge-terlambat"><?= $r['status'] ?></span></td> <td class="table-actions">
                                            <a href="setujui_pengembalian_action.php?id=<?= $r['pinjam_id'] ?>" class="btn btn-success btn-sm">Konfirmasi Pengembalian</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="dikembalikan" role="tabpanel" aria-labelledby="dikembalikan-tab">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle" id="dikembalikanTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID Peminjaman</th>
                                    <th>ID Pengguna</th>
                                    <th>Nama Pengguna</th>
                                    <th>Buku</th>
                                    <th>Tanggal Peminjaman</th>
                                    <th>Tanggal Jadwal Kembali</th>
                                    <th>Tanggal Dikembalikan Aktual</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($buku_dikembalikan)): ?>
                                    <tr><td colspan="9" class="text-center">Tidak ada buku yang sudah dikembalikan.</td></tr>
                                <?php else: ?>
                                    <?php foreach($buku_dikembalikan as $d): ?>
                                    <tr>
                                        <td><?= $d['pinjam_id'] ?></td>
                                        <td><?= $d['user_id'] ?></td>
                                        <td><?= htmlspecialchars($d['nama_pengguna']) ?></td>
                                        <td><?= htmlspecialchars($d['judul']) ?></td>
                                        <td><?= $d['tanggal_pinjam'] ?></td>
                                        <td><?= $d['tanggal_kembali'] ?></td>
                                        <td><?= $d['tanggal_dikembalikan_aktual'] ?? '-' ?></td> <td><span class="badge-status badge-dikembalikan"><?= $d['status'] ?></span></td>
                                        <td class="table-actions">
                                            <a href="hapus_peminjaman_action.php?id=<?= $d['pinjam_id'] ?>" class="btn btn-link btn-sm btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data peminjaman ini? Tindakan ini tidak dapat dibatalkan.');" title="Hapus Peminjaman"><i class="fa fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div> </div> </div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // sidebar toggle
    $('#sidebarToggle').on('click', function(e){
        e.preventDefault();
        $('#sidebar').toggleClass('d-none');
        // Toggle margin-left for main content
        $('.main-content').toggleClass('margin-left-0');
    });

    // universal search across active table
    $('#searchInput').on('keyup', function(){
        const value = $(this).val().toLowerCase();
        const activeTable = $('#katalogContent .tab-pane.show.active table tbody tr');
        activeTable.filter(function(){
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // reset search when tab changes
    $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function () {
        $('#searchInput').val(''); // Clear search input
        $('#searchInput').trigger('keyup'); // Trigger search to show all rows
    });
</script>
</body>
</html>