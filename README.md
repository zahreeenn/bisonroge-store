# BISONROGE — Sistem Informasi & Manajemen E-Commerce Clothing (CRUD)

**Tugas Proyek Fase 4: Presentasi & Implementasi Aplikasi CRUD**  
* **Mata Kuliah:** Basis Data
* **Paralel Praktikum:** *(P1)*
* **Anggota Kelompok & NIM:**
  * Ahmad Zahran Razzaq — M0403251165
  * *(Nama Anggota 2 — NIM)*
  * *(Nama Anggota 3 — NIM)*

---

## 1. Proses Bisnis Utama
Aplikasi web **Bisonroge** mengimplementasikan proses bisnis **Pemesanan Produk (Online Store) & Manajemen Inventaris Clothing** (*Reworked Clothing & Technical Streetwear*), yang terbagi menjadi dua alur utama:

1. **Alur Pelanggan (*Storefront & Ordering*):**
   * Menjelajahi katalog produk berdasarkan kategori (*Outerwear, Atasan, Celana, Aksesoris*) pada halaman toko (`shop.php`).
   * Melihat detail produk, galeri multi-foto, serta ketersediaan stok per varian ukuran (*Regular Drop* maupun *1-of-1 Piece*) pada halaman detail (`detail.php`).
   * Menambahkan item ke keranjang belanja (`cart.php`), mengisi data pengiriman (*Format Order*), dan menghasilkan transaksi penjualan secara otomatis.
   * Melacak status pengiriman pesanan secara mandiri menggunakan ID Transaksi (`tracking.php`) serta memberikan ulasan/rating pada produk yang telah dibeli.

2. **Alur Admin / Owner (*Inventory & Order Management*):**
   * Memantau ringkasan pendapatan, total transaksi, jumlah katalog, dan *breakdown* metode pembayaran melalui Dashboard Owner (`index.php`).
   * Mengelola data master produk beserta galeri banyak foto dan varian ukuran S/M/L/XL (`produk/`).
   * Mengelola data kategori produk (`kategori/`) dan data pelanggan (`pelanggan/`).
   * Memperbarui status pesanan masuk (*Pending, Diproses, Dikirim, Selesai*) pada menu Rekap Pesanan (`pesanan.php`) serta mengatur identitas dan logo toko (`pengaturan.php`).

---

## 2. Fitur CRUD yang Diimplementasikan
Seluruh operasi **CRUD (Create, Read, Update, Delete)** dibangun menggunakan **PHP Native (PDO)** dengan *prepared statements* dan *database transaction* (`beginTransaction` & `commit`) untuk menjaga integritas data pada **PostgreSQL**:

| Modul / Entitas | Create | Read | Update | Delete |
| :--- | :--- | :--- | :--- | :--- |
| **Produk & Galeri** (`produk`, `galeri_produk`, `varian_produk`) | Tambah produk baru, stok per ukuran, & unggah banyak foto sekaligus | Daftar produk lengkap dengan thumbnail cover, kategori, harga, & status stok | Edit detail produk, ubah stok varian, tambah foto baru, & hapus foto satuan | Hapus produk beserta relasi galeri & file fisiknya |
| **Kategori Produk** (`kategori_produk`) | Tambah kategori produk baru | Daftar seluruh kategori | Ubah nama/deskripsi kategori | Hapus kategori |
| **Pelanggan** (`pelanggan`) | Registrasi otomatis data pelanggan saat checkout | Daftar seluruh pelanggan terdaftar | Edit data kontak & alamat pelanggan | Hapus data pelanggan |
| **Transaksi & Pesanan** (`transaksi_penjualan`, `detail_penjualan`) | Buat pesanan baru dari keranjang & potong stok otomatis | Rekap seluruh pesanan masuk & detail item pembelian | Ubah status pengiriman pesanan oleh admin | — *(Riwayat transaksi dipertahankan untuk audit)* |
| **Ulasan & Pengaturan** (`ulasan_produk`, `pengaturan_web`) | Tambah ulasan & rating pembeli di halaman detail | Tampilkan ulasan pembeli & identitas toko | Ubah nama brand & unggah logo toko | — |

---

## 3. Struktur Folder Proyek
```text
bisonroge/
├── config/
│   └── db.php              # Konfigurasi koneksi PDO ke PostgreSQL
├── database/
│   └── bisonroge.sql       # File export skema & data basis data PostgreSQL
├── kategori/               # Modul CRUD Kategori Produk (index, create, edit)
├── pelanggan/              # Modul CRUD Data Pelanggan (index, edit)
├── produk/                 # Modul CRUD Data Produk & Galeri (index, create, edit, delete)
├── uploads/                # Direktori penyimpanan foto produk & logo (diabaikan di Git)
├── .gitignore              # Konfigurasi file/folder yang dikecualikan dari repository
├── cart.php                # Keranjang belanja & proses checkout (Format Order)
├── detail.php              # Halaman detail produk, galeri foto, & form ulasan
├── index.php               # Dashboard Owner (statistik pendapatan & transaksi)
├── login.php               # Autentikasi login admin
├── logout.php              # Proses logout admin
├── pengaturan.php          # Pengaturan nama brand & logo website
├── pesanan.php             # Rekapitulasi pesanan & update status pengiriman
├── shop.php                # Halaman utama katalog toko (Storefront)
├── tracking.php            # Halaman pelacakan status pesanan pelanggan
└── README.md               # Dokumentasi proyek
```

---

## 4. Cara Menjalankan Aplikasi (Setup Database & Config)

### Prasyarat Sistem
* **Web Server:** XAMPP / Laragon dengan **PHP 8.x** (pastikan ekstensi `pdo_pgsql` dan `pgsql` sudah aktif di `php.ini`).
* **DBMS:** PostgreSQL 14+ dan DBeaver (atau pgAdmin / `psql`).

### Langkah Instalasi
1. **Clone Repository ke Web Server:**
   ```bash
   git clone https://github.com/zahreeenn/bisonroge-store.git
   ```
   Pastikan folder proyek berada di dalam direktori `htdocs` (contoh: `C:\xampp\htdocs\bisonroge`).

2. **Import Basis Data PostgreSQL:**
   * Buka **DBeaver** atau pgAdmin, lalu buat database baru dengan nama **`bisonroge`**.
   * Jalankan/import file **`database/bisonroge.sql`** ke dalam database `bisonroge` untuk membentuk seluruh tabel, *Primary Key*, *Foreign Key* (`ON DELETE CASCADE`), serta data awal.

3. **Konfigurasi Koneksi (`config/db.php`):**
   Buka file `config/db.php` dan sesuaikan pengaturan host, port, username, dan password PostgreSQL lokal Anda:
   ```php
   <?php
   $host = "localhost";
   $port = "5432";
   $db   = "bisonroge";
   $user = "postgres";
   $pass = "passwords"; // Sesuaikan dengan password PostgreSQL Anda
   ```

4. **Siapkan Folder `uploads/`:**
   Jika folder `uploads/` belum tersedia setelah *clone*, buat folder baru bernama **`uploads`** di dalam root proyek (`bisonroge/uploads/`) agar fitur unggah gambar produk dan logo dapat berjalan normal.

5. **Akses Aplikasi di Browser:**
   * **Halaman Toko (Pelanggan):** `http://localhost/bisonroge/shop.php`
   * **Halaman Admin (Owner):** `http://localhost/bisonroge/login.php`

---

## 5. Screenshot Tampilan Utama & Fungsi CRUD

### Halaman Katalog Toko (`shop.php`)
<img width="959" height="539" alt="image" src="https://github.com/user-attachments/assets/eedeb0c7-28a5-4c2b-b9ed-28a6d8f48dfd" />

### Halaman Detail Produk & Galeri (`detail.php`)
<img width="959" height="539" alt="image" src="https://github.com/user-attachments/assets/1b5488e3-34af-41c5-8f83-fbb31e8cdde8" />

### Dashboard Owner (`index.php`)
<img width="959" height="539" alt="image" src="https://github.com/user-attachments/assets/feaeeb84-8c4c-4f86-ab9b-74ce905947b7" />

### Manajemen Data Produk — CRUD (`produk/index.php`)
<img width="1920" height="1080" alt="image" src="https://github.com/user-attachments/assets/96ffa911-71e5-4226-9fc6-bb3f42033b9b" />


<img width="959" height="539" alt="image" src="https://github.com/user-attachments/assets/a6d0efc1-2632-4ce9-a50e-311b6459669e" />