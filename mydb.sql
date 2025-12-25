CREATE DATABASE IF NOT EXISTS perpustakaan;
USE perpustakaan;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- TABEL BUKU
CREATE TABLE buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    pengarang VARCHAR(100),
    penerbit VARCHAR(100),
    tahun_terbit YEAR,
    deskripsi TEXT,
    bahasa VARCHAR(50),
    subjek VARCHAR(100),
    cover VARCHAR(255), -- path gambar
    jumlah_stok INT DEFAULT 0,
    lokasi_perpustakaan VARCHAR(100)
);

-- TABEL FAVORIT
CREATE TABLE buku_favorit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    buku_id INT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
);

-- TABEL PEMINJAMAN
CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    buku_id INT,
    tanggal_pinjam DATE,
    tanggal_kembali DATE,
    status ENUM('Diproses', 'Dipinjam', 'Dikembalikan', 'Ditolak') DEFAULT 'Diproses',
    catatan TEXT,
    lokasi_pengambilan VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
);

-- TABEL OTP / RESET PASSWORD
CREATE TABLE otp_reset (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    kode_otp VARCHAR(10),
    waktu_kedaluwarsa DATETIME
);

-- TABEL PENGADUAN / BANTUAN
CREATE TABLE bantuan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    pesan TEXT NOT NULL,
    waktu_kirim DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100),
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255)
);
