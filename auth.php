<?php
session_start();
require_once 'config.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$errors = [];

// Tambahkan ini untuk error handling PDO yang lebih baik
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Login
    if (isset($_POST['login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        try { // Menambahkan try-catch untuk login juga
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];

                // Log login ke login_logs
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $login_time = date('Y-m-d H:i:s');

                $logStmt = $conn->prepare("INSERT INTO login_logs (user_id, email, login_time, ip_address) VALUES (:user_id, :email, :login_time, :ip_address)");
                $logStmt->execute([
                    ':user_id' => $user['user_id'],
                    ':email' => $user['email'],
                    ':login_time' => $login_time,
                    ':ip_address' => $ip_address
                ]);

                // Redirect berdasarkan role
                if ($user['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: home.php");
                }
                exit;
            } else {
                $errors[] = "Username atau password salah.";
            }
        } catch (PDOException $e) {
            $errors[] = "Error saat login: " . $e->getMessage();
        }
    }

    // Sign-up
    if (isset($_POST['signup'])) {
        $nama_depan = $_POST['nama_depan'] ?? '';
        $nama_belakang = $_POST['nama_belakang'] ?? '';
        $telepon = $_POST['telepon'] ?? '';
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

         {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            try {
                // Cek username/email duplikat
                $check = $conn->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
                $check->execute([':username' => $username, ':email' => $email]);

                if ($check->fetch()) {
                    $errors[] = "Username atau email sudah digunakan.";
                } else {
                    // *** PERBAIKAN UTAMA ADA DI BARIS DI BAWAH INI ***
                    // Menggunakan nama kolom yang SESUAI dengan database Anda: nama_depan, nama_belakang, telepon
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, nama_depan, nama_belakang, telepon) VALUES (:username, :email, :password, 'user', :nama_depan, :nama_belakang, :telepon)");
                    $stmt->execute([
                        ':username' => $username,
                        ':email' => $email,
                        ':password' => $hashed,
                        ':nama_depan' => $nama_depan,
                        ':nama_belakang' => $nama_belakang,
                        ':telepon' => $telepon
                    ]);

                    // Redirect ke home
                    $_SESSION['user_id'] = $conn->lastInsertId();
                    $_SESSION['role'] = 'user';
                    header("Location: home.php");
                    exit;
                }
            } catch (PDOException $e) {
                // Ini akan menangkap dan menampilkan error SQL yang lebih detail
                $errors[] = "Error saat mendaftar: " . $e->getMessage();
                // Anda bisa menambahkan detail lain untuk debugging:
                // $errors[] = "SQLSTATE: " . $e->getCode();
                // $errors[] = "SQL Query: INSERT INTO users (username, email, password, role, nama_depan, nama_belakang, telepon) VALUES (:username, :email, :password, 'user', :nama_depan, :nama_belakang, :telepon)";
                // $errors[] = "Bound values: " . print_r([
                //     ':username' => $username,
                //     ':email' => $email,
                //     ':password' => '***HASHED_PASSWORD***', // Jangan tampilkan hash password
                //     ':nama_depan' => $nama_depan,
                //     ':nama_belakang' => $nama_belakang,
                //     ':telepon' => $telepon
                // ], true);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login & Sign Up - Perpustakaan Daffa</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat&display=swap" />
    <style>
      * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'Montserrat', sans-serif;
      }

      body,
      html {
        height: 100%;
        background: #f0f0f0;
      }

      .container {
        display: flex;
        height: 100vh;
      }

      .left-panel,
      .right-panel {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 40px;
        transition: all 0.5s ease;
      }

      .left-panel {
      background-color: #2196f3; color: white; flex: 1;
      display: flex; flex-direction: column; align-items: center;
      justify-content: center; border-top-right-radius: 100px;
      border-bottom-right-radius: 100px; text-align: center;
      }

      .right-panel {
      flex: 1; padding: 40px; position: relative;
      display: flex; flex-direction: column; justify-content: center; align-items: center;
      }

      .logo {
        width: 80px;
        margin-bottom: 20px;
      }

      h1, h2 {
        font-size: 28px;
        margin-bottom: 10px;
      }

      .info-text {
        color: #2196f3;
        margin-bottom: 20px;
      }

      form {
        width: 100%;
        max-width: 400px;
      }

      .input-row {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
      }

      input {
        flex: 1;
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 10px;
        font-size: 14px;
      }

      .btn {
        padding: 14px;
        width: 100%;
        background-color: #2196f3;
        color: white;
        border: none;
        border-radius: 15px;
        font-size: 16px;
        cursor: pointer;
        margin-top: 10px;
      }

      .btn:hover {
        background-color: #e0e0e0;
        color: #2196f3;
      }

      .toggle-btn {
        background: transparent;
        border: 2px solid #fff;
        color: white;
        padding: 10px 20px;
        border-radius: 15px;
        cursor: pointer;
        margin-top: 20px;
      }

      .toggle-btn:hover {
        background-color: white;
        color: #2196f3;
      }

      .hidden {
        display: none;
      }

      /* Style untuk menampilkan errors */
      .error-messages {
          color: red;
          margin-bottom: 15px;
          list-style-type: none;
          padding: 0;
          text-align: center;
      }
      .error-messages li {
          margin-bottom: 5px;
      }
    </style>
  </head>
  <body>

    <div class="container">
      <div class="left-panel">
        <img src="images/logo-putih.svg" alt="Logo" class="logo" />
        <h2>PERPUSTAKAAN DAFFA</h2>
        <p id="toggle-text">Pengguna Baru? Sign up sekarang!</p>
        <button class="toggle-btn" onclick="toggleForm()" id="toggle-button">SIGN UP</button>
      </div>

      <div class="right-panel">
        <?php if (!empty($errors)): ?>
            <ul class="error-messages">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div id="login-form">
          <h1>Selamat datang !!</h1>
          <p class="info-text">Masukkan Informasi Akun anda</p>
          <form method="POST">
            <input type="text" name="username" placeholder="Nama Pengguna" required />
            <input type="password" name="password" placeholder="Password" required />
            <button type="submit" name="login" class="btn">SIGN IN</button>
            <a href="forgot-password.php">Lupa Password?</a>
          </form>
        </div>

        <div id="signup-form" class="hidden">
          <h1>Sign Up</h1>
          <p class="info-text">Masukkan Informasi untuk Mendaftar</p>
          <form method="POST">
            <div class="input-row">
              <input type="text" name="nama_depan" placeholder="Nama Depan" required />
              <input type="text" name="nama_belakang" placeholder="Nama Belakang" required />
            </div>
            <div class="input-row">
              <input type="tel" name="telepon" placeholder="Nomor Telepon" required />
              <input type="email" name="email" placeholder="Email" required />
            </div>
            <div class="input-row">
              <input type="text" name="username" placeholder="Nama Pengguna" required />
              <input type="password" name="password" placeholder="Password" required />
            </div>
            <input type="password" name="confirm_password" placeholder="Konfirmasi Password" required />
            <button type="submit" name="signup" class="btn">SIGN UP</button>
          </form>
        </div>
      </div>
    </div>

    <script>
      function toggleForm() {
        const login = document.getElementById("login-form");
        const signup = document.getElementById("signup-form");
        const toggleBtn = document.getElementById("toggle-button");
        const toggleText = document.getElementById("toggle-text");

        if (signup.classList.contains("hidden")) {
          signup.classList.remove("hidden");
          login.classList.add("hidden");
          toggleBtn.textContent = "SIGN IN";
          toggleText.textContent = "Sudah punya akun? Sign in sekarang!";
        } else {
          signup.classList.add("hidden");
          login.classList.remove("hidden");
          toggleBtn.textContent = "SIGN UP";
          toggleText.textContent = "Pengguna Baru? Sign up sekarang!";
        }
      }
    </script>
  </body>
</html>