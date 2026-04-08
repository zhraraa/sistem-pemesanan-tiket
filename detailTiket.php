<?php
session_start();
// Pastikan file koneksi sudah benar (sesuaikan dengan nama file koneksi Anda)
require_once 'config/db.php'; 

// 1. Proteksi Halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    header('Location: login.php');
    exit;
}

// 2. Ambil ID Konser dari URL
$id_konser = $_GET['id'] ?? null;
if (!$id_konser) {
    header('Location: list_konser.php');
    exit;
}

// 3. Ambil Data Konser
$stmt = $pdo->prepare("SELECT * FROM konser WHERE id_konser = ?");
$stmt->execute([$id_konser]);
$konser = $stmt->fetch();

if (!$konser) {
    die("Konser tidak ditemukan!");
}

// 4. Ambil Daftar Tiket untuk konser ini (UNION ALL + FUNCTION)
$queryTiket = "
    SELECT 
        id_tiket,
        id_konser,
        LCASE(kategori) AS kategori,
        f_harga_setelah_pajak(harga) AS harga,
        stok,
        'Tersedia' AS status_tiket
    FROM tiket
    WHERE id_konser = ? AND stok > 0

    UNION ALL

    SELECT 
        id_tiket,
        id_konser,
        LCASE(kategori) AS kategori,
        f_harga_setelah_pajak(harga) AS harga,
        stok,
        'Habis' AS status_tiket
    FROM tiket
    WHERE id_konser = ? AND stok <= 0

    ORDER BY harga DESC
";

$stmtTiket = $pdo->prepare($queryTiket);
$stmtTiket->execute([$id_konser, $id_konser]);
$tickets_db = $stmtTiket->fetchAll();

// 5. PROSES PEMBELIAN
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_beli'])) {
    $id_user = $_SESSION['user_id'];
    $items = $_POST['items'] ?? []; // Berisi [id_tiket => jumlah]

    if (empty($items)) {
        $error_msg = "Pilih minimal satu tiket.";
    } else {
        try {
            $pdo->beginTransaction();

            $total_tiket_gabungan = 0;
            $total_harga_gabungan = 0;
            $detail_pembelian = [];

            // 1. Validasi Stok dan Hitung Total Terlebih Dahulu
            foreach ($items as $id_tkt => $qty) {
                $qty = (int)$qty;
                if ($qty <= 0) continue;
                
                $stmtCek = $pdo->prepare("SELECT stok, f_harga_setelah_pajak(harga) AS harga, kategori FROM tiket WHERE id_tiket = ? FOR UPDATE");
                $stmtCek->execute([$id_tkt]);
                $tkt = $stmtCek->fetch();

                if (!$tkt || $tkt['stok'] < $qty) {
                    throw new Exception("Stok tiket " . ($tkt['kategori'] ?? 'tidak diketahui') . " tidak mencukupi.");
                }

                $subtotal = $qty * $tkt['harga'];
                $total_tiket_gabungan += $qty;
                $total_harga_gabungan += $subtotal;

                // Simpan data untuk di-insert nanti
                $detail_pembelian[] = [
                    'id_tiket' => $id_tkt,
                    'harga' => $tkt['harga'],
                    'qty' => $qty
                ];
            }

            // 2. Insert ke tabel Transaksi (Satu kali saja)
            $idTransaksiRand = "TRAN".mt_rand(0, 10000000);
            $ins = $pdo->prepare("CALL sp_transaksi(?, ?, ?, ?)");
            $ins->execute([$idTransaksiRand, $id_user, $total_tiket_gabungan, $total_harga_gabungan]);
  
            // 3. Insert ke Detail Transaksi & Update Stok (Looping sesuai jumlah jenis tiket)
            foreach ($detail_pembelian as $item) {
                $insDetail = $pdo->prepare("CALL sp_detail_transaksi(?, ?, ?, ?)");
                $insDetail->execute([$idTransaksiRand, $item['id_tiket'], $item['harga'], $item['qty']]);

                $upd = $pdo->prepare("UPDATE tiket SET stok = stok - ? WHERE id_tiket = ?");
                $upd->execute([$item['qty'], $item['id_tiket']]);
            }

            $pdo->commit();
            $success_msg = "Berhasil membeli " . $total_tiket_gabungan . " tiket!";
            
            // Refresh data tiket
             $stmtTiket->execute([$id_konser, $id_konser]);
             $tickets_db = $stmtTiket->fetchAll();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Gagal transaksi: " . $e->getMessage();
        }
    }
}

function getEmoji($nama) {
    $nama = strtolower($nama);
    if (strpos($nama, 'coldplay') !== false) return '🌈';
    if (strpos($nama, 'sheila') !== false) return '🎤';
    if (strpos($nama, 'ed sheeran') !== false) return '🎸';
    if (strpos($nama, 'blackpink') !== false) return '🖤';
    return '🎟️';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Detail Tiket — <?php echo htmlspecialchars($konser['nama']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
/* CSS tetap sama seperti desain Anda */
:root { --pink: #ff2d78; --pink2: #ff6fab; --dark: #0d0d1a; --dark2: #1a1a2e; --gold: #ffd700; --green: #00e676; --red: #ff4444; --white: #fff; --gray: #8892a4; --card-bg: #1e1e35; }
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Outfit',sans-serif; background:var(--dark); color:var(--white); min-height:100vh; overflow-x:hidden; padding-bottom: 120px; }
a { text-decoration:none; color:inherit; }
.navbar { position:fixed; top:0; left:0; right:0; z-index:100; padding:0 32px; height:64px; display:flex; align-items:center; justify-content:space-between; background:rgba(13,13,26,.92); backdrop-filter:blur(12px); border-bottom:1px solid rgba(255,45,120,.1); }
.nav-brand { font-family:'Bebas Neue',sans-serif; font-size:26px; color:var(--pink); letter-spacing:3px; }
.nav-right { display:flex; align-items:center; gap:16px; }
.nav-user { font-size:13px; color:var(--gray); }
.nav-user span { color:var(--white); font-weight:600; }
.container { max-width:1100px; margin:0 auto; padding:40px 32px; padding-top:84px; }
.section-title { font-family:'Bebas Neue',sans-serif; font-size:28px; letter-spacing:3px; color:var(--white); margin-bottom:4px; }
.section-sub { color:var(--gray); font-size:14px; margin-bottom:28px; }
.back-btn { display:inline-flex; align-items:center; gap:8px; color:var(--gray); font-size:14px; font-weight:600; cursor:pointer; margin-bottom:32px; transition:.2s; }
.concert-detail-header { display:flex; align-items:center; gap:24px; margin-bottom:40px; padding:28px; background:var(--card-bg); border-radius:20px; border:1px solid rgba(255,255,255,.06); }
.concert-detail-icon { font-size:64px; width:100px; height:100px; background:var(--dark2); border-radius:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.concert-detail-info h2 { font-family:'Bebas Neue',sans-serif; font-size:36px; letter-spacing:2px; margin-bottom:8px; }
.concert-detail-info p { color:var(--gray); font-size:14px; line-height:1.8; }
.tickets-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:20px; }
.ticket-card { background:var(--card-bg); border:1px solid rgba(255,255,255,.06); border-radius:18px; padding:24px; position:relative; transition:.2s; display:flex; flex-direction:column; }
.ticket-card.available:hover { border-color:rgba(255,45,120,.4); box-shadow:0 8px 24px rgba(255,45,120,.1); }
.ticket-card.sold-out { opacity:.5; filter: grayscale(1); pointer-events:none; }
.ticket-badge-tag { position:absolute; top:16px; right:16px; padding:3px 10px; border-radius:20px; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:1px; }
.tag-hot { background:var(--gold); color:#000; }
.ticket-icon { font-size:36px; margin-bottom:12px; }
.ticket-cat { font-family:'Bebas Neue',sans-serif; font-size:24px; letter-spacing:2px; margin-bottom:4px; }
.ticket-price { font-size:22px; font-weight:700; color:var(--pink); margin-bottom:16px; }
.ticket-price span { font-size:13px; color:var(--gray); font-weight:400; }
.ticket-info-row { display:flex; gap:16px; margin-bottom:20px; flex-grow:1; }
.ticket-info-box { flex:1; background:var(--dark2); border-radius:10px; padding:10px 12px; text-align:center; }
.ticket-info-box label { display:block; font-size:10px; text-transform:uppercase; letter-spacing:1px; color:var(--gray); margin-bottom:4px; }
.ticket-info-box strong { font-size:16px; font-weight:700; }
.qty-wrapper { display:flex; align-items:center; justify-content:space-between; background:var(--dark); border-radius:12px; padding:4px; border:1px solid rgba(255,45,120,.3); }
.qty-btn { width:44px; height:44px; background:transparent; border:none; color:var(--pink); font-size:24px; cursor:pointer; border-radius:10px; transition:.2s; display:flex; align-items:center; justify-content:center; }
.qty-btn:hover { background:rgba(255,45,120,.15); }
.qty-display { font-size:18px; font-weight:700; color:var(--white); width:40px; text-align:center; }
.btn-disabled { background:#333; color:#888; border-radius:12px; padding:15px; text-align:center; font-weight:700; font-size:14px; }
.checkout-bar { position:fixed; bottom:0; left:0; right:0; background:rgba(13,13,26,.95); backdrop-filter:blur(10px); border-top:1px solid rgba(255,45,120,.3); padding:20px 32px; z-index:999; transform:translateY(100%); transition:transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow:0 -10px 40px rgba(0,0,0,.6); }
.checkout-bar.show { transform:translateY(0); }
.checkout-container { max-width:1100px; margin:0 auto; display:flex; justify-content:space-between; align-items:center; }
.checkout-info p { color:var(--gray); font-size:13px; font-weight:600; letter-spacing:1px; text-transform:uppercase; margin-bottom:4px; }
.checkout-info h3 { color:var(--pink); font-size:28px; font-family:'Outfit',sans-serif; font-weight:800; }
.btn-checkout { padding:14px 32px; background:linear-gradient(135deg,var(--pink),#c0196b); border:none; border-radius:12px; color:#fff; font-family:'Outfit',sans-serif; font-size:16px; font-weight:700; cursor:pointer; transition:.2s; }
.btn-checkout:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(255,45,120,.4); }

/* Alert Styles */
.alert { padding: 15px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
.alert-success { background: rgba(0, 230, 118, 0.15); color: var(--green); border: 1px solid var(--green); }
.alert-danger { background: rgba(255, 68, 68, 0.15); color: var(--red); border: 1px solid var(--red); }
</style>
</head>
<body>

  <nav class="navbar">
    <div class="nav-brand">🎵 TiketKonser</div>
    <div class="nav-right">
      <div class="nav-user">Hai, <span><?php echo htmlspecialchars($_SESSION['nama'] ?? 'User'); ?></span></div>
    </div>
  </nav>

  <main class="container">
    <a href="list_konser.php" class="back-btn">← Kembali ke Daftar Konser</a>

    <?php if($success_msg): ?>
        <div class="alert alert-success"><?php echo $success_msg; ?></div>
    <?php endif; ?>
    <?php if($error_msg): ?>
        <div class="alert alert-danger"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <div class="concert-detail-header">
      <div class="concert-detail-icon"><?php echo getEmoji($konser['nama']); ?></div>
      <div class="concert-detail-info">
        <h2><?php echo htmlspecialchars($konser['nama']); ?></h2>
        <p>📅 <?php echo date('d M Y', strtotime($konser['tanggal'])); ?><br>📍 <?php echo htmlspecialchars($konser['lokasi']); ?></p>
      </div>
    </div>

    <div class="section-title">PILIH TIKET</div>
    <p class="section-sub">Atur jumlah tiket dengan tombol (+) dan (-)</p>

    <div class="tickets-grid">
      <?php foreach($tickets_db as $t): ?>
      <?php $is_sold_out = ($t['status_tiket'] === 'Habis'); ?>
      <div class="ticket-card <?php echo $is_sold_out ? 'sold-out' : 'available'; ?>">
        <?php if($t['harga'] > 5000000): ?>
            <span class="ticket-badge-tag tag-hot">HOT</span>
        <?php endif; ?>
        <div class="ticket-icon">🎟️</div>
        <div class="ticket-cat"><?php echo htmlspecialchars($t['kategori']); ?></div>
        <div class="ticket-price">Rp <?php echo number_format($t['harga'], 0, ',', '.'); ?> <span>/ tiket</span></div>
        <div class="ticket-info-row">
          <div class="ticket-info-box"><label>STOK</label><strong><?php echo $t['stok']; ?></strong></div>
          <div class="ticket-info-box">
            <label>STATUS</label>
            <span style="color:<?php echo $is_sold_out ? 'var(--red)' : 'var(--green)'; ?>">
                ● <?php echo $is_sold_out ? 'Habis' : 'Tersedia'; ?>
            </span>
          </div>
        </div>

        <?php if(!$is_sold_out): ?>
        <div class="qty-wrapper">
          <button class="qty-btn" onclick="changeQty(<?php echo $t['id_tiket']; ?>, -1, <?php echo $t['harga']; ?>, <?php echo $t['stok']; ?>)">−</button>
          <span class="qty-display" id="display_<?php echo $t['id_tiket']; ?>">0</span>
          <button class="qty-btn" onclick="changeQty(<?php echo $t['id_tiket']; ?>, 1, <?php echo $t['harga']; ?>, <?php echo $t['stok']; ?>)">+</button>
        </div>
        <?php else: ?>
        <div class="btn-disabled">TIKET HABIS</div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </main>

  <form id="formBeli" method="POST" style="display:none;">
  </form>

  <div class="checkout-bar" id="checkoutBar">
    <div class="checkout-container">
      <div class="checkout-info">
        <p id="labelTotalTiket">0 Tiket Terpilih</p>
        <h3 id="labelGrandTotal">Rp 0</h3>
      </div>
      <button class="btn-checkout" onclick="submitBooking()">Beli Sekarang ✓</button>
    </div>
  </div>

  <script>
    // Objek untuk menyimpan jumlah tiket (format: {id_tiket: jumlah})
    let cart = {}; 

    function changeQty(id, delta, price, maxStok) {
        // Inisialisasi jika tiket belum ada di cart
        if (!cart[id]) cart[id] = { qty: 0, price: price };

        let newQty = cart[id].qty + delta;

        // Validasi
        if (newQty < 0) newQty = 0;
        if (newQty > maxStok) newQty = maxStok;
        if (newQty > 5) newQty = 5; // Limit per jenis tiket

        cart[id].qty = newQty;
        
        // Update tampilan angka di kartu tiket
        document.getElementById('display_' + id).innerText = newQty;
        
        updateCheckoutBar();
    }

    function updateCheckoutBar() {
        const bar = document.getElementById('checkoutBar');
        let totalQty = 0;
        let totalPrice = 0;

        // Hitung akumulasi dari semua tiket di cart
        for (let id in cart) {
            totalQty += cart[id].qty;
            totalPrice += (cart[id].qty * cart[id].price);
        }

        if (totalQty > 0) {
            bar.classList.add('show');
            document.getElementById('labelTotalTiket').innerText = totalQty + ' Tiket Terpilih';
            document.getElementById('labelGrandTotal').innerText = 'Rp ' + totalPrice.toLocaleString('id-ID');
        } else {
            bar.classList.remove('show');
        }
    }

    function submitBooking() {
        const form = document.getElementById('formBeli');
        // Bersihkan input lama jika ada
        form.innerHTML = '<input type="hidden" name="proses_beli" value="1">';

        let hasItems = false;
        for (let id in cart) {
            if (cart[id].qty > 0) {
                // Buat input hidden secara dinamis untuk tiap tiket yang dibeli
                form.innerHTML += `<input type="hidden" name="items[${id}]" value="${cart[id].qty}">`;
                hasItems = true;
            }
        }

        if (hasItems) {
            form.submit();
        }
    }
  </script>
</body>
</html>