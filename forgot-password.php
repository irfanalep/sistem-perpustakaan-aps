<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];

    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Simpan ID user yang ingin reset password
        $_SESSION['reset_user_id'] = $user['user_id'];
        
        // Arahkan ke halaman reset
        header("Location: reset-password.php");
        exit;
    } else {
        echo "<script>alert('Username tidak ditemukan!'); window.location.href = 'forgot-password.html';</script>";
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Lupa Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://fonts.googleapis.com/css2?family=Montserrat&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; font-family: Montserrat, sans-serif; margin: 0; padding: 0; }
    body, html { height: 100%; }
    .container { display: flex; height: 100vh; }
    .left-panel {
      background-color: #2196f3; color: white; flex: 1;
      display: flex; flex-direction: column; align-items: center;
      justify-content: center; border-top-right-radius: 100px;
      border-bottom-right-radius: 100px; text-align: center;
    }
    .left-panel .logo { width: 100px; margin-bottom: 20px; }
    .left-panel h1 { font-size: 24px; font-weight: bold; }
    .left-panel .quote { margin-top: 20px; font-size: 18px; }

    .right-panel {
      flex: 1; padding: 40px; position: relative;
      display: flex; flex-direction: column; justify-content: center; align-items: center;
    }
    .logo-small { width: 80px; margin-bottom: 20px; }
    h2 { font-size: 32px; color: #2196f3; margin-bottom: 10px; }
    .subtext { font-size: 14px; color: #2196f3; margin-bottom: 30px; }
    .forgot-form {
      display: flex; flex-direction: column; gap: 15px;
      width: 80%; max-width: 300px;
    }
    .forgot-form input {
      padding: 12px; border: 1px solid #999;
      border-radius: 12px; font-size: 16px; outline: none;
    }
    .reset-btn {
      padding: 12px; background-color: #2196f3;
      color: white; border: none; border-radius: 20px;
      font-size: 14px; cursor: pointer;
      transition: all 0.3s ease, transform 0.3s ease;
    }
    .reset-btn:hover { background-color: #e0e0e0; color: #2196f3; }
    .back-btn {
      position: absolute; top: 20px; right: 30px;
      padding: 6px 14px; border: 2px solid #2196f3;
      color: #2196f3; background-color: transparent;
      border-radius: 20px; font-size: 12px; font-weight: bold;
      text-decoration: none; transition: all 0.3s ease, transform 0.3s ease;
    }
    .back-btn:hover { background-color: #2196f3; color: white; }
    .error {
      color: red;
      font-size: 13px;
      margin-top: 10px;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="left-panel">
      <img src="images/logo-putih.svg" alt="Logo" class="logo" />
      <h1>PERPUSTAKAAN DAFFA</h1>
      <p class="quote">"Ayo Baca Buku!”<br />- Daffa</p>
    </div>

    <div class="right-panel">
      <a href="auth.php" class="back-btn">BACK</a>
      <img src="images/logo-biru.svg" alt="Logo" class="logo-small" />
      <h2>Lupa Password</h2>
      <p class="subtext">Masukkan Nama Pengguna Anda</p>

      <form method="POST" class="forgot-form">
        <input type="text" name="username" placeholder="Nama Pengguna" required />
        <button type="submit" class="reset-btn">RESET PASSWORD</button>
        <?php if (isset($error)) { echo "<div class='error'>$error</div>"; } ?>
      </form>
    </div>
  </div>
</body>
</html>
