<?php
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/db.php';

// Proses hapus kategori
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM kategori_produk WHERE id_kategori = ?");
    $stmt->execute([$id]);
    header("Location: index.php");
    exit;
}

// Ambil semua data kategori
$stmt = $pdo->query("SELECT * FROM kategori_produk ORDER BY id_kategori ASC");
$kategori_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Kategori - Bisonroge Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Lengkap dengan Menu Pengaturan Website -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse text-white min-vh-100 p-3">
                <h4 class="text-center py-3 fw-bold border-bottom border-secondary">BISONROGE</h4>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item mb-2">
                        <a href="../index.php" class="nav-link text-white">
                            <i class="fa-solid fa-house me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="../produk/index.php" class="nav-link text-white">
                            <i class="fa-solid fa-shirt me-2"></i> Data Produk
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="index.php" class="nav-link text-white active bg-primary rounded">
                            <i class="fa-solid fa-tags me-2"></i> Data Kategori
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="../pelanggan/index.php" class="nav-link text-white">
                            <i class="fa-solid fa-users me-2"></i> Data Pelanggan
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="../pesanan.php" class="nav-link text-white">
                            <i class="fa-solid fa-receipt me-2"></i> Rekap Pesanan
                        </a>
                    </li>
                    <!-- Menu Pengaturan Website -->
                    <li class="nav-item mb-2">
                        <a href="../pengaturan.php" class="nav-link text-white">
                            <i class="fa-solid fa-gear me-2"></i> Pengaturan Website
                        </a>
                    </li>
                    <!-- Tombol Kembali ke Shop -->
                    <li class="nav-item mb-2 mt-3 border-top border-secondary pt-3">
                        <a href="../shop.php" class="nav-link text-warning fw-semibold">
                            <i class="fa-solid fa-store me-2"></i> Lihat Toko (Shop)
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="../logout.php" class="nav-link text-danger">
                            <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold">Daftar Kategori Produk</h2>
                    <a href="create.php" class="btn btn-primary rounded-0">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Kategori
                    </a>
                </div>

                <div class="card border-0 shadow-sm rounded-0">
                    <div class="card-body">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID Kategori</th>
                                    <th>Nama Kategori</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($kategori_list)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">Belum ada data kategori.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($kategori_list as $kat): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($kat['id_kategori']); ?></strong></td>
                                        <td><?= htmlspecialchars($kat['nama_kategori']); ?></td>
                                        <td class="text-end">
                                            <a href="edit.php?id=<?= $kat['id_kategori']; ?>" class="btn btn-warning btn-sm rounded-0 text-white"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <a href="index.php?hapus=<?= $kat['id_kategori']; ?>" class="btn btn-danger btn-sm rounded-0" onclick="return confirm('Yakin ingin menghapus kategori ini?')"><i class="fa-solid fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>