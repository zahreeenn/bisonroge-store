<?php
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/db.php';

// Ambil data kategori untuk dropdown
$stmt_kat = $pdo->query("SELECT * FROM kategori_produk");
$kategori_list = $stmt_kat->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produk   = trim($_POST['id_produk']);
    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = trim($_POST['id_kategori']);
    $harga       = floatval($_POST['harga']);
    $deskripsi   = trim($_POST['deskripsi']);
    $is_one_of_one = intval($_POST['is_one_of_one']);
    
    // Hitung stok berdasarkan tipe produk
    $stok = 0;
    if ($is_one_of_one == 1) {
        $stok = 1; // 1-of-1 eksklusif stok fix 1
    } else {
        // Hitung total stok dari varian ukuran (S, M, L, XL) yang diinput
        if (isset($_POST['stok_ukuran'])) {
            foreach ($_POST['stok_ukuran'] as $val) {
                $stok += intval($val);
            }
        }
    }

    // Handle Upload Multi Gambar
    $gambar = '';
    $uploaded_images = [];
    if (isset($_FILES['gambar']) && !empty($_FILES['gambar']['name'][0])) {
        $total_files = count($_FILES['gambar']['name']);
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['gambar']['error'][$i] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['gambar']['name'][$i], PATHINFO_EXTENSION);
                $new_filename = 'prod_' . $id_produk . '_' . time() . '_' . $i . '.' . $ext;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'][$i], '../uploads/' . $new_filename)) {
                    $uploaded_images[] = $new_filename;
                    if ($i === 0) {
                        $gambar = $new_filename; // Foto pertama dijadikan cover utama
                    }
                }
            }
        }
    }

    // Insert ke tabel produk beserta total stok, cover gambar utama, dan status active
    $stmt = $pdo->prepare("INSERT INTO produk (id_produk, nama_produk, id_kategori, harga, stok, deskripsi, gambar, is_one_of_one, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$id_produk, $nama_produk, $id_kategori, $harga, $stok, $deskripsi, $gambar, $is_one_of_one]);

    // Simpan semua foto ke tabel galeri_produk
    if (!empty($uploaded_images)) {
        $stmt_gal = $pdo->prepare("INSERT INTO galeri_produk (id_produk, nama_file) VALUES (?, ?)");
        foreach ($uploaded_images as $img) {
            $stmt_gal->execute([$id_produk, $img]);
        }
    }

    // Jika produk berjenis Regular (Bukan 1-of-1), simpan varian ukuran (S, M, L, XL)
    if ($is_one_of_one == 0 && isset($_POST['ukuran']) && isset($_POST['stok_ukuran'])) {
        $ukurans = $_POST['ukuran'];
        $stok_ukurans = $_POST['stok_ukuran'];

        $stmt_var = $pdo->prepare("INSERT INTO varian_produk (id_produk, ukuran, stok_ukuran) VALUES (?, ?, ?)");
        for ($i = 0; $i < count($ukurans); $i++) {
            if (!empty($ukurans[$i])) {
                $stmt_var->execute([$id_produk, $ukurans[$i], intval($stok_ukurans[$i])]);
            }
        }
    }

    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Produk - Bisonroge Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container my-5" style="max-width: 700px;">
        <h2 class="fw-bold mb-4">Tambah Produk Baru</h2>
        
        <form action="" method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow-sm rounded-0">
            <div class="mb-3">
                <label class="form-label fw-semibold">ID Produk</label>
                <input type="text" name="id_produk" class="form-control rounded-0" placeholder="Contoh: PRD06" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Produk</label>
                <input type="text" name="nama_produk" class="form-control rounded-0" placeholder="Nama pakaian..." required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Kategori</label>
                <select name="id_kategori" class="form-select rounded-0" required>
                    <option value="" disabled selected>-- Pilih Kategori --</option>
                    <?php foreach ($kategori_list as $kat): ?>
                        <option value="<?= $kat['id_kategori']; ?>"><?= htmlspecialchars($kat['nama_kategori']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Tipe Produk / Drop Jenis</label>
                <select name="is_one_of_one" id="is_one_of_one" class="form-select rounded-0" onchange="toggleVarian()" required>
                    <option value="1">1-of-1 Piece (Reworked Eksklusif - Stok Fix 1)</option>
                    <option value="0">Regular Drop (Punya Varian Size S, M, L, XL)</option>
                </select>
            </div>

            <!-- Input Stok Regular (Muncul jika Regular) -->
            <div class="mb-3" id="section-regular-stok" style="display: none;">
                <label class="form-label fw-semibold">Pengaturan Varian Ukuran & Stok:</label>
                <div class="border p-3 bg-light">
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="ukuran[]" class="form-control rounded-0" value="S" readonly></div>
                        <div class="col-6"><input type="number" name="stok_ukuran[]" class="form-control rounded-0" placeholder="Stok Size S" value="0"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="ukuran[]" class="form-control rounded-0" value="M" readonly></div>
                        <div class="col-6"><input type="number" name="stok_ukuran[]" class="form-control rounded-0" placeholder="Stok Size M" value="0"></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="ukuran[]" class="form-control rounded-0" value="L" readonly></div>
                        <div class="col-6"><input type="number" name="stok_ukuran[]" class="form-control rounded-0" placeholder="Stok Size L" value="0"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><input type="text" name="ukuran[]" class="form-control rounded-0" value="XL" readonly></div>
                        <div class="col-6"><input type="number" name="stok_ukuran[]" class="form-control rounded-0" placeholder="Stok Size XL" value="0"></div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Harga (Rp)</label>
                <input type="number" name="harga" class="form-control rounded-0" placeholder="Contoh: 350000" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Deskripsi / Detail Fisik Produk</label>
                <textarea name="deskripsi" class="form-control rounded-0" rows="3" placeholder="Jelaskan detail bahan, kondisi, atau ukuran fisik..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Upload Foto Produk (Bisa Pilih Lebih dari 1)</label>
                <input type="file" name="gambar[]" class="form-control rounded-0" accept="image/*" multiple>
                <small class="text-muted">Foto pertama yang dipilih akan menjadi cover utama di halaman katalog.</small>
            </div>

            <button type="submit" class="btn btn-primary rounded-0 px-4">Simpan Produk</button>
            <a href="index.php" class="btn btn-secondary rounded-0">Batal</a>
        </form>
    </div>

    <script>
    function toggleVarian() {
        var tipe = document.getElementById('is_one_of_one').value;
        var section = document.getElementById('section-regular-stok');
        if (tipe == "0") {
            section.style.display = "block";
        } else {
            section.style.display = "none";
        }
    }
    </script>
</body>
</html>