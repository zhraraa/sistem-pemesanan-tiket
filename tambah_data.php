<?php
session_start();
require_once 'config/db.php'; 

// Proteksi Halaman Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // header('Location: ../index.php'); 
    // exit;
}

// Ambil parameter jenis dari URL, kalau kosong arahkan kembali
$jenis = $_GET['jenis'] ?? '';
$kategori_valid = ['transaksi', 'konser', 'tiket', 'pembeli'];

if (!in_array($jenis, $kategori_valid)) {
    die("Halaman tidak valid! <a href='adminPage.php'>Kembali ke Dashboard</a>");
}

// ==============================================================
// PROSES SIMPAN DATA KE DATABASE (JIKA TOMBOL SIMPAN DITEKAN)
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_post = $_POST['jenis']; // Mengetahui form apa yang sedang disubmit

    try {
        if ($jenis_post === 'transaksi') {
            // Memanggil Stored Procedure untuk transaksi
            $stmt = $pdo->prepare("CALL tambahTransaksi(?, ?, ?, ?)");
            $stmt->execute([$_POST['id_user'], $_POST['id_tiket'], $_POST['jumlah_tiket'], $_POST['total_harga']]);
            $pesan = "Transaksi berhasil ditambahkan!";

        } elseif ($jenis_post === 'konser') {
            // Query Insert biasa untuk konser
            $stmt = $pdo->prepare("INSERT INTO konser (nama, lokasi, tanggal, status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['nama'], $_POST['lokasi'], $_POST['tanggal'], $_POST['status']]);
            $pesan = "Konser berhasil ditambahkan!";

        } elseif ($jenis_post === 'tiket') {
            // Query Insert biasa untuk tiket
            $stmt = $pdo->prepare("INSERT INTO tiket (id_konser, kategori, harga, stok) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['id_konser'], $_POST['kategori'], $_POST['harga'], $_POST['stok']]);
            $pesan = "Tiket berhasil ditambahkan!";

        } elseif ($jenis_post === 'pembeli') {
            // Query Insert biasa untuk user baru (role otomatis diset 'pembeli')
            // Asumsi kolom di db kamu ada: nama, password, role
            $stmt = $pdo->prepare("INSERT INTO user (nama, password, role) VALUES (?, ?, 'pembeli')");
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT); // Amankan password
            $stmt->execute([$_POST['nama'], $password_hash]);
            $pesan = "Pembeli baru berhasil didaftarkan!";
        }

        // Jika sukses, munculkan alert dan lempar kembali ke adminPage
        echo "<script>alert('$pesan'); window.location.href='adminPage.php';</script>";
        exit;

    } catch (PDOException $e) {
        // Jika ada error dari database
        $error = "Gagal menyimpan data: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah <?= ucfirst($jenis) ?> - Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
    /* Menggunakan skema warna yang sama dengan adminPage */
    body { font-family:'Outfit',sans-serif; background:#0d0d1a; color:#fff; display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; padding:20px; }
    .form-container { background:#1e1e35; padding:40px; border-radius:16px; width:100%; max-width:450px; border:1px solid rgba(255,255,255,.06); }
    h2 { font-family:'Bebas Neue',sans-serif; color:#ff2d78; font-size:32px; letter-spacing:2px; margin-top:0; margin-bottom:24px; text-align:center;}
    .input-group { margin-bottom:16px; }
    label { display:block; font-size:13px; color:#8892a4; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px; }
    input, select { width:100%; padding:12px 16px; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); border-radius:8px; color:#fff; font-family:'Outfit',sans-serif; font-size:14px; box-sizing:border-box; }
    input:focus, select:focus { outline:none; border-color:#ff2d78; background:rgba(255,255,255,.08);}
    option { background: #1e1e35; color: #fff; }
    .btn-submit { width:100%; padding:14px; background:#00e676; border:none; border-radius:8px; color:#000; font-family:'Outfit',sans-serif; font-size:16px; font-weight:700; cursor:pointer; margin-top:10px; transition:.2s; }
    .btn-submit:hover { opacity:0.9; }
    .btn-kembali { display:block; text-align:center; margin-top:16px; color:#8892a4; text-decoration:none; font-size:14px; transition:.2s;}
    .btn-kembali:hover { color:#ff2d78; }
    .error-msg { background:rgba(255,68,68,.1); color:#ff4444; padding:10px; border-radius:8px; font-size:13px; margin-bottom:16px; border:1px solid rgba(255,68,68,.3); text-align:center;}
</style>
</head>
<body>

<div class="form-container">
    <h2>TAMBAH <?= strtoupper($jenis) ?></h2>
    
    <?php if(isset($error)): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form action="tambah_data.php?jenis=<?= htmlspecialchars($jenis) ?>" method="POST">
        <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenis) ?>">

        <?php if ($jenis === 'transaksi'): ?>
            <div class="input-group">
                <label>ID User (Pembeli)</label>
                <input type="text" name="id_user" min=0 required placeholder="Contoh: 1">
            </div>
            <div class="input-group">
                <label>ID Tiket</label>
                <input type="text" name="id_tiket" min=0 required placeholder="Contoh: 15">
            </div>
            <div class="input-group">
                <label>Jumlah Tiket</label>
                <input type="text" name="jumlah_tiket" min=0 required placeholder="Contoh: 2">
            </div>
            <div class="input-group">
                <label>Total Harga (Rp)</label>
                <input type="text" name="total_harga" min=0 required placeholder="Contoh: 1000000">
            </div>

        <?php elseif ($jenis === 'konser'): ?>
            <div class="input-group">
                <label>Nama Konser</label>
                <input type="text" name="nama" required placeholder="Judul Konser">
            </div>
            <div class="input-group">
                <label>Lokasi</label>
                <input type="text" name="lokasi" required placeholder="Misal: GBK Jakarta">
            </div>
            <div class="input-group">
                <label>Tanggal Pelaksanaan</label>
                <input type="date" name="tanggal" required>
            </div>
            <div class="input-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="mendatang">Mendatang</option>
                    <option value="selesai">Selesai</option>
                    <option value="batal">Batal</option>
                </select>
            </div>

        <?php elseif ($jenis === 'tiket'): ?>
            <div class="input-group">
                <label>ID Konser</label>
                <input type="number" name="id_konser" min=0 required placeholder="Masukkan ID Konsernya">
            </div>
            <div class="input-group">
                <label>Kategori Tiket</label>
                <input type="text" name="kategori" min=0 required placeholder="Misal: VIP, CAT 1, Festival">
            </div>
            <div class="input-group">
                <label>Harga Satuan (Rp)</label>
                <input type="text" name="harga" min=0 required placeholder="Contoh: 500000">
            </div>
            <div class="input-group">
                <label>Stok Awal</label>
                <input type="text" name="stok" min=0 required placeholder="Contoh: 100">
            </div>

        <?php elseif ($jenis === 'pembeli'): ?>
            <div class="input-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" required placeholder="Nama">
            </div>
            <div class="input-group">
                <label>Password Akun</label>
                <input type="password" name="password" required placeholder="Password sementara">
            </div>

        <?php endif; ?>

        <button type="submit" class="btn-submit">Simpan Data</button>
        <a href="adminPage.php" class="btn-kembali">Batal & Kembali</a>
    </form>
</div>

</body>
</html>