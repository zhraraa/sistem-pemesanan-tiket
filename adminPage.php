<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // header('Location: login.php'); exit;
}

// ==============================================================================
// HANDLE AKSI CRUD (POST) — diproses di atas sebelum output HTML
// ==============================================================================
$pesan  = '';
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ── TAMBAH TIKET ──
    if ($aksi === 'tambah_tiket') {
        $id_konser = (int)($_POST['id_konser'] ?? 0);
        $kategori  = trim($_POST['kategori'] ?? '');
        $harga     = (float)($_POST['harga'] ?? 0);
        $stok      = (int)($_POST['stok'] ?? 0);

        $stmt = $pdo->prepare("CALL tambah_tiket(:id_konser, :kategori, :harga, :stok, @result)");
        $stmt->execute([':id_konser' => $id_konser, ':kategori' => $kategori, ':harga' => $harga, ':stok' => $stok]);
        $stmt->closeCursor();
        $result = $pdo->query("SELECT @result AS result")->fetchColumn();
        if (str_starts_with($result, 'SUCCESS')) $pesan = $result;
        else $error = $result;
    }

    // ── UPDATE TIKET ──
    elseif ($aksi === 'update_tiket') {
        $id_tiket  = (int)($_POST['id_tiket'] ?? 0);
        $id_konser = (int)($_POST['id_konser'] ?? 0);
        $kategori  = trim($_POST['kategori'] ?? '');
        $harga     = (float)($_POST['harga'] ?? 0);
        $stok      = (int)($_POST['stok'] ?? 0);

        $stmt = $pdo->prepare("CALL update_tiket(:id_tiket, :id_konser, :kategori, :harga, :stok, @result)");
        $stmt->execute([':id_tiket' => $id_tiket, ':id_konser' => $id_konser, ':kategori' => $kategori, ':harga' => $harga, ':stok' => $stok]);
        $stmt->closeCursor();
        $result = $pdo->query("SELECT @result AS result")->fetchColumn();
        if (str_starts_with($result, 'SUCCESS')) $pesan = $result;
        else $error = $result;
    }

    // ── HAPUS TIKET ──
    elseif ($aksi === 'hapus_tiket') {
        $id_tiket = (int)($_POST['id_tiket'] ?? 0);
        $stmt = $pdo->prepare("CALL hapus_tiket(:id_tiket, @result)");
        $stmt->execute([':id_tiket' => $id_tiket]);
        $stmt->closeCursor();
        $result = $pdo->query("SELECT @result AS result")->fetchColumn();
        if (str_starts_with($result, 'SUCCESS')) $pesan = $result;
        else $error = $result;
    }

    // ── TAMBAH KONSER ──
    elseif ($aksi === 'tambah_konser') {
        $nama    = trim($_POST['nama'] ?? '');
        $lokasi  = trim($_POST['lokasi'] ?? '');
        $tanggal = $_POST['tanggal'] ?? '';
        $status  = $_POST['status'] ?? 'mendatang';
        $stmt = $pdo->prepare("INSERT INTO konser (nama, lokasi, tanggal, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nama, $lokasi, $tanggal, $status]);
        $pesan = 'SUCCESS: Konser berhasil ditambahkan.';
    }

    // ── UPDATE KONSER ──
    elseif ($aksi === 'update_konser') {
        $id_konser = (int)($_POST['id_konser'] ?? 0);
        $nama    = trim($_POST['nama'] ?? '');
        $lokasi  = trim($_POST['lokasi'] ?? '');
        $tanggal = $_POST['tanggal'] ?? '';
        $status  = $_POST['status'] ?? 'mendatang';
        $stmt = $pdo->prepare("UPDATE konser SET nama=?, lokasi=?, tanggal=?, status=? WHERE id_konser=?");
        $stmt->execute([$nama, $lokasi, $tanggal, $status, $id_konser]);
        $pesan = 'SUCCESS: Konser berhasil diupdate.';
    }

    // ── HAPUS KONSER ──
    elseif ($aksi === 'hapus_konser') {
        $id_konser = (int)($_POST['id_konser'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM konser WHERE id_konser = ?")->execute([$id_konser]);
            $pesan = 'SUCCESS: Konser berhasil dihapus.';
        } catch (PDOException $e) {
            $error = 'ERROR: Konser tidak bisa dihapus karena masih ada tiket terkait.';
        }
    }
}

// ==============================================================================
// QUERY DATA
// ==============================================================================
$totalKonser     = $pdo->query("SELECT COUNT(*) FROM konser")->fetchColumn();
$totalStok       = $pdo->query("SELECT COALESCE(SUM(stok), 0) FROM tiket")->fetchColumn();
$totalPembeli    = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'pembeli'")->fetchColumn();
$totalTrx        = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();
$totalPendapatan = $pdo->query("SELECT COALESCE(SUM(total_harga), 0) FROM transaksi")->fetchColumn();

$transaksiList = $pdo->query("
    SELECT tr.id_transaksi, u.nama as nama_pembeli, k.nama as nama_konser,
           t.kategori, tr.jumlah_tiket, tr.total_harga, tr.tanggal
    FROM transaksi tr
    JOIN user u ON tr.id_user = u.id_user
    JOIN detail_transaksi dt ON dt.id_transaksi = tr.id_transaksi
    JOIN tiket t ON t.id_tiket = dt.id_tiket
    JOIN konser k ON t.id_konser = k.id_konser
    ORDER BY tr.tanggal DESC
")->fetchAll();

// INI VIEW
$konserList = $pdo->query("SELECT * FROM listtransaksiadmin")->fetchAll();

// Pakai stored procedure tampil_tiket
$stmt = $pdo->query("CALL tampil_tiket(NULL, NULL)");
$tiketList = $stmt->fetchAll();
$stmt->closeCursor();

$konserDropdown = $pdo->query("SELECT id_konser, nama FROM konser ORDER BY nama")->fetchAll();

$pembeliList = $pdo->query("
    SELECT u.id_user, u.nama,
           COUNT(tr.id_transaksi) as total_trx,
           COALESCE(SUM(tr.total_harga), 0) as total_belanja
    FROM user u
    LEFT JOIN transaksi tr ON u.id_user = tr.id_user
    WHERE u.role = 'pembeli'
    GROUP BY u.id_user ORDER BY total_belanja DESC
")->fetchAll();

// Tab aktif setelah submit (agar tidak balik ke tab pertama)
$activeTab = $_POST['active_tab'] ?? 'tab-transaksi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Dashboard — TiketKonser</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
:root {
  --pink:#ff2d78; --pink2:#ff6fab;
  --dark:#0d0d1a; --dark2:#1a1a2e;
  --gold:#ffd700; --green:#00e676; --red:#ff4444;
  --white:#fff; --gray:#8892a4; --card-bg:#1e1e35;
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Outfit',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;overflow-x:hidden;}
a{text-decoration:none;color:inherit;}
::-webkit-scrollbar{width:6px;} ::-webkit-scrollbar-track{background:var(--dark2);} ::-webkit-scrollbar-thumb{background:var(--pink);border-radius:3px;}

/* NAVBAR */
.navbar{position:fixed;top:0;left:0;right:0;z-index:100;padding:0 32px;height:64px;display:flex;align-items:center;justify-content:space-between;background:rgba(13,13,26,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,45,120,.1);}
.nav-brand{font-family:'Bebas Neue',sans-serif;font-size:26px;color:var(--pink);letter-spacing:3px;}
.nav-right{display:flex;align-items:center;gap:16px;}
.nav-user{font-size:13px;color:var(--gray);}
.nav-user span{color:var(--white);font-weight:600;}
.btn-logout{padding:8px 18px;background:transparent;border:1px solid rgba(255,45,120,.4);border-radius:8px;color:var(--pink);font-family:'Outfit',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:.2s;}
.btn-logout:hover{background:rgba(255,45,120,.1);}

/* LAYOUT */
.container{max-width:1100px;margin:0 auto;padding:40px 32px;padding-top:84px;}

/* ALERT */
.alert{padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;}
.alert-success{background:rgba(0,230,118,.1);border:1px solid rgba(0,230,118,.3);color:var(--green);}
.alert-error{background:rgba(255,68,68,.1);border:1px solid rgba(255,68,68,.3);color:var(--red);}

/* STATS */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px;}
.stat-card{background:var(--card-bg);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:24px 20px;text-align:center;}
.stat-icon{font-size:32px;display:block;margin-bottom:10px;}
.stat-num{font-family:'Bebas Neue',sans-serif;font-size:36px;color:var(--pink);display:block;}
.stat-label{font-size:12px;color:var(--gray);text-transform:uppercase;letter-spacing:1px;}

/* TABS */
.admin-tabs{display:flex;gap:0;border-bottom:1px solid rgba(255,255,255,.08);margin-bottom:32px;}
.admin-tab{padding:14px 24px;background:transparent;border:none;color:var(--gray);font-family:'Outfit',sans-serif;font-size:14px;font-weight:600;cursor:pointer;border-bottom:2px solid transparent;transition:.2s;}
.admin-tab.active{color:var(--pink);border-bottom-color:var(--pink);}
.admin-section{display:none;}
.admin-section.active{display:block;}

/* TABLES */
.table-wrap{overflow-x:auto;background:var(--card-bg);border:1px solid rgba(255,255,255,.06);border-radius:16px;}
.data-table{width:100%;border-collapse:collapse;}
.data-table th{padding:14px 20px;font-size:11px;text-transform:uppercase;letter-spacing:1.5px;color:var(--gray);text-align:left;border-bottom:1px solid rgba(255,255,255,.06);}
.data-table td{padding:14px 20px;border-bottom:1px solid rgba(255,255,255,.04);font-size:14px;}
.data-table tr:last-child td{border-bottom:none;}
.data-table tr:hover td{background:rgba(255,255,255,.02);}
.hist-cat{display:inline-block;padding:3px 10px;background:rgba(255,45,120,.15);border:1px solid rgba(255,45,120,.3);border-radius:6px;font-size:12px;color:var(--pink2);}

/* BUTTONS */
.action-buttons{display:flex;gap:6px;}
.btn-act{padding:6px 12px;border-radius:6px;font-size:12px;font-weight:bold;cursor:pointer;border:none;transition:.2s;color:#fff;}
.btn-act:hover{opacity:.8;}
.btn-edit{background:var(--gold);color:#000;}
.btn-delete{background:var(--red);}
.btn-add{display:inline-block;padding:10px 20px;background:var(--green);border:none;border-radius:10px;color:#000;font-family:'Outfit',sans-serif;font-size:14px;font-weight:700;cursor:pointer;transition:.2s;}
.btn-add:hover{opacity:.9;}

/* MODAL */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(4px);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:#1e1e35;border:1px solid rgba(255,45,120,.2);border-radius:18px;padding:28px;width:100%;max-width:440px;animation:popIn .2s ease;}
@keyframes popIn{from{transform:scale(.95);opacity:0}to{transform:scale(1);opacity:1}}
.modal h3{font-family:'Bebas Neue',sans-serif;font-size:22px;letter-spacing:2px;margin-bottom:20px;color:var(--pink);}
.form-group{margin-bottom:14px;}
.form-group label{display:block;font-size:12px;color:var(--gray);text-transform:uppercase;letter-spacing:.06em;margin-bottom:5px;}
.form-group input,.form-group select{width:100%;background:#13131f;border:1px solid rgba(255,255,255,.1);color:var(--white);padding:10px 14px;border-radius:8px;font-family:'Outfit',sans-serif;font-size:14px;outline:none;transition:border-color .2s;}
.form-group input:focus,.form-group select:focus{border-color:var(--pink);}
.form-group select option{background:#1e1e35;}
.modal-footer{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;}
.btn-submit{padding:10px 24px;background:var(--pink);border:none;border-radius:8px;color:#fff;font-family:'Outfit',sans-serif;font-weight:700;cursor:pointer;transition:.2s;}
.btn-submit:hover{filter:brightness(1.1);}
.btn-cancel{padding:10px 18px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:8px;color:var(--gray);font-family:'Outfit',sans-serif;cursor:pointer;}
.btn-cancel:hover{color:var(--white);}

/* FOOTER */
.footer{text-align:center;padding:24px;color:var(--gray);font-size:13px;border-top:1px solid rgba(255,255,255,.05);margin-top:60px;}
</style>
</head>
<body>

<nav class="navbar">
  <div class="nav-brand">🎵 TiketKonser</div>
  <div class="nav-right">
    <div class="nav-user">Admin: <span><?= htmlspecialchars($_SESSION['user_nama'] ?? 'Super Admin') ?></span></div>
    <a href="logout.php" class="btn-logout">Keluar</a>
  </div>
</nav>

<main class="container">
  <h1 style="font-family:'Bebas Neue',sans-serif;font-size:36px;letter-spacing:3px;margin-bottom:4px;padding-top:24px">DASHBOARD ADMIN</h1>
  <p style="color:var(--gray);margin-bottom:28px">Kelola konser, tiket & transaksi</p>

  <?php if ($pesan): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- STATS -->
  <div class="stats-row">
    <div class="stat-card"><span class="stat-icon">🎤</span><span class="stat-num"><?= number_format($totalKonser,0,',','.') ?></span><span class="stat-label">Total Konser</span></div>
    <div class="stat-card"><span class="stat-icon">🎟️</span><span class="stat-num"><?= number_format($totalStok,0,',','.') ?></span><span class="stat-label">Stok Tiket</span></div>
    <div class="stat-card"><span class="stat-icon">👤</span><span class="stat-num"><?= number_format($totalPembeli,0,',','.') ?></span><span class="stat-label">Total Pembeli</span></div>
    <div class="stat-card"><span class="stat-icon">🧾</span><span class="stat-num"><?= number_format($totalTrx,0,',','.') ?></span><span class="stat-label">Total Transaksi</span></div>
    <div class="stat-card" style="grid-column:span 4"><span class="stat-icon">💰</span><span class="stat-num" style="font-size:32px">Rp <?= number_format($totalPendapatan,0,',','.') ?></span><span class="stat-label">Total Pendapatan</span></div>
  </div>

  <!-- TABS -->
  <div class="admin-tabs">
    <button class="admin-tab <?= $activeTab==='tab-transaksi'?'active':'' ?>" onclick="switchTab(this,'tab-transaksi')">🧾 Transaksi</button>
    <button class="admin-tab <?= $activeTab==='tab-konser'?'active':'' ?>"    onclick="switchTab(this,'tab-konser')">🎤 Konser</button>
    <button class="admin-tab <?= $activeTab==='tab-tiket'?'active':'' ?>"     onclick="switchTab(this,'tab-tiket')">🎟️ Tiket</button>
    <button class="admin-tab <?= $activeTab==='tab-pembeli'?'active':'' ?>"   onclick="switchTab(this,'tab-pembeli')">👤 Pembeli</button>
  </div>

  <!-- ================================================
       TAB TRANSAKSI
       ================================================ -->
  <div class="admin-section <?= $activeTab==='tab-transaksi'?'active':'' ?>" id="tab-transaksi">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>ID Trx</th><th>Pembeli</th><th>Konser</th><th>Kategori</th><th>Jumlah</th><th>Total</th><th>Tanggal</th></tr></thead>
        <tbody>
          <?php if(empty($transaksiList)): ?>
            <tr><td colspan="8" style="text-align:center;padding:20px">Belum ada transaksi</td></tr>
          <?php else: foreach($transaksiList as $i => $tr): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><span style="color:var(--pink2);font-weight:700">#<?= $tr['id_transaksi'] ?></span></td>
              <td><strong><?= htmlspecialchars($tr['nama_pembeli']) ?></strong></td>
              <td><?= htmlspecialchars($tr['nama_konser']) ?></td>
              <td><span class="hist-cat"><?= htmlspecialchars($tr['kategori']) ?></span></td>
              <td><?= $tr['jumlah_tiket'] ?> tiket</td>
              <td style="color:var(--pink);font-weight:700">Rp <?= number_format($tr['total_harga'],0,',','.') ?></td>
              <td style="color:var(--gray)"><?= date('d M Y',strtotime($tr['tanggal'])) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ================================================
       TAB KONSER
       ================================================ -->
  <div class="admin-section <?= $activeTab==='tab-konser'?'active':'' ?>" id="tab-konser">
    <div style="margin-bottom:16px">
      <button class="btn-add" onclick="openModal('modal-tambah-konser')">+ Tambah Konser</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>ID</th><th>Nama Konser</th><th>Lokasi</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($konserList)): ?>
            <tr><td colspan="7" style="text-align:center;padding:20px">Belum ada konser</td></tr>
          <?php else: foreach($konserList as $i => $k): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><span style="color:var(--pink2)">#<?= $k['id_konser'] ?></span></td>
              <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
              <td><?= htmlspecialchars($k['lokasi']) ?></td>
              <td><?= date('d M Y',strtotime($k['tanggal'])) ?></td>
              <td>
                <?php if(in_array($k['status'],['mendatang','selesai'])): ?>
                  <span style="color:var(--green)">● <?= ucfirst($k['status']) ?></span>
                <?php else: ?>
                  <span style="color:var(--red)">● <?= ucfirst($k['status']) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-buttons">
                  <button class="btn-act btn-edit" onclick="editKonser(<?= $k['id_konser'] ?>, '<?= addslashes($k['nama']) ?>', '<?= addslashes($k['lokasi']) ?>', '<?= $k['tanggal'] ?>', '<?= $k['status'] ?>')">Edit</button>
                  <button class="btn-act btn-delete" onclick="hapusKonser(<?= $k['id_konser'] ?>, '<?= addslashes($k['nama']) ?>')">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ================================================
       TAB TIKET
       ================================================ -->
  <div class="admin-section <?= $activeTab==='tab-tiket'?'active':'' ?>" id="tab-tiket">
    <div style="margin-bottom:16px">
      <button class="btn-add" onclick="openModal('modal-tambah-tiket')">+ Tambah Tiket</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>ID</th><th>Konser</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($tiketList)): ?>
            <tr><td colspan="8" style="text-align:center;padding:20px">Belum ada tiket</td></tr>
          <?php else: foreach($tiketList as $i => $t): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><span style="color:var(--pink2)">#<?= $t['id_tiket'] ?></span></td>
              <td><?= htmlspecialchars($t['nama_konser']) ?></td>
              <td><?= htmlspecialchars($t['kategori'] ?? $t['jenis_tiket'] ?? '-') ?></td>
              <td style="color:var(--pink);font-weight:600">Rp <?= number_format($t['harga'],0,',','.') ?></td>
              <td><strong><?= $t['stok'] ?></strong></td>
              <td>
                <?php if($t['stok']>10): ?>
                  <span style="color:var(--green)">Tersedia</span>
                <?php elseif($t['stok']>0): ?>
                  <span style="color:var(--gold)">Terbatas</span>
                <?php else: ?>
                  <span style="color:var(--red)">Habis</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-buttons">
                  <button class="btn-act btn-edit" onclick="editTiket(<?= $t['id_tiket'] ?>, <?= $t['id_konser'] ?>, '<?= addslashes($t['kategori'] ?? $t['jenis_tiket'] ?? '') ?>', <?= $t['harga'] ?>, <?= $t['stok'] ?>)">Edit</button>
                  <button class="btn-act btn-delete" onclick="hapusTiket(<?= $t['id_tiket'] ?>, '<?= addslashes($t['kategori'] ?? $t['jenis_tiket'] ?? '') ?>')">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ================================================
       TAB PEMBELI
       ================================================ -->
  <div class="admin-section <?= $activeTab==='tab-pembeli'?'active':'' ?>" id="tab-pembeli">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>ID User</th><th>Nama Pembeli</th><th>Total Transaksi</th><th>Total Belanja</th></tr></thead>
        <tbody>
          <?php if(empty($pembeliList)): ?>
            <tr><td colspan="5" style="text-align:center;padding:20px">Belum ada pembeli</td></tr>
          <?php else: foreach($pembeliList as $i => $p): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><span style="color:var(--pink2)">#<?= $p['id_user'] ?></span></td>
              <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
              <td><?= $p['total_trx'] ?> transaksi</td>
              <td style="color:var(--pink);font-weight:700">Rp <?= number_format($p['total_belanja'],0,',','.') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<footer class="footer"><p>TiketKonser &copy; <?= date('Y') ?> — Admin Panel</p></footer>

<!-- ====================================================
     MODAL: TAMBAH TIKET
     ==================================================== -->
<div class="modal-overlay" id="modal-tambah-tiket">
  <div class="modal">
    <h3>🎟️ Tambah Tiket</h3>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah_tiket">
      <input type="hidden" name="active_tab" value="tab-tiket">
      <div class="form-group">
        <label>Konser</label>
        <select name="id_konser" required>
          <option value="">— Pilih Konser —</option>
          <?php foreach($konserDropdown as $k): ?>
            <option value="<?= $k['id_konser'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Kategori Tiket</label>
        <input type="text" name="kategori" placeholder="cth: VIP, Regular, VVIP" required>
      </div>
      <div class="form-group">
        <label>Harga (Rp)</label>
        <input type="number" name="harga" placeholder="cth: 500000" min="0" required>
      </div>
      <div class="form-group">
        <label>Stok</label>
        <input type="number" name="stok" placeholder="cth: 100" min="0" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="closeModal('modal-tambah-tiket')">dibatalkan</button>
        <button type="submit" class="btn-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- ====================================================
     MODAL: EDIT TIKET
     ==================================================== -->
<div class="modal-overlay" id="modal-edit-tiket">
  <div class="modal">
    <h3>✏️ Edit Tiket</h3>
    <form method="POST">
      <input type="hidden" name="aksi" value="update_tiket">
      <input type="hidden" name="active_tab" value="tab-tiket">
      <input type="hidden" name="id_tiket" id="edit-tiket-id">
      <div class="form-group">
        <label>Konser</label>
        <select name="id_konser" id="edit-tiket-konser" required>
          <?php foreach($konserDropdown as $k): ?>
            <option value="<?= $k['id_konser'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Kategori Tiket</label>
        <input type="text" name="kategori" id="edit-tiket-kategori" required>
      </div>
      <div class="form-group">
        <label>Harga (Rp)</label>
        <input type="number" name="harga" id="edit-tiket-harga" min="0" required>
      </div>
      <div class="form-group">
        <label>Stok</label>
        <input type="number" name="stok" id="edit-tiket-stok" min="0" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="closeModal('modal-edit-tiket')">dibatalkan</button>
        <button type="submit" class="btn-submit">Update</button>
      </div>
    </form>
  </div>
</div>

<!-- FORM HAPUS TIKET (tersembunyi) -->
<form method="POST" id="form-hapus-tiket" style="display:none">
  <input type="hidden" name="aksi" value="hapus_tiket">
  <input type="hidden" name="active_tab" value="tab-tiket">
  <input type="hidden" name="id_tiket" id="hapus-tiket-id">
</form>

<!-- ====================================================
     MODAL: TAMBAH KONSER
     ==================================================== -->
<div class="modal-overlay" id="modal-tambah-konser">
  <div class="modal">
    <h3>🎤 Tambah Konser</h3>
    <form method="POST">
      <input type="hidden" name="aksi" value="tambah_konser">
      <input type="hidden" name="active_tab" value="tab-konser">
      <div class="form-group"><label>Nama Konser</label><input type="text" name="nama" required></div>
      <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" required></div>
      <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" required></div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <option value="mendatang">Mendatang</option>
          <option value="selesai">Selesai</option>
          <option value="dibatalkan">Dibatalkan</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="closeModal('modal-tambah-konser')">dibatalkan</button>
        <button type="submit" class="btn-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- ====================================================
     MODAL: EDIT KONSER
     ==================================================== -->
<div class="modal-overlay" id="modal-edit-konser">
  <div class="modal">
    <h3>✏️ Edit Konser</h3>
    <form method="POST">
      <input type="hidden" name="aksi" value="update_konser">
      <input type="hidden" name="active_tab" value="tab-konser">
      <input type="hidden" name="id_konser" id="edit-konser-id">
      <div class="form-group"><label>Nama Konser</label><input type="text" name="nama" id="edit-konser-nama" required></div>
      <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" id="edit-konser-lokasi" required></div>
      <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" id="edit-konser-tanggal" required></div>
      <div class="form-group">
        <label>Status</label>
        <select name="status" id="edit-konser-status">
          <option value="mendatang">Mendatang</option>
          <option value="selesai">Selesai</option>
          <option value="dibatalkan">Dibatalkan</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="closeModal('modal-edit-konser')">dibatalkan</button>
        <button type="submit" class="btn-submit">Update</button>
      </div>
    </form>
  </div>
</div>

<!-- FORM HAPUS KONSER (tersembunyi) -->
<form method="POST" id="form-hapus-konser" style="display:none">
  <input type="hidden" name="aksi" value="hapus_konser">
  <input type="hidden" name="active_tab" value="tab-konser">
  <input type="hidden" name="id_konser" id="hapus-konser-id">
</form>

<script>
// ── TAB ──
function switchTab(btn, tabId) {
  document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById(tabId).classList.add('active');
}

// ── MODAL ──
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
// Klik luar modal untuk menutup
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
});

// ── TIKET: Edit ──
function editTiket(id, id_konser, kategori, harga, stok) {
  document.getElementById('edit-tiket-id').value       = id;
  document.getElementById('edit-tiket-konser').value   = id_konser;
  document.getElementById('edit-tiket-kategori').value = kategori;
  document.getElementById('edit-tiket-harga').value    = harga;
  document.getElementById('edit-tiket-stok').value     = stok;
  openModal('modal-edit-tiket');
}

// ── TIKET: Hapus ──
function hapusTiket(id, nama) {
  if (!confirm(`Hapus tiket "${nama}" (ID: ${id})?\n\nTiket yang sudah pernah dibeli tidak bisa dihapus.`)) return;
  document.getElementById('hapus-tiket-id').value = id;
  document.getElementById('form-hapus-tiket').submit();
}

// ── KONSER: Edit ──
function editKonser(id, nama, lokasi, tanggal, status) {
  document.getElementById('edit-konser-id').value      = id;
  document.getElementById('edit-konser-nama').value    = nama;
  document.getElementById('edit-konser-lokasi').value  = lokasi;
  document.getElementById('edit-konser-tanggal').value = tanggal;
  document.getElementById('edit-konser-status').value  = status;
  openModal('modal-edit-konser');
}

// ── KONSER: Hapus ──
function hapusKonser(id, nama) {
  if (!confirm(`Hapus konser "${nama}" (ID: ${id})?\n\nKonser yang masih punya tiket tidak bisa dihapus.`)) return;
  document.getElementById('hapus-konser-id').value = id;
  document.getElementById('form-hapus-konser').submit();
}

// Auto-hilangkan alert setelah 4 detik
setTimeout(() => {
  document.querySelectorAll('.alert').forEach(a => a.style.display = 'none');
}, 4000);
</script>
</body>
</html>