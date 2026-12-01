<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'config/db.php';

// Hitung total produk
$stmt_prod = $pdo->query("SELECT COUNT(*) FROM produk");
$total_produk = $stmt_prod->fetchColumn();

// Hitung total kategori
$stmt_kat = $pdo->query("SELECT COUNT(*) FROM kategori_produk");
$total_kategori = $stmt_kat->fetchColumn();

// Hitung total pesanan masuk
$stmt_trx = $pdo->query("SELECT COUNT(*) FROM transaksi_penjualan");
$total_pesanan = $stmt_trx->fetchColumn();

// Hitung total pendapatan (Revenue) dari seluruh transaksi sukses/masuk
$stmt_rev = $pdo->query("SELECT SUM(total_harga_jual) FROM transaksi_penjualan");
$total_pendapatan = $stmt_rev->fetchColumn() ?? 0;

// Ambil breakdown metode pembayaran
$stmt_metode = $pdo->query("
    SELECT metode_pembayaran, COUNT(*) as jumlah_transaksi, SUM(total_harga_jual) as subtotal_pendapatan 
    FROM transaksi_penjualan 
    GROUP BY metode_pembayaran 
    ORDER BY jumlah_transaksi DESC
");
$metode_list = $stmt_metode->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Owner - Bisonroge</title>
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
                        <a href="index.php" class="nav-link text-white active bg-primary rounded">
                            <i class="fa-solid fa-house me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="produk/index.php" class="nav-link text-white">
                            <i class="fa-solid fa-shirt me-2"></i> Data Produk
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="kategori/index.php" class="nav-link text-white">
                            <i class="fa-solid fa-tags me-2"></i> Data Kategori
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="pelanggan/index.php" class="nav-link text-white">
                            <i class="fa-solid fa-users me-2"></i> Data Pelanggan
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="pesanan.php" class="nav-link text-white">
                            <i class="fa-solid fa-receipt me-2"></i> Rekap Pesanan
                        </a>
                    </li>
                    <!-- Menu Pengaturan Website -->
                    <li class="nav-item mb-2">
                        <a href="pengaturan.php" class="nav-link text-white">
                            <i class="fa-solid fa-gear me-2"></i> Pengaturan Website
                        </a>
                    </li>
                    <!-- Tombol Kembali ke Shop -->
                    <li class="nav-item mb-2 mt-3 border-top border-secondary pt-3">
                        <a href="shop.php" class="nav-link text-warning fw-semibold">
                            <i class="fa-solid fa-store me-2"></i> Lihat Toko (Shop)
                        </a>
                    </li>
                    <li class="nav-item mb-2">
                        <a href="logout.php" class="nav-link text-danger">
                            <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 fw-bold">Dashboard Owner</h1>
                    <span class="text-muted"><?= date('l, d F Y'); ?></span>
                </div>

                <!-- Info Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm border-start border-primary border-4">
                            <div class="card-body">
                                <h5 class="text-muted fs-6">Total Pendapatan</h5>
                                <h4 class="fw-bold text-dark">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm border-start border-success border-4">
                            <div class="card-body">
                                <h5 class="text-muted fs-6">Total Pesanan</h5>
                                <h3 class="fw-bold text-dark"><?= $total_pesanan; ?> Transaksi</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm border-start border-warning border-4">
                            <div class="card-body">
                                <h5 class="text-muted fs-6">Katalog Produk</h5>
                                <h3 class="fw-bold text-dark"><?= $total_produk; ?> Item</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm border-start border-info border-4">
                            <div class="card-body">
                                <h5 class="text-muted fs-6">Kategori</h5>
                                <h3 class="fw-bold text-dark"><?= $total_kategori; ?> Kategori</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Breakdown Table -->
                <div class="card border-0 shadow-sm rounded-0 mb-4">
                    <div class="card-header bg-dark text-white py-3">
                        <h5 class="mb-0 fw-bold fs-6"><i class="fa-solid fa-wallet me-2"></i> Breakdown Metode Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Metode Pembayaran</th>
                                    <th>Jumlah Transaksi</th>
                                    <th class="text-end">Total Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($metode_list)): ?>
                                    <tr><td colspan="3" class="text-center py-3 text-muted">Belum ada data transaksi pembayaran.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($metode_list as $m): ?>
                                    <tr>
                                        <td><span class="badge bg-success"><?= htmlspecialchars($m['metode_pembayaran'] ?? ''); ?></span></td>
                                        <td><?= $m['jumlah_transaksi']; ?> pesanan</td>
                                        <td class="text-end fw-semibold">Rp <?= number_format($m['subtotal_pendapatan'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Action Banner -->
                <div class="p-4 bg-white rounded-0 shadow-sm border">
                    <h2>Manajemen Bisnis Clothing Bisonroge</h2>
                    <p class="text-muted small">Sistem Basis Data Terintegrasi untuk Pengelolaan Produk, Kategori, Pelanggan, dan Format Order.</p>
                    <hr class="my-3">
                    <div class="d-flex gap-2 flex-wrap">
                        <a class="btn btn-dark btn-sm rounded-0" href="produk/index.php" role="button">
                            <i class="fa-solid fa-folder-open me-2"></i> Kelola Data Produk
                        </a>
                        <a class="btn btn-warning btn-sm rounded-0 text-dark fw-semibold" href="pesanan.php" role="button">
                            <i class="fa-solid fa-receipt me-2"></i> Cek Rekap Pesanan
                        </a>
                        <a class="btn btn-outline-dark btn-sm rounded-0" href="shop.php" role="button">
                            <i class="fa-solid fa-store me-2"></i> Buka Halaman Toko
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>