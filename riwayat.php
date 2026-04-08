<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    header('Location: login.php');
    exit;
}

$id_user = $_SESSION['user_id'];

// QUERY DIPERBAIKI: Mengambil data transaksi dan detailnya dalam satu tarikan
$query = "CALL listRiwayatbyID(?)";

$stmt = $pdo->prepare($query);
$stmt->execute([$id_user]);
$raw_data = $stmt->fetchAll();

// LOGIKA PENGELOMPOKAN: Menggabungkan item yang punya id_transaksi sama
$riwayat = [];
foreach ($raw_data as $row) {
    $id_tx = $row['id_transaksi'];
    if (!isset($riwayat[$id_tx])) {
        $riwayat[$id_tx] = [
            'tanggal' => $row['tanggal'],
            'total_bayar' => $row['total_harga'],
            'nama_konser' => $row['nama_konser'],
            'items' => []
        ];
    }

    $riwayat[$id_tx]['items'][] = [
        'kategori' => $row['kategori'],
        'qty' => $row['jumlah_tiket']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"/>
    <title>Riwayat Pembelian — TiketKonser</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <style>
        :root { --pink: #ff2d78; --pink2: #ff6fab; --dark: #0d0d1a; --dark2: #1a1a2e; --gray: #8892a4; --card-bg: #1e1e35; }
        body { font-family:'Outfit',sans-serif; background:var(--dark); color:#fff; padding: 40px; }
        .container { max-width: 900px; margin: auto; padding-top: 50px;}
        .card-trx { background: var(--card-bg); border-radius: 15px; padding: 20px; margin-bottom: 20px; border: 1px solid rgba(255,255,255,0.1); }
        .trx-header { display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; margin-bottom: 15px; }
        .nama-konser { font-family: 'Bebas Neue'; font-size: 24px; color: var(--pink2); letter-spacing: 1px; }
        .item-row { display: flex; justify-content: space-between; padding: 5px 0; color: #ccc; font-size: 14px; }
        .total-row { margin-top: 15px; padding-top: 10px; border-top: 1px dashed rgba(255,255,255,0.2); display: flex; justify-content: space-between; align-items: center; }
        .price-big { font-size: 20px; font-weight: 800; color: var(--pink); }
        .badge-id { font-size: 10px; color: var(--gray); }
    </style>
</head>
<body>

<div class="container">
    <h1 style="font-family:'Bebas Neue'; letter-spacing:3px; margin-bottom:20px;">RIWAYAT TRANSAKSI</h1>
    <a href="list_konser.php" style="color:var(--gray); text-decoration:none; font-size:13px;">← Kembali ke List Konser</a>
    <br><br>

    <?php if (empty($riwayat)): ?>
        <p>Belum ada transaksi.</p>
    <?php else: ?>
        <?php foreach ($riwayat as $id_tx => $data): ?>
            <div class="card-trx">
                <div class="trx-header">
                    <div>
                        <div class="badge-id">ID TRANSAKSI: #<?= $id_tx ?></div>
                        <div class="nama-konser"><?= htmlspecialchars($data['nama_konser']) ?></div>
                    </div>
                    <div style="text-align: right">
                        <div style="font-size: 12px; color: var(--gray);"><?= date('d M Y, H:i', strtotime($data['tanggal'])) ?></div>
                    </div>
                </div>

                <div class="items-list">
                    <?php foreach ($data['items'] as $item): ?>
                        <div class="item-row">
                            <span>🎟️ <?= htmlspecialchars($item['kategori']) ?></span>
                            <span>x<?= $item['qty'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-row">
                    <span style="font-size: 12px; color: var(--gray);">TOTAL PEMBAYARAN</span>
                    <span class="price-big">Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>