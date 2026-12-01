<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Tambah produk ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    $id_produk = $_POST['id_produk'];
    $qty = intval($_POST['qty']);

    if (isset($_SESSION['cart'][$id_produk])) {
        $_SESSION['cart'][$id_produk] += $qty;
    } else {
        $_SESSION['cart'][$id_produk] = $qty;
    }
    header("Location: cart.php");
    exit;
}

// Hapus item dari keranjang
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    unset($_SESSION['cart'][$id_hapus]);
    header("Location: cart.php");
    exit;
}

// PROSES CHECKOUT DENGAN FORMAT ORDER BISONROGE
$success_message = '';
$transaksi_id_baru = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_checkout'])) {
    if (!empty($_SESSION['cart'])) {
        try {
            $pdo->beginTransaction();

            $nama   = trim($_POST['nama']);
            $hp     = trim($_POST['no_hp']);
            $alamat = trim($_POST['alamat']);
            $batch  = trim($_POST['no_batch']);
            $metode = trim($_POST['metode_pembayaran']);

            // 1. Simpan atau update data pelanggan berdasarkan nomor HP
            $pelanggan_id = 'PLG' . preg_replace('/[^0-9]/', '', $hp);
            $stmt_cek_plg = $pdo->prepare("SELECT pelanggan_id FROM pelanggan WHERE pelanggan_id = ?");
            $stmt_cek_plg->execute([$pelanggan_id]);
            
            if (!$stmt_cek_plg->fetch()) {
                $stmt_ins_plg = $pdo->prepare("INSERT INTO pelanggan (pelanggan_id, nama_pelanggan, no_telepon_pelanggan, alamat_pelanggan) VALUES (?, ?, ?, ?)");
                $stmt_ins_plg->execute([$pelanggan_id, $nama, $hp, $alamat]);
            }

            // 2. Buat ID Transaksi Unik
            $transaksi_penjualan_id = 'TPJ' . date('ymdHis');
            $tanggal = date('Y-m-d');
            
            // Hitung total harga
            $total_harga = 0;
            foreach ($_SESSION['cart'] as $id_p => $qty_p) {
                $st_cek = $pdo->prepare("SELECT harga FROM produk WHERE id_produk = ?");
                $st_cek->execute([$id_p]);
                $prod_data = $st_cek->fetch(PDO::FETCH_ASSOC);
                if ($prod_data) {
                    $total_harga += ($prod_data['harga'] * $qty_p);
                }
            }

            // 3. Insert ke Tabel Transaksi Penjualan (Termasuk Metode Pembayaran & Batch)
            $sql_trx = "INSERT INTO transaksi_penjualan (transaksi_penjualan_id, pelanggan_id, tanggal_penjualan, total_harga_jual, metode_pembayaran, no_batch) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_trx = $pdo->prepare($sql_trx);
            $stmt_trx->execute([$transaksi_penjualan_id, $pelanggan_id, $tanggal, $total_harga, $metode, $batch]);

            // 4. Insert ke Detail Penjualan & Kurangi Stok Produk
            foreach ($_SESSION['cart'] as $id_p => $qty_p) {
                $st_cek = $pdo->prepare("SELECT harga, stok FROM produk WHERE id_produk = ?");
                $st_cek->execute([$id_p]);
                $prod_data = $st_cek->fetch(PDO::FETCH_ASSOC);

                if ($prod_data) {
                    $subtotal = $prod_data['harga'] * $qty_p;

                    $sql_dtl = "INSERT INTO detail_penjualan (transaksi_penjualan_id, produk_jadi_id, jumlah, sub_total_penjualan) VALUES (?, ?, ?, ?)";
                    $stmt_dtl = $pdo->prepare($sql_dtl);
                    $stmt_dtl->execute([$transaksi_penjualan_id, $id_p, $qty_p, $subtotal]);

                    $sisa_stok = max(0, $prod_data['stok'] - $qty_p);
                    $stmt_upd = $pdo->prepare("UPDATE produk SET stok = ? WHERE id_produk = ?");
                    $stmt_upd->execute([$sisa_stok, $id_p]);
                }
            }

            $pdo->commit();
            $transaksi_id_baru = $transaksi_penjualan_id;
            $_SESSION['cart'] = []; // Kosongkan keranjang
            $success_message = "Pesanan berhasil dibuat!";

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Checkout Gagal: " . $e->getMessage();
        }
    }
}

$cart_items = [];
$total_harga = 0;
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id_produk IN ($ids)");
    $stmt->execute(array_keys($_SESSION['cart']));
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout & Keranjang - Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold tracking-wider" href="shop.php">BISONROGE</a>
            <a href="shop.php" class="btn btn-outline-light btn-sm rounded-0"><i class="fa-solid fa-arrow-left me-1"></i> Lanjut Belanja</a>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="fw-bold mb-4">Format Order & Keranjang Belanja</h2>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success rounded-0 p-4 shadow-sm">
                <h4 class="alert-heading fw-bold"><i class="fa-solid fa-circle-check me-2"></i> Pesanan Berhasil Dicatat!</h4>
                <p>ID Transaksi Kamu: <strong><?= $transaksi_id_baru; ?></strong></p>
                <hr>
                <p class="mb-0 small">Silakan lakukan transfer pembayaran sesuai metode yang dipilih, lalu konfirmasi ke admin via Instagram / WhatsApp.</p>
                <div class="mt-3 d-flex gap-2 flex-wrap">
                    <a href="tracking.php?transaction_id=<?= $transaksi_id_baru; ?>" class="btn btn-success rounded-0 px-4">
                        <i class="fa-solid fa-truck-fast me-1"></i> Lacak Status Pesanan Ini
                    </a>
                    <a href="shop.php" class="btn btn-dark rounded-0 px-4">Kembali ke Katalog Toko</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger rounded-0"><?= $error_message; ?></div>
        <?php endif; ?>

        <?php if (empty($_SESSION['cart']) && empty($success_message)): ?>
            <div class="bg-white p-5 text-center shadow-sm rounded-0">
                <p class="text-muted mb-3">Keranjang belanjaanmu masih kosong.</p>
                <a href="shop.php" class="btn btn-dark rounded-0 px-4">Mulai Belanja</a>
            </div>
        <?php elseif (!empty($_SESSION['cart'])): ?>
            <div class="row g-4">
                <!-- Tabel Item Keranjang -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-0">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Ringkasan Item</h5>
                            <table class="table align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Produk</th>
                                        <th>Harga</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart_items as $item): 
                                        $qty = $_SESSION['cart'][$item['id_produk']];
                                        $subtotal = $item['harga'] * $qty;
                                        $total_harga += $subtotal;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['nama_produk']); ?></td>
                                        <td>Rp <?= number_format($item['harga'], 0, ',', '.'); ?></td>
                                        <td><?= $qty; ?></td>
                                        <td>Rp <?= number_format($subtotal, 0, ',', '.'); ?></td>
                                        <td>
                                            <a href="cart.php?hapus=<?= $item['id_produk']; ?>" class="btn btn-danger btn-sm rounded-0"><i class="fa-solid fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <h4 class="fw-bold mt-3">Total Belanja: Rp <?= number_format($total_harga, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>

                <!-- Form Format Order Instagram -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-0 p-4 bg-white">
                        <h4 class="fw-bold mb-3">📋 Format Order</h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control rounded-0" required placeholder="Nama penerima">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                                <input type="text" name="no_hp" class="form-control rounded-0" required placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                                <textarea name="alamat" class="form-control rounded-0" rows="3" required placeholder="Jalan, Kecamatan, Kota, Kode Pos"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. Batch</label>
                                <input type="text" name="no_batch" class="form-control rounded-0" value="Batch 01 - Reworked" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">💳 Metode Pembayaran</label>
                                <select name="metode_pembayaran" class="form-select rounded-0" required>
                                    <option value="BCA Transfer">BCA Transfer</option>
                                    <option value="QRIS Store">QRIS (All Payment)</option>
                                    <option value="DANA">DANA</option>
                                    <option value="ShopeePay">ShopeePay</option>
                                    <option value="GoPay">GoPay</option>
                                </select>
                            </div>
                            <button type="submit" name="proses_checkout" class="btn btn-success w-100 rounded-0 py-2 fw-semibold">
                                <i class="fa-solid fa-check-circle me-2"></i> Submit Format Order
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>