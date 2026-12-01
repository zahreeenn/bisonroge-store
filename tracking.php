<?php
require_once 'config/db.php';

// Ambil data pengaturan web untuk nama brand & logo
try {
    $stmt_set = $pdo->query("SELECT * FROM pengaturan_web WHERE id = 1");
    $setting = $stmt_set->fetch(PDO::FETCH_ASSOC);
    $logo_website = !empty($setting['logo_file']) ? $setting['logo_file'] : 'logo.png';
    $nama_website = !empty($setting['nama_website']) ? $setting['nama_website'] : 'BISONROGE';
} catch (Exception $e) {
    $logo_website = 'logo.png';
    $nama_website = 'BISONROGE';
}

$search_id = trim($_GET['transaction_id'] ?? '');
$order_data = null;
$order_items = [];
$error_msg = '';

if (!empty($search_id)) {
    // 1. Cari data transaksi & informasi pelanggan
    $stmt = $pdo->prepare("
        SELECT t.*, p.nama_pelanggan, p.no_telepon_pelanggan, p.alamat_pelanggan 
        FROM transaksi_penjualan t 
        JOIN pelanggan p ON t.pelanggan_id = p.pelanggan_id 
        WHERE t.transaksi_penjualan_id = ?
    ");
    $stmt->execute([$search_id]);
    $order_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order_data) {
        // 2. Ambil detail produk yang dibeli dalam transaksi tersebut
        $stmt_item = $pdo->prepare("
            SELECT d.*, pr.nama_produk, pr.gambar 
            FROM detail_penjualan d 
            JOIN produk pr ON d.produk_jadi_id = pr.id_produk 
            WHERE d.transaksi_penjualan_id = ?
        ");
        $stmt_item->execute([$search_id]);
        $order_items = $stmt_item->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $error_msg = "ID Transaksi tidak ditemukan. Pastikan kode yang kamu masukkan benar.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lacak Pesanan - <?= htmlspecialchars($nama_website); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

    <!-- Navbar Toko -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="shop.php">
                <img src="uploads/<?= htmlspecialchars($logo_website); ?>" alt="Logo" height="30" style="width: auto; object-fit: contain;">
                <span><?= htmlspecialchars($nama_website); ?></span>
            </a>
            <div class="d-flex gap-2">
                <a href="shop.php" class="btn btn-outline-light btn-sm rounded-0"><i class="fa-solid fa-store me-1"></i> Katalog Toko</a>
                <a href="cart.php" class="btn btn-outline-light btn-sm rounded-0"><i class="fa-solid fa-bag-shopping me-1"></i> Keranjang</a>
            </div>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 800px;">
        <div class="text-center mb-4">
            <h2 class="fw-bold">🔍 Lacak Status Pesanan</h2>
            <p class="text-muted small">Masukkan ID Transaksi (Contoh: TPJ20261201...) yang kamu dapatkan saat checkout.</p>
        </div>

        <!-- Form Pencarian -->
        <div class="card border-0 shadow-sm rounded-0 p-4 mb-4 bg-white">
            <form method="GET" action="tracking.php" class="row g-2">
                <div class="col-md-9">
                    <input type="text" name="transaction_id" class="form-control rounded-0" placeholder="Masukkan ID Transaksi (TPJ...)" value="<?= htmlspecialchars($search_id); ?>" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-dark w-100 rounded-0"><i class="fa-solid fa-search me-1"></i> Cek Status</button>
                </div>
            </form>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger rounded-0"><?= $error_msg; ?></div>
        <?php endif; ?>

        <!-- Hasil Tracking -->
        <?php if ($order_data): ?>
            <div class="card border-0 shadow-sm rounded-0 mb-4 bg-white">
                <div class="card-header bg-dark text-white rounded-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold fs-6">📦 Detail Transaksi: <?= htmlspecialchars($order_data['transaksi_penjualan_id']); ?></h5>
                    <?php 
                        $status = $order_data['status_pesanan'] ?? 'Pending';
                        $badge_bg = 'bg-warning text-dark';
                        if ($status == 'Diproses') $badge_bg = 'bg-info text-dark';
                        if ($status == 'Dikirim') $badge_bg = 'bg-primary';
                        if ($status == 'Selesai') $badge_bg = 'bg-success';
                    ?>
                    <span class="badge <?= $badge_bg; ?> fs-6 px-3 py-1"><?= $status; ?></span>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <h6 class="text-muted small fw-bold uppercase">Informasi Pemesan</h6>
                            <p class="mb-1 fw-bold"><?= htmlspecialchars($order_data['nama_pelanggan']); ?></p>
                            <p class="mb-1 text-muted small"><?= htmlspecialchars($order_data['no_telepon_pelanggan']); ?></p>
                            <p class="mb-0 text-muted small"><?= htmlspecialchars($order_data['alamat_pelanggan']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted small fw-bold uppercase">Detail Pembayaran & Batch</h6>
                            <p class="mb-1">Tanggal: <strong class="text-dark"><?= htmlspecialchars($order_data['tanggal_penjualan']); ?></strong></p>
                            <p class="mb-1">Batch: <span class="badge bg-secondary"><?= htmlspecialchars($order_data['no_batch']); ?></span></p>
                            <p class="mb-0">Metode: <span class="badge bg-success"><?= htmlspecialchars($order_data['metode_pembayaran']); ?></span></p>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 border-top pt-3">Produk yang Dipesan</h6>
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Jumlah</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($item['gambar']) && file_exists("uploads/" . $item['gambar'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($item['gambar']); ?>" width="40" height="40" class="rounded object-fit-cover">
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($item['nama_produk']); ?></span>
                                    </div>
                                </td>
                                <td><?= $item['jumlah']; ?> pcs</td>
                                <td class="text-end fw-semibold">Rp <?= number_format($item['sub_total_penjualan'], 0, ',', '.'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-3">
                        <h5 class="fw-bold mb-0">Total Pembayaran:</h5>
                        <h4 class="fw-bold text-dark mb-0">Rp <?= number_format($order_data['total_harga_jual'], 0, ',', '.'); ?></h4>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>