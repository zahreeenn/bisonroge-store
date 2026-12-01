<?php
session_start();

// Cek keamanan login admin
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../config/db.php';


$id = $_GET['id'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM kategori_produk WHERE id_kategori = ?");
$stmt->execute([$id]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kategori) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = $_POST['nama_kategori'];

    $stmt = $pdo->prepare("UPDATE kategori_produk SET nama_kategori = ? WHERE id_kategori = ?");
    $stmt->execute([$nama_kategori, $id]);

    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kategori - Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5" style="max-width: 500px;">
        <h2 class="mb-4 fw-bold">Edit Kategori</h2>
        <form method="POST" class="bg-white p-4 shadow-sm rounded-0">
            <div class="mb-3">
                <label class="form-label fw-semibold">ID Kategori (Tidak dapat diubah)</label>
                <input type="text" class="form-control rounded-0 bg-light" value="<?= htmlspecialchars($kategori['id_kategori']); ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Kategori</label>
                <input type="text" name="nama_kategori" class="form-control rounded-0" value="<?= htmlspecialchars($kategori['nama_kategori']); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary rounded-0 px-4">Perbarui Kategori</button>
            <a href="index.php" class="btn btn-secondary rounded-0">Batal</a>
        </form>
    </div>
</body>
</html>