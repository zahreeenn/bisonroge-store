<?php
session_start();
require_once 'config/db.php';

$id = $_GET['id'] ?? '';
$stmt = $pdo->prepare("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori_produk k ON p.id_kategori = k.id_kategori WHERE p.id_produk = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    header("Location: shop.php");
    exit;
}

// Ambil galeri foto produk
$stmt_gal = $pdo->prepare("SELECT * FROM galeri_produk WHERE id_produk = ? ORDER BY id_galeri ASC");
$stmt_gal->execute([$id]);
$galeri_list = $stmt_gal->fetchAll(PDO::FETCH_ASSOC);

// Ambil varian ukuran jika bukan 1-of-1
$varian_list = [];
$total_stok_varian = 0;
if ($produk['is_one_of_one'] == 0) {
    $stmt_var = $pdo->prepare("SELECT * FROM varian_produk WHERE id_produk = ? ORDER BY id_varian ASC");
    $stmt_var->execute([$id]);
    $varian_list = $stmt_var->fetchAll(PDO::FETCH_ASSOC);
    foreach ($varian_list as $v) {
        $total_stok_varian += intval($v['stok_ukuran']);
    }
}

// Ambil ulasan produk
$stmt_rev = $pdo->prepare("SELECT * FROM ulasan_produk WHERE id_produk = ? ORDER BY tanggal_ulasan DESC");
$stmt_rev->execute([$id]);
$ulasan_list = $stmt_rev->fetchAll(PDO::FETCH_ASSOC);

// Proses kirim ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    $nama = trim($_POST['nama_pembeli']);
    $rating = intval($_POST['rating']);
    $komentar = trim($_POST['komentar']);

    if (!empty($nama) && !empty($komentar)) {
        $stmt_ins = $pdo->prepare("INSERT INTO ulasan_produk (id_produk, nama_pembeli, rating, komentar) VALUES (?, ?, ?, ?)");
        $stmt_ins->execute([$id, $nama, $rating, $komentar]);
        header("Location: detail.php?id=" . $id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($produk['nama_produk']); ?> - Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="shop.php">BISONROGE</a>
            <a href="shop.php" class="btn btn-outline-light btn-sm rounded-0"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Toko</a>
        </div>
    </nav>

    <div class="container my-5">
        <?php if (isset($_GET['err']) && $_GET['err'] === 'stok'): ?>
            <div class="alert alert-danger rounded-0">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> Jumlah melebihi stok yang tersedia!
            </div>
        <?php endif; ?>

        <div class="row bg-white p-4 shadow-sm rounded-0 g-4">
            <div class="col-md-5">
                <?php 
                    $main_img = '';
                    if (!empty($galeri_list[0]['nama_file']) && file_exists("uploads/" . $galeri_list[0]['nama_file'])) {
                        $main_img = $galeri_list[0]['nama_file'];
                    } elseif (!empty($produk['gambar']) && file_exists("uploads/" . $produk['gambar'])) {
                        $main_img = $produk['gambar'];
                    }
                ?>
                <?php if (!empty($main_img) && file_exists("uploads/" . $main_img)): ?>
                    <img id="mainProductImage" src="uploads/<?= htmlspecialchars($main_img); ?>" class="img-fluid rounded border w-100 mb-2" style="max-height: 400px; object-fit: cover;" alt="Produk">
                    
                    <?php if (count($galeri_list) > 1): ?>
                        <div class="d-flex gap-2 flex-wrap mt-2">
                            <?php foreach ($galeri_list as $gal): ?>
                                <img src="uploads/<?= htmlspecialchars($gal['nama_file']); ?>" 
                                     onclick="document.getElementById('mainProductImage').src = this.src" 
                                     class="border rounded" 
                                     style="width: 65px; height: 65px; object-fit: cover; cursor: pointer;"
                                     title="Klik untuk melihat foto ini">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" style="height: 350px;">No Image</div>
                <?php endif; ?>
            </div>

            <div class="col-md-7">
                <div class="mb-2">
                    <span class="badge bg-info text-dark"><?= htmlspecialchars($produk['nama_kategori']); ?></span>
                    <?php if ($produk['is_one_of_one'] == 1): ?>
                        <span class="badge bg-danger">1-of-1 Reworked Piece</span>
                    <?php else: ?>
                        <span class="badge bg-success">Regular Drop</span>
                    <?php endif; ?>
                </div>

                <h1 class="fw-bold mb-2"><?= htmlspecialchars($produk['nama_produk']); ?></h1>
                <h3 class="text-dark fw-bold mb-3">Rp <?= number_format($produk['harga'], 0, ',', '.'); ?></h3>
                <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($produk['deskripsi'])); ?></p>

                <?php 
                    $is_sold_out = ($produk['is_one_of_one'] == 1) 
                        ? (intval($produk['stok']) <= 0) 
                        : ($total_stok_varian <= 0 && intval($produk['stok']) <= 0);
                ?>

                <?php if ($is_sold_out): ?>
                    <div class="alert alert-secondary rounded-0 fw-semibold">
                        <i class="fa-solid fa-ban me-1"></i> Sold Out (Stok Habis)
                    </div>
                <?php else: ?>
                    <form action="cart.php" method="POST">
                        <input type="hidden" name="id_produk" value="<?= htmlspecialchars($produk['id_produk']); ?>">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilihan Ukuran & Stok:</label>
                            <?php if ($produk['is_one_of_one'] == 1): ?>
                                <input type="text" class="form-control rounded-0 bg-light" value="Fix Size / Unique Item (Stok: <?= intval($produk['stok']); ?> pcs)" disabled>
                                <input type="hidden" name="ukuran" value="1-of-1 Unique">
                            <?php else: ?>
                                <select name="ukuran" id="selectUkuran" class="form-select rounded-0" onchange="updateMaxQty()" required>
                                    <option value="" disabled selected>-- Pilih Size --</option>
                                    <?php foreach ($varian_list as $var): ?>
                                        <option value="<?= htmlspecialchars($var['ukuran']); ?>" 
                                                data-stok="<?= intval($var['stok_ukuran']); ?>"
                                                <?= intval($var['stok_ukuran']) <= 0 ? 'disabled' : ''; ?>>
                                            Size <?= htmlspecialchars($var['ukuran']); ?> (Stok: <?= intval($var['stok_ukuran']); ?><?= intval($var['stok_ukuran']) <= 0 ? ' - Habis' : ''; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jumlah (Qty):</label>
                            <?php if ($produk['is_one_of_one'] == 1): ?>
                                <input type="number" name="qty" class="form-control rounded-0 bg-light" value="1" min="1" max="1" readonly style="width: 100px;">
                                <small class="text-danger d-block mt-1">Eksklusif 1-of-1 (Kuantitas terkunci 1)</small>
                            <?php else: ?>
                                <input type="number" name="qty" id="inputQty" class="form-control rounded-0" value="1" min="1" max="<?= max(1, intval($produk['stok'])); ?>" style="width: 100px;" required>
                                <small id="stokHint" class="text-muted d-block mt-1">Pilih ukuran untuk melihat batas maksimal stok.</small>
                            <?php endif; ?>
                        </div>

                        <button type="submit" name="tambah_keranjang" class="btn btn-dark rounded-0 px-4 py-2">
                            <i class="fa-solid fa-cart-shopping me-2"></i> Masukkan Keranjang
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section Ulasan Produk -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="bg-white p-4 shadow-sm rounded-0">
                    <h4 class="fw-bold mb-4">💬 Ulasan & Penilaian Pelanggan</h4>
                    
                    <form method="POST" class="mb-4 p-3 bg-light border rounded-0">
                        <h6 class="fw-semibold mb-3">Tulis Ulasan Anda</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="text" name="nama_pembeli" class="form-control rounded-0" placeholder="Nama Anda" required>
                            </div>
                            <div class="col-md-6">
                                <select name="rating" class="form-select rounded-0" required>
                                    <option value="5">⭐⭐⭐⭐⭐ (5/5 - Sempurna)</option>
                                    <option value="4">⭐⭐⭐⭐ (4/5 - Bagus)</option>
                                    <option value="3">⭐⭐⭐ (3/5 - Cukup)</option>
                                    <option value="2">⭐⭐ (2/5 - Kurang)</option>
                                    <option value="1">⭐ (1/5 - Buruk)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <textarea name="komentar" class="form-control rounded-0" rows="2" placeholder="Bagaimana kualitas bahan bajunya?" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="kirim_ulasan" class="btn btn-sm btn-dark rounded-0 px-4">Kirim Ulasan</button>
                            </div>
                        </div>
                    </form>

                    <?php if (empty($ulasan_list)): ?>
                        <p class="text-muted small">Belum ada ulasan untuk produk ini.</p>
                    <?php else: ?>
                        <?php foreach ($ulasan_list as $rev): ?>
                            <div class="border-bottom pb-3 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($rev['nama_pembeli']); ?></h6>
                                    <span class="text-warning small">
                                        <?php for($i = 0; $i < $rev['rating']; $i++): ?><i class="fa-solid fa-star"></i><?php endfor; ?>
                                    </span>
                                </div>
                                <p class="text-muted small mb-1"><?= htmlspecialchars($rev['komentar']); ?></p>
                                <small class="text-muted" style="font-size: 0.75rem;"><?= $rev['tanggal_ulasan']; ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    function updateMaxQty() {
        var select = document.getElementById('selectUkuran');
        var inputQty = document.getElementById('inputQty');
        var hint = document.getElementById('stokHint');
        if (!select || !inputQty) return;

        var selectedOption = select.options[select.selectedIndex];
        var stokTersedia = parseInt(selectedOption.getAttribute('data-stok')) || 1;
        inputQty.max = stokTersedia;
        if (parseInt(inputQty.value) > stokTersedia) {
            inputQty.value = stokTersedia;
        }
        if (hint) {
            hint.textContent = "Maksimal pembelian untuk ukuran ini: " + stokTersedia + " pcs.";
        }
    }
    </script>
</body>
</html>