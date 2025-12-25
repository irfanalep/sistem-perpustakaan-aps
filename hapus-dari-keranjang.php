<?php
session_start();

// Periksa apakah request adalah AJAX dan book_id disediakan
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' && isset($_POST['book_id'])) {
    $book_id_to_remove = $_POST['book_id'];
    $response = ['success' => false, 'message' => ''];

    // Pastikan keranjang ada di sesi
    if (isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])) {
        // Hapus item dari keranjang berdasarkan book_id
        if (isset($_SESSION['keranjang'][$book_id_to_remove])) {
            unset($_SESSION['keranjang'][$book_id_to_remove]);
            $response['success'] = true;
            $response['message'] = 'Buku berhasil dihapus dari keranjang.';
        } else {
            $response['message'] = 'Buku tidak ditemukan di keranjang.';
        }
    } else {
        $response['message'] = 'Keranjang kosong.';
    }

    // Mengirim respons sebagai JSON
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;

} else {
    // Jika bukan request AJAX atau book_id tidak ada, berikan error
    header("HTTP/1.1 403 Forbidden");
    echo "Akses tidak diizinkan.";
    exit;
}
?>