<?php
session_start();

// 1. Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'config/db.php';

// Ambil data pengaturan saat ini
$stmt = $pdo->query("SELECT * FROM pengaturan_web WHERE id = 1");
$setting = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_website = trim($_POST['nama_website']);
    $logo_file = $setting['logo_file'] ?? 'logo.png';

    // Handle Upload Logo Baru (disimpan langsung ke folder uploads/)
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $logo_file = 'logo_' . time() . '.' . $ext;
        
        move_uploaded_file($_FILES['logo']['tmp_name'], 'uploads/' . $logo_file);
    }

    // Update database
    $stmt_up = $pdo->prepare("UPDATE pengaturan_web SET nama_website = ?, logo_file = ? WHERE id = 1");
    $stmt_up->execute([$nama_website, $logo_file]);

    header("Location: pengaturan.php?status=sukses");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaturan Website - Admin Bisonroge</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Lengkap -->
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
                        <a href="pesanan.php" class="nav-link text-white">
                            <i class="fa-solid fa-receipt me-2"></i> Rekap Pesanan
                        </a>
                    </li>
                    <!-- Menu Pengaturan Website (Aktif) -->
                    <li class="nav-item mb-2">
                        <a href="pengaturan.php" class="nav-link text-white active bg-primary rounded">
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
                <div style="max-width: 700px;">
                    <h2 class="fw-bold mb-4">⚙️ Pengaturan Brand & Logo Website</h2>

                    <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses'): ?>
                        <div class="alert alert-success rounded-0">Pengaturan berhasil diperbarui!</div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow-sm rounded-0">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Brand / Website</label>
                            <input type="text" name="nama_website" class="form-control rounded-0" value="<?= htmlspecialchars($setting['nama_website'] ?? 'Bisonroge'); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Logo Saat Ini:</label>
                            <div class="mb-2 p-2 bg-light border text-center">
                                <?php if (!empty($setting['logo_file']) && file_exists("uploads/" . $setting['logo_file'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($setting['logo_file']); ?>" alt="Logo" style="max-height: 60px; object-fit: contain;">
                                <?php else: ?>
                                    <span class="text-muted">Belum ada logo diupload.</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Upload Logo Baru (Opsional)</label>
                            <input type="file" name="logo" class="form-control rounded-0" accept="image/*">
                            <small class="text-muted">Format yang disarankan: .PNG (Transparan) atau .JPG</small>
                        </div>

                        <button type="submit" class="btn btn-dark rounded-0 px-4">Simpan Perubahan</button>
                        <a href="index.php" class="btn btn-secondary rounded-0">Kembali ke Dashboard</a>
                    </form>
                </div>
            </main>
        </div>
    </div>
</body>
</html>