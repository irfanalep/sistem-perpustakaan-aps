<?php
// Include your database connection file (config.php)
// Make sure this file contains the necessary code to establish a database connection using PDO.
include 'config.php';

$message = '';
$message_type = ''; // 'success' or 'error'

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Assuming a fixed user_id for now as it's not in the form.
    // In a real application, you would get this from a user session.
    // Replace with actual user ID from session or authentication
    // Example: $user_id = $_SESSION['user_id'];
    $user_id = 1; // Placeholder user ID

    $jenis_masalah = $_POST['jenis_masalah']; // Get selected value from dropdown
    $isi = $_POST['pesan'];
    $kontak_user = $_POST['email']; // Using email as kontak_user

    try {
        // Prepare SQL statement
        // For PDO, prepare method is called on the PDO object ($conn)
        $stmt = $conn->prepare("INSERT INTO bantuan (user_id, jenis_masalah, isi, kontak_user) VALUES (?, ?, ?, ?)");

        // Bind parameters
        // PDO bindParam requires variables by reference, bindValue works with values
        $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
        $stmt->bindParam(2, $jenis_masalah, PDO::PARAM_STR);
        $stmt->bindParam(3, $isi, PDO::PARAM_STR);
        $stmt->bindParam(4, $kontak_user, PDO::PARAM_STR);

        // Execute the statement
        $stmt->execute();

        $message = "Pengaduan Anda berhasil dikirim!";
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = 'error';
    }
}

// No need to close PDO connection explicitly, it will close when script ends
?>

<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bantuan</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
      crossorigin="anonymous"
    />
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

      .main {
        margin-left: 240px;
        padding: 30px;
      }

      .container {
        max-width: 800px;
        background-color: #ffffff;
        padding: 30px;
        margin: 0 auto;
        border-radius: 15px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      }

      .section-title {
        color: #2980b9;
        margin-bottom: 20px;
        text-align: center;
      }

      .contact-info {
        background-color: #ecf0f1;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 30px;
        color: #2c3e50;
      }

      .contact-info p {
        margin: 10px 0;
        font-size: 16px;
      }

      .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 15px;
      }

      .form-group label {
        font-weight: bold;
        margin-bottom: 6px;
        color: #34495e;
      }

      .form-group input,
      .form-group textarea,
      .form-group select { /* Added select to form-group styles */
        padding: 10px;
        border-radius: 8px;
        border: 1px solid #bdc3c7;
        background-color: #f9f9f9;
        color: #2c3e50;
        resize: vertical;
      }

      .form-group input:focus,
      .form-group textarea:focus,
      .form-group select:focus { /* Added select to focus styles */
        outline: 2px solid #3498db;
      }

      .submit-btn {
        background-color: #3498db;
        color: #fff;
        padding: 12px;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.3s ease;
      }

      .submit-btn:hover {
        background-color: #2980b9;
      }

      .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-weight: bold;
        text-align: center;
      }

      .alert.success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }

      .alert.error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
      }

      @media screen and (max-width: 768px) {
        .main {
          margin-left: 0;
        }
        .sidebar {
          display: none;
        }
      }

      .sidebar a i {
      margin-right: 8px; /* Memberi sedikit jarak antara ikon dan teks */
      }
    </style>
  </head>

  <body>
   <div class="sidebar">
  <h2><img src="images/logo-putih.svg" width="25"> Perpustakaan Daffa</h2>
  <a href="home.php">
    <i class="fas fa-home"></i> Home
  </a>
  <a href="peminjaman.php">
    <i class="fas fa-book-reader"></i> Peminjaman
  </a>
  <a href="akun.php">
    <i class="fas fa-user-circle"></i> Akun
  </a>
  <a href="bantuan.php"class="active-link">
    <i class="fas fa-question-circle"></i> Bantuan
  </a>
  <a href="keluar.php">
    <i class="fas fa-sign-out-alt"></i> Keluar
  </a>
</div>

    <div class="main">
      <div class="container">
        <h2 class="section-title">
          <i class="fa-solid fa-circle-info"></i> Bantuan & Kontak
        </h2>

        <div class="contact-info">
          <p>
            Jika Anda mengalami kendala dalam menggunakan sistem perpustakaan,<br />
            silakan hubungi admin melalui:
          </p>
          <p><strong>Email:</strong> admin@perpus.com</p>
          <p><strong>WhatsApp:</strong> +62 812-3456-7890</p>
        </div>

        <h2 class="section-title">Kirim Pengaduan Anda</h2>

        <?php if (!empty($message)): ?>
          <div class="alert <?php echo $message_type; ?>">
            <?php echo $message; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="bantuan.php">
          <div class="form-group">
            <label for="jenis_masalah">Jenis Masalah</label>
            <select id="jenis_masalah" name="jenis_masalah" required>
              <option value="kesulitan">Kesulitan</option>
              <option value="request_buku">Request Buku</option>
            </select>
          </div>

          <div class="form-group">
            <label for="email">Email Anda</label>
            <input
              type="email"
              id="email"
              name="email"
              placeholder="Masukkan email aktif"
              required
            />
          </div>

          <div class="form-group">
            <label for="pesan">Pesan atau Keluhan</label>
            <textarea
              id="pesan"
              name="pesan"
              rows="5"
              placeholder="Tulis pesan anda di sini..."
              required
            ></textarea>
          </div>

          <button type="submit" class="submit-btn">Kirim Pesan</button>
        </form>
      </div>
    </div>
  </body>
</html>