<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE pelanggan_id = ?");
$stmt->execute([$id]);
$pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pelanggan) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = $_POST['nama_pelanggan'];
    $telepon = $_POST['no_telepon_pelanggan'];
    $alamat = $_POST['alamat_pelanggan'];

    $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, no_telepon_pelanggan = ?, alamat_pelanggan = ? WHERE pelanggan_id = ?");
    $stmt->execute([$nama, $telepon, $alamat, $id]);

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
    <title>Edit Pelanggan - Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5" style="max-width: 500px;">
        <h2 class="mb-4 fw-bold">Edit Data Pelanggan</h2>
        <form method="POST" class="bg-white p-4 shadow-sm rounded-0">
            <div class="mb-3">
                <label class="form-label fw-semibold">ID Pelanggan</label>
                <input type="text" class="form-control rounded-0 bg-light" value="<?= htmlspecialchars($pelanggan['pelanggan_id']); ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Pelanggan</label>
                <input type="text" name="nama_pelanggan" class="form-control rounded-0" value="<?= htmlspecialchars($pelanggan['nama_pelanggan']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">No. Telepon / HP</label>
                <input type="text" name="no_telepon_pelanggan" class="form-control rounded-0" value="<?= htmlspecialchars($pelanggan['no_telepon_pelanggan']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Alamat Lengkap</label>
                <textarea name="alamat_pelanggan" class="form-control rounded-0" rows="3" required><?= htmlspecialchars($pelanggan['alamat_pelanggan']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary rounded-0 px-4">Simpan Perubahan</button>
            <a href="index.php" class="btn btn-secondary rounded-0">Batal</a>
        </form>
    </div>
</body>
</html>