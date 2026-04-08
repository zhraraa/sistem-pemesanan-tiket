<?php
session_start();

// Memanggil jembatan database
require_once 'config/db.php';

// Pastikan yang masuk ke sini cuma user biasa (pembeli)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    header('Location: login.php'); 
    exit;
}

// 1. Ambil semua data konser dari database
$konserList = $pdo->query("SELECT * FROM konser ORDER BY tanggal ASC")->fetchAll();

// 2. Cari harga tiket termurah untuk setiap konser yang stoknya masih ada (> 0)
$minHarga = [];
$tiketStmt = $pdo->query("SELECT id_konser, MIN(harga) as min_harga FROM tiket WHERE stok > 0 GROUP BY id_konser");
foreach ($tiketStmt->fetchAll() as $row) {
    $minHarga[$row['id_konser']] = $row['min_harga'];
}

// Fungsi kecil untuk menentukan emoji dan warna background berdasarkan nama konser
function getEmoji($nama) {
    $nama = strtolower($nama);
    if (strpos($nama, 'coldplay') !== false) return '🌈';
    if (strpos($nama, 'sheila') !== false) return '🎤';
    if (strpos($nama, 'ed sheeran') !== false) return '🎸';
    if (strpos($nama, 'blackpink') !== false) return '🖤';
    return '🎟️';
}

function getBg($nama) {
    $nama = strtolower($nama);
    if (strpos($nama, 'coldplay') !== false) return '#1a1a35';
    if (strpos($nama, 'sheila') !== false) return '#1a2015';
    if (strpos($nama, 'ed sheeran') !== false) return '#1a1025';
    if (strpos($nama, 'blackpink') !== false) return '#2a101a';
    return '#1e1e35';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Pilih Konser — TiketKonser</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
/* ========================================================
   CSS ASLI DARI FILE style.css KAMU
   ======================================================== */
:root {
  --pink: #ff2d78; --pink2: #ff6fab;
  --dark: #0d0d1a; --dark2: #1a1a2e;
  --gold: #ffd700; --green: #00e676; --red: #ff4444;
  --white: #fff; --gray: #8892a4; --card-bg: #1e1e35;
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Outfit',sans-serif; background:var(--dark); color:var(--white); min-height:100vh; overflow-x:hidden; }
a { text-decoration:none; color:inherit; }
::-webkit-scrollbar{width:6px;} ::-webkit-scrollbar-track{background:var(--dark2);} ::-webkit-scrollbar-thumb{background:var(--pink);border-radius:3px;}

/* ===== NAVBAR ===== */
.navbar { position:fixed; top:0; left:0; right:0; z-index:100; padding:0 32px; height:64px; display:flex; align-items:center; justify-content:space-between; background:rgba(13,13,26,.92); backdrop-filter:blur(12px); border-bottom:1px solid rgba(255,45,120,.1); }
.nav-brand { font-family:'Bebas Neue',sans-serif; font-size:26px; color:var(--pink); letter-spacing:3px; }
.nav-right  { display:flex; align-items:center; gap:16px; }
.nav-user   { font-size:13px; color:var(--gray); }
.nav-user span { color:var(--white); font-weight:600; }
.btn-logout { padding:8px 18px; background:transparent; border:1px solid rgba(255,45,120,.4); border-radius:8px; color:var(--pink); font-family:'Outfit',sans-serif; font-size:13px; font-weight:600; cursor:pointer; transition:.2s; }
.btn-logout:hover { background:rgba(255,45,120,.1); }
.btn-nav-link { padding:8px 14px; background:rgba(255,255,255,.06); border-radius:8px; font-size:13px; font-weight:600; transition:.2s; cursor:pointer;}
.btn-nav-link:hover { background:rgba(255,45,120,.15); color:var(--pink); }

/* ===== LAYOUT ===== */
.container { max-width:1100px; margin:0 auto; padding:40px 32px; padding-top:84px; }
.user-hero  { padding:80px 32px 40px; background:radial-gradient(ellipse at 30% 50%,#2d0a1e 0%,var(--dark) 70%); text-align:center; }
.user-hero h1 { font-family:'Bebas Neue',sans-serif; font-size:clamp(40px,6vw,72px); letter-spacing:4px; line-height:1; margin-bottom:12px; }
.user-hero h1 span { color:var(--pink); }
.user-hero p { color:var(--gray); font-size:16px; }

/* ===== SECTION HEADER ===== */
.section-title { font-family:'Bebas Neue',sans-serif; font-size:28px; letter-spacing:3px; color:var(--white); margin-bottom:4px; }
.section-sub   { color:var(--gray); font-size:14px; margin-bottom:28px; }

/* ===== CONCERTS GRID ===== */
.concerts-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:24px; }
.concert-card  { background:var(--card-bg); border:1px solid rgba(255,255,255,.06); border-radius:20px; overflow:hidden; position:relative; transition:.25s; }
.concert-card.clickable { cursor:pointer; }
.concert-card.clickable:hover { transform:translateY(-4px); border-color:rgba(255,45,120,.4); box-shadow:0 16px 40px rgba(255,45,120,.15); }
.concert-poster { height:200px; display:flex; align-items:center; justify-content:center; position:relative; overflow:hidden; }
.concert-poster::after { content:''; position:absolute; inset:0; background:linear-gradient(to bottom,transparent 40%,var(--card-bg)); }
.concert-body { padding:20px; }
.concert-name  { font-family:'Bebas Neue',sans-serif; font-size:26px; letter-spacing:2px; margin-bottom:4px; }
.concert-meta  { font-size:13px; color:var(--gray); margin-bottom:12px; }
.concert-meta span { margin-right:12px; }
.concert-price-from { font-size:12px; color:var(--gray); }
.concert-price-from strong { color:var(--pink); font-size:16px; }
.concert-badge { position:absolute; top:14px; right:14px; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; z-index: 10; }
.badge-sold    { background:#ff4444; color:#fff; }
.badge-hot     { background:var(--gold); color:#000; }
.btn-view      { display:block; width:100%; padding:12px; background:linear-gradient(135deg,var(--pink),#c0196b); border:none; border-radius:10px; color:#fff; font-family:'Outfit',sans-serif; font-size:14px; font-weight:700; cursor:pointer; margin-top:14px; transition:.2s; text-align:center;}
.btn-view:hover { opacity:.9; }
.btn-view:disabled { background:#333; color:#666; cursor:not-allowed; }

/* ===== FOOTER ===== */
.footer { text-align:center; padding:24px; color:var(--gray); font-size:13px; border-top:1px solid rgba(255,255,255,.05); margin-top:60px; }

@media(max-width:768px) {
  .container { padding:20px 16px; padding-top:80px; }
  .navbar     { padding:0 16px; }
}
</style>
</head>
<body>

  <!-- NAVBAR -->
  <nav class="navbar">
    <div class="nav-brand">🎵 TiketKonser</div>
    <div class="nav-right">
      <div class="nav-user">Hai, <span><?= htmlspecialchars($_SESSION['user_nama']) ?></span></div>
      <a href="riwayat.php" class="btn-nav-link">🧾 Riwayat</a>
      <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
  </nav>

  <!-- HERO SECTION -->
  <div class="user-hero">
    <h1>Pilih <span>Konsermu</span></h1>
    <p>Temukan dan beli tiket konser impianmu sekarang</p>
  </div>

  <!-- MAIN CONTENT -->
  <main class="container">
    <div class="section-title">KONSER TERSEDIA</div>
    <p class="section-sub">Klik konser untuk melihat kategori tiket</p>

    <!-- GRID KONSER (Dilakukan perulangan / looping dari database) -->
    <div class="concerts-grid">
      
      <?php foreach($konserList as $k): 
          // Cek apakah konser ini ada di daftar minHarga (berarti ada tiket yang masih sisa stoknya)
          $id_konser = $k['id_konser'];
          $hasTicket = isset($minHarga[$id_konser]);
          
          // Dapatkan warna dan emoji
          $bg = getBg($k['nama']);
          $emoji = getEmoji($k['nama']);
          
          // Format Tanggal
          $tgl = date('d M Y', strtotime($k['tanggal']));
      ?>

      <!-- Membungkus card konser, kalau ada tiketnya dia bisa diklik menuju detailTiket.php -->
      <div class="concert-card <?= $hasTicket ? 'clickable' : '' ?>" 
           <?= $hasTicket ? "onclick=\"location.href='detailTiket.php?id=$id_konser'\"" : "" ?> 
           style="background: <?= $bg ?>;">
        
        <?php if($hasTicket): ?>
            <span class="concert-badge badge-hot">🔥 HOT</span>
        <?php else: ?>
            <span class="concert-badge badge-sold">SOLD OUT</span>
        <?php endif; ?>
        
        <div class="concert-poster" style="background:linear-gradient(135deg, <?= $bg ?>, #0d0d1a)">
          <span style="font-size:72px;position:relative;z-index:1"><?= $emoji ?></span>
        </div>
        
        <div class="concert-body">
          <div class="concert-name"><?= htmlspecialchars($k['nama']) ?></div>
          <div class="concert-meta">
            <span>📅 <?= $tgl ?></span>
            <span>📍 <?= htmlspecialchars($k['lokasi']) ?></span>
          </div>
          <div class="concert-price-from">
            <?php if($hasTicket): ?>
                Mulai dari <strong>Rp <?= number_format($minHarga[$id_konser], 0, ',', '.') ?></strong>
            <?php else: ?>
                <span style="color:var(--red)">Semua tiket habis</span>
            <?php endif; ?>
          </div>
          
          <?php if($hasTicket): ?>
              <button class="btn-view">Lihat Tiket →</button>
          <?php else: ?>
              <button class="btn-view" disabled>🚫 Terjual Habis</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <?php if(empty($konserList)): ?>
          <p style="color:var(--gray);">Belum ada jadwal konser saat ini.</p>
      <?php endif; ?>

    </div>
  </main>

  <footer class="footer">
    <p>TiketKonser &copy; <?= date('Y') ?></p>
  </footer>

</body>
</html>