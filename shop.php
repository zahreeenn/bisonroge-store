<?php
require_once 'config/db.php';

// Ambil data pengaturan web (nama website & logo) secara aman
try {
    $stmt_set = $pdo->query("SELECT * FROM pengaturan_web WHERE id = 1");
    $setting = $stmt_set->fetch(PDO::FETCH_ASSOC);
    $logo_website = !empty($setting['logo_file']) ? $setting['logo_file'] : 'logo.png';
    $nama_website = !empty($setting['nama_website']) ? $setting['nama_website'] : 'BISONROGE';
} catch (Exception $e) {
    // Fallback default jika tabel belum siap
    $logo_website = 'logo.png';
    $nama_website = 'BISONROGE';
}

$kategori_filter = $_GET['kategori'] ?? '';
$cari = $_GET['cari'] ?? '';

// Query produk dengan filter kategori, pencarian nama, status aktif/hidden, dan foto galeri pertama sebagai cadangan
$sql = "SELECT p.*, k.nama_kategori, 
               (SELECT nama_file FROM galeri_produk WHERE id_produk = p.id_produk ORDER BY id_galeri ASC LIMIT 1) as galeri_gambar 
        FROM produk p 
        JOIN kategori_produk k ON p.id_kategori = k.id_kategori 
        WHERE (p.status = 'active' OR p.status IS NULL)";
$params = [];

if ($kategori_filter) {
    $sql .= " AND p.id_kategori = ?";
    $params[] = $kategori_filter;
}
if ($cari) {
    $sql .= " AND p.nama_produk ILIKE ?";
    $params[] = "%$cari%";
}
$sql .= " ORDER BY p.id_produk ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produk_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil kategori untuk menu filter
$kat_stmt = $pdo->query("SELECT * FROM kategori_produk");
$kategori_list = $kat_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($nama_website); ?> - Official Store</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .product-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
        .product-img { height: 260px; object-fit: cover; background-color: #f8f9fa; }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar Toko dengan Logo Dinamis -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm py-3">
        <div class="container">
            <!-- Brand Logo & Nama -->
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold tracking-wider" href="shop.php">
                <img src="uploads/<?= htmlspecialchars($logo_website); ?>" alt="Logo" height="35" style="width: auto; object-fit: contain;">
                <span><?= htmlspecialchars($nama_website); ?></span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <!-- Form Pencarian -->
                <form action="shop.php" method="GET" class="d-flex">
                    <input class="form-control form-control-sm me-2 rounded-0" type="search" name="cari" placeholder="Cari produk..." value="<?= htmlspecialchars($cari); ?>">
                    <button class="btn btn-outline-light btn-sm rounded-0" type="submit"><i class="fa-solid fa-search"></i></button>
                </form>
                
                <!-- Tombol Lacak Pesanan -->
                <a href="tracking.php" class="text-white text-decoration-none small fw-semibold" title="Lacak Pesanan">
                    <i class="fa-solid fa-truck-fast me-1"></i> Lacak
                </a>

                <a href="cart.php" class="text-white text-decoration-none position-relative">
                    <i class="fa-solid fa-bag-shopping fa-lg"></i>
                </a>
                <a href="produk/index.php" class="btn btn-outline-light btn-sm rounded-0"><i class="fa-solid fa-lock me-1"></i> Admin</a>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <div class="bg-dark text-white py-5 mb-4 text-center">
        <div class="container py-3">
            <h1 class="display-6 fw-bold text-uppercase"><?= htmlspecialchars($nama_website); ?> Official Store</h1>
            <p class="text-muted small">Reworked Clothing & Technical Streetwear Essentials.</p>
        </div>
    </div>

    <div class="container mb-5">
        <!-- Filter Kategori -->
        <div class="d-flex justify-content-center gap-2 mb-4 flex-wrap">
            <a href="shop.php" class="btn btn-sm rounded-0 <?= empty($kategori_filter) ? 'btn-dark' : 'btn-outline-dark'; ?>">Semua Produk</a>
            <?php foreach ($kategori_list as $kat): ?>
                <a href="shop.php?kategori=<?= $kat['id_kategori']; ?>" class="btn btn-sm rounded-0 <?= $kategori_filter == $kat['id_kategori'] ? 'btn-dark' : 'btn-outline-dark'; ?>">
                    <?= htmlspecialchars($kat['nama_kategori']); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Grid Produk -->
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
            <?php if (empty($produk_list)): ?>
                <div class="col-12 text-center py-5 text-muted">
                    <h5>Produk tidak ditemukan.</h5>
                </div>
            <?php else: ?>
                <?php foreach ($produk_list as $row): ?>
                <div class="col">
                    <div class="card product-card h-100 border-0 shadow-sm rounded-0">
                        <?php 
                            $shop_img = !empty($row['gambar']) ? $row['gambar'] : ($row['galeri_gambar'] ?? '');
                        // DEBUG: Uncomment baris di bawah ini untuk melihat nama file & status file
                        // echo "<small class='text-danger'>Cari: uploads/$shop_img (Eksis: " . (file_exists("uploads/" . $shop_img) ? 'YA' : 'TIDAK') . ")</small>";
                        ?>
                        
                        <?php if (!empty($shop_img) && file_exists("uploads/" . $shop_img)): ?>
                            <img src="uploads/<?= htmlspecialchars($shop_img); ?>" class="card-img-top product-img rounded-0" alt="Produk">
                        <?php else: ?>
                            <div class="product-img d-flex align-items-center justify-content-center text-muted">
                                <i class="fa-solid fa-image fa-2x"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <div class="mb-1">
                                <span class="text-muted small text-uppercase"><?= htmlspecialchars($row['nama_kategori']); ?></span>
                                <?php if ($row['is_one_of_one'] == 1): ?>
                                    <span class="badge bg-danger float-end" style="font-size: 0.65rem;">1-of-1</span>
                                <?php else: ?>
                                    <span class="badge bg-success float-end" style="font-size: 0.65rem;">Regular</span>
                                <?php endif; ?>
                            </div>

                            <h5 class="card-title fw-bold fs-6 text-dark">
                                <a href="detail.php?id=<?= $row['id_produk']; ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($row['nama_produk']); ?></a>
                            </h5>
                            <p class="card-text text-dark fw-semibold mt-auto mb-2">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></p>
                            <a href="detail.php?id=<?= $row['id_produk']; ?>" class="btn btn-dark btn-sm rounded-0">
                                <i class="fa-solid fa-eye me-1"></i> Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>