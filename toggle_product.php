<?php
require_once 'config/db.php'; // Sesuaikan dengan letak koneksi database kamu

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];

    // Validasi status agar aman
    if ($status == 'active' || $status == 'hidden') {
        $stmt = $pdo->prepare("UPDATE produk SET status = ? WHERE id_produk = ?");
        $stmt->execute([$status, $id]);
    }
}

// Redirect kembali ke halaman admin produk (sesuaikan foldernya jika berbeda)
header("Location: produk/index.php");
exit();