<?php
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/db.php';

// Proses toggle status (Hide/Show) produk
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $target_status = $_GET['toggle_status'];
    
    if ($target_status === 'active' || $target_status === 'hidden') {
        $stmt_toggle = $pdo->prepare("UPDATE produk SET status = ? WHERE id_produk = ?");
        $stmt_toggle->execute([$target_status, $id]);
    }
    header("Location: index.php");
    exit;
}

// Proses hapus produk
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Ambil info gambar untuk dihapus dari folder uploads jika ada
    $stmt_img = $pdo->prepare("SELECT gambar FROM produk WHERE id_produk = ?");
    $stmt_img->execute([$id]);
    $prod = $stmt_img->fetch(PDO::FETCH_ASSOC);
    if ($prod && !empty($prod['gambar'])) {
        $file_path = "../uploads/" . $prod['gambar'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = ?");
    $stmt->execute([$id]);
    header("Location: index.php");
    exit;
}

// Ambil semua data produk beserta nama kategori dan foto galeri pertama sebagai cadangan
$stmt = $pdo->query("
    SELECT p.*, k.nama_kategori, 
           (SELECT nama_file FROM galeri_produk WHERE id_produk = p.id_produk ORDER BY id_galeri ASC LIMIT 1) as galeri_gambar 
    FROM produk p 
    JOIN kategori_produk k ON p.id_kategori = k.id_kategori 
    ORDER BY p.id_produk ASC
");
$produk_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Produk - Bisonroge Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Admin -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse text-white min-vh-100 p-3">
                <h4 class="text-center py-3 fw-bold border-bottom border-secondary">BISONROGE</h4>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item mb-2">
                        <a href="../index.php" class="nav-link text-white">
                            <i class="fa-solid fa-house me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="index.php" class="nav-link text-white active bg-primary rounded">
                            <i class="fa-solid fa-shirt me-2"></i> Data Produk
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="../kategori/index.php" class="nav-link text-white">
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
                    <h2 class="fw-bold">Daftar Produk Bisonroge</h2>
                    <a href="create.php" class="btn btn-primary rounded-0">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Produk
                    </a>
                </div>

                <div class="card border-0 shadow-sm rounded-0">
                    <div class="card-body">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Gambar</th>
                                    <th>ID Produk</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga (Rp)</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($produk_list)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">Belum ada data produk.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($produk_list as $row): ?>
                                    <tr>
                                        <td>
                                            <?php 
                                                // Gunakan gambar utama jika ada, jika kosong gunakan galeri pertama
                                                $display_img = !empty($row['gambar']) ? $row['gambar'] : ($row['galeri_gambar'] ?? '');
                                            ?>
                                            <?php if (!empty($display_img) && file_exists("../uploads/" . $display_img)): ?>
                                                <img src="../uploads/<?= htmlspecialchars($display_img); ?>" class="rounded" width="50" height="50" style="object-fit: cover;">
                                            <?php else: ?>
                                                <span class="badge bg-secondary">No Image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($row['id_produk']); ?></strong></td>
                                        <td><?= htmlspecialchars($row['nama_produk']); ?></td>
                                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($row['nama_kategori']); ?></span></td>
                                        <td>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php 
                                                $stok_val = intval($row['stok'] ?? 0);
                                                if ($stok_val <= 0) {
                                                    echo '<span class="badge bg-danger">Habis (0 pcs)</span>';
                                                } elseif ($stok_val <= 3) {
                                                    echo '<span class="badge bg-warning text-dark">Tipis (' . $stok_val . ' pcs)</span>';
                                                } else {
                                                    echo '<span class="badge bg-success">' . $stok_val . ' pcs</span>';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $prod_status = $row['status'] ?? 'active';
                                                if ($prod_status === 'hidden'): 
                                            ?>
                                                <span class="badge bg-secondary">Hidden</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <!-- Tombol Hide / Show -->
                                            <?php if (($row['status'] ?? 'active') === 'hidden'): ?>
                                                <a href="index.php?toggle_status=active&id=<?= $row['id_produk']; ?>" class="btn btn-success btn-sm rounded-0" title="Tampilkan di Toko"><i class="fa-solid fa-eye"></i></a>
                                            <?php else: ?>
                                                <a href="index.php?toggle_status=hidden&id=<?= $row['id_produk']; ?>" class="btn btn-secondary btn-sm rounded-0" title="Sembunyikan dari Toko"><i class="fa-solid fa-eye-slash"></i></a>
                                            <?php endif; ?>

                                            <a href="edit.php?id=<?= $row['id_produk']; ?>" class="btn btn-warning btn-sm rounded-0 text-white" title="Edit Produk"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <a href="index.php?hapus=<?= $row['id_produk']; ?>" class="btn btn-danger btn-sm rounded-0" title="Hapus Permanen" onclick="return confirm('Yakin ingin menghapus produk ini secara permanen?')"><i class="fa-solid fa-trash"></i></a>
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