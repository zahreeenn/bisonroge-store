<?php
session_start();

// 1. Cek keamanan login admin
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'config/db.php';

// 2. Proses Update Status Pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id_trx = $_POST['transaksi_id'];
    $status_baru = $_POST['status_pesanan'];

    $stmt_upd = $pdo->prepare("UPDATE transaksi_penjualan SET status_pesanan = ? WHERE transaksi_penjualan_id = ?");
    $stmt_upd->execute([$status_baru, $id_trx]);
    header("Location: pesanan.php");
    exit;
}

// 3. Ambil data transaksi & pelanggan
$stmt = $pdo->query("
    SELECT t.*, p.nama_pelanggan, p.no_telepon_pelanggan, p.alamat_pelanggan 
    FROM transaksi_penjualan t 
    JOIN pelanggan p ON t.pelanggan_id = p.pelanggan_id 
    ORDER BY t.tanggal_penjualan DESC
");
$transaksi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Pesanan & Status - Bisonroge</title>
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
                        <a href="index.php" class="nav-link text-white">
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
                        <a href="pesanan.php" class="nav-link text-white active bg-primary rounded">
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
                <h2 class="fw-bold mb-4">Rekap Pesanan & Status Tracking</h2>

                <div class="card border-0 shadow-sm rounded-0">
                    <div class="card-body">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID Transaksi</th>
                                    <th>Pemesan</th>
                                    <th>Batch & Pembayaran</th>
                                    <th>Total (Rp)</th>
                                    <th>Status Pesanan</th>
                                    <th class="text-center">Aksi Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transaksi_list)): ?>
                                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada pesanan masuk.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($transaksi_list as $trx): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($trx['transaksi_penjualan_id'] ?? ''); ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($trx['tanggal_penjualan'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($trx['nama_pelanggan'] ?? ''); ?></strong><br>
                                            <span class="small text-muted"><?= htmlspecialchars($trx['no_telepon_pelanggan'] ?? ''); ?></span><br>
                                            <span class="small"><?= htmlspecialchars($trx['alamat_pelanggan'] ?? ''); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($trx['no_batch'] ?? ''); ?></span>
                                            <span class="badge bg-success"><?= htmlspecialchars($trx['metode_pembayaran'] ?? ''); ?></span>
                                        </td>
                                        <td class="fw-bold">Rp <?= number_format($trx['total_harga_jual'] ?? 0, 0, ',', '.'); ?></td>
                                        <td>
                                            <?php 
                                                $status = $trx['status_pesanan'] ?? 'Pending';
                                                $badge_bg = 'bg-warning text-dark';
                                                if ($status == 'Diproses') $badge_bg = 'bg-info text-dark';
                                                if ($status == 'Dikirim') $badge_bg = 'bg-primary';
                                                if ($status == 'Selesai') $badge_bg = 'bg-success';
                                            ?>
                                            <span class="badge <?= $badge_bg; ?> px-2 py-1"><?= $status; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" class="d-inline-flex gap-1">
                                                <input type="hidden" name="transaksi_id" value="<?= htmlspecialchars($trx['transaksi_penjualan_id'] ?? ''); ?>">
                                                <select name="status_pesanan" class="form-select form-select-sm rounded-0" style="width: 120px;">
                                                    <option value="Pending" <?= $status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="Diproses" <?= $status == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                                                    <option value="Dikirim" <?= $status == 'Dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                                                    <option value="Selesai" <?= $status == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn btn-dark btn-sm rounded-0"><i class="fa-solid fa-save"></i></button>
                                            </form>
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