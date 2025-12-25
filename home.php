<?php
require 'config.php';

// Memulai session di awal file
session_start();

// Cek apakah pengguna sudah login
$isLoggedIn = isset($_SESSION['user_id']);

// Ambil semua data buku dari database
$stmt = $conn->query("SELECT * FROM books");
$bukuList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Definisikan kategori-kategori tetap yang ingin Anda tampilkan
$fixedCategories = [
    "Fiksi",
    "Non-Fiksi",
    "Sains",
    "Sejarah",
    "Biografi",
    "Romance", // Contoh kategori tambahan
    "Self-Improvement"     // Contoh kategori tambahan
];

// Pisahkan buku rekomendasi
$bukuRekomendasi = [];
foreach ($bukuList as $buku) {
    // Asumsi: Kategori rekomendasi ditandai dengan kata 'rekomendasi' (case-insensitive)
    // Anda bisa menyesuaikan logika ini jika ada kolom atau kriteria lain untuk rekomendasi
    if (stripos($buku['kategori'], 'rekomendasi') !== false) {
        $bukuRekomendasi[] = $buku;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Perpustakaan Daffa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" />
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

        /* Style untuk tombol login di sidebar */
        .sidebar .login-btn {
            display: block;
            background-color: #2ecc71;
            /* Warna hijau untuk tombol login */
            color: #fff;
            text-align: center;
            padding: 10px 12px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 20px;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .sidebar .login-btn:hover {
            background-color: #27ae60;
            color: #fff;
            /* Pastikan teks tetap putih saat hover */
        }

        .main {
            margin-left: 240px;
            padding: 20px;
        }

        .header {
            margin: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .search-bar {
            flex-grow: 1;
            margin-left: 20px;
        }

        .search-bar input {
            width: 85%;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #ccc;
        }

        .category-buttons {
            margin-bottom: 20px;
        }

        .category-buttons button {
            margin: 10px;
            padding: 10px 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            background-color: #dcdde1;
            color: #2f3640;
            transition: background-color 0.3s, color 0.3s;
        }

        .category-buttons button:hover {
            background-color: #3498db;
            color: white;
        }

        .category-buttons button.active {
            background-color: #3498db;
            color: #fff;
        }

        .book-list {
            margin: 15px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 20px;
        }

        .book-card {
            background-color: #fff;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            cursor: pointer;
        }

        .book-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .book-card h4 {
            margin: 10px 0 5px;
            font-size: 16px;
        }

        .book-card p {
            margin: 0;
            font-size: 14px;
            color: #718093;
        }

        .not-found {
            font-size: 18px;
            color: #e84118;
            font-weight: bold;
            display: none;
            margin-left: 20px;
        }

        .sidebar a i {
            margin-right: 8px;
            /* Memberi sedikit jarak antara ikon dan teks */
        }

        /* Styles for Recommendation Carousel */
        .recommendation-section {
            margin: 15px;
            background-color: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            display: none;
            /* Hidden by default, shown when Recommendation is active */
        }

        .recommendation-section h2 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 20px;
            color: #3498db;
        }

        .carousel-container {
            position: relative;
            overflow: hidden;
            /* Hide overflow for smooth slide */
        }

        .carousel-track {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }

        .carousel-item {
            flex: 0 0 200px;
            /* Adjust width as needed for each slide item */
            margin-right: 20px;
            /* Space between items */
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            cursor: pointer;
            height: auto;
            /* Ensure height adjusts to content */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .carousel-item img {
            width: 100%;
            height: 300px;
            /* Smaller height for carousel images */
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .carousel-item h4 {
            margin: 10px 0 5px;
            font-size: 15px;
        }

        .carousel-item p {
            margin: 0;
            font-size: 13px;
            color: #718093;
        }

        .carousel-button {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background-color: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            z-index: 10;
            border-radius: 50%;
            font-size: 18px;
        }

        .carousel-button.prev {
            left: 10px;
        }

        .carousel-button.next {
            right: 10px;
        }

        .carousel-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .no-recommendations {
            text-align: center;
            color: #e84118;
            font-weight: bold;
            font-size: 16px;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2 style="font-size: 18px;"><img src="images/logo-putih.svg" width="25">Sistem Perpustakaan</h2>
        <a href="home.php" class="active-link">
            <i class="fas fa-home"></i> Home
        </a>
        <?php if ($isLoggedIn): // Tampilkan menu ini jika user sudah login 
        ?>
            <a href="peminjaman.php">
                <i class="fas fa-book-reader"></i> Peminjaman
            </a>
            <a href="akun.php">
                <i class="fas fa-user-circle"></i> Akun
            </a>
            <a href="bantuan.php">
                <i class="fas fa-question-circle"></i> Bantuan
            </a>
            <a href="keluar.php">
                <i class="fas fa-sign-out-alt"></i> Keluar
            </a>
        <?php else: // Tampilkan tombol login jika user belum login 
        ?>
            <a href="auth.php" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        <?php endif; ?>
    </div>

    <div class="main">
        <div class="header">
            <h1 id="mainTitle"></h1>
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Cari Judul/Pengarang/ISBN...">
            </div>
        </div>

        <div class="category-buttons">
            <button class="filter-btn active" data-category="rekomendasi">Rekomendasi</button>
            <?php foreach ($fixedCategories as $k): ?>
                <button class="filter-btn" data-category="<?= strtolower($k) ?>"><?= htmlspecialchars($k) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="recommendation-section" id="recommendationSection">
            <h2>Rekomendasi</h2>
            <?php if (!empty($bukuRekomendasi)): ?>
                <div class="carousel-container">
                    <button class="carousel-button prev" id="carouselPrevBtn"><i class="fas fa-chevron-left"></i></button>
                    <div class="carousel-track" id="carouselTrack">
                        <?php foreach ($bukuRekomendasi as $buku): ?>
                            <div class="carousel-item book-card" onclick="location.href='informasibuku.php?id=<?= $buku['book_id'] ?>'">
                                <img src="<?= htmlspecialchars($buku['gambar_path']) ?>" alt="Sampul">
                                <h4><?= htmlspecialchars($buku['judul']) ?></h4>
                                <p><?= htmlspecialchars($buku['penulis']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-button next" id="carouselNextBtn"><i class="fas fa-chevron-right"></i></button>
                </div>
            <?php else: ?>
                <p class="no-recommendations">Tidak ada buku rekomendasi saat ini.</p>
            <?php endif; ?>
        </div>

        <div class="book-list" id="bookList">
            <?php foreach ($bukuList as $buku): ?>
                <div class="book-card" data-categories="<?= strtolower($buku['kategori']) ?>" onclick="location.href='informasibuku.php?id=<?= $buku['book_id'] ?>'">
                    <img src="<?= htmlspecialchars($buku['gambar_path']) ?>" alt="Sampul">
                    <h4><?= htmlspecialchars($buku['judul']) ?></h4>
                    <p><?= htmlspecialchars($buku['penulis']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="not-found" id="notFound">Buku tidak ditemukan.</div>
    </div>

    <script>
        const filterButtons = document.querySelectorAll(".filter-btn");
        const allBookCards = document.querySelectorAll(".book-card"); // Mengambil semua kartu buku (termasuk di carousel)
        const bookListCards = document.querySelectorAll("#bookList .book-card"); // Hanya kartu buku di bagian daftar buku umum
        const searchInput = document.getElementById("searchInput");
        const notFound = document.getElementById("notFound");
        const recommendationSection = document.getElementById("recommendationSection");
        const bookListSection = document.getElementById("bookList");
        const mainTitle = document.getElementById("mainTitle");

        // Carousel elements
        const carouselTrack = document.getElementById("carouselTrack");
        const carouselPrevBtn = document.getElementById("carouselPrevBtn");
        const carouselNextBtn = document.getElementById("carouselNextBtn");
        let carouselPosition = 0;
        const carouselItemWidth = 220; // Width of one carousel item (200px + 20px margin-right)
        const slideIntervalTime = 5000; // 5 detik
        let autoSlideInterval; // Variable to hold the interval ID

        // Function to move to the next slide
        function moveToNextSlide() {
            const maxScroll = carouselTrack.scrollWidth - carouselTrack.clientWidth;
            // Calculate next position
            let nextPosition = carouselPosition + carouselItemWidth; // Move by 1 item

            // If we're at or near the end, loop back to the beginning
            if (nextPosition >= maxScroll && maxScroll > 0) {
                carouselPosition = 0;
            } else {
                carouselPosition = nextPosition;
            }

            carouselTrack.style.transform = `translateX(-${carouselPosition}px)`;
            updateCarouselButtons();
        }

        // Function to start the auto-slide
        function startAutoSlide() {
            clearInterval(autoSlideInterval); // Clear any existing interval
            if (carouselTrack.children.length > 0) {
                autoSlideInterval = setInterval(moveToNextSlide, slideIntervalTime);
            }
        }

        // Function to stop the auto-slide
        function stopAutoSlide() {
            clearInterval(autoSlideInterval);
        }

        // Function to update carousel buttons state
        function updateCarouselButtons() {
            const maxScroll = carouselTrack.scrollWidth - carouselTrack.clientWidth;
            carouselPrevBtn.disabled = carouselPosition === 0;
            carouselNextBtn.disabled = carouselPosition >= maxScroll || maxScroll <= 0;
        }

        // Function to handle filtering and searching books
        function filterAndSearchBooks(category = null, query = '') {
            let foundInList = false;

            // Jika ada query pencarian, nonaktifkan semua tombol kategori
            if (query !== '') {
                filterButtons.forEach(btn => btn.classList.remove("active"));
                // Sembunyikan rekomendasi dan tampilkan daftar buku umum
                recommendationSection.style.display = "none";
                bookListSection.style.display = "grid";
                mainTitle.textContent = "Hasil Pencarian";
                stopAutoSlide(); // Hentikan auto-slide saat melakukan pencarian
            } else if (category === "rekomendasi") {
                recommendationSection.style.display = "block";
                bookListSection.style.display = "none";
                mainTitle.textContent = "Buku Rekomendasi";
                startAutoSlide(); // Mulai auto-slide saat rekomendasi aktif
            } else {
                recommendationSection.style.display = "none";
                bookListSection.style.display = "grid";
                mainTitle.textContent = "Buku " + (category ? document.querySelector(`.filter-btn[data-category="${category}"]`).textContent : "Semua Buku");
                stopAutoSlide(); // Hentikan auto-slide jika bukan rekomendasi
            }

            // Iterate through general book list cards (outside carousel)
            bookListCards.forEach((card) => {
                const title = card.querySelector("h4").textContent.toLowerCase();
                const author = card.querySelector("p").textContent.toLowerCase();
                const cardCategories = card.getAttribute("data-categories").split(',').map(cat => cat.trim());

                const matchesCategory = (category === null || category === "all" || cardCategories.includes(category) || category === "rekomendasi" && cardCategories.includes('rekomendasi'));
                const matchesSearch = (query === '' || title.includes(query) || author.includes(query) || cardCategories.some(cat => cat.includes(query)));

                if (matchesCategory && matchesSearch) {
                    card.style.display = "block";
                    foundInList = true;
                } else {
                    card.style.display = "none";
                }
            });

            // Handle visibility of recommendation section books based on search/category
            const carouselItems = carouselTrack.querySelectorAll('.carousel-item');
            if (query !== '') {
                // Sembunyikan semua item carousel saat pencarian aktif
                carouselItems.forEach(item => item.style.display = "none");
            } else if (category === "rekomendasi") {
                // Tampilkan semua item carousel saat kategori rekomendasi aktif
                carouselItems.forEach(item => item.style.display = "flex");
            } else {
                // Sembunyikan semua item carousel saat kategori non-rekomendasi aktif
                carouselItems.forEach(item => item.style.display = "none");
            }

            // Tampilkan atau sembunyikan pesan "Buku tidak ditemukan"
            // Hanya tampilkan jika bookListSection aktif dan tidak ada hasil
            if (bookListSection.style.display === "grid") {
                notFound.style.display = foundInList ? "none" : "block";
            } else {
                notFound.style.display = "none"; // Selalu sembunyikan jika rekomendasi aktif
            }
        }


        // Event Listeners for Category Buttons
        filterButtons.forEach((button) => {
            button.addEventListener("click", () => {
                filterButtons.forEach((btn) => btn.classList.remove("active"));
                button.classList.add("active");
                searchInput.value = ""; // Clear search input when category is clicked

                const selectedCategory = button.getAttribute("data-category");
                filterAndSearchBooks(selectedCategory, ''); // Panggil fungsi utama dengan kategori terpilih
            });
        });

        // Event Listener for Search Input
        searchInput.addEventListener("input", () => {
            const query = searchInput.value.toLowerCase();
            // Nonaktifkan semua tombol kategori saat pencarian aktif
            filterButtons.forEach(btn => btn.classList.remove("active"));
            filterAndSearchBooks(null, query); // Panggil fungsi utama dengan query pencarian
        });

        // Carousel Navigation
        carouselPrevBtn.addEventListener('click', () => {
            stopAutoSlide();
            carouselPosition = Math.max(0, carouselPosition - carouselItemWidth); // Move by 1 item
            carouselTrack.style.transform = `translateX(-${carouselPosition}px)`;
            updateCarouselButtons();
            startAutoSlide();
        });

        carouselNextBtn.addEventListener('click', () => {
            stopAutoSlide();
            moveToNextSlide();
            startAutoSlide();
        });

        // Initial Load
        document.addEventListener('DOMContentLoaded', () => {
            // Pastikan tombol "Rekomendasi" aktif secara default saat halaman dimuat
            document.querySelector('.filter-btn[data-category="rekomendasi"]').classList.add('active');
            filterAndSearchBooks("rekomendasi", ''); // Panggil fungsi untuk menampilkan rekomendasi di awal
            updateCarouselButtons(); // Perbarui status tombol carousel
        });
    </script>
</body>

</html>