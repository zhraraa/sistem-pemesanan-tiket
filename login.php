<?php
session_start();
// Memanggil jembatan database
require_once 'config/db.php';

// Kalau user sudah login, langsung tendang ke halaman masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: adminPage.php');
    } else {
        // SUDAH DIPERBAIKI: Mengarah ke list_konser.php
        header('Location: list_konser.php'); 
    }
    exit;
}

$error = '';

// Proses saat tombol "Masuk" diklik
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $password = trim($_POST['password']);

    if (!empty($nama) && !empty($password)) {
        // Cek data ke tabel user berdasarkan nama dan password
        $stmt = $pdo->prepare("SELECT * FROM user WHERE nama = ? AND password = ?");
        $stmt->execute([$nama, $password]);
        $user = $stmt->fetch();

        // Jika data ditemukan di database
        if ($user) {
            // Simpan data user ke dalam Session
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            // Cek role-nya, arahkan ke halaman yang sesuai
            if ($user['role'] === 'admin') {
                header('Location: adminPage.php');
            } else {
                header('Location: list_konser.php'); 
            }
            exit;
        } else {
            $error = 'Nama atau password salah!';
        }
    } else {
        $error = 'Nama dan password wajib diisi!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Login — TiketKonser</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
/* ========================================================
   CSS LOGIN
   ======================================================== */
:root {
  --pink: #ff2d78; --pink2: #ff6fab;
  --dark: #0d0d1a; --dark2: #1a1a2e;
  --white: #fff; --gray: #8892a4; --card-bg: #1e1e35;
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Outfit',sans-serif; background:var(--dark); color:var(--white); min-height:100vh; overflow-x:hidden; }

.login-body { display:flex; min-height:100vh; align-items:center; justify-content:center; background:radial-gradient(ellipse at 20% 50%,#2d0a1e 0%,var(--dark) 60%); }
.login-box  { width:400px; padding:48px 40px; background:var(--card-bg); border:1px solid rgba(255,45,120,.2); border-radius:24px; box-shadow:0 0 60px rgba(255,45,120,.15); text-align:center; }
.login-logo { font-family:'Bebas Neue',sans-serif; font-size:40px; color:var(--pink); letter-spacing:4px; margin-bottom:8px; }
.login-sub  { color:var(--gray); font-size:14px; margin-bottom:36px; }

.form-group { margin-bottom:18px; text-align:left; }
.form-group label { display:block; font-size:12px; font-weight:600; color:var(--gray); text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
.form-group input { width:100%; padding:14px 18px; background:var(--dark2); border:1px solid rgba(255,255,255,.08); border-radius:12px; color:var(--white); font-family:'Outfit',sans-serif; font-size:15px; outline:none; transition:.2s; }
.form-group input:focus { border-color:var(--pink); box-shadow:0 0 0 3px rgba(255,45,120,.15); }

.btn-login { width:100%; padding:15px; background:linear-gradient(135deg,var(--pink),#c0196b); border:none; border-radius:12px; color:#fff; font-family:'Outfit',sans-serif; font-size:16px; font-weight:700; cursor:pointer; transition:.2s; margin-top:4px; }
.btn-login:hover { transform:translateY(-1px); box-shadow:0 8px 24px rgba(255,45,120,.4); }

.login-hint { margin-top:20px; font-size:12px; color:var(--gray); line-height:1.8; }
.login-hint span { color:var(--pink2); }
.login-err  { background:rgba(255,68,68,.15); border:1px solid rgba(255,68,68,.3); border-radius:10px; padding:12px; font-size:13px; color:#ff8888; margin-bottom:16px; }

@media(max-width:768px) {
  .login-box  { width:90%; padding:32px 24px; }
}
</style>
</head>
<body class="login-body">

  <div class="login-box">
    <div class="login-logo">🎵 TiketKonser</div>
    <p class="login-sub">Silakan masuk menggunakan akun Database Anda</p>

    <form method="POST" action="">

      <?php if ($error): ?>
        <div class="login-err">❌ <?= $error ?></div>
      <?php endif; ?>

      <div class="form-group">
        <label>Username / Nama</label>
        <input type="text" name="nama" placeholder="Masukkan nama..." required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Masukkan password..." required />
      </div>

      <button type="submit" class="btn-login">Masuk →</button>
    </form>

    <div class="login-hint">
      Coba login dengan:<br>
      Admin: <span>Admin</span> / <span>admin123</span><br>
      Pembeli: <span>rara</span> / <span>123</span>
    </div>
  </div>

</body>
</html>