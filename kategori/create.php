<?php
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori   = $_POST['id_kategori'];
    $nama_kategori = $_POST['nama_kategori'];

    $stmt = $pdo->prepare("INSERT INTO kategori_produk (id_kategori, nama_kategori) VALUES (?, ?)");
    $stmt->execute([$id_kategori, $nama_kategori]);

    header("Location: index.php");
    exit;
}
?>

<?php
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/db.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Kategori - Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5" style="max-width: 500px;">
        <h2 class="mb-4 fw-bold">Tambah Kategori Baru</h2>
        <form method="POST" class="bg-white p-4 shadow-sm rounded-0">
            <div class="mb-3">
                <label class="form-label fw-semibold">ID Kategori (Contoh: KAT06)</label>
                <input type="text" name="id_kategori" class="form-control rounded-0" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Kategori</label>
                <input type="text" name="nama_kategori" class="form-control rounded-0" required>
            </div>
            <button type="submit" class="btn btn-success rounded-0 px-4">Simpan Kategori</button>
            <a href="index.php" class="btn btn-secondary rounded-0">Batal</a>
        </form>
    </div>
</body>
</html>