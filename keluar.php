<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['logout'])) {
        // Proses logout
        session_unset();
        session_destroy();
        header("Location: auth.php"); // Redirect ke halaman login
        exit;
    } else {
        // Jika batal, kembali ke halaman sebelumnya
        header("Location: javascript:history.back()");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Konfirmasi Keluar</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background-color: #f5f6fa;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .confirm-box {
      background-color: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      text-align: center;
      max-width: 400px;
    }
    h2 {
      margin-bottom: 20px;
      color: #2f3640;
    }
    .btn {
      padding: 10px 20px;
      margin: 10px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      font-size: 14px;
    }
    .btn-logout {
      background-color: #e74c3c;
      color: white;
    }
    .btn-cancel {
      background-color: #bdc3c7;
      color: #2c3e50;
    }
    .btn:hover {
      opacity: 0.9;
    }
  </style>
</head>
<body>

<div class="confirm-box">
  <h2>Yakin ingin keluar dari sistem?</h2>
  <form method="post">
  <button type="submit" name="logout" class="btn btn-logout">Keluar</button>
  <button type="button" onclick="history.back()" class="btn btn-cancel">Batal</button>
</form>
</div>

</body>
</html>
