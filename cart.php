<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$error_message = '';

// 1. TAMBAH PRODUK KE KERANJANG (DENGAN VALIDASI STOK & UKURAN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    $id_produk = trim($_POST['id_produk'] ?? '');
    $ukuran    = trim($_POST['ukuran'] ?? '1-of-1 Unique');
    $qty       = max(1, intval($_POST['qty'] ?? 1));

    $stmt_p = $pdo->prepare("SELECT id_produk, nama_produk, stok, is_one_of_one FROM produk WHERE id_produk = ?");
    $stmt_p->execute([$id_produk]);
    $prod = $stmt_p->fetch(PDO::FETCH_ASSOC);

    if ($prod) {
        $cart_key = $id_produk . '::' . $ukuran;
        $qty_sekarang = isset($_SESSION['cart'][$cart_key]) ? intval($_SESSION['cart'][$cart_key]['qty']) : 0;
        $qty_baru = $qty_sekarang + $qty;

        if (intval($prod['is_one_of_one']) === 1) {
            // Produk 1-of-1: maksimal stok yang ada (maks 1)
            $stok_tersedia = intval($prod['stok']);
            if ($stok_tersedia <= 0 || $qty_baru > $stok_tersedia || $qty_baru > 1) {
                header("Location: detail.php?id=" . urlencode($id_produk) . "&err=stok");
                exit;
            }
        } else {
            // Produk Regular: cek stok_ukuran pada tabel varian_produk
            $stmt_v = $pdo->prepare("SELECT stok_ukuran FROM varian_produk WHERE id_produk = ? AND ukuran = ?");
            $stmt_v->execute([$id_produk, $ukuran]);
            $var = $stmt_v->fetch(PDO::FETCH_ASSOC);

            $stok_tersedia = $var ? intval($var['stok_ukuran']) : intval($prod['stok']);
            if ($stok_tersedia <= 0 || $qty_baru > $stok_tersedia) {
                header("Location: detail.php?id=" . urlencode($id_produk) . "&err=stok");
                exit;
            }
        }

        $_SESSION['cart'][$cart_key] = [
            'id_produk' => $id_produk,
            'ukuran'    => $ukuran,
            'qty'       => $qty_baru
        ];
    }

    header("Location: cart.php");
    exit;
}

// 2. HAPUS ITEM DARI KERANJANG
if (isset($_GET['hapus'])) {
    $key_hapus = $_GET['hapus'];
    unset($_SESSION['cart'][$key_hapus]);
    header("Location: cart.php");
    exit;
}

// 3. PROSES CHECKOUT DENGAN VALIDASI STOK ATOMIK (FOR UPDATE)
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

            // A. Validasi stok setiap item dengan row-level lock (FOR UPDATE) sebelum insert & pengurangan stok
            $total_harga = 0;
            $validated_items = [];

            foreach ($_SESSION['cart'] as $cart_key => $item_cart) {
                $id_p   = is_array($item_cart) ? $item_cart['id_produk'] : $cart_key;
                $ukuran = is_array($item_cart) ? ($item_cart['ukuran'] ?? '1-of-1 Unique') : '1-of-1 Unique';
                $qty_p  = is_array($item_cart) ? intval($item_cart['qty']) : intval($item_cart);

                $st_cek = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok, is_one_of_one FROM produk WHERE id_produk = ? FOR UPDATE");
                $st_cek->execute([$id_p]);
                $prod_data = $st_cek->fetch(PDO::FETCH_ASSOC);

                if (!$prod_data) {
                    throw new Exception("Produk dengan ID {$id_p} tidak ditemukan.");
                }

                $stok_produk = intval($prod_data['stok']);
                $is_one_of_one = intval($prod_data['is_one_of_one']);
                $id_varian = null;

                if ($is_one_of_one === 1) {
                    // Validasi ketat untuk produk eksklusif 1-of-1
                    if ($stok_produk <= 0) {
                        throw new Exception("Maaf, item eksklusif 1-of-1 '{$prod_data['nama_produk']}' sudah habis terjual.");
                    }
                    if ($qty_p > $stok_produk || $qty_p > 1) {
                        throw new Exception("Item eksklusif 1-of-1 '{$prod_data['nama_produk']}' hanya tersedia {$stok_produk} pcs.");
                    }
                } else {
                    // Validasi ketat untuk produk reguler berdasarkan varian ukuran
                    $st_var = $pdo->prepare("SELECT id_varian, stok_ukuran FROM varian_produk WHERE id_produk = ? AND ukuran = ? FOR UPDATE");
                    $st_var->execute([$id_p, $ukuran]);
                    $var_data = $st_var->fetch(PDO::FETCH_ASSOC);

                    if ($var_data) {
                        $stok_varian = intval($var_data['stok_ukuran']);
                        $id_varian = $var_data['id_varian'];
                        if ($stok_varian <= 0) {
                            throw new Exception("Maaf, stok '{$prod_data['nama_produk']}' ukuran {$ukuran} sudah habis.");
                        }
                        if ($qty_p > $stok_varian) {
                            throw new Exception("Stok '{$prod_data['nama_produk']}' ukuran {$ukuran} hanya tersisa {$stok_varian} pcs (Anda memesan {$qty_p} pcs).");
                        }
                    }

                    if ($qty_p > $stok_produk) {
                        throw new Exception("Total stok '{$prod_data['nama_produk']}' hanya tersisa {$stok_produk} pcs.");
                    }
                }

                $subtotal = $prod_data['harga'] * $qty_p;
                $total_harga += $subtotal;

                $validated_items[] = [
                    'id_produk'     => $id_p,
                    'ukuran'        => $ukuran,
                    'qty'           => $qty_p,
                    'subtotal'      => $subtotal,
                    'is_one_of_one' => $is_one_of_one,
                    'id_varian'     => $id_varian
                ];
            }

            // B. Simpan data pelanggan baru jika belum terdaftar
            $pelanggan_id = 'PLG' . preg_replace('/[^0-9]/', '', $hp);
            $stmt_cek_plg = $pdo->prepare("SELECT pelanggan_id FROM pelanggan WHERE pelanggan_id = ?");
            $stmt_cek_plg->execute([$pelanggan_id]);
            
            if (!$stmt_cek_plg->fetch()) {
                $stmt_ins_plg = $pdo->prepare("INSERT INTO pelanggan (pelanggan_id, nama_pelanggan, no_telepon_pelanggan, alamat_pelanggan) VALUES (?, ?, ?, ?)");
                $stmt_ins_plg->execute([$pelanggan_id, $nama, $hp, $alamat]);
            }

            // C. Insert header transaksi penjualan
            $transaksi_penjualan_id = 'TPJ' . date('ymdHis');
            $tanggal = date('Y-m-d');

            $sql_trx = "INSERT INTO transaksi_penjualan (transaksi_penjualan_id, pelanggan_id, tanggal_penjualan, total_harga_jual, metode_pembayaran, no_batch) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_trx = $pdo->prepare($sql_trx);
            $stmt_trx->execute([$transaksi_penjualan_id, $pelanggan_id, $tanggal, $total_harga, $metode, $batch]);

            // D. Insert detail penjualan & kurangi stok secara tervalidasi
            $sql_dtl = "INSERT INTO detail_penjualan (transaksi_penjualan_id, produk_jadi_id, jumlah, sub_total_penjualan) 
                        VALUES (?, ?, ?, ?)
                        ON CONFLICT (transaksi_penjualan_id, produk_jadi_id) 
                        DO UPDATE SET 
                            jumlah = detail_penjualan.jumlah + EXCLUDED.jumlah,
                            sub_total_penjualan = detail_penjualan.sub_total_penjualan + EXCLUDED.sub_total_penjualan";
            $stmt_dtl = $pdo->prepare($sql_dtl);

            $stmt_upd_var  = $pdo->prepare("UPDATE varian_produk SET stok_ukuran = stok_ukuran - ? WHERE id_varian = ?");
            $stmt_upd_prod = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ?");

            foreach ($validated_items as $v_item) {
                $stmt_dtl->execute([
                    $transaksi_penjualan_id,
                    $v_item['id_produk'],
                    $v_item['qty'],
                    $v_item['subtotal']
                ]);

                // Kurangi stok varian ukuran jika produk regular
                if ($v_item['is_one_of_one'] === 0 && !empty($v_item['id_varian'])) {
                    $stmt_upd_var->execute([$v_item['qty'], $v_item['id_varian']]);
                }

                // Kurangi total stok pada tabel produk
                $stmt_upd_prod->execute([$v_item['qty'], $v_item['id_produk']]);
            }

            $pdo->commit();
            $transaksi_id_baru = $transaksi_penjualan_id;
            $_SESSION['cart'] = [];
            $success_message = "Pesanan berhasil dibuat!";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Checkout Gagal: " . $e->getMessage();
        }
    }
}

// Ambil detail produk untuk ditampilkan di tabel keranjang
$display_cart = [];
$total_harga = 0;
if (!empty($_SESSION['cart'])) {
    $stmt_item = $pdo->prepare("SELECT * FROM produk WHERE id_produk = ?");
    foreach ($_SESSION['cart'] as $cart_key => $item_cart) {
        $id_p   = is_array($item_cart) ? $item_cart['id_produk'] : $cart_key;
        $ukuran = is_array($item_cart) ? ($item_cart['ukuran'] ?? '1-of-1 Unique') : '1-of-1 Unique';
        $qty    = is_array($item_cart) ? intval($item_cart['qty']) : intval($item_cart);

        $stmt_item->execute([$id_p]);
        $prod = $stmt_item->fetch(PDO::FETCH_ASSOC);
        if ($prod) {
            $subtotal = $prod['harga'] * $qty;
            $total_harga += $subtotal;
            $display_cart[] = [
                'cart_key'    => $cart_key,
                'nama_produk' => $prod['nama_produk'],
                'ukuran'      => $ukuran,
                'harga'       => $prod['harga'],
                'qty'         => $qty,
                'subtotal'    => $subtotal
            ];
        }
    }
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
                <p>ID Transaksi Kamu: <strong><?= htmlspecialchars($transaksi_id_baru); ?></strong></p>
                <hr>
                <p class="mb-0 small">Silakan lakukan transfer pembayaran sesuai metode yang dipilih, lalu konfirmasi ke admin via Instagram / WhatsApp.</p>
                <div class="mt-3 d-flex gap-2 flex-wrap">
                    <a href="tracking.php?transaction_id=<?= urlencode($transaksi_id_baru); ?>" class="btn btn-success rounded-0 px-4">
                        <i class="fa-solid fa-truck-fast me-1"></i> Lacak Status Pesanan Ini
                    </a>
                    <a href="shop.php" class="btn btn-dark rounded-0 px-4">Kembali ke Katalog Toko</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger rounded-0">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($display_cart) && empty($success_message)): ?>
            <div class="bg-white p-5 text-center shadow-sm rounded-0">
                <p class="text-muted mb-3">Keranjang belanjaanmu masih kosong.</p>
                <a href="shop.php" class="btn btn-dark rounded-0 px-4">Mulai Belanja</a>
            </div>
        <?php elseif (!empty($display_cart)): ?>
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
                                        <th>Ukuran</th>
                                        <th>Harga</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($display_cart as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['nama_produk']); ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($item['ukuran']); ?></span></td>
                                        <td>Rp <?= number_format($item['harga'], 0, ',', '.'); ?></td>
                                        <td><?= $item['qty']; ?></td>
                                        <td>Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                        <td>
                                            <a href="cart.php?hapus=<?= urlencode($item['cart_key']); ?>" class="btn btn-danger btn-sm rounded-0"><i class="fa-solid fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <h4 class="fw-bold mt-3">Total Belanja: Rp <?= number_format($total_harga, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>

                <!-- Form Format Order -->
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